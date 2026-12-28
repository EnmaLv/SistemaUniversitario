<?php

namespace App\Models\Bienestar;

use App\Models\Deporte\TorneoDeportivo;
use App\Models\Usuario;
use App\Traits\PerteneceASedePorRelacion;
use App\Traits\RegistraAutoria;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BloqueActividadBienestar extends Model
{
    use PerteneceASedePorRelacion;
    use RegistraAutoria;
    use SoftDeletes;

    public const ESTADO_ACTIVO = 'activo';

    public const ESTADO_CANCELADO = 'cancelado';

    public const ESTADO_COMPLETADO = 'completado';

    public const ESTADOS_CON_EVENTOS = [self::ESTADO_ACTIVO, self::ESTADO_COMPLETADO];

    protected $relacionSede = 'actividadBienestar';

    protected $table = 'bloque_actividad_bienestar';

    protected $primaryKey = 'id_bab';

    protected $fillable = [
        'acb_id',
        'dia_semana_bab',
        'fecha_especifica_bab',
        'hora_inicio_bab',
        'hora_fin_bab',
        'cupo_maximo_bab',
        'observaciones_bab',
        'estado_bab',
        'motivo_cancelacion_bab',
        'use_id',
        'status_id',
    ];

    protected $casts = [
        'acb_id'               => 'integer',
        'fecha_especifica_bab' => 'date',
        'cupo_maximo_bab'      => 'integer',
        'use_id'               => 'integer',
        'status_id'            => 'integer',
    ];

    public function actividadBienestar()
    {
        return $this->belongsTo(ActividadBienestar::class, 'acb_id', 'id_acb');
    }

    public function detalleDeporte()
    {
        return $this->hasOne(BloqueActividadDeporte::class, 'bab_id', 'id_bab');
    }

    public function responsable()
    {
        return $this->belongsTo(Usuario::class, 'use_id', 'id_use');
    }

    public function inscripciones()
    {
        return $this->hasMany(InscripcionActividadBienestar::class, 'bab_id', 'id_bab');
    }

    public function inscripcionesVigentes()
    {
        return $this->inscripciones()->where('estado_iab', '!=', InscripcionActividadBienestar::ESTADO_RETIRADO);
    }

    public function torneos()
    {
        return $this->hasMany(TorneoDeportivo::class, 'bab_id', 'id_bab');
    }

    public function sesiones()
    {
        return $this->hasMany(SesionActividadBienestar::class, 'bab_id', 'id_bab');
    }

    public function preinscripcionesExternas()
    {
        return $this->hasMany(PreinscripcionExternaActividad::class, 'bab_id', 'id_bab');
    }

    public function scopeVigentes(Builder $consulta): Builder
    {
        return $consulta->where($this->qualifyColumn('estado_bab'), self::ESTADO_ACTIVO);
    }

    public function horaInicio(string $formato = 'H:i'): string
    {
        return Carbon::parse($this->hora_inicio_bab)->format($formato);
    }

    public function horaFin(string $formato = 'H:i'): string
    {
        return Carbon::parse($this->hora_fin_bab)->format($formato);
    }

    public function horas(): string
    {
        return $this->horaInicio('g:i A') . ' a ' . $this->horaFin('g:i A');
    }

    public function estaActivo(): bool
    {
        return $this->estado_bab === self::ESTADO_ACTIVO;
    }

    public function fechasEntre($desde, $hasta): array
    {
        return $this->actividadBienestar ? $this->actividadBienestar->fechasEntre($desde, $hasta) : [];
    }

    public function aplicaEnFecha($fecha): bool
    {
        return (bool) $this->actividadBienestar?->aplicaEnFecha($fecha);
    }

    public function descripcionCuando(): string
    {
        return trim(($this->actividadBienestar?->descripcionCuando() ?? '') . ', ' . $this->horas(), ', ');
    }

    public function cuposOcupados(): int
    {
        if (array_key_exists('inscritos_count', $this->attributes)) {
            return (int) $this->attributes['inscritos_count'];
        }

        if (array_key_exists('inscripciones_vigentes_count', $this->attributes)) {
            return (int) $this->attributes['inscripciones_vigentes_count'];
        }

        return $this->inscripcionesVigentes()->count();
    }

    public function cuposDisponibles(): ?int
    {
        return $this->cupo_maximo_bab === null ? null : max(0, $this->cupo_maximo_bab - $this->cuposOcupados());
    }

    public static function seSolapan(string $inicioA, string $finA, string $inicioB, string $finB): bool
    {
        $normalizar = fn ($hora) => Carbon::parse($hora)->format('H:i:s');

        return $normalizar($inicioA) < $normalizar($finB) && $normalizar($inicioB) < $normalizar($finA);
    }
}
