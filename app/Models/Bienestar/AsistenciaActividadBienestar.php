<?php

namespace App\Models\Bienestar;

use App\Models\Deporte\IntegranteEquipo;
use App\Models\Persona;
use App\Models\Pnf;
use App\Traits\PerteneceASedePorRelacion;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AsistenciaActividadBienestar extends Model
{
    use PerteneceASedePorRelacion;
    use RegistraAutoria;
    use SoftDeletes;

    public const ESTADO_PRESENTE = 'presente';

    public const ESTADO_INASISTENTE = 'inasistente';

    protected $relacionSede = 'sesion';

    protected $table = 'asistencia_actividad_bienestar';

    protected $primaryKey = 'id_aab';

    protected $fillable = [
        'sab_id',
        'per_id',
        'iab_id',
        'ied_id',
        'prg_id',
        'semestre_aab',
        'estado_aab',
        'status_id',
    ];

    protected $casts = [
        'sab_id'    => 'integer',
        'per_id'    => 'integer',
        'iab_id'    => 'integer',
        'ied_id'    => 'integer',
        'prg_id'    => 'integer',
        'status_id' => 'integer',
    ];

    public function sesion()
    {
        return $this->belongsTo(SesionActividadBienestar::class, 'sab_id', 'id_sab');
    }

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'per_id', 'id_per');
    }

    public function inscripcion()
    {
        return $this->belongsTo(InscripcionActividadBienestar::class, 'iab_id', 'id_iab');
    }

    public function integrante()
    {
        return $this->belongsTo(IntegranteEquipo::class, 'ied_id', 'id_ied');
    }

    public function programa()
    {
        return $this->belongsTo(Pnf::class, 'prg_id', 'id_prg');
    }

    public function estabaInscrito(): bool
    {
        return $this->iab_id !== null || $this->ied_id !== null;
    }
}
