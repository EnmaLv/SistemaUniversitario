<?php

namespace App\Support\Deportes;

use App\Models\Bienestar\PersonaUniversidadExterna;
use App\Models\Deporte\EquipoTorneo;
use App\Models\Deporte\IntegranteEquipo;
use App\Models\Deporte\TorneoDeportivo;
use App\Models\Perfil;
use App\Models\Persona;
use App\Models\Universidad;
use App\Support\Auditoria\Bitacora;
use App\Support\Cuentas\Cedula;
use App\Support\Sedes\SedeActiva;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;
use RuntimeException;

class ImportadorDelegacionTorneo
{
    public const MAX_ERRORES_GUARDADOS = 200;

    private const PERFILES_INTERNOS_PROHIBIDOS = [
        Perfil::ESTUDIANTE,
        Perfil::DOCENTE,
        Perfil::ADMINISTRATIVO,
        Perfil::OBRERO,
        Perfil::ADMINISTRADOR,
        Perfil::USUARIO,
    ];

    public function importar(
        TorneoDeportivo $torneo,
        string $rutaAbsoluta,
        Universidad $universidad,
        string $nombreEquipo,
        string $liderDelegacion
    ): array {
        if (! $torneo->estaVigente()) {
            throw ValidationException::withMessages(['torneo' => 'El torneo ya finalizó o fue cancelado y no admite nuevas delegaciones.']);
        }

        Perfil::limpiarCache();
        $idPerfilExterno = Perfil::idPorNombre(Perfil::ESTUDIANTE_EXTERNO);

        if ($idPerfilExterno === null) {
            throw new RuntimeException('El perfil Estudiante externo no está registrado en la tabla perfil.');
        }

        $nombreEquipo = trim($nombreEquipo);
        $liderDelegacion = mb_strtoupper(trim($liderDelegacion), 'UTF-8');

        if ($torneo->equipos()->whereRaw('LOWER(nombre_equipo_etd) = ?', [mb_strtolower($nombreEquipo)])->exists()) {
            throw ValidationException::withMessages(['nombre_equipo_etd' => 'Ya existe un equipo con ese nombre en este torneo.']);
        }

        $filas = $this->leerFilas($rutaAbsoluta);

        if ($filas === []) {
            throw ValidationException::withMessages(['archivo' => 'El archivo no contiene filas de atletas para importar.']);
        }

        $resumen = [
            'universidad'           => $universidad->nombre_uni,
            'equipo'                => $nombreEquipo,
            'lider'                 => $liderDelegacion,
            'total_filas'           => 0,
            'importados'            => 0,
            'personas_creadas'      => 0,
            'personas_actualizadas' => 0,
            'omitidos_internos'     => 0,
            'filas_con_error'       => 0,
            'advertencias'          => [],
            'errores'               => [],
        ];

        $validas = [];
        $vistas = [];

        foreach ($filas as $numero => $fila) {
            $resumen['total_filas']++;

            $cedulaCruda = trim((string) ($fila['cedula'] ?? ''));
            $cedula = Cedula::normalizar($cedulaCruda);

            if ($cedulaCruda === '') {
                $this->agregarError($resumen, $numero, 'Cédula vacía.');
                continue;
            }

            if ($cedula === null) {
                $this->agregarError($resumen, $numero, "Cédula «{$cedulaCruda}» mal formada (debe contener entre 6 y 10 dígitos).");
                continue;
            }

            if (isset($vistas[$cedula])) {
                $this->agregarError($resumen, $numero, "Cédula {$cedula} duplicada en el archivo (ya aparece en la fila {$vistas[$cedula]}).");
                continue;
            }

            $nombre = trim((string) ($fila['nombre'] ?? ''));
            $apellido = trim((string) ($fila['apellido'] ?? ''));

            if ($nombre === '' || $apellido === '') {
                $this->agregarError($resumen, $numero, "Cédula {$cedula}: nombre o apellido vacío.");
                continue;
            }

            $vistas[$cedula] = $numero;
            $validas[$cedula] = ['fila' => $numero, 'datos' => $fila];
        }

        if ($validas === []) {
            throw ValidationException::withMessages([
                'archivo' => $this->mensajeSinImportados($resumen),
            ]);
        }

        $torneo->loadMissing('horario.calendario');
        $sedeId = (int) ($torneo->horario?->calendario?->sed_id ?? SedeActiva::idParaCrear());

        $idsPerfilesInternos = array_values(array_filter(array_map(
            fn (string $nombrePerfil) => Perfil::idPorNombre($nombrePerfil),
            self::PERFILES_INTERNOS_PROHIBIDOS
        )));

        $equipoCreado = null;

        DB::transaction(function () use (
            $torneo,
            $universidad,
            $nombreEquipo,
            $liderDelegacion,
            $sedeId,
            $idPerfilExterno,
            $idsPerfilesInternos,
            $validas,
            &$resumen,
            &$equipoCreado
        ) {
            $cedulas = array_map('strval', array_keys($validas));
            $existentes = Persona::query()
                ->todasLasSedes()
                ->whereIn('cedula_per', $cedulas)
                ->get()
                ->keyBy('cedula_per');

            $yaEnTorneo = IntegranteEquipo::query()
                ->todasLasSedes()
                ->with('equipo')
                ->whereHas('equipo', fn ($q) => $q->todasLasSedes()->where('tde_id', $torneo->id_tde))
                ->get()
                ->keyBy('per_id');

            $atletasIds = [];

            foreach ($validas as $cedula => $entrada) {
                $numero = $entrada['fila'];
                $fila = $entrada['datos'];
                $previa = $existentes->get($cedula);

                if ($previa) {
                    $esInterno = in_array((int) $previa->id_perfil, $idsPerfilesInternos, true)
                        || (int) $previa->id_perfil !== $idPerfilExterno;

                    if ($esInterno) {
                        $resumen['omitidos_internos']++;
                        $this->agregarAdvertencia(
                            $resumen,
                            $numero,
                            "C.I. {$cedula}: Cédula ya pertenece a un miembro interno de la UPTP; no puede importarse como atleta de otra universidad."
                        );
                        continue;
                    }

                    if ($yaEnTorneo->has($previa->id_per)) {
                        $nombreOtro = $yaEnTorneo->get($previa->id_per)->equipo?->nombre_equipo_etd ?? 'otro equipo';
                        $this->agregarAdvertencia(
                            $resumen,
                            $numero,
                            "C.I. {$cedula}: Ya integra el equipo «{$nombreOtro}» en este torneo."
                        );
                        continue;
                    }
                }

                $fechaNacimiento = $this->fechaNacimiento($fila['fecha_nacimiento'] ?? null);
                $correoRaw = trim((string) ($fila['email'] ?? ''));
                $correo = filter_var($correoRaw, FILTER_VALIDATE_EMAIL) ? mb_strtolower($correoRaw) : '';
                $telefono = preg_replace('/\D/', '', (string) ($fila['telefono'] ?? ''));
                $genero = $this->genero($fila['genero'] ?? '');

                if ($previa) {
                    $cambios = [];
                    $candidatos = [
                        'nombres_per'          => $this->mayusculas($fila['nombre'] ?? ''),
                        'segundo_nombre_per'   => $this->mayusculas($fila['segundo_nombre'] ?? '') ?: null,
                        'apellidos_per'        => $this->mayusculas($fila['apellido'] ?? ''),
                        'segundo_apellido_per' => $this->mayusculas($fila['segundo_apellido'] ?? '') ?: null,
                        'telefono_per'         => $telefono,
                        'genero_per'           => $genero,
                        'fecha_nacimiento_per' => $fechaNacimiento,
                        'correo_per'           => $correo,
                    ];

                    foreach ($candidatos as $col => $val) {
                        if ($val !== null && $val !== '' && ! ($col === 'genero_per' && $val === 'NO DEFINIDO')) {
                            $cambios[$col] = $val;
                        }
                    }

                    if ($cambios !== []) {
                        $previa->fill($cambios)->save();
                    }

                    $persona = $previa;
                    $resumen['personas_actualizadas']++;
                } else {
                    $persona = Persona::create([
                        'cedula_per'           => $cedula,
                        'nacionalidad_per'     => 'V',
                        'nombres_per'          => $this->mayusculas($fila['nombre'] ?? ''),
                        'segundo_nombre_per'   => $this->mayusculas($fila['segundo_nombre'] ?? '') ?: null,
                        'apellidos_per'        => $this->mayusculas($fila['apellido'] ?? ''),
                        'segundo_apellido_per' => $this->mayusculas($fila['segundo_apellido'] ?? '') ?: null,
                        'telefono_per'         => $telefono,
                        'genero_per'           => $genero,
                        'fecha_nacimiento_per' => $fechaNacimiento,
                        'correo_per'           => $correo,
                        'semestre_per'         => null,
                        'id_perfil'            => $idPerfilExterno,
                        'sed_id'               => $sedeId,
                        'status_id'            => 1,
                    ]);
                    $resumen['personas_creadas']++;
                }

                $carrera = trim((string) ($fila['carrera'] ?? '')) ?: null;

                PersonaUniversidadExterna::withTrashed()->updateOrCreate(
                    ['per_id' => $persona->id_per],
                    [
                        'uni_id'               => $universidad->id_uni,
                        'carrera_externa_pue'  => $carrera ? mb_substr($carrera, 0, 190) : null,
                        'lider_delegacion_pue' => mb_substr($liderDelegacion, 0, 190),
                        'status_id'            => 1,
                        'deleted_at'           => null,
                    ]
                );

                $atletasIds[] = (int) $persona->id_per;
            }

            if ($atletasIds === []) {
                throw ValidationException::withMessages([
                    'archivo' => $this->mensajeSinImportados($resumen),
                ]);
            }

            $equipoCreado = EquipoTorneo::create([
                'nombre_equipo_etd'    => $nombreEquipo,
                'estado_etd'           => 'inscrito',
                'tde_id'               => $torneo->id_tde,
                'prg_id'               => null,
                'uni_id'               => $universidad->id_uni,
                'lider_delegacion_etd' => mb_substr($liderDelegacion, 0, 190),
                'status_id'            => 1,
            ]);

            $ahora = now();
            $filasIntegrantes = array_map(fn (int $personaId) => [
                'etd_id'     => $equipoCreado->id_etd,
                'per_id'     => $personaId,
                'status_id'  => 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ], $atletasIds);

            IntegranteEquipo::insert($filasIntegrantes);
            $resumen['importados'] = count($filasIntegrantes);
        });

        Bitacora::registrar(
            accion: 'importacion_delegacion_torneo',
            modulo: 'deporte',
            tablaAfectada: 'equipo_torneo_deportivo',
            registroId: $equipoCreado?->id_etd,
            datosModificados: [
                'tde_id'            => $torneo->id_tde,
                'uni_id'            => $universidad->id_uni,
                'equipo'            => $nombreEquipo,
                'lider'             => $liderDelegacion,
                'importados'        => $resumen['importados'],
                'omitidos_internos' => $resumen['omitidos_internos'],
                'filas_con_error'   => $resumen['filas_con_error'],
            ],
            observacion: 'Delegación importada desde Excel/CSV para ' . $universidad->nombre_uni,
        );

        return $resumen;
    }

    private function leerFilas(string $rutaAbsoluta): array
    {
        $extension = strtolower(pathinfo($rutaAbsoluta, PATHINFO_EXTENSION));
        $lector = in_array($extension, ['csv', 'txt'], true)
            ? IOFactory::createReader('Csv')
            : IOFactory::createReaderForFile($rutaAbsoluta);
        $lector->setReadDataOnly(true);

        $hoja = $lector->load($rutaAbsoluta)->getActiveSheet();
        $filas = $hoja->toArray(null, true, false, true);

        if ($filas === []) {
            throw ValidationException::withMessages(['archivo' => 'El archivo cargado está vacío.']);
        }

        $mapa = null;
        foreach ($filas as $numero => $fila) {
            unset($filas[$numero]);
            $texto = Str::ascii(implode(' ', array_map('strval', array_values($fila))));

            if (preg_match('/cedula|c_i|dni|nombre|apellido/i', $texto)) {
                $mapa = $this->mapaColumnas($fila);
                break;
            }
        }

        if ($mapa === null) {
            throw ValidationException::withMessages(['archivo' => 'No se encontró la fila de encabezados en el archivo.']);
        }

        if (! isset($mapa['cedula'])) {
            throw ValidationException::withMessages(['archivo' => 'No se detectó la columna de cédula en el archivo.']);
        }

        $resultado = [];
        foreach ($filas as $numero => $fila) {
            $valores = [];
            foreach ($mapa as $campo => $columna) {
                $valores[$campo] = $fila[$columna] ?? null;
            }

            if (trim(implode('', array_map('strval', $valores))) === '') {
                continue;
            }

            $resultado[$numero] = $valores;
        }

        return $resultado;
    }

    private function mapaColumnas(array $encabezados): array
    {
        $mapa = [];

        foreach ($encabezados as $columna => $titulo) {
            if (! $titulo) {
                continue;
            }

            $clave = strtolower(trim(Str::ascii((string) $titulo)));
            $clave = preg_replace('/[^a-z0-9]/', '_', $clave);
            $clave = preg_replace('/_+/', '_', trim($clave, '_'));

            if (in_array($clave, ['perfil', 'rol', 'role', 'status', 'estatus', 'status_id', 'id', 'id_per', 'id_perfil', 'use_id', 'password', 'master_key'], true)) {
                continue;
            }

            $campo = match (true) {
                (bool) preg_match('/^(cedula|c_i|dni|identificacion)$/', $clave) => 'cedula',
                (bool) preg_match('/^(segundo_nombre|nombre_2|nombre2)$/', $clave) => 'segundo_nombre',
                (bool) preg_match('/^(nombre|nombres|primer_nombre)$/', $clave) => 'nombre',
                (bool) preg_match('/^(segundo_apellido|apellido_2|apellido2)$/', $clave) => 'segundo_apellido',
                (bool) preg_match('/^(apellido|apellidos|primer_apellido)$/', $clave) => 'apellido',
                (bool) preg_match('/^(telefono|celular|movil|tlf)$/', $clave) => 'telefono',
                (bool) preg_match('/^(genero|sexo)$/', $clave) => 'genero',
                (bool) preg_match('/^(fecha_nacimiento|nacimiento|fecha_nac|fec_nac)$/', $clave) => 'fecha_nacimiento',
                (bool) preg_match('/^(email|correo|correo_electronico)$/', $clave) => 'email',
                (bool) preg_match('/^(carrera|pnf|programa|especialidad)$/', $clave) => 'carrera',
                default => null,
            };

            if ($campo !== null && ! isset($mapa[$campo])) {
                $mapa[$campo] = $columna;
            }
        }

        return $mapa;
    }

    private function fechaNacimiento(mixed $valor): ?string
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }

        if (is_numeric($valor)) {
            try {
                return Carbon::instance(FechaExcel::excelToDateTimeObject((float) $valor))->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        $limpia = str_replace(['-', '.'], '/', preg_replace('/[^0-9\/\-.]/', '', (string) $valor));

        if (substr_count($limpia, '/') !== 2) {
            return null;
        }

        foreach (['d/m/Y', 'Y/m/d'] as $formato) {
            try {
                $fecha = Carbon::createFromFormat($formato, $limpia);
                if ($fecha && $fecha->year > 1920 && $fecha->year <= now()->year) {
                    return $fecha->format('Y-m-d');
                }
            } catch (\Throwable $e) {
            }
        }

        return null;
    }

    private function genero(mixed $valor): string
    {
        return match (strtoupper(trim((string) $valor))) {
            'M', 'MASCULINO' => 'MASCULINO',
            'F', 'FEMENINO'  => 'FEMENINO',
            default          => 'NO DEFINIDO',
        };
    }

    private function mayusculas(mixed $valor): string
    {
        return mb_strtoupper(trim((string) $valor), 'UTF-8');
    }

    private function agregarError(array &$resumen, int $fila, string $motivo): void
    {
        $resumen['filas_con_error']++;

        if (count($resumen['errores']) < self::MAX_ERRORES_GUARDADOS) {
            $resumen['errores'][] = ['fila' => $fila, 'motivo' => $motivo];
        }
    }

    private function agregarAdvertencia(array &$resumen, int $fila, string $motivo): void
    {
        if (count($resumen['advertencias']) < self::MAX_ERRORES_GUARDADOS) {
            $resumen['advertencias'][] = ['fila' => $fila, 'motivo' => $motivo];
        }
    }

    private function mensajeSinImportados(array $resumen): string
    {
        $primera = $resumen['advertencias'][0]['motivo']
            ?? $resumen['errores'][0]['motivo']
            ?? 'Ninguna fila cumplió los requisitos para ser importada.';

        return 'No se importó ningún atleta y el equipo no fue creado. ' . $primera;
    }
}
