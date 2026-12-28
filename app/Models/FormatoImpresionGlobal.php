<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class FormatoImpresionGlobal extends Model
{
    use SoftDeletes;

    protected $table = 'formato_impresion_global';
    protected $primaryKey = 'id_fig';
    protected $guarded = [];

    protected $casts = [
        'mostrar_paginacion_fig' => 'boolean',
        'alto_encabezado_mm_fig' => 'integer',
        'margen_superior_mm_fig' => 'integer',
        'margen_inferior_mm_fig' => 'integer',
        'margen_izquierdo_mm_fig' => 'integer',
        'margen_derecho_mm_fig' => 'integer',
    ];

    /**
     * Valores por defecto para la configuración global de impresión.
     */
    public static function defaults(): array
    {
        return [
            'modo_encabezado_fig' => 'cintillo',
            'cintillo_path_fig' => 'img/encabezado.png',
            'logo_izq_path_fig' => 'img/ministerioLogo.jpg',
            'logo_der_path_fig' => 'img/Logo.png',
            'linea1_membrete_fig' => 'República Bolivariana de Venezuela',
            'linea2_membrete_fig' => 'Ministerio del Poder Popular para la Educación Universitaria',
            'linea3_membrete_fig' => 'Universidad Politécnica Territorial del Estado Portuguesa "Juan de Jesús Montilla"',
            'alto_encabezado_mm_fig' => 18,
            'modo_pie_fig' => 'texto',
            'pie_imagen_path_fig' => 'img/pie.png',
            'pie_texto_fig' => 'Dirección de Bienestar Estudiantil · UPTP "Juan de Jesús Montilla" · Acarigua, Estado Portuguesa',
            'mostrar_paginacion_fig' => true,
            'tamano_papel_fig' => 'letter',
            'margen_superior_mm_fig' => 26,
            'margen_inferior_mm_fig' => 22,
            'margen_izquierdo_mm_fig' => 18,
            'margen_derecho_mm_fig' => 18,
            'color_acento_fig' => '#991b1b',
            'fuente_fig' => 'Helvetica',
            'status_id' => 1,
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('formato_impresion_global.actual'));
        static::deleted(fn () => Cache::forget('formato_impresion_global.actual'));
        static::restored(fn () => Cache::forget('formato_impresion_global.actual'));
    }

    /**
     * Obtiene la configuración global activa o la crea con valores por defecto.
     */
    public static function actual(): self
    {
        try {
            return Cache::remember('formato_impresion_global.actual', 600, function () {
                $registro = self::where('status_id', 1)->orderBy('id_fig')->first();

                if (!$registro) {
                    $registro = self::create(self::defaults());
                }

                return $registro;
            });
        } catch (\Throwable $e) {
            return new self(self::defaults());
        }
    }
}
