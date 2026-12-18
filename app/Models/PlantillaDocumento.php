<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlantillaDocumento extends Model
{
    use SoftDeletes;

    protected $table = 'plantilla_documento';
    protected $primaryKey = 'id_pld';
    protected $guarded = [];

    protected $casts = [
        'bloques_json_pld' => 'array',
        'firmas_json_pld' => 'array',
        'campos_bd_json_pld' => 'array',
        'offset_titulo_x_mm_pld' => 'integer',
        'tamano_titulo_px_pld' => 'integer',
    ];

    /**
     * Determina si un bloque identificado por su ID está visible en la plantilla.
     */
    public function bloqueVisible(string $id): bool
    {
        foreach ($this->bloques_json_pld ?? [] as $bloque) {
            if (($bloque['id'] ?? null) === $id) {
                return (bool) ($bloque['visible'] ?? true);
            }
        }

        return true;
    }

    /**
     * Retorna los bloques de párrafo personalizados que están visibles.
     */
    public function bloquesPersonalizados(): array
    {
        return array_values(array_filter(
            $this->bloques_json_pld ?? [],
            fn ($bloque) => ($bloque['tipo'] ?? null) === 'parrafo' && (bool) ($bloque['visible'] ?? true) === true
        ));
    }

    /**
     * Retorna las firmas configuradas que están visibles.
     */
    public function firmasVisibles(): array
    {
        return array_values(array_filter(
            $this->firmas_json_pld ?? [],
            fn ($firma) => (bool) ($firma['visible'] ?? true) === true
        ));
    }
}
