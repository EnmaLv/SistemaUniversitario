<?php

namespace App\Models;

use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CondicionAtencionPersona extends Model
{
    use RegistraAutoria;
    use SoftDeletes;

    public const TIPOS = [
        'Asperger / TEA',
        'Discapacidad motora',
        'Discapacidad cognitiva',
        'Condición médica con acompañante',
        'Otra',
    ];

    protected $table = 'condicion_atencion_persona';
    protected $primaryKey = 'id_coa';
    public $timestamps = true;

    protected $fillable = [
        'per_id',
        'tiene_condicion_coa',
        'tipo_condicion_coa',
        'detalle_condicion_coa',
        'requiere_acompanante_coa',
        'status_id',
    ];

    protected $casts = [
        'tiene_condicion_coa' => 'boolean',
        'requiere_acompanante_coa' => 'boolean',
    ];

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'per_id', 'id_per');
    }
}
