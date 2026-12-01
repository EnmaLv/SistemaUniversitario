<?php

namespace App\Exports;

use Carbon\Carbon;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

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
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection([
            'marginTop'    => 1440,
            'marginBottom' => 1440,
            'marginLeft'   => 1440,
            'marginRight'  => 1440,
        ]);

        // Header / Footer Institucional
        $header = $section->addHeader();
        if (file_exists(public_path('img/encabezado.png'))) {
            $header->addImage(public_path('img/encabezado.png'), ['width' => 450, 'alignment' => Jc::CENTER]);
        }

        $footer = $section->addFooter();
        if (file_exists(public_path('img/pie.png'))) {
            $footer->addImage(public_path('img/pie.png'), ['width' => 450, 'alignment' => Jc::CENTER]);
        }

        // Título
        $titleStyle    = ['bold' => true, 'size' => 18, 'color' => '0F172A'];
        $subtitleStyle = ['bold' => true, 'size' => 12, 'color' => '64748B'];

        $section->addText('REPORTE ESTADÍSTICO DE ' . mb_strtoupper($modulo), $titleStyle, ['alignment' => Jc::CENTER]);
        $section->addText("Módulo {$modulo} — Coordinación de Bienestar Estudiantil", $subtitleStyle, ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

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

        $tempFile = tempnam(sys_get_temp_dir(), 'word_est_') . '.docx';
        $writer   = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tempFile);

        return $tempFile;
    }
}
