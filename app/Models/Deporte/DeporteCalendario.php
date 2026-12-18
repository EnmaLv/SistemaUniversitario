<?php

namespace App\Models\Deporte;

use App\Models\Bienestar\ActividadBienestar;
use App\Models\Bienestar\TipoActividadBienestar;
use Illuminate\Database\Eloquent\Builder;

class DeporteCalendario extends ActividadBienestar
{
    protected static function booted(): void
    {
        static::addGlobalScope('modulo_deporte', function (Builder $consulta) {
            $consulta->deModulo('deporte');
        });

        static::creating(function (self $modelo) {
            if (empty($modelo->mod_id)) {
                $modelo->mod_id = static::moduloIdPorClave('deporte');
            }

            if (empty($modelo->tab_id)) {
                $codigo = match ($modelo->tipo_acb) {
                    self::TIPO_TORNEO     => 'torneo',
                    self::TIPO_RECURRENTE => 'entrenamiento',
                    default               => 'evento_deportivo',
                };
                $modelo->tab_id = TipoActividadBienestar::idPorModuloYCodigo('deporte', $codigo);
            }
        });
    }

    public function coordinador()
    {
        return $this->responsable();
    }

    public function horarios()
    {
        return $this->hasMany(DeporteHorario::class, 'acb_id', 'id_acb');
    }

    public function bloques()
    {
        return $this->horarios()->orderBy('hora_inicio_bab')->orderBy('id_bab');
    }

    public function scopeActividades(Builder $consulta): Builder
    {
        return $consulta->where($this->qualifyColumn('tipo_acb'), '!=', self::TIPO_TORNEO);
    }

    public function getIdCldAttribute(): int
    {
        return (int) $this->id_acb;
    }

    public function getNombreCldAttribute(): ?string
    {
        return $this->nombre_acb;
    }

    public function getDescripcionCldAttribute(): ?string
    {
        return $this->descripcion_acb;
    }

    public function getFechaInicioCldAttribute()
    {
        return $this->fecha_inicio_acb;
    }

    public function getFechaFinCldAttribute()
    {
        return $this->fecha_fin_acb;
    }

    public function getTipoCldAttribute(): ?string
    {
        return $this->tipo_acb;
    }

    public function getDiasSemanaCldAttribute(): ?string
    {
        return $this->dias_semana_acb;
    }

    public function getSeccionCldAttribute(): ?string
    {
        return $this->seccion_acb;
    }

    public function getConInscripcionCldAttribute(): bool
    {
        return (bool) $this->con_inscripcion_acb;
    }
}
