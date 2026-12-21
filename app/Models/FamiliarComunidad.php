<?php

namespace App\Models;

use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FamiliarComunidad extends Model
{
    use RegistraAutoria;
    use SoftDeletes;

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_AUTORIZADO = 'autorizado';
    public const ESTADO_RECHAZADO = 'rechazado';

    public const ESTADOS = [
        self::ESTADO_PENDIENTE => 'Pendiente',
        self::ESTADO_AUTORIZADO => 'Autorizado',
        self::ESTADO_RECHAZADO => 'Rechazado',
    ];

    public const PARENTESCOS = [
        'madre' => 'Madre',
        'padre' => 'Padre',
        'hijo_hija' => 'Hijo(a)',
        'conyuge' => 'Cónyuge',
        'hermano_hermana' => 'Hermano(a)',
        'abuelo_abuela' => 'Abuelo(a)',
        'otro_familiar' => 'Otro familiar',
    ];

    protected $table = 'familiar_comunidad';
    protected $primaryKey = 'id_fco';
    public $timestamps = true;

    protected $fillable = [
        'familiar_per_id',
        'titular_per_id',
        'parentesco_fco',
        'estado_autorizacion_fco',
        'autorizado_por_use_id',
        'autorizado_en_fco',
        'observacion_fco',
        'status_id',
    ];

    protected $casts = [
        'autorizado_en_fco' => 'datetime',
    ];

    public function familiar()
    {
        return $this->belongsTo(Persona::class, 'familiar_per_id', 'id_per');
    }

    public function titular()
    {
        return $this->belongsTo(Persona::class, 'titular_per_id', 'id_per');
    }

    public function autorizadoPor()
    {
        return $this->belongsTo(Usuario::class, 'autorizado_por_use_id', 'id_use');
    }
}
