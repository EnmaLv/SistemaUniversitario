<?php

namespace App\Exports\Historias;

use App\Models\salud\CitaNotaEvolucion;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\SimpleType\Jc;
use Carbon\Carbon;
use Illuminate\Support\Str;

class WordExport
{
    public static function generateExpedienteGeneral($paciente, $seccionesPersonalizadas, $enfermedadesVinculadas)
    {
        $phpWord = new PhpWord();
        $historia = null;
        try {
            $pacUserId = $paciente->id_use ?? $paciente->id ?? null;
            if ($pacUserId) {
                $historia = \App\Models\salud\HistoriaClinica::where('paciente_use_id', $pacUserId)->first();
            }
        } catch (\Throwable $e) {
            $historia = null;
        }
        $pacienteCedula = optional($paciente->persona)->cedula_per ?? ($paciente->cedula_per ?? $paciente->cedula ?? '—');
        $pacienteNombre = trim((optional($paciente->persona)->nombres_per ?? '') . ' ' . (optional($paciente->persona)->apellidos_per ?? '')) ?: ($paciente->name ?? '');
        $tokensDoc = [
            'numero_historia' => 'HC-' . ($historia->id_hcl ?? $paciente->id_use ?? '01'),
            'paciente_nombre' => $pacienteNombre,
            'paciente_cedula' => $pacienteCedula,
            'fecha_apertura'  => isset($historia->created_at) ? Carbon::parse($historia->created_at)->format('d/m/Y') : now()->format('d/m/Y'),
            'fecha_emision'   => now()->format('d/m/Y'),
        ];
        $cfg = \App\Services\FormatoDocumentoService::configurarPhpWord(
            $phpWord,
            'psicologia_historia_reporte',
            $tokensDoc
        );
        $section = $cfg['section'];
        $plantilla = $cfg['plantilla'];

        self::fillExpedienteGeneralWordSection($section, $paciente, $seccionesPersonalizadas, $enfermedadesVinculadas);

        \App\Services\FormatoDocumentoService::cerrarPhpWord($section, $plantilla, $tokensDoc);

        $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
        $fileName = 'Expediente_General_' . Str::slug($paciente->name) . '.docx';
        $tempFile = \App\Support\Archivos\Temporales::ruta($fileName);
        $objWriter->save($tempFile);

        return $tempFile;
    }

    public static function generateExpedienteCompleto($paciente, $historia, $seccionesPersonalizadas, $enfermedadesVinculadas, $citasSeleccionadas, $stats, $psicologoName)
    {
        $phpWord = new PhpWord();
        $pacienteCedula = optional($paciente->persona)->cedula_per ?? ($paciente->cedula_per ?? $paciente->cedula ?? '—');
        $pacienteNombre = trim((optional($paciente->persona)->nombres_per ?? '') . ' ' . (optional($paciente->persona)->apellidos_per ?? '')) ?: ($paciente->name ?? '');
        $tokensDoc = [
            'numero_historia'  => 'HC-' . ($historia->id_hcl ?? $paciente->id_use ?? '01'),
            'paciente_nombre'  => $pacienteNombre,
            'paciente_cedula'  => $pacienteCedula,
            'psicologo_nombre' => $psicologoName ?? '',
            'fecha_apertura'   => isset($historia->created_at) ? Carbon::parse($historia->created_at)->format('d/m/Y') : now()->format('d/m/Y'),
            'fecha_emision'    => now()->format('d/m/Y'),
        ];
        $cfg = \App\Services\FormatoDocumentoService::configurarPhpWord(
            $phpWord,
            'psicologia_historia_expediente',
            $tokensDoc
        );
        $section = $cfg['section'];
        $plantilla = $cfg['plantilla'];

        self::fillExpedienteGeneralWordSection($section, $paciente, $seccionesPersonalizadas, $enfermedadesVinculadas);
        $section->addPageBreak();

        $headerStyle = ['bold' => true, 'size' => 18, 'color' => '111827']; 
        $subHeaderStyle = ['bold' => true, 'size' => 10, 'color' => '4B5563']; 
        $section->addText('NOTAS DE EVOLUCIÓN', $headerStyle, ['alignment' => 'center']);
        $section->addText('Dr. ' . mb_strtoupper($psicologoName) . ' | Psicólogo', $subHeaderStyle, ['alignment' => 'center']);
        $section->addText('', [], []);
        
        self::fillCronologiaSection($section, $citasSeleccionadas);

        \App\Services\FormatoDocumentoService::cerrarPhpWord($section, $plantilla, $tokensDoc);

        $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
        $fileName = 'Expediente_Completo_' . Str::slug($paciente->name) . '.docx';
        $tempFile = \App\Support\Archivos\Temporales::ruta($fileName);
        $objWriter->save($tempFile);

        return $tempFile;
    }

    public static function generateEvolucion($citasSeleccionadas, $paciente, $historia, $stats, $psicologoName, $tempPath)
    {
        $phpWord = new PhpWord();
        $citasCol = collect($citasSeleccionadas);
        $primeraCita = $citasCol->first();
        $ultimaCita = $citasCol->last();
        $fechaSesion = $citasCol->count() === 1 && !empty($primeraCita?->fecha_cps)
            ? Carbon::parse($primeraCita->fecha_cps)->format('d/m/Y')
            : (!empty($primeraCita?->fecha_cps) && !empty($ultimaCita?->fecha_cps)
                ? Carbon::parse($primeraCita->fecha_cps)->format('d/m/Y') . ' al ' . Carbon::parse($ultimaCita->fecha_cps)->format('d/m/Y')
                : now()->format('d/m/Y'));
        $pacienteCedula = optional($paciente->persona)->cedula_per ?? ($paciente->cedula_per ?? $paciente->cedula ?? '—');
        $pacienteNombre = trim((optional($paciente->persona)->nombres_per ?? '') . ' ' . (optional($paciente->persona)->apellidos_per ?? '')) ?: ($paciente->name ?? '');
        $tokensDoc = [
            'numero_sesion'    => (string) $citasCol->count(),
            'fecha_sesion'     => $fechaSesion,
            'numero_historia'  => 'HC-' . ($historia->id_hcl ?? $paciente->id_use ?? '01'),
            'paciente_nombre'  => $pacienteNombre,
            'paciente_cedula'  => $pacienteCedula,
            'psicologo_nombre' => $psicologoName ?? '',
            'fecha_apertura'   => isset($historia->created_at) ? Carbon::parse($historia->created_at)->format('d/m/Y') : now()->format('d/m/Y'),
            'fecha_emision'    => now()->format('d/m/Y'),
        ];
        $cfg = \App\Services\FormatoDocumentoService::configurarPhpWord(
            $phpWord,
            'psicologia_historia_evolucion',
            $tokensDoc
        );
        $section = $cfg['section'];
        $plantilla = $cfg['plantilla'];

        $subHeaderStyle = ['bold' => true, 'size' => 10, 'color' => '4B5563'];
        $section->addText('Dr. ' . mb_strtoupper($psicologoName) . ' | Psicólogo', $subHeaderStyle, ['alignment' => 'center']);
        $section->addText('', [], []);
        $titleStyle = ['bold' => true, 'size' => 13, 'color' => '111827'];
        $section->addText(mb_strtoupper($paciente->name), $titleStyle);
        $section->addText('Sesiones: ' . $stats['realizadas'] . '  |  N° Expediente: ' . $historia->id_hcl, ['bold' => true, 'size' => 10, 'color' => '374151']); // Gray 700
        $section->addText('', [], []);


        $section->addText('NOTAS DE SESIÓN - CRONOLOGÍA', ['bold' => true, 'size' => 12, 'color' => '111827']); // Almost black

        self::fillCronologiaSection($section, $citasSeleccionadas);

        \App\Services\FormatoDocumentoService::cerrarPhpWord($section, $plantilla, $tokensDoc);

        $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
        $objWriter->save($tempPath);

        return $tempPath;
    }

    private static function fillExpedienteGeneralWordSection($section, $paciente, $seccionesPersonalizadas, $enfermedadesVinculadas)
    {
        $section->addText('Paciente: ' . $paciente->name, ['bold' => true, 'size' => 12, 'color' => '374151'], ['alignment' => 'center']);
        $section->addTextBreak(1);

        $section->addText('Datos Personales', ['bold' => true, 'size' => 14, 'color' => '111827']);
        $persona = $paciente->persona;
        $pnf = $persona?->personaPnf->first()?->pnf?->nombre_prg;
        $infoTable = $section->addTable(['borderSize' => 0]);
        $infoTable->addRow();
        $infoTable->addCell(4500)->addText('Cédula: ' . ($persona->cedula_per ?? 'N/A'), ['size' => 10, 'color' => '374151']);
        $infoTable->addCell(4500)->addText('Edad: ' . (!empty($persona?->fecha_nacimiento_per) ? Carbon::parse($persona->fecha_nacimiento_per)->age . ' años' : 'N/A'), ['size' => 10, 'color' => '374151']);
        $infoTable->addRow();
        $infoTable->addCell(4500)->addText('Teléfono: ' . ($persona->telefono_per ?? 'N/A'), ['size' => 10, 'color' => '374151']);
        $infoTable->addCell(4500)->addText('Carrera/PNF: ' . ($pnf ?? 'N/A'), ['size' => 10, 'color' => '374151']);
        $section->addTextBreak(1);

        $apaStyle = ['indentation' => ['firstLine' => 720], 'alignment' => Jc::BOTH, 'lineHeight' => 1.5];

        foreach ($seccionesPersonalizadas as $seccion) {
            $section->addText(htmlspecialchars($seccion->titulo_hsp), ['bold' => true, 'size' => 14, 'color' => '111827']);
            if ($seccion->descripcion_general_hsp) {
                $section->addText(htmlspecialchars($seccion->descripcion_general_hsp), ['italic' => true, 'color' => '6B7280'], $apaStyle);
            }
            foreach ($seccion->segmentos as $segmento) {
                $section->addText(htmlspecialchars($segmento->titulo_hsm . ':'), ['bold' => true, 'color' => '374151']);
                $textoPlano = strip_tags($segmento->contenido_hsm ?? 'Sin contenido registrado.');
                $section->addText(htmlspecialchars($textoPlano), ['color' => '4B5563'], $apaStyle);
                $section->addTextBreak(1);
            }
            $section->addTextBreak(1);
        }
    }

    private static function fillCronologiaSection($section, $citasSeleccionadas)
    {
        $citasCol = collect($citasSeleccionadas);
        $sinPrecargaIds = $citasCol
            ->filter(fn ($c) => !isset($c->campos_dinamicos) && !empty($c->id_cps))
            ->pluck('id_cps')
            ->all();
        $camposPorCita = !empty($sinPrecargaIds)
            ? CitaNotaEvolucion::obtenerPorCitas($sinPrecargaIds)
            : collect();

        $sesionNum = 0;
        foreach ($citasSeleccionadas as $cita) {
            $sesionNum++;
            $fechaStr = $cita->fecha_cps ? $cita->fecha_cps->format('d M Y') : 'Sin fecha';
            $motivo = $cita->motivo_cps ?? 'Consulta General';

            $section->addText('');
            $section->addText('Sesión No. ' . $sesionNum . ' - ' . $motivo . ' (' . $fechaStr . ')', ['bold' => true, 'size' => 11, 'color' => '374151']);

            $notasData = null;
            if ($cita->notas_cps) {
                $notasData = json_decode($cita->notas_cps, true);
                if (json_last_error() !== JSON_ERROR_NONE) $notasData = null;
            }

            $apaStyle = [
                'alignment' => Jc::BOTH,
                'indentation' => ['firstLine' => 720],
                'lineHeight' => 2.0,
                'spaceAfter' => 120
            ];

            $labelFont = ['bold' => true, 'size' => 10, 'color' => '111827'];
            $bodyFont = ['size' => 10, 'color' => '374151'];

            if ($notasData && is_array($notasData)) {
                $camposDinamicos = $cita->campos_dinamicos ?? $camposPorCita->get($cita->id_cps, collect());
                
                foreach($camposDinamicos as $campo) {
                    if (!empty(trim($campo->contenido_cno ?? ''))) {
                        $run = $section->addTextRun($apaStyle);
                        $run->addText(htmlspecialchars($campo->titulo_cne . ': '), $labelFont);
                        $run->addText(htmlspecialchars(trim($campo->contenido_cno)), $bodyFont);
                    }
                }

                if (!empty($notasData['avance_estado'])) {
                    $run = $section->addTextRun($apaStyle);
                    $run->addText('Avance: ', $labelFont);
                    $avanceStr = ucfirst(str_replace('_', ' ', $notasData['avance_estado']));
                    if (!empty($notasData['avance_detalle'])) {
                        $avanceStr .= ' - ' . $notasData['avance_detalle'];
                    }
                    $run->addText(htmlspecialchars($avanceStr), $bodyFont);
                }
            } else {
                $run = $section->addTextRun($apaStyle);
                $run->addText(htmlspecialchars($cita->notas_limpias ?? 'Sin notas registradas.'), ['size' => 10, 'color' => '6B7280', 'italic' => true]);
            }
        }
    }
}
