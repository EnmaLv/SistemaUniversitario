<?php

namespace App\Models\Deporte;

use App\Models\Bienestar\InscripcionActividadBienestar;

class InscripcionDeportiva extends InscripcionActividadBienestar
{
    protected $relacionSede = 'horario';

    public function horario()
    {
        return $this->belongsTo(DeporteHorario::class, 'bab_id', 'id_bab');
    }

    public function asistencias()
    {
        return $this->hasMany(AsistenciaDeportiva::class, 'iab_id', 'id_iab');
    }

    public function getIdIdeAttribute(): int
    {
        return (int) $this->id_iab;
    }

    public function getHdeIdAttribute(): int
    {
        return (int) $this->bab_id;
    }

    public function getFechaRegistroIdeAttribute()
    {
        return $this->fecha_registro_iab;
    }

    public function getEstadoIdeAttribute(): ?string
    {
        return $this->estado_iab;
    }

    public function getObservacionesIdeAttribute(): ?string
    {
        return $this->observaciones_iab;
    }
}
