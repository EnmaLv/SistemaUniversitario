<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Récipe Médico</title>
    <style>
        @page {
            margin: 8mm;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            background-color: #ffffff;
            margin: 0;
            padding: 0;
            color: #1a1a1a;
            font-size: 8pt;
        }

        .recipe-quadrant {
            position: relative;
            width: 98mm;
            height: 130mm;
            padding: 4mm 5mm 4mm 3mm;
            border-right: 1px dashed #cbd5e1;
            border-bottom: 1px dashed #cbd5e1;
            box-sizing: border-box;
            overflow: hidden;
        }

        .institutional-header {
            text-align: center;
            margin-bottom: 2mm;
        }

        .header-image {
            max-height: 32px;
            max-width: 100%;
            width: auto;
            height: auto;
            display: block;
            margin: 0 auto;
        }

        .document-header {
            display: table;
            width: 100%;
            margin-bottom: 2mm;
        }

        .document-header-left {
            display: table-cell;
            vertical-align: middle;
            text-align: left;
        }

        .document-header-left h3 {
            font-size: 9.5pt;
            margin: 0;
            font-weight: bold;
            color: #111111;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .document-header-left p {
            margin: 1px 0 0 0;
            font-size: 7pt;
            color: #555555;
        }

        .document-header-right {
            display: table-cell;
            vertical-align: middle;
            text-align: right;
        }

        .folio-box {
            display: inline-block;
            padding: 2px 5px;
            font-size: 8pt;
            font-weight: bold;
            border: 0.5pt solid #cbd5e1;
            color: #111111;
        }

        .folio-box span {
            display: block;
            font-size: 6.5pt;
            color: #666666;
            font-weight: normal;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 2.5mm;
        }

        .info-row {
            display: table-row;
        }

        .info-cell {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            font-size: 7.2pt;
            line-height: 1.35;
            padding: 1.5px 4px 1.5px 0;
            color: #222222;
        }

        .info-cell + .info-cell {
            padding: 1.5px 0 1.5px 4px;
        }

        .info-cell strong.label {
            display: block;
            font-size: 7pt;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 0.5pt solid #cbd5e1;
            padding-bottom: 1.5px;
            margin-bottom: 2px;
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
            border-bottom: 0.5pt solid #5a5a5a;
            padding-bottom: 1.5px;
            margin-bottom: 2mm;
        }

        .rx-header h2 {
            margin: 0;
            font-size: 8.5pt;
            color: #222222;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .medication-list {
            width: 100%;
            margin: 0;
        }

        .medication-item {
            margin-bottom: 3.5px;
            padding-bottom: 3px;
            border-bottom: 0.5pt dashed #cbd5e1;
        }

        .med-name {
            font-weight: bold;
            font-size: 8pt;
            color: #111111;
            line-height: 1.25;
        }

        .med-qty {
            font-weight: normal;
            font-size: 7.5pt;
            color: #333333;
        }

        .med-instructions {
            color: #333333;
            line-height: 1.25;
            font-size: 7.2pt;
            margin-top: 1px;
        }

        .med-instructions strong {
            color: #111111;
        }

        .med-note {
            display: block;
            margin-top: 1px;
            color: #444444;
            font-size: 7pt;
            font-style: italic;
        }

        .general-notes {
            margin-top: 3px;
            font-size: 7pt;
            color: #333333;
            line-height: 1.25;
        }

        .empty-rx {
            color: #666666;
            font-style: italic;
            text-align: center;
            margin-top: 4mm;
            font-size: 7.5pt;
            padding: 4mm;
            border: 0.5pt dashed #cbd5e1;
        }

        .quadrant-bottom {
            position: absolute;
            bottom: 4mm;
            left: 3mm;
            right: 5mm;
            text-align: center;
        }

        .signature-area {
            width: 100%;
            text-align: center;
            margin-bottom: 2mm;
        }

        .signature-line {
            width: 48mm;
            border-top: 0.75pt solid #111111;
            margin: 0 auto 2px auto;
        }

        .signature-text {
            font-size: 7pt;
            color: #222222;
            line-height: 1.25;
        }

        .signature-text strong {
            color: #111111;
            font-size: 7.5pt;
        }

        .footer {
            text-align: center;
            font-size: 6.5pt;
            color: #666666;
            border-top: 0.5pt solid #cbd5e1;
            padding-top: 2px;
        }

        .footer p {
            margin: 0;
        }

        .footer .footer-brand {
            color: #111111;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div class="recipe-quadrant">
        <div class="institutional-header">
            <img src="{{ public_path('img/CintilloUPTP.png') }}" class="header-image" alt="Encabezado Institucional">
        </div>

        <div class="document-header">
            <div class="document-header-left">
                <h3>Récipe Médico</h3>
                <p>Indicaciones y tratamiento farmacológico</p>
            </div>
            <div class="document-header-right">
                <div class="folio-box">
                    <span>Consulta N°</span>
                    #{{ str_pad($consulta->id_cme, 5, '0', STR_PAD_LEFT) }}
                </div>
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

        <div class="quadrant-bottom">
            <div class="signature-area">
                <div class="signature-line"></div>
                <div class="signature-text">
                    <strong>Dr(a). {{ $consulta->medico->nombres_per }}
                        {{ $consulta->medico->apellidos_per }}</strong><br>
                    Firma y sello médico
                </div>
            </div>

            <div class="footer">
                <p><span class="footer-brand">Servicio Médico Universitario</span> &middot; UPTP Juan Jesús Montilla</p>
            </div>
        </div>
    </div>
</body>

</html>
