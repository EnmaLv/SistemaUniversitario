<?php

namespace App\Models\salud;

use App\Models\Becas\Lapso;
use App\Models\Pnf;
use App\Models\Usuario;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrientacionCambioPnf extends Model
{
    use HasFactory, RegistraAutoria, SoftDeletes;

    protected $table = 'orientacion_cambio_pnf';

    protected $primaryKey = 'id_ocp';

    protected $fillable = [
        'estudiante_use_id',
        'psicologo_use_id',
        'laa_id',
        'prg_origen_id',
        'prg_destino_id',
        'motivo_estudiante_ocp',
        'estado_ocp',
        'requiere_exposicion_motivos_ocp',
        'exposicion_consignada_ocp',
        'observacion_exposicion_ocp',
        'recomendacion_final_ocp',
        'status_id',
        'created_id',
        'updated_id',
    ];

    protected $casts = [
        'requiere_exposicion_motivos_ocp' => 'boolean',
        'exposicion_consignada_ocp' => 'boolean',
    ];

    public function estudiante()
    {
        return $this->belongsTo(Usuario::class, 'estudiante_use_id', 'id_use');
    }

    public function psicologo()
    {
        return $this->belongsTo(Usuario::class, 'psicologo_use_id', 'id_use');
    }

    public function lapso()
    {
        return $this->belongsTo(Lapso::class, 'laa_id', 'id_laa');
    }

    public function programaOrigen()
    {
        return $this->belongsTo(Pnf::class, 'prg_origen_id', 'id_prg');
    }

    public function programaDestino()
    {
        return $this->belongsTo(Pnf::class, 'prg_destino_id', 'id_prg');
    }

    public function citas()
    {
        return $this->hasMany(Cita::class, 'ocp_id', 'id_ocp')->orderByDesc('fecha_cps');
    }

    public function informes()
    {
        return $this->hasMany(InformePsicologico::class, 'ocp_id', 'id_ocp')->orderByDesc('created_at');
    }
}
