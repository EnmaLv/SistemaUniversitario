<?php

namespace App\Models\Bienestar;

use App\Models\Deporte\DeporteActividad;
use App\Models\Deporte\DeporteEspacio;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BloqueActividadDeporte extends Model
{
    use RegistraAutoria;
    use SoftDeletes;

    protected $table = 'bloque_actividad_deporte';

    protected $primaryKey = 'id_bad';

    protected $fillable = [
        'bab_id',
        'acd_id',
        'epd_id',
        'status_id',
    ];

    protected $casts = [
        'bab_id'    => 'integer',
        'acd_id'    => 'integer',
        'epd_id'    => 'integer',
        'status_id' => 'integer',
    ];

    public function bloque()
    {
        return $this->belongsTo(BloqueActividadBienestar::class, 'bab_id', 'id_bab');
    }

    public function actividadDeportiva()
    {
        return $this->belongsTo(DeporteActividad::class, 'acd_id', 'id_acd');
    }

    public function espacioDeportivo()
    {
        return $this->belongsTo(DeporteEspacio::class, 'epd_id', 'id_epd');
    }
}
