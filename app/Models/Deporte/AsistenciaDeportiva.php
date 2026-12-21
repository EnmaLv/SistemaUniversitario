<?php

namespace App\Models\Deporte;

use App\Models\Bienestar\AsistenciaActividadBienestar;

class AsistenciaDeportiva extends AsistenciaActividadBienestar
{
    protected $relacionSede = 'sesion';

    public function sesion()
    {
        return $this->belongsTo(SesionAsistencia::class, 'sab_id', 'id_sab');
    }

    public function inscripcion()
    {
        return $this->belongsTo(InscripcionDeportiva::class, 'iab_id', 'id_iab');
    }

    public function getIdAsdAttribute(): int
    {
        return (int) $this->id_aab;
    }

    public function getSadIdAttribute(): int
    {
        return (int) $this->sab_id;
    }

    public function getIdeIdAttribute(): ?int
    {
        return $this->iab_id === null ? null : (int) $this->iab_id;
    }

    public function getEstadoAsdAttribute(): ?string
    {
        return $this->estado_aab;
    }
}
