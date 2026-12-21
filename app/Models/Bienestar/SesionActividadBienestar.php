<?php

namespace App\Models\Bienestar;

use App\Models\Usuario;
use App\Traits\PerteneceASedePorRelacion;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SesionActividadBienestar extends Model
{
    use PerteneceASedePorRelacion;
    use RegistraAutoria;
    use SoftDeletes;

    protected $relacionSede = 'bloque';

    protected $table = 'sesion_actividad_bienestar';

    protected $primaryKey = 'id_sab';

    protected $fillable = [
        'bab_id',
        'fecha_sab',
        'cerrada_sab',
        'observaciones_sab',
        'cerrada_por_use_id',
        'cerrada_en_sab',
        'status_id',
    ];

    protected $casts = [
        'bab_id'             => 'integer',
        'fecha_sab'          => 'date',
        'cerrada_sab'        => 'boolean',
        'cerrada_por_use_id' => 'integer',
        'cerrada_en_sab'     => 'datetime',
        'status_id'          => 'integer',
    ];

    public function bloque()
    {
        return $this->belongsTo(BloqueActividadBienestar::class, 'bab_id', 'id_bab');
    }

    public function cerradaPor()
    {
        return $this->belongsTo(Usuario::class, 'cerrada_por_use_id', 'id_use');
    }

    public function asistencias()
    {
        return $this->hasMany(AsistenciaActividadBienestar::class, 'sab_id', 'id_sab');
    }

    public function presentes()
    {
        return $this->asistencias()->where('estado_aab', AsistenciaActividadBienestar::ESTADO_PRESENTE);
    }

    public function estaCerrada(): bool
    {
        return (bool) $this->cerrada_sab;
    }
}
