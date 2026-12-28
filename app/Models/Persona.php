<?php

namespace App\Models;

use App\Support\Cuentas\CuentasComunidad;
use App\Traits\PerteneceASede;
use App\Traits\ConvierteAMayusculasNoEloquent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Exception;

class Persona extends Model
{
    use ConvierteAMayusculasNoEloquent;
    use PerteneceASede;

    protected $columnaSede = 'sed_id';

    protected $sedeSoloExplicita = true;

    protected $table = 'persona';
    protected $primaryKey = 'id_per';
    public $timestamps = true;

    protected $fillable = [
        'nombres_per',
        'segundo_nombre_per',
        'apellidos_per',
        'segundo_apellido_per',
        'cedula_per',
        'telefono_per',
        'genero_per',
        'fecha_nacimiento_per',
        'correo_per',
        'semestre_per',
        'status_id',
        'id_perfil',
        'sed_id',
    ];

    protected static function booted(): void
    {
        static::saved(function (Persona $persona) {
            $userIds = DB::table('user')->where('per_id', $persona->id_per)->pluck('id_use');
            foreach ($userIds as $userId) {
                Usuario::olvidarCacheHidratacion((int) $userId);
            }
        });

        static::deleted(function (Persona $persona) {
            $userIds = DB::table('user')->where('per_id', $persona->id_per)->pluck('id_use');
            foreach ($userIds as $userId) {
                Usuario::olvidarCacheHidratacion((int) $userId);
            }
        });

        static::updated(function (Persona $persona) {
            if ($persona->wasChanged('id_perfil')) {
                CuentasComunidad::sincronizarRolBecario(
                    $persona->id_per,
                    'cambio_perfil',
                    [$persona->id_per => $persona->getOriginal('id_perfil')]
                );
            }
        });
    }

    private static function formatearTelefono($numero)
    {
        // 1. Limpiamos el valor por si trae espacios o caracteres extraños
        $limpio = preg_replace('/\D/', '', $numero);

        // 2. Verificamos que tenga la longitud esperada (ej. 10 dígitos)
        if (strlen($limpio) == 10) {
            return "(" . substr($limpio, 0, 3) . ") " . substr($limpio, 3, 3) . "-" . substr($limpio, 6);
        }

        // Si es un número con 11 dígitos (típico en Venezuela: 04121234567)
        if (strlen($limpio) == 11) {
            return "(" . substr($limpio, 0, 4) . ") " . substr($limpio, 4, 3) . "-" . substr($limpio, 7);
        }

        // Si no cumple el formato, devolvemos el original
        return $numero;
    }

    public static function esContextoSaludPsicologia(?Usuario $usuario = null): bool
    {
        $usuario ??= auth()->user();

        if (! $usuario) {
            return false;
        }

        $moduloActivo = session('modulo_activo');

        if (in_array($moduloActivo, ['salud', 'psicologia'], true)) {
            return true;
        }

        if (! $usuario->esSuperAdmin()) {
            $modulosPermitidos = session('modulos_permitidos', []);
            if (! in_array('administracion', $modulosPermitidos, true) && ! $usuario->puede('persona', 'crear')) {
                return true;
            }
        }

        return false;
    }

    public static function crearPersona($data)
    {
        $telefono = self::formatearTelefono($data['telefono']);

        $helper = new self();

        $data = $helper->convertirCamposAMayusculas($data, ['nombre', 'segundo_nombre', 'apellido', 'segundo_apellido', 'sector', 'calle']);

        $esSaludPsico = self::esContextoSaludPsicologia();

        DB::beginTransaction();

        try {
            $perfilDefault = $esSaludPsico
                ? (Perfil::idPorNombre(Perfil::COMUNIDAD) ?? Perfil::idPorNombre(Perfil::OBRERO))
                : Perfil::idEstudiante();

            $perfilId = (int) ($data['perfilId'] ?? $perfilDefault);

            if ($esSaludPsico && Perfil::esPerfilProhibidoSaludPsicologia($perfilId)) {
                throw new Exception('No está permitido registrar estudiantes, docentes o administrativos desde este módulo.');
            }

            $esEstudiante = Perfil::esEstudiante($perfilId);

            $personaId = DB::table('persona')->insertGetId([
                'cedula_per' => $data['cedula'],
                'nombres_per' => $data['nombre'],
                'segundo_nombre_per' => $data['segundo_nombre'],
                'apellidos_per' => $data['apellido'],
                'segundo_apellido_per' => $data['segundo_apellido'],
                'telefono_per' => $telefono,
                'genero_per' => $data['genero'],
                'fecha_nacimiento_per' => $data['fecha_nacimiento'],
                'correo_per' => $data['email'],
                'semestre_per' => $esEstudiante ? ($data['semestreId'] ?? null) : null,
                'id_perfil' => $perfilId,
                'sed_id' => $data['sedeId'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_per');

            DB::table('direccion')->insert([
                'sector_dir' => $data['sector'],
                'calle_dir' => $data['calle'],
                'per_id' => $personaId,
                'par_id' => $data['parroquiaId'],
            ]);

            if ($esEstudiante && ! empty($data['pnfId'])) {
                DB::table('persona_programa')->insert([
                    'per_id' => $personaId,
                    'prg_id' => $data['pnfId'],
                    'fecha_inicio_pep' => Carbon::now(),
                    'fecha_fin_pep' => Carbon::now(),
                ]);
            }

            self::sincronizarDatosAdmision($personaId, $data, $perfilId);

            DB::commit();
            return true;
        } catch (Exception $e) {
            DB::rollBack();
            report($e);
            return false;
        }
    }

    public static function actualizarPersona($data, $personaId)
    {
        $helper = new self();

        $data = $helper->convertirCamposAMayusculas($data, ['nombre', 'segundo_nombre', 'apellido', 'segundo_apellido', 'sector', 'calle']);

        DB::beginTransaction();

        try {
            $persona = self::query()->findOrFail($personaId);

            if (self::esContextoSaludPsicologia()) {
                if (Perfil::esPerfilProhibidoSaludPsicologia($persona->id_perfil)) {
                    throw new Exception('No tiene permiso para editar estudiantes, docentes o administrativos desde este módulo.');
                }
                if (isset($data['perfilId']) && Perfil::esPerfilProhibidoSaludPsicologia((int) $data['perfilId'])) {
                    throw new Exception('No está permitido asignar perfil de estudiante, docente o administrativo desde este módulo.');
                }
            }

            $perfilId = (int) ($data['perfilId'] ?? $persona->id_perfil);
            $esEstudiante = Perfil::esEstudiante($perfilId);

            $duplicada = DB::table('persona')
                ->where('cedula_per', $data['cedula'])
                ->where('id_per', '!=', $personaId)
                ->exists();

            if ($duplicada) {
                throw new Exception('Ya existe otra persona con esa cédula');
            }

            $cambios = [
                'nombres_per'          => $data['nombre'],
                'segundo_nombre_per'   => $data['segundo_nombre'],
                'apellidos_per'        => $data['apellido'],
                'segundo_apellido_per' => $data['segundo_apellido'],
                'telefono_per'         => $data['telefono'],
                'genero_per'           => $data['genero'],
                'fecha_nacimiento_per' => $data['fecha_nacimiento'],
                'correo_per'           => $data['email'],
                'sed_id'               => $data['sedeId'] ?? $persona->sed_id,
                'id_perfil'            => $perfilId,
            ];

            if ($esEstudiante) {
                $cambios['semestre_per'] = $data['semestreId'] ?? null;
            }

            if (! in_array((int) $persona->id_perfil, Perfil::idsInternos(), true)) {
                $cambios['cedula_per'] = $data['cedula'];
            }

            $persona->fill($cambios)->save();

            // 2. Actualizar la dirección
            // Usamos updateOrInsert por si acaso la persona no tenía dirección previa
            DB::table('direccion')->updateOrInsert(
                ['per_id' => $personaId], // Condición de búsqueda
                [
                    'sector_dir'       => $data['sector'],
                    'calle_dir'        => $data['calle'],
                    'par_id' => $data['parroquiaId'],
                ]
            );


            if ($esEstudiante && ! empty($data['pnfId'])) {
                DB::table('persona_programa')->updateOrInsert(
                    ['per_id' => $personaId],
                    [
                        'prg_id'           => $data['pnfId'],
                        'fecha_inicio_pep' => Carbon::now(),
                        'fecha_fin_pep'    => Carbon::now(),
                    ]
                );
            }

            self::sincronizarDatosAdmision((int) $personaId, $data, $perfilId);

            DB::commit();
            return [true, null];
        } catch (Exception $e) {
            DB::rollBack();
            return [false, \App\Support\Seguridad\MensajeError::de($e)];
        }
    }

    public function sede()
    {
        return $this->belongsTo(Sede::class, 'sed_id', 'id_sed');
    }

    public function perfil()
    {
        return $this->belongsTo(Perfil::class, 'id_perfil', 'id_perfil');
    }

    public function usuarios()
    {
        return $this->hasMany(Usuario::class, 'per_id', 'id_per');
    }

    public function personaPnf()
    {
        return $this->hasMany(PersonaPnf::class, 'per_id', 'id_per');
    }

    public function condicionAtencion()
    {
        return $this->hasOne(CondicionAtencionPersona::class, 'per_id', 'id_per');
    }

    public function representantes()
    {
        return $this->hasMany(RepresentantePersona::class, 'per_id', 'id_per')->orderBy('id_rpe');
    }

    public function vinculoFamiliar()
    {
        return $this->hasOne(FamiliarComunidad::class, 'familiar_per_id', 'id_per');
    }

    public function familiaresVinculados()
    {
        return $this->hasMany(FamiliarComunidad::class, 'titular_per_id', 'id_per');
    }

    public static function idsPerfilesTitularesPermitidos(): array
    {
        return array_values(array_filter([
            Perfil::idPorNombre(Perfil::ESTUDIANTE),
            Perfil::idPorNombre(Perfil::DOCENTE),
            Perfil::idPorNombre(Perfil::ADMINISTRATIVO),
            Perfil::idPorNombre(Perfil::OBRERO),
        ]));
    }

    public static function sincronizarDatosAdmision(int $personaId, array $data, ?int $perfilId = null): void
    {
        $tieneCondicion = ! empty($data['tieneCondicion']);

        if ($tieneCondicion) {
            CondicionAtencionPersona::withTrashed()->updateOrCreate(
                ['per_id' => $personaId],
                [
                    'tiene_condicion_coa'      => true,
                    'tipo_condicion_coa'       => $data['tipoCondicion'] ?: null,
                    'detalle_condicion_coa'    => $data['detalleCondicion'] ?: null,
                    'requiere_acompanante_coa' => ! empty($data['requiereAcompanante']),
                    'status_id'                => 1,
                    'deleted_at'               => null,
                    'updated_id'               => auth()->id(),
                ]
            );
        } else {
            $condicion = CondicionAtencionPersona::withTrashed()->where('per_id', $personaId)->first();
            if ($condicion) {
                $condicion->fill([
                    'tiene_condicion_coa'      => false,
                    'tipo_condicion_coa'       => null,
                    'detalle_condicion_coa'    => null,
                    'requiere_acompanante_coa' => false,
                    'status_id'                => 1,
                    'deleted_at'               => null,
                ])->save();
            }
        }

        $esMenor = false;
        if (! empty($data['fecha_nacimiento'])) {
            $esMenor = Carbon::parse($data['fecha_nacimiento'])->age < 18;
        }

        $requierePadres = $esMenor || $tieneCondicion;
        $existentes = RepresentantePersona::where('per_id', $personaId)->orderBy('id_rpe')->get();

        if ($requierePadres) {
            $representantes = [];

            if (
                filled($data['representanteNombres'] ?? null)
                && filled($data['representanteApellidos'] ?? null)
                && filled($data['representanteTelefono'] ?? null)
            ) {
                $representantes[] = [
                    'parentesco_rpe' => $data['representanteParentesco'] ?: 'madre',
                    'cedula_rpe'     => filled($data['representanteCedula'] ?? null) ? trim((string) $data['representanteCedula']) : null,
                    'nombres_rpe'    => mb_strtoupper(trim((string) $data['representanteNombres'])),
                    'apellidos_rpe'  => mb_strtoupper(trim((string) $data['representanteApellidos'])),
                    'telefono_rpe'   => self::formatearTelefono(trim((string) $data['representanteTelefono'])),
                    'correo_rpe'     => filled($data['representanteCorreo'] ?? null) ? mb_strtolower(trim((string) $data['representanteCorreo'])) : null,
                    'direccion_rpe'  => filled($data['representanteDireccion'] ?? null) ? mb_strtoupper(trim((string) $data['representanteDireccion'])) : null,
                    'status_id'      => 1,
                ];
            }

            if (
                ! empty($data['mostrarSegundoRepresentante'])
                && filled($data['representante2Nombres'] ?? null)
                && filled($data['representante2Apellidos'] ?? null)
                && filled($data['representante2Telefono'] ?? null)
            ) {
                $representantes[] = [
                    'parentesco_rpe' => $data['representante2Parentesco'] ?: 'padre',
                    'cedula_rpe'     => filled($data['representante2Cedula'] ?? null) ? trim((string) $data['representante2Cedula']) : null,
                    'nombres_rpe'    => mb_strtoupper(trim((string) $data['representante2Nombres'])),
                    'apellidos_rpe'  => mb_strtoupper(trim((string) $data['representante2Apellidos'])),
                    'telefono_rpe'   => self::formatearTelefono(trim((string) $data['representante2Telefono'])),
                    'correo_rpe'     => filled($data['representante2Correo'] ?? null) ? mb_strtolower(trim((string) $data['representante2Correo'])) : null,
                    'direccion_rpe'  => filled($data['representante2Direccion'] ?? null) ? mb_strtoupper(trim((string) $data['representante2Direccion'])) : null,
                    'status_id'      => 1,
                ];
            }

            foreach ($representantes as $indice => $datosRep) {
                if (isset($existentes[$indice])) {
                    $existentes[$indice]->fill($datosRep)->save();
                } else {
                    RepresentantePersona::create(array_merge($datosRep, ['per_id' => $personaId]));
                }
            }

            if ($existentes->count() > count($representantes)) {
                foreach ($existentes->slice(count($representantes)) as $sobrante) {
                    $sobrante->status_id = 2;
                    $sobrante->save();
                    $sobrante->delete();
                }
            }
        } elseif ($existentes->isNotEmpty()) {
            foreach ($existentes as $rep) {
                $rep->status_id = 2;
                $rep->save();
                $rep->delete();
            }
        }

        $idComunidad = Perfil::idPorNombre(Perfil::COMUNIDAD);
        if ($idComunidad !== null && (int) $perfilId === (int) $idComunidad) {
            $titularPerId = (int) ($data['titularPerId'] ?? 0);
            $parentescoFamiliar = trim((string) ($data['parentescoFamiliar'] ?? ''));

            if ($titularPerId > 0 && $parentescoFamiliar !== '') {
                if ($titularPerId === $personaId) {
                    throw new Exception('El familiar no puede ser su propio titular universitario.');
                }

                $titularValido = DB::table('persona')
                    ->where('id_per', $titularPerId)
                    ->where('status_id', 1)
                    ->whereIn('id_perfil', self::idsPerfilesTitularesPermitidos())
                    ->exists();

                if (! $titularValido) {
                    throw new Exception('El titular seleccionado debe ser un estudiante o trabajador activo de la universidad.');
                }

                $vinculo = FamiliarComunidad::withTrashed()
                    ->where('familiar_per_id', $personaId)
                    ->first();

                $usuarioActual = auth()->user();
                $esAutorizador = $usuarioActual && method_exists($usuarioActual, 'esSuperAdmin') && $usuarioActual->esSuperAdmin();

                $datosVinculo = [
                    'titular_per_id'  => $titularPerId,
                    'parentesco_fco'  => $parentescoFamiliar,
                    'status_id'       => 1,
                    'deleted_at'      => null,
                    'updated_id'      => auth()->id(),
                ];

                if ($esAutorizador) {
                    $datosVinculo['estado_autorizacion_fco'] = FamiliarComunidad::ESTADO_AUTORIZADO;
                    $datosVinculo['autorizado_por_use_id']   = auth()->id();
                    $datosVinculo['autorizado_en_fco']       = now();
                } elseif (
                    $vinculo
                    && ! $vinculo->trashed()
                    && $vinculo->estado_autorizacion_fco === FamiliarComunidad::ESTADO_AUTORIZADO
                    && (int) $vinculo->titular_per_id === $titularPerId
                    && $vinculo->parentesco_fco === $parentescoFamiliar
                ) {
                    $datosVinculo['estado_autorizacion_fco'] = FamiliarComunidad::ESTADO_AUTORIZADO;
                } else {
                    $datosVinculo['estado_autorizacion_fco'] = FamiliarComunidad::ESTADO_PENDIENTE;
                    $datosVinculo['autorizado_por_use_id']   = null;
                    $datosVinculo['autorizado_en_fco']       = null;
                }

                if ($vinculo) {
                    $vinculo->fill($datosVinculo)->save();
                } else {
                    FamiliarComunidad::create(array_merge($datosVinculo, ['familiar_per_id' => $personaId]));
                }
            }
        } else {
            $vinculoExistente = FamiliarComunidad::where('familiar_per_id', $personaId)->first();
            if ($vinculoExistente) {
                $vinculoExistente->status_id = 2;
                $vinculoExistente->save();
                $vinculoExistente->delete();
            }
        }
    }

    public function scopeEstudiantes($consulta)
    {
        return $consulta->where($this->qualifyColumn('id_perfil'), Perfil::idEstudiante() ?? 0);
    }

    public function esEstudiante(): bool
    {
        return Perfil::esEstudiante($this->id_perfil);
    }

    /**
     * Obtiene el nombre del PNF actual del paciente.
     * Itera sobre los registros por si el primero está vacío.
     */
    public function pnfActual(): ?string
    {
        if (!$this->relationLoaded('personaPnf')) {
            $this->load('personaPnf.pnf');
        }

        foreach ($this->personaPnf as $pp) {
            if ($pp->pnf && filled($pp->pnf->nombre_prg)) {
                return $pp->pnf->nombre_prg;
            }
        }

        return null;
    }
}
