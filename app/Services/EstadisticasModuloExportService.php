<?php

namespace App\Services;

use App\Exports\ModuloEstadisticasWordExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class EstadisticasModuloExportService
{
    public function pdf(
        string $modulo,
        string $subtitulo,
        array $resumen,
        string $fechaInicio,
        string $fechaFin,
        string $periodo = 'mensual'
    ): Response {
        ini_set('memory_limit', '512M');

        $pdf = Pdf::loadView('pdf.modulo-estadisticas', array_merge([
            'modulo'      => $modulo,
            'subtitulo'   => $subtitulo,
            'resumen'     => $resumen,
            'fechaInicio' => $fechaInicio,
            'fechaFin'    => $fechaFin,
            'periodo'     => $periodo,
        ], \App\Services\FormatoDocumentoService::datosVistaPdf('general_estadisticas_modulo', ['modulo' => $modulo])));

        \App\Services\FormatoDocumentoService::prepararPdf($pdf, 'general_estadisticas_modulo');

        $slug = Str::slug($modulo);
        return $pdf->stream("reporte-{$slug}-" . now()->format('Ymd_His') . '.pdf');
    }

    public function word(
        string $modulo,
        array $resumen,
        string $fechaInicio,
        string $fechaFin,
        string $periodo = 'mensual'
    ): BinaryFileResponse {
        $tempFile = ModuloEstadisticasWordExport::generate(
            $modulo,
            $resumen,
            $fechaInicio,
            $fechaFin,
            $periodo
        );

        $slug = Str::slug($modulo, '_');
        return response()
            ->download($tempFile, "Estadisticas_{$slug}_" . now()->format('Ymd_His') . '.docx')
            ->deleteFileAfterSend(true);
    }
}
