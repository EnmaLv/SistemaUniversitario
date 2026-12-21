@php
    $pacienteNombre = trim(($consulta->paciente->nombres_per ?? '') . ' ' . ($consulta->paciente->apellidos_per ?? ''));
    $medicoNombre = trim(($consulta->medico->nombres_per ?? '') . ' ' . ($consulta->medico->apellidos_per ?? ''));
    $cedula = $consulta->paciente->cedula_per ?? 'S/N';
    $numero = '#' . str_pad($consulta->id_cme, 5, '0', STR_PAD_LEFT);
    $fechaConsultaFmt = optional($consulta->fecha_cme)->format('d/m/Y') ?? now()->format('d/m/Y');
    $tokensDoc = [
        'paciente_nombre' => $pacienteNombre,
        'paciente_cedula' => $cedula,
        'cedula'          => $cedula,
        'numero'          => $numero,
        'medico_nombre'   => $medicoNombre,
        'fecha_consulta'  => $fechaConsultaFmt,
        'especialidad'    => optional($consulta->consultorio)->nombre_csr ?? 'Medicina General',
        'fecha_emision'   => $fechaConsultaFmt,
    ];
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Récipe Médico</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'salud_recipe'])
    <style>
        .folio-bar {
            text-align: right;
            margin-bottom: 10px;
        }

        .folio-box {
            display: inline-block;
            padding: 4px 10px;
            font-size: 10pt;
            font-weight: bold;
            border: 0.75pt solid #cbd5e1;
            color: #111111;
        }

        .folio-box span {
            display: block;
            font-size: 7pt;
            color: #666666;
            font-weight: normal;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 12px;
        }

        .info-row {
            display: table-row;
        }

        .info-cell {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            font-size: 9.5pt;
            line-height: 1.45;
            padding: 4px 10px 4px 0;
            color: #222222;
        }

        .info-cell + .info-cell {
            padding: 4px 0 4px 10px;
        }

        .info-cell strong.label {
            display: block;
            font-size: 8.5pt;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 0.75pt solid #cbd5e1;
            padding-bottom: 3px;
            margin-bottom: 5px;
            color: #111111;
        }

        .info-cell .field-name {
            color: #666666;
        }

        .info-cell .field-value {
            color: #111111;
            font-weight: bold;
        }

        .rx-header {
            border-bottom: 1pt solid #5a5a5a;
            padding-bottom: 3px;
            margin-bottom: 10px;
        }

        .rx-header h2 {
            margin: 0;
            font-size: 10.5pt;
            color: #222222;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .medication-list {
            width: 100%;
            margin: 0;
        }

        .medication-item {
            margin-bottom: 9px;
            padding-bottom: 8px;
            border-bottom: 0.75pt dashed #cbd5e1;
            page-break-inside: avoid;
        }

        .med-name {
            font-weight: bold;
            font-size: 10pt;
            color: #111111;
            line-height: 1.35;
        }

        .med-qty {
            font-weight: normal;
            font-size: 9.5pt;
            color: #333333;
        }

        .med-instructions {
            color: #333333;
            line-height: 1.4;
            font-size: 9pt;
            margin-top: 3px;
        }

        .med-instructions strong {
            color: #111111;
        }

        .med-note {
            display: block;
            margin-top: 3px;
            color: #444444;
            font-size: 8.5pt;
            font-style: italic;
        }

        .general-notes {
            margin-top: 10px;
            font-size: 9pt;
            color: #333333;
            line-height: 1.4;
        }

        .empty-rx {
            color: #666666;
            font-style: italic;
            text-align: center;
            margin-top: 14px;
            font-size: 9.5pt;
            padding: 14px;
            border: 0.75pt dashed #cbd5e1;
        }

        .signature-area {
            width: 100%;
            text-align: center;
            margin-top: 42px;
            margin-bottom: 12px;
            page-break-inside: avoid;
        }

        .signature-line {
            width: 220px;
            border-top: 1pt solid #111111;
            margin: 0 auto 5px auto;
        }

        .signature-text {
            font-size: 9pt;
            color: #222222;
            line-height: 1.35;
        }

        .signature-text strong {
            color: #111111;
            font-size: 9.5pt;
        }
    </style>
</head>

<body>
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'salud_recipe'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'salud_recipe', 'tokensDoc' => $tokensDoc ?? []])

    <main>
        <div class="folio-bar">
            <div class="folio-box">
                <span>Consulta N°</span>
                {{ $numero }}
            </div>
        </div>

        <div class="info-grid">
            <div class="info-row">
                <div class="info-cell">
                    <strong class="label">Datos del paciente</strong>
                    <span class="field-name">Nombre:</span>
                    <span class="field-value">{{ $consulta->paciente->nombres_per }}
                        {{ $consulta->paciente->apellidos_per }}</span><br>
                    <span class="field-name">Cédula/ID:</span>
                    <span class="field-value">{{ $consulta->paciente->cedula_per ?? 'S/N' }}</span><br>
                    <span class="field-name">Válido hasta:</span>
                    <span class="field-value">
                        @if (optional($consulta->receta)->fecha_vigencia_rme)
                            {{ \Carbon\Carbon::parse($consulta->receta->fecha_vigencia_rme)->format('d/m/Y') }}
                        @else
                            N/A
                        @endif
                    </span>
                </div>
                <div class="info-cell">
                    <strong class="label">Datos de la consulta</strong>
                    <span class="field-name">Médico:</span>
                    <span class="field-value">Dr(a). {{ $consulta->medico->nombres_per }}
                        {{ $consulta->medico->apellidos_per }}</span><br>
                    <span class="field-name">Consultorio:</span>
                    <span class="field-value">{{ optional($consulta->consultorio)->nombre_csr ?? 'Centro Médico' }}</span><br>
                    <span class="field-name">Atención:</span>
                    <span class="field-value">{{ optional($consulta->fecha_cme)->format('d/m/Y') }}</span>
                    <span class="field-name"> · Reg.:</span>
                    <span class="field-value">{{ optional($consulta->created_at)->format('d/m/Y') }}</span>
                </div>
            </div>
        </div>

        <div class="rx-header">
            <h2>Prescripción</h2>
        </div>

        <div class="medication-list">
            @if ($consulta->receta && $consulta->receta->detalles->count() > 0)
                @foreach ($consulta->receta->detalles as $detalle)
                    <div class="medication-item">
                        <div class="med-name">
                            &mdash; {{ optional($detalle->producto)->nombre_pdt ?? 'Producto no especificado' }}
                            <span class="med-qty">- {{ floatval($detalle->cantidad_prescrita_drm) }}
                                {{ mb_strtolower($detalle->unidad_prescrita_drm ?: (optional($detalle->unidad)->nombre_unm ?? 'unidad')) }}</span>
                        </div>
                        <div class="med-instructions">
                            <strong>Tomar / Aplicar:</strong> {{ $detalle->frecuencia_drm }}
                            @if ($detalle->fecha_inicio_drm && $detalle->fecha_fin_drm)
                                · <strong>Duración:</strong> {{ \Carbon\Carbon::parse($detalle->fecha_inicio_drm)->format('d/m/y') }} al {{ \Carbon\Carbon::parse($detalle->fecha_fin_drm)->format('d/m/y') }}
                            @endif
                            @if ($detalle->instrucciones_drm)
                                <span class="med-note"><strong>Nota:</strong> {{ $detalle->instrucciones_drm }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach

                @if (filled($consulta->receta->descripcion_rme))
                    <div class="general-notes">
                        <strong>Indicaciones:</strong> {{ $consulta->receta->descripcion_rme }}
                    </div>
                @endif
            @else
                <p class="empty-rx">
                    No hay medicamentos recetados registrados en esta consulta.
                </p>
            @endif
        </div>

        <div class="signature-area">
            <div class="signature-line"></div>
            <div class="signature-text">
                <strong>Dr(a). {{ $consulta->medico->nombres_per }}
                    {{ $consulta->medico->apellidos_per }}</strong><br>
                Firma y sello médico
            </div>
        </div>

        @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'salud_recipe', 'tokensDoc' => $tokensDoc ?? []])
    </main>
</body>

</html>
