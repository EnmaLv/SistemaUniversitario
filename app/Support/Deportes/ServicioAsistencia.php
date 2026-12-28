<?php

namespace App\Support\Deportes;

use App\Models\Deporte\AsistenciaDeportiva;
use App\Models\Deporte\DeporteCalendario;
use App\Models\Deporte\DeporteHorario;
use App\Models\Deporte\InscripcionDeportiva;
use App\Models\Deporte\IntegranteEquipo;
use App\Models\Deporte\SesionAsistencia;
use App\Models\Persona;
use App\Support\Auditoria\Bitacora;
use App\Support\Cuentas\Cedula;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServicioAsistencia
{
    public const RESULTADO_MARCADA = 'marcada';

    public const RESULTADO_NO_INSCRITA = 'no_inscrita';

    public const RESULTADO_YA_MARCADA = 'ya_marcada';

    public const RESULTADO_NO_ENCONTRADA = 'no_encontrada';

    public const RESULTADO_INVALIDA = 'invalida';

    public const MAX_CEDULAS = 300;

    public static function bloque(SesionAsistencia $sesion): DeporteHorario
    {
        return DeporteHorario::query()->todasLasSedes()
            ->with([
                'calendario' => fn ($q) => $q->todasLasSedes()->with('programa'),
                'actividad',
                'espacio' => fn ($q) => $q->todasLasSedes(),
                'torneos',
                'detalleDeporte',
            ])
            ->findOrFail($sesion->bab_id);
    }

    public static function sesionDe(DeporteHorario $bloque, $fecha): ?SesionAsistencia
    {
        return SesionAsistencia::query()->todasLasSedes()
            ->where('bab_id', $bloque->id_bab)
            ->where('fecha_sab', Carbon::parse($fecha)->toDateString())
            ->first();
    }

    public static function abrir(DeporteHorario $bloque, $fecha): SesionAsistencia
    {
        try {
            $fecha = Carbon::parse($fecha)->startOfDay();
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['fecha' => 'La fecha indicada no es válida.']);
        }

        if ($fecha->gt(Carbon::today())) {
            throw ValidationException::withMessages(['fecha' => 'Todavía no se puede tomar asistencia: el evento es el ' . $fecha->format('d/m/Y') . '.']);
        }

        $calendario = $bloque->calendario;

        if (! $calendario || ! $calendario->estaActiva() || ! in_array($bloque->estado_bab, DeporteHorario::ESTADOS_CON_EVENTOS, true)) {
            throw ValidationException::withMessages(['hde_id' => 'La actividad está cancelada; no se puede tomar asistencia.']);
        }

        if (! $calendario->aplicaEnFecha($fecha)) {
            throw ValidationException::withMessages(['fecha' => '"' . $calendario->nombre_acb . '" no tiene evento el ' . $fecha->format('d/m/Y') . '. Se realiza: ' . mb_strtolower($calendario->descripcionCuando()) . '.']);
        }

        if ($existente = static::sesionDe($bloque, $fecha)) {
            return $existente;
        }

        try {
            $sesion = DB::transaction(fn () => SesionAsistencia::create([
                'bab_id'      => $bloque->id_bab,
                'fecha_sab'   => $fecha->toDateString(),
                'cerrada_sab' => false,
                'status_id'   => 1,
            ]));
        } catch (QueryException $e) {
            if ($existente = static::sesionDe($bloque, $fecha)) {
                return $existente;
            }

            throw $e;
        }

        return $sesion->fresh();
    }

    public static function esperados(SesionAsistencia $sesion, ?DeporteHorario $bloque = null): Collection
    {
        $bloque ??= static::bloque($sesion);
        $calendario = $bloque->calendario;

        if ($calendario?->esTorneo()) {
            $torneos = $bloque->torneos->pluck('id_tde')->all();

            return IntegranteEquipo::query()->todasLasSedes()
                ->with(['persona', 'equipo' => fn ($q) => $q->todasLasSedes()])
                ->whereHas('equipo', fn ($q) => $q->todasLasSedes()->whereIn('tde_id', $torneos ?: [0]))
                ->get()
                ->filter(fn ($integrante) => $integrante->persona !== null)
                ->unique('per_id')
                ->mapWithKeys(fn ($integrante) => [(int) $integrante->per_id => (object) [
                    'per_id'  => (int) $integrante->per_id,
                    'iab_id'  => null,
                    'ied_id'  => (int) $integrante->id_ied,
                    'persona' => $integrante->persona,
                    'grupo'   => $integrante->equipo?->nombre_equipo_etd,
                ]]);
        }

        if (! $calendario?->con_inscripcion_acb) {
            return collect();
        }

        return InscripcionDeportiva::query()->todasLasSedes()
            ->with('persona')
            ->where('bab_id', $bloque->id_bab)
            ->where('estado_iab', '!=', InscripcionDeportiva::ESTADO_RETIRADO)
            ->get()
            ->filter(fn ($inscripcion) => $inscripcion->persona !== null)
            ->mapWithKeys(fn ($inscripcion) => [(int) $inscripcion->per_id => (object) [
                'per_id'  => (int) $inscripcion->per_id,
                'iab_id'  => (int) $inscripcion->id_iab,
                'ied_id'  => null,
                'persona' => $inscripcion->persona,
                'grupo'   => null,
            ]]);
    }

    public static function marcarCedulas(SesionAsistencia $sesion, ?string $texto): array
    {
        $cedulas = ServicioInscripcion::separarCedulas($texto);

        if ($cedulas === []) {
            throw ValidationException::withMessages(['cedulas' => 'Escribe al menos una cédula.']);
        }

        if (count($cedulas) > self::MAX_CEDULAS) {
            throw ValidationException::withMessages(['cedulas' => 'Puedes pegar como máximo ' . self::MAX_CEDULAS . ' cédulas a la vez.']);
        }

        return DB::transaction(function () use ($sesion, $cedulas) {
            $sesion = static::bloquearAbierta($sesion);
            $bloque = static::bloque($sesion);
            $usaInscritos = (bool) $bloque->calendario?->usaInscritos();
            $esperados = static::esperados($sesion, $bloque);
            $marcas = AsistenciaDeportiva::query()->todasLasSedes()->where('sab_id', $sesion->id_sab)->get()->keyBy('per_id');
            $resultados = [];
            $procesadas = [];
            $cedulasValidas = [];

            foreach ($cedulas as $cedula) {
                $normalizada = Cedula::normalizar($cedula);
                if ($normalizada !== null && ! isset($cedulasValidas[$normalizada])) {
                    $cedulasValidas[$normalizada] = true;
                }
            }

            $variantesBusqueda = [];
            foreach (array_keys($cedulasValidas) as $norm) {
                $variantesBusqueda[] = $norm;
                foreach (['V', 'E'] as $prefijo) {
                    $variantesBusqueda[] = $prefijo . $norm;
                    $variantesBusqueda[] = $prefijo . '-' . $norm;
                }
            }

            $personasPorCedula = [];
            if ($variantesBusqueda !== []) {
                $personas = Persona::query()
                    ->whereIn('cedula_per', $variantesBusqueda)
                    ->orderBy('id_per')
                    ->get();

                foreach ($personas as $p) {
                    $norm = Cedula::normalizar($p->cedula_per);
                    if ($norm !== null && ! isset($personasPorCedula[$norm])) {
                        $personasPorCedula[$norm] = $p;
                    }
                }
            }

            $personaIds = collect($personasPorCedula)->pluck('id_per')->unique()->values()->all();
            $prgPorPersona = $personaIds !== []
                ? DB::table('persona_programa')
                    ->whereIn('per_id', $personaIds)
                    ->whereNull('deleted_at')
                    ->orderByDesc('id_pep')
                    ->get(['per_id', 'prg_id'])
                    ->unique('per_id')
                    ->pluck('prg_id', 'per_id')
                : collect();

            foreach ($cedulas as $cedula) {
                $normalizada = Cedula::normalizar($cedula);

                if ($normalizada === null) {
                    $resultados[] = ['cedula' => $cedula, 'resultado' => self::RESULTADO_INVALIDA, 'nombre' => null, 'mensaje' => 'No es una cédula válida.'];

                    continue;
                }

                if (isset($procesadas[$normalizada])) {
                    continue;
                }

                $procesadas[$normalizada] = true;
                $persona = $personasPorCedula[$normalizada] ?? null;

                if (! $persona) {
                    $resultados[] = ['cedula' => $normalizada, 'resultado' => self::RESULTADO_NO_ENCONTRADA, 'nombre' => null, 'mensaje' => 'No hay ninguna persona registrada con esta cédula.'];

                    continue;
                }

                $nombre = ServicioInscripcion::nombre($persona);
                $marca = $marcas[$persona->id_per] ?? null;

                if ($marca && $marca->estado_aab === AsistenciaDeportiva::ESTADO_PRESENTE) {
                    $resultados[] = ['cedula' => $normalizada, 'resultado' => self::RESULTADO_YA_MARCADA, 'nombre' => $nombre, 'mensaje' => 'Ya estaba marcada como presente.'];

                    continue;
                }

                $esperado = $esperados[(int) $persona->id_per] ?? null;
                $prgRaw = $prgPorPersona[$persona->id_per] ?? null;
                $prgId = $prgRaw === null ? null : (int) $prgRaw;
                $semestre = trim((string) ($persona->semestre_per ?? '')) ?: null;

                if ($marca) {
                    $marca->update([
                        'estado_aab'   => AsistenciaDeportiva::ESTADO_PRESENTE,
                        'prg_id'       => $marca->prg_id ?? $prgId,
                        'semestre_aab' => $marca->semestre_aab ?? $semestre,
                    ]);
                } else {
                    $marcas[$persona->id_per] = AsistenciaDeportiva::create([
                        'sab_id'       => $sesion->id_sab,
                        'per_id'       => $persona->id_per,
                        'iab_id'       => $esperado?->iab_id,
                        'ied_id'       => $esperado?->ied_id,
                        'prg_id'       => $prgId,
                        'semestre_aab' => $semestre,
                        'estado_aab'   => AsistenciaDeportiva::ESTADO_PRESENTE,
                        'status_id'    => 1,
                    ]);
                }

                if ($usaInscritos && ! $esperado) {
                    $resultados[] = ['cedula' => $normalizada, 'resultado' => self::RESULTADO_NO_INSCRITA, 'nombre' => $nombre, 'mensaje' => $bloque->esDeTorneo() ? 'Registrado como público (no pertenece a ningún equipo del torneo).' : 'Presente, pero no estaba inscrita.'];

                    continue;
                }

                $resultados[] = ['cedula' => $normalizada, 'resultado' => self::RESULTADO_MARCADA, 'nombre' => $nombre, 'mensaje' => 'Marcada como presente.'];
            }

            return $resultados;
        });
    }

    public static function quitar(SesionAsistencia $sesion, int $asistenciaId): void
    {
        DB::transaction(function () use ($sesion, $asistenciaId) {
            $sesion = static::bloquearAbierta($sesion);

            $marca = AsistenciaDeportiva::query()->todasLasSedes()
                ->where('sab_id', $sesion->id_sab)
                ->whereKey($asistenciaId)
                ->first();

            if (! $marca) {
                throw ValidationException::withMessages(['asistencia' => 'Esa persona no está en la lista de presentes.']);
            }

            $marca->forceDelete();
        });
    }

    public static function cerrar(SesionAsistencia $sesion): SesionAsistencia
    {
        return DB::transaction(function () use ($sesion) {
            $sesion = static::bloquearAbierta($sesion);
            $bloque = static::bloque($sesion);
            $esperados = static::esperados($sesion, $bloque);
            $marcados = AsistenciaDeportiva::query()->todasLasSedes()->where('sab_id', $sesion->id_sab)->pluck('per_id')->map(fn ($id) => (int) $id)->all();
            $marcadosSet = array_flip($marcados);
            $faltantesIds = [];
            foreach ($esperados as $personaId => $esperado) {
                if (! isset($marcadosSet[(int) $personaId])) {
                    $faltantesIds[] = (int) $personaId;
                }
            }

            $prgPorPersona = $faltantesIds !== []
                ? DB::table('persona_programa')
                    ->whereIn('per_id', $faltantesIds)
                    ->whereNull('deleted_at')
                    ->orderByDesc('id_pep')
                    ->get(['per_id', 'prg_id'])
                    ->unique('per_id')
                    ->pluck('prg_id', 'per_id')
                : collect();

            $faltantes = 0;

            foreach ($faltantesIds as $personaId) {
                $esperado = $esperados[$personaId];
                $prgRaw = $prgPorPersona[$personaId] ?? null;
                $prgId = $prgRaw === null ? null : (int) $prgRaw;
                $semestre = trim((string) ($esperado->persona?->semestre_per ?? '')) ?: null;

                AsistenciaDeportiva::create([
                    'sab_id'       => $sesion->id_sab,
                    'per_id'       => $esperado->per_id,
                    'iab_id'       => $esperado->iab_id,
                    'ied_id'       => $esperado->ied_id,
                    'prg_id'       => $prgId,
                    'semestre_aab' => $semestre,
                    'estado_aab'   => AsistenciaDeportiva::ESTADO_INASISTENTE,
                    'status_id'    => 1,
                ]);
                $faltantes++;
            }

            $sesion->forceFill([
                'cerrada_sab'        => true,
                'cerrada_en_sab'     => now(),
                'cerrada_por_use_id' => Auth::id(),
            ])->save();

            if ($bloque->calendario?->esEsporadica() && $bloque->calendario->con_inscripcion_acb) {
                $iabAsistio = [];
                $iabNoAsistio = [];

                foreach ($esperados as $personaId => $esperado) {
                    if (! $esperado->iab_id) {
                        continue;
                    }
                    if (isset($marcadosSet[(int) $personaId])) {
                        $iabAsistio[] = $esperado->iab_id;
                    } else {
                        $iabNoAsistio[] = $esperado->iab_id;
                    }
                }

                if ($iabAsistio !== []) {
                    InscripcionDeportiva::query()->todasLasSedes()->whereIn('id_iab', $iabAsistio)->update([
                        'estado_iab' => InscripcionDeportiva::ESTADO_ASISTIO,
                    ]);
                }

                if ($iabNoAsistio !== []) {
                    InscripcionDeportiva::query()->todasLasSedes()->whereIn('id_iab', $iabNoAsistio)->update([
                        'estado_iab' => InscripcionDeportiva::ESTADO_NO_ASISTIO,
                    ]);
                }
            }

            Bitacora::registrar(
                accion: 'cierre_asistencia_deportiva',
                modulo: 'deporte',
                tablaAfectada: 'sesion_actividad_bienestar',
                registroId: $sesion->id_sab,
                datosModificados: [
                    'bab_id'       => $sesion->bab_id,
                    'fecha_sab'    => $sesion->fecha_sab->toDateString(),
                    'presentes'    => count($marcados),
                    'inasistentes' => $faltantes,
                ],
            );

            return $sesion->fresh();
        });
    }

    public static function reabrir(SesionAsistencia $sesion, ?string $motivo = null): SesionAsistencia
    {
        return DB::transaction(function () use ($sesion, $motivo) {
            $bloqueada = SesionAsistencia::query()->todasLasSedes()->whereKey($sesion->getKey())->lockForUpdate()->first();

            if (! $bloqueada) {
                throw ValidationException::withMessages(['sesion' => 'La asistencia indicada no existe.']);
            }

            if (! $bloqueada->cerrada_sab) {
                throw ValidationException::withMessages(['sesion' => 'Esta asistencia ya está abierta.']);
            }

            $bloque = static::bloque($bloqueada);
            $conteos = AsistenciaDeportiva::query()
                ->todasLasSedes()
                ->where('sab_id', $bloqueada->id_sab)
                ->selectRaw("COUNT(*) FILTER (WHERE estado_aab = ?) AS presentes, COUNT(*) FILTER (WHERE estado_aab = ?) AS inasistentes", [
                    AsistenciaDeportiva::ESTADO_PRESENTE,
                    AsistenciaDeportiva::ESTADO_INASISTENTE,
                ])
                ->first();

            $anteriores = [
                'cerrada_en_sab'     => $bloqueada->cerrada_en_sab?->format('Y-m-d H:i:s'),
                'cerrada_por_use_id' => $bloqueada->cerrada_por_use_id,
                'presentes'          => (int) ($conteos->presentes ?? 0),
                'inasistentes'       => (int) ($conteos->inasistentes ?? 0),
            ];

            AsistenciaDeportiva::query()->todasLasSedes()
                ->where('sab_id', $bloqueada->id_sab)
                ->where('estado_aab', AsistenciaDeportiva::ESTADO_INASISTENTE)
                ->forceDelete();

            $bloqueada->forceFill([
                'cerrada_sab'        => false,
                'cerrada_en_sab'     => null,
                'cerrada_por_use_id' => null,
            ])->save();

            if ($bloque->calendario?->esEsporadica()) {
                InscripcionDeportiva::query()->todasLasSedes()
                    ->where('bab_id', $bloque->id_bab)
                    ->whereIn('estado_iab', [InscripcionDeportiva::ESTADO_ASISTIO, InscripcionDeportiva::ESTADO_NO_ASISTIO])
                    ->update(['estado_iab' => InscripcionDeportiva::ESTADO_INSCRITO]);
            }

            Bitacora::registrar(
                accion: 'reapertura_asistencia_deportiva',
                modulo: 'deporte',
                tablaAfectada: 'sesion_actividad_bienestar',
                registroId: $bloqueada->id_sab,
                datosAnteriores: $anteriores + ['cerrada_sab' => true],
                datosModificados: ['cerrada_sab' => false, 'bab_id' => $bloqueada->bab_id, 'fecha_sab' => $bloqueada->fecha_sab->toDateString()],
                observacion: trim((string) $motivo) !== '' ? 'Motivo: ' . trim((string) $motivo) : 'Asistencia reabierta para corregirla.',
            );

            return $bloqueada->fresh();
        });
    }

    public static function estado(SesionAsistencia $sesion, ?DeporteHorario $bloque = null): array
    {
        $bloque ??= static::bloque($sesion);
        $esperados = static::esperados($sesion, $bloque);

        $marcas = AsistenciaDeportiva::query()->todasLasSedes()
            ->with('persona')
            ->where('sab_id', $sesion->id_sab)
            ->orderByDesc('updated_at')
            ->orderByDesc('id_aab')
            ->get();

        $presentes = $marcas->where('estado_aab', AsistenciaDeportiva::ESTADO_PRESENTE)->values();
        $presentesIds = $presentes->pluck('per_id')->map(fn ($id) => (int) $id)->flip();
        $usaInscritos = (bool) $bloque->calendario?->usaInscritos();

        $pendientes = $esperados
            ->reject(fn ($esperado) => $presentesIds->has((int) $esperado->per_id))
            ->sortBy(fn ($esperado) => mb_strtolower(($esperado->persona?->apellidos_per ?? '') . ' ' . ($esperado->persona?->nombres_per ?? '')))
            ->map(fn ($esperado) => [
                'per_id' => $esperado->per_id,
                'cedula' => $esperado->persona?->cedula_per,
                'nombre' => ServicioInscripcion::nombre($esperado->persona),
                'grupo'  => $esperado->grupo,
            ])
            ->values()
            ->all();

        return [
            'usa_inscritos'       => $usaInscritos,
            'cerrada'             => (bool) $sesion->cerrada_sab,
            'total_presentes'     => $presentes->count(),
            'presentes_inscritos' => $presentes->filter(fn ($marca) => isset($esperados[(int) $marca->per_id]))->count(),
            'total_inscritos'     => $esperados->count(),
            'pendientes'          => $pendientes,
            'presentes'           => $presentes->map(fn ($marca) => [
                'id'       => $marca->id_aab,
                'cedula'   => $marca->persona?->cedula_per,
                'nombre'   => $marca->persona ? ServicioInscripcion::nombre($marca->persona) : 'Persona eliminada',
                'inscrito' => isset($esperados[(int) $marca->per_id]),
                'grupo'    => $esperados[(int) $marca->per_id]->grupo ?? null,
            ])->values()->all(),
        ];
    }

    public static function reporteEvento(SesionAsistencia $sesion, ?DeporteHorario $bloque = null): array
    {
        $bloque ??= static::bloque($sesion);
        $esperados = static::esperados($sesion, $bloque);

        $marcas = AsistenciaDeportiva::query()->todasLasSedes()
            ->with('persona')
            ->where('sab_id', $sesion->id_sab)
            ->get();

        $ordenar = fn (Collection $lista) => $lista->sortBy(fn ($fila) => mb_strtolower(($fila->persona?->apellidos_per ?? '') . ' ' . ($fila->persona?->nombres_per ?? '')))->values();

        $presentes = $marcas->where('estado_aab', AsistenciaDeportiva::ESTADO_PRESENTE);
        $marcados = $presentes->pluck('per_id')->map(fn ($id) => (int) $id)->all();
        $usaInscritos = (bool) $bloque->calendario?->usaInscritos();

        $inscritosPresentes = $usaInscritos ? $presentes->filter(fn ($marca) => isset($esperados[(int) $marca->per_id])) : $presentes;
        $noInscritos = $usaInscritos ? $presentes->reject(fn ($marca) => isset($esperados[(int) $marca->per_id])) : collect();
        $inasistentes = $sesion->cerrada_sab
            ? $marcas->where('estado_aab', AsistenciaDeportiva::ESTADO_INASISTENTE)
            : $esperados->reject(fn ($esperado, $personaId) => in_array((int) $personaId, $marcados, true));

        return [
            'usa_inscritos'   => $usaInscritos,
            'cerrada'         => (bool) $sesion->cerrada_sab,
            'total_inscritos' => $esperados->count(),
            'presentes'       => $ordenar($inscritosPresentes),
            'no_inscritos'    => $ordenar($noInscritos),
            'inasistentes'    => $ordenar($inasistentes->values()),
        ];
    }

    public static function historial(DeporteCalendario $actividad): array
    {
        $bloques = DeporteHorario::query()->todasLasSedes()->withTrashed()->where('acb_id', $actividad->id_acb)->pluck('id_bab')->all();

        $sesiones = SesionAsistencia::query()->todasLasSedes()
            ->whereIn('bab_id', $bloques ?: [0])
            ->where('cerrada_sab', true)
            ->orderBy('fecha_sab')
            ->get();

        $filas = DB::table('asistencia_actividad_bienestar as a')
            ->join('sesion_actividad_bienestar as s', 's.id_sab', '=', 'a.sab_id')
            ->join('persona as p', 'p.id_per', '=', 'a.per_id')
            ->whereIn('s.bab_id', $bloques ?: [0])
            ->where('s.cerrada_sab', true)
            ->whereNull('a.deleted_at')
            ->whereNull('s.deleted_at')
            ->groupBy('p.id_per', 'p.cedula_per', 'p.nombres_per', 'p.apellidos_per')
            ->orderBy('p.apellidos_per')
            ->orderBy('p.nombres_per')
            ->select('p.id_per', 'p.cedula_per', 'p.nombres_per', 'p.apellidos_per')
            ->selectRaw("SUM(CASE WHEN a.estado_aab = 'presente' THEN 1 ELSE 0 END) AS presentes")
            ->selectRaw("SUM(CASE WHEN a.estado_aab = 'inasistente' THEN 1 ELSE 0 END) AS inasistentes")
            ->get()
            ->map(function ($fila) {
                $fila->presentes = (int) $fila->presentes;
                $fila->inasistentes = (int) $fila->inasistentes;
                $fila->sesiones = $fila->presentes + $fila->inasistentes;
                $fila->porcentaje = $fila->sesiones > 0 ? round($fila->presentes * 100 / $fila->sesiones, 1) : 0;

                return $fila;
            });

        return [
            'sesiones'      => $sesiones,
            'totalSesiones' => $sesiones->count(),
            'filas'         => $filas,
        ];
    }

    private static function snapshotAcademico(?Persona $persona): array
    {
        if (! $persona) {
            return [null, null];
        }

        $prgId = DB::table('persona_programa')
            ->where('per_id', $persona->id_per)
            ->whereNull('deleted_at')
            ->orderByDesc('id_pep')
            ->value('prg_id');

        $semestre = trim((string) ($persona->semestre_per ?? '')) ?: null;

        return [$prgId === null ? null : (int) $prgId, $semestre];
    }

    private static function bloquearAbierta(SesionAsistencia $sesion): SesionAsistencia
    {
        $bloqueada = SesionAsistencia::query()->todasLasSedes()->whereKey($sesion->getKey())->lockForUpdate()->first();

        if (! $bloqueada) {
            throw ValidationException::withMessages(['sesion' => 'La asistencia indicada no existe.']);
        }

        if ($bloqueada->cerrada_sab) {
            throw ValidationException::withMessages(['sesion' => 'Esta asistencia ya está cerrada. Para corregirla, primero hay que reabrirla.']);
        }

        return $bloqueada;
    }
}
