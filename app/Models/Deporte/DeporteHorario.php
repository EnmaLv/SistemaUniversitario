<?php

namespace App\Models\Deporte;

use App\Models\Bienestar\ActividadBienestar;
use App\Models\Bienestar\BloqueActividadBienestar;
use App\Models\Bienestar\BloqueActividadDeporte;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class DeporteHorario extends BloqueActividadBienestar
{
    protected $relacionSede = 'calendario';

    protected static function booted(): void
    {
        static::addGlobalScope('modulo_deporte', function (Builder $consulta) {
            $modId = ActividadBienestar::moduloIdPorClave('deporte');

            $consulta->whereHas('actividadBienestar', function (Builder $q) use ($modId) {
                $q->withoutGlobalScope('sede');

                if ($modId !== null) {
                    $q->where('mod_id', $modId);
                } else {
                    $q->whereRaw('1 = 0');
                }
            });
        });

        static::deleting(function (self $bloque) {
            if ($bloque->isForceDeleting()) {
                $bloque->detalleDeporte()->withTrashed()->forceDelete();
            } else {
                $bloque->detalleDeporte()->delete();
            }
        });
    }

    public function calendario()
    {
        return $this->belongsTo(DeporteCalendario::class, 'acb_id', 'id_acb');
    }

    public function actividad()
    {
        return $this->hasOneThrough(
            DeporteActividad::class,
            BloqueActividadDeporte::class,
            'bab_id',
            'id_acd',
            'id_bab',
            'acd_id'
        );
    }

    public function espacio()
    {
        return $this->hasOneThrough(
            DeporteEspacio::class,
            BloqueActividadDeporte::class,
            'bab_id',
            'id_epd',
            'id_bab',
            'epd_id'
        );
    }

    public function inscripciones()
    {
        return $this->hasMany(InscripcionDeportiva::class, 'bab_id', 'id_bab');
    }

    public function inscripcionesVigentes()
    {
        return $this->inscripciones()->where('estado_iab', '!=', InscripcionDeportiva::ESTADO_RETIRADO);
    }

    public function torneos()
    {
        return $this->hasMany(TorneoDeportivo::class, 'bab_id', 'id_bab');
    }

    public function sesiones()
    {
        return $this->hasMany(SesionAsistencia::class, 'bab_id', 'id_bab');
    }

    public function esDeTorneo(): bool
    {
        return (bool) $this->calendario?->esTorneo();
    }

    public function fechasEntre($desde, $hasta): array
    {
        return $this->calendario ? $this->calendario->fechasEntre($desde, $hasta) : [];
    }

    public function aplicaEnFecha($fecha): bool
    {
        return (bool) $this->calendario?->aplicaEnFecha($fecha);
    }

    public function descripcionCuando(): string
    {
        return trim(($this->calendario?->descripcionCuando() ?? '') . ', ' . $this->horas(), ', ');
    }

    public function etiqueta(): string
    {
        return implode(' · ', array_filter([
            $this->calendario?->nombre_acb,
            $this->actividad?->nombre_acd,
            $this->espacio?->nombre_epd,
            $this->horas(),
        ]));
    }

    public static function buscarChoque(int $espacioId, array $fechas, string $horaInicio, string $horaFin, array $excluir = []): ?array
    {
        $fechas = array_values(array_unique($fechas));

        if ($fechas === []) {
            return null;
        }

        sort($fechas);

        $inicio = Carbon::parse($horaInicio)->format('H:i:s');
        $fin = Carbon::parse($horaFin)->format('H:i:s');
        $primera = $fechas[0];
        $ultima = $fechas[count($fechas) - 1];

        $candidatos = static::query()
            ->todasLasSedes()
            ->with(['calendario' => fn ($q) => $q->todasLasSedes(), 'actividad', 'detalleDeporte'])
            ->whereHas('detalleDeporte', fn ($q) => $q->where('epd_id', $espacioId))
            ->where('estado_bab', self::ESTADO_ACTIVO)
            ->when($excluir !== [], fn ($q) => $q->whereNotIn('id_bab', $excluir))
            ->where('hora_inicio_bab', '<', $fin)
            ->where('hora_fin_bab', '>', $inicio)
            ->whereHas('calendario', fn ($q) => $q->todasLasSedes()
                ->where('status_id', 1)
                ->where('fecha_inicio_acb', '<=', $ultima)
                ->where('fecha_fin_acb', '>=', $primera))
            ->orderBy('id_bab')
            ->get();

        foreach ($candidatos as $candidato) {
            $comunes = array_values(array_intersect($fechas, $candidato->fechasEntre($primera, $ultima)));

            if ($comunes !== []) {
                return ['bloque' => $candidato, 'fecha' => $comunes[0]];
            }
        }

        return null;
    }

    public static function mensajeChoque(array $choque, ?string $espacio = null): string
    {
        $bloque = $choque['bloque'];
        $fecha = Carbon::parse($choque['fecha']);

        return sprintf(
            '%s ya está ocupado el %s %s de %s por "%s" (%s). Elige otro espacio u otra hora.',
            $espacio ?? 'El espacio',
            mb_strtolower(DeporteCalendario::DIAS_LEGIBLES[DeporteCalendario::diaDeFecha($fecha)]),
            $fecha->format('d/m/Y'),
            $bloque->horas(),
            $bloque->calendario?->nombre_acb ?? 'otra actividad',
            $bloque->actividad?->nombre_acd ?? 'otra disciplina'
        );
    }

    public function getIdHdeAttribute(): int
    {
        return (int) $this->id_bab;
    }

    public function getCldIdAttribute(): int
    {
        return (int) $this->acb_id;
    }

    public function getDiaSemanaHdeAttribute(): ?string
    {
        return $this->dia_semana_bab;
    }

    public function getFechaEspecificaHdeAttribute()
    {
        return $this->fecha_especifica_bab;
    }

    public function getHoraInicioHdeAttribute(): ?string
    {
        return $this->hora_inicio_bab;
    }

    public function getHoraFinHdeAttribute(): ?string
    {
        return $this->hora_fin_bab;
    }

    public function getCupoMaximoHdeAttribute(): ?int
    {
        return $this->cupo_maximo_bab;
    }

    public function getObservacionesHdeAttribute(): ?string
    {
        return $this->observaciones_bab;
    }

    public function getEstadoHdeAttribute(): ?string
    {
        return $this->estado_bab;
    }

    public function getMotivoCancelacionHdeAttribute(): ?string
    {
        return $this->motivo_cancelacion_bab;
    }

    public function getAcdIdAttribute(): ?int
    {
        return $this->detalleDeporte?->acd_id;
    }

    public function getEpdIdAttribute(): ?int
    {
        return $this->detalleDeporte?->epd_id;
    }
}
