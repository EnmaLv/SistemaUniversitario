<?php

namespace App\Models\Bienestar;

use App\Models\Persona;
use App\Models\Universidad;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PersonaUniversidadExterna extends Model
{
    use RegistraAutoria;
    use SoftDeletes;

    protected $table = 'persona_universidad_externa';

    protected $primaryKey = 'id_pue';

    protected $fillable = [
        'per_id',
        'uni_id',
        'carrera_externa_pue',
        'lider_delegacion_pue',
        'status_id',
    ];

    protected $casts = [
        'per_id'    => 'integer',
        'uni_id'    => 'integer',
        'status_id' => 'integer',
    ];

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'per_id', 'id_per');
    }

    public function universidad()
    {
        return $this->belongsTo(Universidad::class, 'uni_id', 'id_uni');
    }
}
