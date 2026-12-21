<?php

namespace App\Exports;

use App\Services\EstadisticasModuloExportService;
use App\Services\FormatoDocumentoService;
use Carbon\Carbon;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

class ModuloEstadisticasWordExport
{
    public static function generate(
        string $modulo,
        array $resumen,
        $fechaInicio,
        $fechaFin,
        string $periodo = 'mensual'
    ): string {
        $phpWord = new PhpWord();
        $codigoPlantilla = EstadisticasModuloExportService::resolverCodigoPlantilla($modulo);
        $totalRegistros = EstadisticasModuloExportService::calcularTotalRegistros($resumen);
        $tokensDoc = [
            'modulo' => $modulo,
            'modulo_nombre' => $modulo,
            'periodo' => ucfirst($periodo ?: 'Mensual'),
            'fecha_inicio' => Carbon::parse($fechaInicio)->format('d/m/Y'),
            'fecha_fin' => Carbon::parse($fechaFin)->format('d/m/Y'),
            'total_registros' => (string) $totalRegistros,
            'fecha_emision' => now()->format('d/m/Y H:i'),
        ];

        $cfg = FormatoDocumentoService::configurarPhpWord(
            $phpWord,
            $codigoPlantilla,
            $tokensDoc
        );
        $section = $cfg['section'];
        $plantilla = $cfg['plantilla'];

        // Metadatos
        $filterStyle      = ['bold' => true, 'size' => 11, 'color' => '1B1B1B'];
        $filterValueStyle = ['size' => 11, 'color' => '334155'];

        $run = $section->addTextRun();
        $run->addText('Período (' . ucfirst($periodo ?: 'Mensual') . '): ', $filterStyle);
        $run->addText(
            Carbon::parse($fechaInicio)->format('d/m/Y') . ' al ' . Carbon::parse($fechaFin)->format('d/m/Y'),
            $filterValueStyle
        );

        $run = $section->addTextRun();
        $run->addText('Alcance: ', $filterStyle);
        $run->addText('Completo', $filterValueStyle);

        $section->addTextBreak(1);

        // Tabla de resumen detallado
        $section->addText('RESUMEN DETALLADO DE ESTADÍSTICAS', ['bold' => true, 'size' => 13, 'color' => '800000']);

        $tableStyle = ['borderSize' => 6, 'borderColor' => 'E2E8F0', 'cellMargin' => 60];
        $phpWord->addTableStyle('ResumenTable', $tableStyle);
        $table = $section->addTable('ResumenTable');

        $labelStyle   = ['bold' => true, 'size' => 10, 'color' => '1E293B'];
        $valStyle     = ['size' => 10, 'color' => '334155'];
        $sectionStyle = ['bold' => true, 'size' => 10, 'color' => '800000'];

        $formatLabel = fn(string $k) => ucfirst(str_replace('_', ' ', $k));

        foreach ($resumen as $key => $value) {
            if (is_array($value)) {
                $table->addRow();
                $cell = $table->addCell(9000, ['gridSpan' => 2, 'bgColor' => 'F8FAFC']);
                $cell->addText($formatLabel($key), $sectionStyle);

                if (empty($value)) {
                    $table->addRow();
                    $table->addCell(6000)->addText('- Sin datos registrados', $valStyle);
                    $table->addCell(3000)->addText('0', $valStyle);
                } else {
                    foreach ($value as $subKey => $subVal) {
                        $table->addRow();
                        $labelText = is_string($subKey) ? "- {$subKey}" : '- ' . ($subVal['nombre'] ?? $subVal['label'] ?? $subKey);
                        $valText   = is_array($subVal)
                            ? implode(', ', array_map(fn($k, $v) => "{$k}: " . (is_array($v) ? implode(', ', $v) : $v), array_keys($subVal), $subVal))
                            : (string) $subVal;
                        $table->addCell(6000)->addText($labelText, $valStyle);
                        $table->addCell(3000)->addText($valText, $valStyle);
                    }
                }
            } else {
                $table->addRow();
                $table->addCell(6000)->addText($formatLabel($key) . ':', $labelStyle);
                $valText = is_bool($value) ? ($value ? 'Sí' : 'No') : (string) ($value ?? 0);
                $table->addCell(3000)->addText($valText, $valStyle);
            }
        }

        FormatoDocumentoService::cerrarPhpWord($section, $plantilla, $tokensDoc);

        $tempFile = tempnam(sys_get_temp_dir(), 'word_est_') . '.docx';
        $writer   = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tempFile);

        return $tempFile;
    }
}
