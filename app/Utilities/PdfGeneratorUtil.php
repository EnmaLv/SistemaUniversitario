<?php

namespace App\Utilities;

use App\Services\FormatoDocumentoService;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

class PdfGeneratorUtil
{
    /**
     * Genera un PDF utilizando la configuración institucional global y lo muestra en el navegador.
     */
    public static function ShowPdf(
        string $view,
        array $data,
        string $filename = 'PDF',
        ?string $codigoPlantilla = null
    ) {
        ini_set('memory_limit', '512M');
        set_time_limit(120);

        $codigo = $codigoPlantilla ?: match ($view) {
            'pdf.compra' => 'compras_detalle',
            'pdf.movimiento_inventario' => 'admin_movimiento_inventario',
            'pdf.registro_diario' => 'comedor_registro_diario',
            default => 'general_estadisticas_modulo',
        };

        $data = $data + FormatoDocumentoService::datosVistaPdf($codigo, $data['tokensDoc'] ?? []);

        $pdf = PDF::loadView($view, $data);
        FormatoDocumentoService::prepararPdf($pdf, $codigo);

        // Validamos el nombre del archivo para que no contenga espacios en blanco
        $filename = str_replace(' ', '_', $filename);

        return $pdf->stream($filename . '_' . date('Y-m-d') . '.pdf');
    }
}
