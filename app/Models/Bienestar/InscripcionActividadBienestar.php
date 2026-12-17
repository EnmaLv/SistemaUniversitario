<?php

namespace App\Models\Bienestar;

use App\Models\Persona;
use App\Models\Usuario;
use App\Traits\PerteneceASedePorRelacion;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InscripcionActividadBienestar extends Model
{
    use PerteneceASedePorRelacion;
    use RegistraAutoria;
    use SoftDeletes;

    public const ESTADO_INSCRITO = 'inscrito';

    public const ESTADO_ASISTIO = 'asistio';

    public const ESTADO_NO_ASISTIO = 'no_asistio';

    public const ESTADO_RETIRADO = 'retirado';

    public const ORIGEN_MANUAL = 'manual';

    public const ORIGEN_INTRANET = 'intranet';

    public const ORIGEN_HOMEPAGE_LOGIN = 'homepage_login';

    public const ORIGEN_PREINSCRIPCION_CONFIRMADA = 'preinscripcion_confirmada';

    protected $relacionSede = 'bloque';

    protected $table = 'inscripcion_actividad_bienestar';

    protected $primaryKey = 'id_iab';

    protected $fillable = [
        'bab_id',
        'per_id',
        'fecha_registro_iab',
        'origen_iab',
        'estado_iab',
        'observaciones_iab',
        'use_id',
        'status_id',
    ];

    protected $casts = [
        'bab_id'             => 'integer',
        'per_id'             => 'integer',
        'fecha_registro_iab' => 'date',
        'use_id'             => 'integer',
        'status_id'          => 'integer',
    ];

    public function bloque()
    {
        return $this->belongsTo(BloqueActividadBienestar::class, 'bab_id', 'id_bab');
    }

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'per_id', 'id_per');
    }

    public function registradoPor()
    {
        return $this->belongsTo(Usuario::class, 'use_id', 'id_use');
    }

    public function asistencias()
    {
        return $this->hasMany(AsistenciaActividadBienestar::class, 'iab_id', 'id_iab');
    }

    public function estaVigente(): bool
    {
        return $this->estado_iab !== self::ESTADO_RETIRADO;
    }

    public function etiquetaOrigen(): string
    {
        return match ($this->origen_iab) {
            self::ORIGEN_INTRANET                  => 'Intranet',
            self::ORIGEN_HOMEPAGE_LOGIN            => 'Homepage (UPTP)',
            self::ORIGEN_PREINSCRIPCION_CONFIRMADA => 'Preinscripción externa',
            default                                => 'Manual',
        };
    }
}
