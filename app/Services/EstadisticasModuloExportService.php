<?php

namespace App\Services;

use App\Exports\ModuloEstadisticasWordExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class EstadisticasModuloExportService
{
    public static function resolverCodigoPlantilla(string $modulo): string
    {
        $normalizado = Str::lower(Str::ascii(trim($modulo)));

        if (str_contains($normalizado, 'comedor')) {
            return 'comedor_estadisticas';
        }

        if (str_contains($normalizado, 'beca')) {
            return 'becas_estadisticas';
        }

        if (str_contains($normalizado, 'transporte')) {
            return 'transporte_estadisticas';
        }

        return 'general_estadisticas_modulo';
    }

    public static function calcularTotalRegistros(array $resumen): int|float|string
    {
        $clavesPrincipales = [
            'total_servicios',
            'total_registros',
            'total_atenciones',
            'total_solicitudes',
            'total_viajes',
            'total_citas',
            'total_platos',
            'total_raciones',
            'total_beneficiarios',
            'total',
        ];

        foreach ($clavesPrincipales as $clave) {
            if (array_key_exists($clave, $resumen) && is_scalar($resumen[$clave]) && is_numeric($resumen[$clave])) {
                return $resumen[$clave] + 0;
            }
        }

        foreach ($resumen as $clave => $valor) {
            if (
                is_scalar($valor)
                && is_numeric($valor)
                && str_starts_with((string) $clave, 'total_')
            ) {
                return $valor + 0;
            }
        }

        $suma = 0;
        foreach ($resumen as $clave => $valor) {
            if (!is_scalar($valor) || is_bool($valor) || !is_numeric($valor)) {
                continue;
            }

            $nombre = strtolower((string) $clave);
            if (
                str_contains($nombre, 'porcentaje')
                || str_contains($nombre, 'pct')
                || str_contains($nombre, 'tasa')
                || str_contains($nombre, 'promedio')
            ) {
                continue;
            }

            $num = $valor + 0;
            if (is_int($num) || floor((float) $num) == (float) $num) {
                $suma += (int) $num;
            }
        }

        return $suma;
    }

    public function pdf(
        string $modulo,
        string $subtitulo,
        array $resumen,
        string $fechaInicio,
        string $fechaFin,
        string $periodo = 'mensual'
    ): Response {
        ini_set('memory_limit', '512M');

        $codigoPlantilla = self::resolverCodigoPlantilla($modulo);
        $totalRegistros = self::calcularTotalRegistros($resumen);
        $tokensDoc = [
            'modulo' => $modulo,
            'modulo_nombre' => $modulo,
            'subtitulo' => $subtitulo,
            'periodo' => ucfirst($periodo ?: 'Mensual'),
            'fecha_inicio' => \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y'),
            'fecha_fin' => \Carbon\Carbon::parse($fechaFin)->format('d/m/Y'),
            'total_registros' => (string) $totalRegistros,
            'fecha_emision' => now()->format('d/m/Y H:i'),
        ];

        $pdf = Pdf::loadView('pdf.modulo-estadisticas', array_merge([
            'modulo' => $modulo,
            'subtitulo' => $subtitulo,
            'resumen' => $resumen,
            'fechaInicio' => $fechaInicio,
            'fechaFin' => $fechaFin,
            'periodo' => $periodo,
            'codigoPlantilla' => $codigoPlantilla,
        ], FormatoDocumentoService::datosVistaPdf($codigoPlantilla, $tokensDoc)));

        FormatoDocumentoService::prepararPdf($pdf, $codigoPlantilla);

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
