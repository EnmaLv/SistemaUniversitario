<?php

namespace App\Models;

use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PsicologoSede extends Model
{
    use RegistraAutoria;
    use SoftDeletes;

    protected $table = 'psicologo_sede';
    protected $primaryKey = 'id_pss';
    public $timestamps = true;

    protected $fillable = [
        'psicologo_use_id',
        'sed_id',
        'status_id',
    ];

    public function psicologo()
    {
        return $this->belongsTo(Usuario::class, 'psicologo_use_id', 'id_use');
    }

    public function sede()
    {
        return $this->belongsTo(Sede::class, 'sed_id', 'id_sed');
    }
}
