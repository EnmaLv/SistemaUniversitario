<?php

namespace App\Support\Deportes;

use App\Models\Becas\Lapso;
use App\Models\Bienestar\BloqueActividadDeporte;
use App\Models\Bienestar\TipoActividadBienestar;
use App\Models\Deporte\DeporteActividad;
use App\Models\Deporte\DeporteCalendario;
use App\Models\Deporte\DeporteEspacio;
use App\Models\Deporte\DeporteHorario;
use App\Support\Auditoria\Bitacora;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServicioActividades
{
    public const MAX_BLOQUES = 12;

    public static function lapsosActivos(): Collection
    {
        return Lapso::query()
            ->where('status_id', 1)
            ->orderByDesc('es_actual_laa')
            ->orderByDesc('fecha_inicio_laa')
            ->get();
    }

    public static function lapsoActivo(?int $lapsoId = null): ?Lapso
    {
        $consulta = Lapso::query()->where('status_id', 1);

        if ($lapsoId !== null) {
            return $consulta->whereKey($lapsoId)->first();
        }

        $hoy = Carbon::today()->toDateString();
        $actual = (clone $consulta)->where('es_actual_laa', true)->orderByDesc('id_laa')->first();

        if ($actual && ($actual->fecha_fin_laa === null || $actual->fecha_fin_laa->toDateString() >= $hoy)) {
            return $actual;
        }

        return (clone $consulta)
            ->where('fecha_inicio_laa', '<=', $hoy)
            ->where(function ($q) use ($hoy) {
                $q->whereNull('fecha_fin_laa')
                    ->orWhere('fecha_fin_laa', '>=', $hoy);
            })
            ->orderByDesc('fecha_inicio_laa')
            ->first();
    }

    public static function guardar(array $datos, array $bloques, ?DeporteCalendario $actividad = null): DeporteCalendario
    {
        $tipo = $datos['tipo_acb'] ?? $datos['tipo_cld'] ?? DeporteCalendario::TIPO_ESPORADICA;

        if (! array_key_exists($tipo, DeporteCalendario::TIPOS)) {
            throw ValidationException::withMessages(['tipo_cld' => 'Elige si la actividad ocurre una sola vez o se repite cada semana.']);
        }

        [$inicio, $fin, $dias] = static::fechasDeCabecera($tipo, $datos);

        $lapsoSolicitado = isset($datos['laa_id']) && $datos['laa_id'] !== '' ? (int) $datos['laa_id'] : null;
        $lapso = static::lapsoActivo($lapsoSolicitado);

        if ($lapsoSolicitado !== null && ! $lapso) {
            throw ValidationException::withMessages(['laa_id' => 'El lapso académico elegido no está activo.']);
        }

        if ($lapsoSolicitado !== null && $lapso !== null) {
            static::validarFechasEnLapso($lapso, $inicio, $fin, $tipo);
        } elseif ($lapso !== null) {
            $inicioLapso = $lapso->fecha_inicio_laa->copy()->startOfDay();
            $finLapso = $lapso->fecha_fin_laa?->copy()->startOfDay();

            if ($inicio->lt($inicioLapso) || ($finLapso !== null && $fin->gt($finLapso))) {
                $coincidente = Lapso::query()
                    ->where('status_id', 1)
                    ->where('fecha_inicio_laa', '<=', $inicio->toDateString())
                    ->where(function ($q) use ($fin) {
                        $q->whereNull('fecha_fin_laa')
                            ->orWhere('fecha_fin_laa', '>=', $fin->toDateString());
                    })
                    ->orderByDesc('es_actual_laa')
                    ->orderByDesc('fecha_inicio_laa')
                    ->first();

                $lapso = $coincidente;
            }
        }

        $tabId = static::resolverTipoActividad($datos['tab_id'] ?? null, $tipo);
        $alcance = $datos['alcance_acb'] ?? DeporteCalendario::ALCANCE_TODOS;

        if (! array_key_exists($alcance, DeporteCalendario::ALCANCES)) {
            $alcance = DeporteCalendario::ALCANCE_TODOS;
        }

        $nombre = trim((string) ($datos['nombre_acb'] ?? $datos['nombre_cld'] ?? ''));
        $descripcion = $datos['descripcion_acb'] ?? $datos['descripcion_cld'] ?? null;
        $seccion = trim((string) ($datos['seccion_acb'] ?? $datos['seccion_cld'] ?? '')) ?: null;
        $conInscripcion = $tipo === DeporteCalendario::TIPO_TORNEO
            ? false
            : (bool) ($datos['con_inscripcion_acb'] ?? $datos['con_inscripcion_cld'] ?? false);

        $cabecera = [
            'tab_id'                => $tabId,
            'laa_id'                => $lapso?->id_laa,
            'nombre_acb'            => $nombre,
            'descripcion_acb'       => $descripcion,
            'tipo_acb'              => $tipo,
            'fecha_inicio_acb'      => $inicio->toDateString(),
            'fecha_fin_acb'         => $fin->toDateString(),
            'dias_semana_acb'       => $dias === [] ? null : implode(',', $dias),
            'seccion_acb'           => $seccion,
            'prg_id'                => $datos['prg_id'] ?? null,
            'con_inscripcion_acb'   => $conInscripcion,
            'publicar_homepage_acb' => (bool) ($datos['publicar_homepage_acb'] ?? false),
            'alcance_acb'           => $alcance,
            'sed_id'                => (int) $datos['sed_id'],
        ];

        $modelo = $actividad ? $actividad->replicate() : new DeporteCalendario();
        $modelo->fill($cabecera);
        $fechas = $modelo->fechas();

        if ($fechas === []) {
            throw ValidationException::withMessages(['dias' => 'Con los días elegidos no hay ninguna fecha entre el ' . $inicio->format('d/m/Y') . ' y el ' . $fin->format('d/m/Y') . '.']);
        }

        $existentes = $actividad
            ? DeporteHorario::query()->todasLasSedes()->with('detalleDeporte')->where('acb_id', $actividad->id_acb)->get()->keyBy('id_bab')
            : collect();

        $normalizados = static::validarBloques($bloques, $cabecera['sed_id'], $existentes, $fechas);
        $conservados = array_filter(array_column($normalizados, 'id'));

        foreach ($existentes as $id => $existente) {
            if (in_array((int) $id, $conservados, true) || $existente->estado_bab === DeporteHorario::ESTADO_CANCELADO) {
                continue;
            }

            if ($existente->inscripcionesVigentes()->exists() || $existente->sesiones()->exists() || $existente->torneos()->exists()) {
                throw ValidationException::withMessages(['bloques' => 'No puedes quitar el bloque de ' . ($existente->actividad?->nombre_acd ?? 'la disciplina') . ' (' . $existente->horas() . ') porque ya tiene inscritos o asistencia registrada.']);
            }
        }

        return DB::transaction(function () use ($actividad, $cabecera, $normalizados, $existentes, $conservados, $tipo, $inicio) {
            if ($actividad) {
                $actividad->update($cabecera);
            } else {
                $actividad = DeporteCalendario::create($cabecera + [
                    'mod_id'    => DeporteCalendario::moduloIdPorClave('deporte'),
                    'use_id'    => Auth::id(),
                    'status_id' => 1,
                ]);
            }

            foreach ($existentes as $id => $existente) {
                if (! in_array((int) $id, $conservados, true) && $existente->estado_bab !== DeporteHorario::ESTADO_CANCELADO) {
                    $existente->delete();
                }
            }

            foreach ($normalizados as $bloque) {
                $valoresBloque = [
                    'hora_inicio_bab'      => $bloque['hora_inicio'] . ':00',
                    'hora_fin_bab'         => $bloque['hora_fin'] . ':00',
                    'cupo_maximo_bab'      => $bloque['cupo'],
                    'dia_semana_bab'       => null,
                    'fecha_especifica_bab' => $tipo === DeporteCalendario::TIPO_ESPORADICA ? $inicio->toDateString() : null,
                ];

                $valoresDeporte = [
                    'acd_id' => $bloque['acd_id'],
                    'epd_id' => $bloque['epd_id'],
                ];

                if ($bloque['id']) {
                    $bloqueModelo = $existentes[$bloque['id']];
                    $bloqueModelo->update($valoresBloque);

                    BloqueActividadDeporte::withTrashed()->updateOrCreate(
                        ['bab_id' => $bloqueModelo->id_bab],
                        $valoresDeporte + ['status_id' => 1, 'deleted_at' => null]
                    );

                    continue;
                }

                $nuevoBloque = DeporteHorario::create($valoresBloque + [
                    'acb_id'     => $actividad->id_acb,
                    'use_id'     => Auth::id() ?? $actividad->use_id,
                    'estado_bab' => DeporteHorario::ESTADO_ACTIVO,
                    'status_id'  => 1,
                ]);

                BloqueActividadDeporte::create($valoresDeporte + [
                    'bab_id'    => $nuevoBloque->id_bab,
                    'status_id' => 1,
                ]);
            }

            return $actividad->fresh(['horarios.detalleDeporte']);
        });
    }

    public static function cancelar(DeporteCalendario $actividad, ?string $motivo = null): void
    {
        $motivo = mb_substr(trim((string) $motivo) ?: 'Cancelada por la coordinación de deportes.', 0, 255);

        DB::transaction(function () use ($actividad, $motivo) {
            $actividad->update(['status_id' => 2]);

            DeporteHorario::query()->todasLasSedes()
                ->where('acb_id', $actividad->id_acb)
                ->where('estado_bab', DeporteHorario::ESTADO_ACTIVO)
                ->get()
                ->each(fn (DeporteHorario $bloque) => $bloque->update([
                    'estado_bab'             => DeporteHorario::ESTADO_CANCELADO,
                    'motivo_cancelacion_bab' => $motivo,
                ]));
        });

        Bitacora::registrar(
            accion: 'cancelacion_actividad_deportiva',
            modulo: 'deporte',
            tablaAfectada: 'actividad_bienestar',
            registroId: $actividad->id_acb,
            datosModificados: ['status_id' => 2, 'motivo' => $motivo],
        );
    }

    public static function activar(DeporteCalendario $actividad): void
    {
        $bloques = DeporteHorario::query()->todasLasSedes()
            ->with(['espacio', 'detalleDeporte'])
            ->where('acb_id', $actividad->id_acb)
            ->where('estado_bab', DeporteHorario::ESTADO_CANCELADO)
            ->get();

        $fechas = $actividad->fechas();

        foreach ($bloques as $bloque) {
            $choque = DeporteHorario::buscarChoque(
                (int) $bloque->epd_id,
                $fechas,
                $bloque->hora_inicio_bab,
                $bloque->hora_fin_bab,
                $bloques->pluck('id_bab')->all()
            );

            if ($choque) {
                throw ValidationException::withMessages(['actividad' => 'No se puede reactivar. ' . DeporteHorario::mensajeChoque($choque, $bloque->espacio?->nombre_epd)]);
            }
        }

        DB::transaction(function () use ($actividad, $bloques) {
            $actividad->update(['status_id' => 1]);

            $bloques->each(fn (DeporteHorario $bloque) => $bloque->update([
                'estado_bab'             => DeporteHorario::ESTADO_ACTIVO,
                'motivo_cancelacion_bab' => null,
            ]));
        });
    }

    public static function bloquesDesdeFormulario($entrada): array
    {
        $bloques = [];

        foreach ((array) $entrada as $bloque) {
            if (! is_array($bloque)) {
                continue;
            }

            $vacio = empty($bloque['acd_id']) && empty($bloque['epd_id']) && empty($bloque['hora_inicio']) && empty($bloque['hora_fin']);

            if ($vacio && empty($bloque['id'])) {
                continue;
            }

            $bloques[] = [
                'id'          => isset($bloque['id']) && is_numeric($bloque['id']) ? (int) $bloque['id'] : null,
                'acd_id'      => isset($bloque['acd_id']) && is_numeric($bloque['acd_id']) ? (int) $bloque['acd_id'] : null,
                'epd_id'      => isset($bloque['epd_id']) && is_numeric($bloque['epd_id']) ? (int) $bloque['epd_id'] : null,
                'hora_inicio' => isset($bloque['hora_inicio']) ? substr(trim((string) $bloque['hora_inicio']), 0, 5) : '',
                'hora_fin'    => isset($bloque['hora_fin']) ? substr(trim((string) $bloque['hora_fin']), 0, 5) : '',
                'cupo'        => isset($bloque['cupo']) && $bloque['cupo'] !== '' && $bloque['cupo'] !== null ? $bloque['cupo'] : null,
            ];
        }

        return $bloques;
    }

    private static function validarFechasEnLapso(Lapso $lapso, Carbon $inicio, Carbon $fin, string $tipo): void
    {
        $inicioLapso = $lapso->fecha_inicio_laa->copy()->startOfDay();
        $finLapso = $lapso->fecha_fin_laa?->copy()->startOfDay();

        $fueraInicio = $inicio->lt($inicioLapso);
        $fueraFin = $finLapso !== null && $fin->gt($finLapso);

        if ($fueraInicio || $fueraFin) {
            $rango = $inicioLapso->format('d/m/Y') . ($finLapso ? ' al ' . $finLapso->format('d/m/Y') : ' en adelante');
            $campo = $tipo === DeporteCalendario::TIPO_ESPORADICA ? 'fecha' : 'fecha_inicio_cld';

            throw ValidationException::withMessages([
                $campo => "Las fechas deben estar dentro del lapso académico {$lapso->codigo_laa} ({$rango}).",
            ]);
        }
    }

    private static function resolverTipoActividad(mixed $tabId, string $tipo): ?int
    {
        $modId = DeporteCalendario::moduloIdPorClave('deporte');

        if ($modId === null) {
            return null;
        }

        TipoActividadBienestar::asegurarPorModulo($modId, 'deporte');

        if ($tabId !== null && $tabId !== '' && is_numeric($tabId)) {
            $encontrado = TipoActividadBienestar::query()
                ->where('mod_id', $modId)
                ->where('id_tab', (int) $tabId)
                ->where('status_id', 1)
                ->value('id_tab');

            if ($encontrado) {
                return (int) $encontrado;
            }
        }

        $codigo = match ($tipo) {
            DeporteCalendario::TIPO_TORNEO     => 'torneo',
            DeporteCalendario::TIPO_RECURRENTE => 'entrenamiento',
            default                            => 'evento_deportivo',
        };

        return TipoActividadBienestar::idPorModuloYCodigo('deporte', $codigo);
    }

    private static function fechasDeCabecera(string $tipo, array $datos): array
    {
        try {
            if ($tipo === DeporteCalendario::TIPO_ESPORADICA) {
                if (empty($datos['fecha'])) {
                    throw ValidationException::withMessages(['fecha' => 'Indica la fecha del evento.']);
                }

                $fecha = Carbon::parse($datos['fecha'])->startOfDay();

                return [$fecha, $fecha->copy(), []];
            }

            $rawInicio = $datos['fecha_inicio_acb'] ?? $datos['fecha_inicio_cld'] ?? null;
            $rawFin = $datos['fecha_fin_acb'] ?? $datos['fecha_fin_cld'] ?? null;

            if (empty($rawInicio) || empty($rawFin)) {
                throw ValidationException::withMessages(['fecha_inicio_cld' => 'Indica desde qué fecha y hasta qué fecha se realiza.']);
            }

            $inicio = Carbon::parse($rawInicio)->startOfDay();
            $fin = Carbon::parse($rawFin)->startOfDay();
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['fecha' => 'Alguna de las fechas no es válida.']);
        }

        if ($fin->lt($inicio)) {
            throw ValidationException::withMessages(['fecha_fin_cld' => 'La fecha final debe ser igual o posterior a la fecha de inicio.']);
        }

        if ($inicio->diffInDays($fin) > DeporteCalendario::MAX_DIAS_RANGO) {
            throw ValidationException::withMessages(['fecha_fin_cld' => 'El rango de fechas no puede pasar de un año.']);
        }

        $dias = DeporteCalendario::normalizarDias($datos['dias'] ?? []);

        if ($tipo === DeporteCalendario::TIPO_RECURRENTE && $dias === []) {
            throw ValidationException::withMessages(['dias' => 'Marca al menos un día de la semana en que se repite la actividad.']);
        }

        return [$inicio, $fin, $dias];
    }

    private static function validarBloques(array $bloques, int $sedeId, $existentes, array $fechas): array
    {
        if ($bloques === []) {
            throw ValidationException::withMessages(['bloques' => 'Agrega al menos un bloque: disciplina, espacio y hora.']);
        }

        if (count($bloques) > self::MAX_BLOQUES) {
            throw ValidationException::withMessages(['bloques' => 'Una actividad puede tener como máximo ' . self::MAX_BLOQUES . ' bloques.']);
        }

        $disciplinas = DeporteActividad::query()->whereIn('id_acd', array_filter(array_column($bloques, 'acd_id')) ?: [0])->get()->keyBy('id_acd');
        $espacios = DeporteEspacio::query()->todasLasSedes()->whereIn('id_epd', array_filter(array_column($bloques, 'epd_id')) ?: [0])->get()->keyBy('id_epd');
        $normalizados = [];

        foreach ($bloques as $indice => $bloque) {
            $n = $indice + 1;
            $previo = $bloque['id'] ? ($existentes[$bloque['id']] ?? null) : null;

            if ($bloque['id'] && ! $previo) {
                throw ValidationException::withMessages(['bloques' => "Bloque {$n}: no pertenece a esta actividad."]);
            }

            $disciplina = $disciplinas[$bloque['acd_id']] ?? null;

            if (! $disciplina || ((int) $disciplina->status_id !== 1 && (int) $previo?->acd_id !== (int) $disciplina->id_acd)) {
                throw ValidationException::withMessages(['bloques' => "Bloque {$n}: elige una disciplina activa."]);
            }

            $espacio = $espacios[$bloque['epd_id']] ?? null;

            if (! $espacio || ((int) $espacio->status_id !== 1 && (int) $previo?->epd_id !== (int) $espacio->id_epd)) {
                throw ValidationException::withMessages(['bloques' => "Bloque {$n}: elige un espacio activo."]);
            }

            if ((int) $espacio->sed_id !== $sedeId) {
                throw ValidationException::withMessages(['bloques' => "Bloque {$n}: el espacio {$espacio->nombre_epd} es de otra sede."]);
            }

            if (! preg_match('/^\d{2}:\d{2}$/', $bloque['hora_inicio']) || ! preg_match('/^\d{2}:\d{2}$/', $bloque['hora_fin'])) {
                throw ValidationException::withMessages(['bloques' => "Bloque {$n}: indica la hora de inicio y la hora de fin."]);
            }

            if ($bloque['hora_inicio'] >= $bloque['hora_fin']) {
                throw ValidationException::withMessages(['bloques' => "Bloque {$n}: la hora de fin debe ser después de la hora de inicio."]);
            }

            $cupo = $bloque['cupo'];

            if ($cupo !== null && (! is_numeric($cupo) || (int) $cupo < 1 || (int) $cupo != $cupo)) {
                throw ValidationException::withMessages(['bloques' => "Bloque {$n}: el cupo debe ser un número entero mayor que cero, o dejarse vacío si no hay límite."]);
            }

            $cupo = $cupo === null ? null : (int) $cupo;

            if ($previo && $cupo !== null && ($inscritos = $previo->cuposOcupados()) > $cupo) {
                throw ValidationException::withMessages(['bloques' => "Bloque {$n}: el cupo no puede ser menor que los {$inscritos} inscritos actuales."]);
            }

            $normalizados[] = $bloque + ['nombre_espacio' => $espacio->nombre_epd, 'nombre_disciplina' => $disciplina->nombre_acd, 'cupo_normalizado' => $cupo];
        }

        foreach ($normalizados as $i => $a) {
            foreach ($normalizados as $j => $b) {
                if ($j <= $i || $a['epd_id'] !== $b['epd_id']) {
                    continue;
                }

                if (DeporteHorario::seSolapan($a['hora_inicio'], $a['hora_fin'], $b['hora_inicio'], $b['hora_fin'])) {
                    throw ValidationException::withMessages(['bloques' => 'Los bloques ' . ($i + 1) . ' y ' . ($j + 1) . ' usan ' . $a['nombre_espacio'] . ' a la misma hora. Cada bloque simultáneo necesita un espacio distinto.']);
                }
            }
        }

        $excluir = $existentes->keys()->map(fn ($id) => (int) $id)->all();

        foreach ($normalizados as $i => $bloque) {
            $choque = DeporteHorario::buscarChoque($bloque['epd_id'], $fechas, $bloque['hora_inicio'], $bloque['hora_fin'], $excluir);

            if ($choque) {
                throw ValidationException::withMessages(['bloques' => 'Bloque ' . ($i + 1) . ': ' . DeporteHorario::mensajeChoque($choque, $bloque['nombre_espacio'])]);
            }
        }

        return array_map(fn ($bloque) => [
            'id'          => $bloque['id'],
            'acd_id'      => $bloque['acd_id'],
            'epd_id'      => $bloque['epd_id'],
            'hora_inicio' => $bloque['hora_inicio'],
            'hora_fin'    => $bloque['hora_fin'],
            'cupo'        => $bloque['cupo_normalizado'],
        ], $normalizados);
    }
}
