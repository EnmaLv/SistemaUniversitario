<?php

namespace App\Models\Deporte;

use App\Models\Bienestar\SesionActividadBienestar;

class SesionAsistencia extends SesionActividadBienestar
{
    protected $relacionSede = 'horario';

    public function horario()
    {
        return $this->belongsTo(DeporteHorario::class, 'bab_id', 'id_bab');
    }

    public function asistencias()
    {
        return $this->hasMany(AsistenciaDeportiva::class, 'sab_id', 'id_sab');
    }

    public function presentes()
    {
        return $this->asistencias()->where('estado_aab', AsistenciaDeportiva::ESTADO_PRESENTE);
    }

    public function getIdSadAttribute(): int
    {
        return (int) $this->id_sab;
    }

    public function getHdeIdAttribute(): int
    {
        return (int) $this->bab_id;
    }

    public function getFechaSadAttribute()
    {
        return $this->fecha_sab;
    }

    public function getCerradaSadAttribute(): bool
    {
        return (bool) $this->cerrada_sab;
    }

    public function getCerradaEnSadAttribute()
    {
        return $this->cerrada_en_sab;
    }
}
