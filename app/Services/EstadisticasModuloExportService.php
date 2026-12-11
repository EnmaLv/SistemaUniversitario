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

        $pdf = Pdf::loadView('pdf.modulo-estadisticas', [
            'modulo'      => $modulo,
            'subtitulo'   => $subtitulo,
            'resumen'     => $resumen,
            'fechaInicio' => $fechaInicio,
            'fechaFin'    => $fechaFin,
            'periodo'     => $periodo,
        ]);

        $pdf->setPaper('A4', 'landscape');
        $pdf->setOptions([
            'isRemoteEnabled'      => true,
            'isHtml5ParserEnabled' => true,
            'defaultFont'          => 'DejaVu Sans',
        ]);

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
