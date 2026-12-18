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
        'es_personalizada_pld' => 'boolean',
        'columnas_fuente_json_pld' => 'array',
        'offset_titulo_x_mm_pld' => 'integer',
        'tamano_titulo_px_pld' => 'integer',
    ];

    /**
     * Indica si la plantilla requiere un bloque de tabla automática desde base de datos.
     */
    public function requiereTablaBd(): bool
    {
        return !$this->es_personalizada_pld
            || ($this->fuente_datos_pld && $this->fuente_datos_pld !== 'ninguna');
    }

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

    /**
     * Busca un bloque por su ID (o por su tipo como fallback).
     */
    public function obtenerBloque(string $id): ?array
    {
        $bloques = $this->bloques_json_pld ?? [];

        foreach ($bloques as $bloque) {
            if (($bloque['id'] ?? null) === $id) {
                return $bloque;
            }
        }

        foreach ($bloques as $bloque) {
            if (($bloque['tipo'] ?? null) === $id) {
                return $bloque;
            }
        }

        return null;
    }

    /**
     * Indica si el bloque de firmas está visible y configurado para anclarse al pie de la hoja.
     */
    public function firmasAncladasAbajo(): bool
    {
        $bloqueFirmas = null;

        foreach ($this->bloques_json_pld ?? [] as $bloque) {
            if (($bloque['tipo'] ?? null) === 'firmas' || ($bloque['id'] ?? null) === 'firmas') {
                $bloqueFirmas = $bloque;
                break;
            }
        }

        if (!$bloqueFirmas) {
            return false;
        }

        $idFirmas = (string) ($bloqueFirmas['id'] ?? 'firmas');

        return $this->bloqueVisible($idFirmas)
            && (bool) ($bloqueFirmas['visible'] ?? true)
            && !empty($bloqueFirmas['anclar_abajo']);
    }

    /**
     * Retorna la lista ordenada de bloques asegurando el bloque de cierre en plantillas antiguas.
     */
    public function bloquesNormalizados(): array
    {
        $bloques = is_array($this->bloques_json_pld) ? array_values($this->bloques_json_pld) : [];

        if (empty($bloques)) {
            $bloques = [
                [
                    'id' => 'encabezado_titulo',
                    'tipo' => 'titulo',
                    'etiqueta' => 'Título y subtítulo del documento',
                    'visible' => true,
                    'obligatorio' => false,
                    'alineacion' => $this->alineacion_titulo_pld ?: 'center',
                    'offset_x_mm' => (int) ($this->offset_titulo_x_mm_pld ?? 0),
                    'contenido' => '',
                ],
                [
                    'id' => 'intro',
                    'tipo' => 'parrafo_intro',
                    'etiqueta' => 'Párrafo introductorio',
                    'visible' => true,
                    'obligatorio' => false,
                    'alineacion' => 'justify',
                    'offset_x_mm' => 0,
                    'contenido' => '',
                ],
            ];

            if (!($this->es_personalizada_pld && $this->fuente_datos_pld === 'ninguna')) {
                $bloques[] = [
                    'id' => 'datos_bd',
                    'tipo' => 'datos_bd',
                    'etiqueta' => 'Contenido principal desde Base de Datos (Protegido)',
                    'visible' => true,
                    'obligatorio' => true,
                    'alineacion' => 'left',
                    'offset_x_mm' => 0,
                    'contenido' => '',
                ];
            }

            $bloques[] = [
                'id' => 'firmas',
                'tipo' => 'firmas',
                'etiqueta' => 'Sección de firmas y sellos',
                'visible' => true,
                'obligatorio' => false,
                'alineacion' => 'center',
                'offset_x_mm' => 0,
                'contenido' => '',
            ];
        }

        $tieneCierre = false;
        foreach ($bloques as $bloque) {
            if (($bloque['tipo'] ?? null) === 'parrafo_cierre') {
                $tieneCierre = true;
                break;
            }
        }

        if (!$tieneCierre && filled($this->texto_cierre_pld)) {
            $bloqueCierre = [
                'id' => 'cierre',
                'tipo' => 'parrafo_cierre',
                'etiqueta' => 'Párrafo de cierre',
                'visible' => true,
                'obligatorio' => false,
                'alineacion' => 'justify',
                'offset_x_mm' => 0,
                'ancho_pct' => 100,
                'margen_arriba_mm' => 2,
                'margen_abajo_mm' => 3,
                'tamano_px' => 12,
                'contenido' => (string) $this->texto_cierre_pld,
            ];

            $indiceFirmas = null;
            foreach ($bloques as $idx => $bloque) {
                if (($bloque['tipo'] ?? null) === 'firmas' || ($bloque['id'] ?? null) === 'firmas') {
                    $indiceFirmas = $idx;
                    break;
                }
            }

            if ($indiceFirmas !== null) {
                array_splice($bloques, $indiceFirmas, 0, [$bloqueCierre]);
            } else {
                $bloques[] = $bloqueCierre;
            }
        }

        return $bloques;
    }

    /**
     * Retorna todos los bloques visibles que aparecen antes del bloque datos_bd.
     */
    public function bloquesAntesDeDatosBd(): array
    {
        $bloques = $this->bloquesNormalizados();
        $firmasAncladas = $this->firmasAncladasAbajo();
        $antes = [];
        $encontroDatosBd = false;

        foreach ($bloques as $bloque) {
            $tipo = $bloque['tipo'] ?? null;
            $id = $bloque['id'] ?? null;

            if ($tipo === 'datos_bd' || $id === 'datos_bd') {
                $encontroDatosBd = true;
                break;
            }

            if (!(bool) ($bloque['visible'] ?? true)) {
                continue;
            }

            if ($firmasAncladas && ($tipo === 'firmas' || $id === 'firmas')) {
                continue;
            }

            $antes[] = $bloque;
        }

        if ($encontroDatosBd) {
            return $antes;
        }

        if ($this->es_personalizada_pld && $this->fuente_datos_pld === 'ninguna') {
            return array_values(array_filter($bloques, function ($bloque) use ($firmasAncladas) {
                if (!(bool) ($bloque['visible'] ?? true)) {
                    return false;
                }
                $tipo = $bloque['tipo'] ?? null;
                $id = $bloque['id'] ?? null;
                if ($tipo === 'datos_bd' || $id === 'datos_bd') {
                    return false;
                }
                if ($firmasAncladas && ($tipo === 'firmas' || $id === 'firmas')) {
                    return false;
                }

                return true;
            }));
        }

        return array_values(array_filter($bloques, function ($bloque) {
            return (bool) ($bloque['visible'] ?? true)
                && in_array($bloque['tipo'] ?? null, ['titulo', 'parrafo_intro'], true);
        }));
    }

    /**
     * Retorna todos los bloques visibles que aparecen después del bloque datos_bd.
     */
    public function bloquesDespuesDeDatosBd(): array
    {
        $bloques = $this->bloquesNormalizados();
        $firmasAncladas = $this->firmasAncladasAbajo();
        $despues = [];
        $despuesDeDatosBd = false;

        foreach ($bloques as $bloque) {
            $tipo = $bloque['tipo'] ?? null;
            $id = $bloque['id'] ?? null;

            if (!$despuesDeDatosBd) {
                if ($tipo === 'datos_bd' || $id === 'datos_bd') {
                    $despuesDeDatosBd = true;
                }
                continue;
            }

            if (!(bool) ($bloque['visible'] ?? true)) {
                continue;
            }

            if ($firmasAncladas && ($tipo === 'firmas' || $id === 'firmas')) {
                continue;
            }

            $despues[] = $bloque;
        }

        if ($despuesDeDatosBd) {
            return $despues;
        }

        if ($this->es_personalizada_pld && $this->fuente_datos_pld === 'ninguna') {
            return [];
        }

        return array_values(array_filter($bloques, function ($bloque) use ($firmasAncladas) {
            if (!(bool) ($bloque['visible'] ?? true)) {
                return false;
            }
            $tipo = $bloque['tipo'] ?? null;
            $id = $bloque['id'] ?? null;
            if (in_array($tipo, ['titulo', 'parrafo_intro', 'datos_bd'], true)) {
                return false;
            }
            if ($firmasAncladas && ($tipo === 'firmas' || $id === 'firmas')) {
                return false;
            }

            return true;
        }));
    }
}
