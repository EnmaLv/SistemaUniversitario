<?php

namespace App\Models;

use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RepresentantePersona extends Model
{
    use RegistraAutoria;
    use SoftDeletes;

    public const PARENTESCOS = [
        'madre' => 'Madre',
        'padre' => 'Padre',
        'representante_legal' => 'Representante legal',
        'tutor' => 'Tutor',
    ];

    protected $table = 'representante_persona';
    protected $primaryKey = 'id_rpe';
    public $timestamps = true;

    protected $fillable = [
        'per_id',
        'parentesco_rpe',
        'cedula_rpe',
        'nombres_rpe',
        'apellidos_rpe',
        'telefono_rpe',
        'correo_rpe',
        'direccion_rpe',
        'status_id',
    ];

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'per_id', 'id_per');
    }
}
