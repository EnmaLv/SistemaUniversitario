<?php

namespace App\Models\Bienestar;

use App\Models\Persona;
use App\Traits\PerteneceASedePorRelacion;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PreinscripcionExternaActividad extends Model
{
    use PerteneceASedePorRelacion;
    use RegistraAutoria;
    use SoftDeletes;

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_CONFIRMADA = 'confirmada';

    public const ESTADO_DESCARTADA = 'descartada';

    protected $relacionSede = 'actividadBienestar';

    protected $table = 'preinscripcion_externa_actividad';

    protected $primaryKey = 'id_pea';

    protected $fillable = [
        'acb_id',
        'bab_id',
        'nacionalidad_pea',
        'cedula_pea',
        'nombres_pea',
        'apellidos_pea',
        'genero_pea',
        'telefono_pea',
        'correo_pea',
        'institucion_procedencia_pea',
        'estado_pea',
        'per_id_generado',
        'ip_origen_pea',
        'status_id',
    ];

    protected $casts = [
        'acb_id'          => 'integer',
        'bab_id'          => 'integer',
        'per_id_generado' => 'integer',
        'status_id'       => 'integer',
    ];

    public function actividadBienestar()
    {
        return $this->belongsTo(ActividadBienestar::class, 'acb_id', 'id_acb');
    }

    public function bloque()
    {
        return $this->belongsTo(BloqueActividadBienestar::class, 'bab_id', 'id_bab');
    }

    public function personaGenerada()
    {
        return $this->belongsTo(Persona::class, 'per_id_generado', 'id_per');
    }

    public function nombreCompleto(): string
    {
        return trim($this->nombres_pea . ' ' . $this->apellidos_pea);
    }

    public function estaPendiente(): bool
    {
        return $this->estado_pea === self::ESTADO_PENDIENTE;
    }
}
