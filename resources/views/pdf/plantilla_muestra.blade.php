<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Vista Previa · {{ $plantillaDoc->nombre_pld }}</title>
    @include('pdf.partials.estilo-institucional')
    <style>
        .preview-badge {
            display: inline-block;
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: {{ $formatoGlobal->color_acento_fig ?: '#991b1b' }};
            border: 1px solid {{ $formatoGlobal->color_acento_fig ?: '#991b1b' }};
            padding: 1mm 2.5mm;
            margin-bottom: 3mm;
        }
        .preview-bd-box {
            border: 1px solid #d1d5db;
            background-color: #f9fafb;
            padding: 3.5mm 4mm;
            margin: 3.5mm 0;
        }
        .preview-bd-title {
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
            color: {{ $formatoGlobal->color_acento_fig ?: '#991b1b' }};
            margin: 0 0 2mm 0;
        }
        .preview-bd-desc {
            font-size: 8.5pt;
            color: #4b5563;
            margin: 0 0 3mm 0;
        }
        .preview-bd-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            background-color: #ffffff;
        }
        .preview-bd-table th {
            background-color: {{ $formatoGlobal->color_acento_fig ?: '#991b1b' }};
            color: #ffffff;
            text-align: left;
            padding: 1.8mm 2.5mm;
            font-weight: bold;
            border: 1px solid #d1d5db;
        }
        .preview-bd-table td {
            padding: 1.6mm 2.5mm;
            border: 1px solid #e5e7eb;
            color: #1f2937;
        }
        .preview-token {
            font-family: monospace;
            font-size: 8pt;
            color: #374151;
        }
    </style>
</head>
<body>
    @include('pdf.partials.cintillo-pie')

    <div class="preview-badge">
        Vista Previa de Plantilla · {{ $plantillaDoc->codigo_pld }}
    </div>

    @php
        $bloquesOrdenados = $plantillaDoc->bloques_json_pld ?? [];
        $renderizoDatosBd = false;
        $renderizoCierreFirmas = false;
    @endphp

    @if(!empty($bloquesOrdenados))
        @foreach($bloquesOrdenados as $bloque)
            @php
                $tipoBloque = $bloque['tipo'] ?? '';
                $visibleBloque = (bool) ($bloque['visible'] ?? true);
            @endphp

            @if($tipoBloque === 'titulo' && $visibleBloque)
                @include('pdf.partials.encabezado-plantilla', [
                    'soloParte' => 'titulo',
                    'usarEjemplos' => true,
                ])
            @elseif($tipoBloque === 'parrafo_intro' && $visibleBloque)
                @include('pdf.partials.encabezado-plantilla', [
                    'soloParte' => 'intro',
                    'usarEjemplos' => true,
                ])
            @elseif($tipoBloque === 'datos_bd')
                @php $renderizoDatosBd = true; @endphp
                <div class="preview-bd-box">
                    <div class="preview-bd-title">Vista Previa de Datos del Sistema (Base de Datos)</div>
                    <p class="preview-bd-desc">
                        Bloque protegido generado automáticamente al emitir <strong>{{ $plantillaDoc->nombre_pld }}</strong>.
                        Los siguientes campos dinámicos están disponibles para interpolación en textos personalizados:
                    </p>
                    <table class="preview-bd-table">
                        <thead>
                            <tr>
                                <th style="width: 34%;">Campo</th>
                                <th style="width: 28%;">Token</th>
                                <th style="width: 38%;">Valor de Ejemplo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($plantillaDoc->campos_bd_json_pld ?? [] as $campo)
                                <tr>
                                    <td>{{ $campo['etiqueta'] ?? '-' }}</td>
                                    <td class="preview-token">&#123;&#123;{{ $campo['token'] ?? '' }}&#125;&#125;</td>
                                    <td>{{ $campo['ejemplo'] ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" style="text-align: center; color: #6b7280;">
                                        Datos tabulares generados dinámicamente desde la base de datos.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @elseif($tipoBloque === 'parrafo' && $visibleBloque)
                @php
                    $contenidoParrafo = \App\Services\FormatoDocumentoService::interpolarTexto(
                        (string) ($bloque['contenido'] ?? ''),
                        $tokensDoc ?? [],
                        $plantillaDoc,
                        true
                    );
                    $alineacionParrafo = in_array($bloque['alineacion'] ?? 'left', ['left', 'center', 'right', 'justify'], true)
                        ? $bloque['alineacion']
                        : 'left';
                    $offsetParrafoMm = (int) ($bloque['offset_x_mm'] ?? 0);
                    $offsetStyleParrafo = '';
                    if ($offsetParrafoMm > 0) {
                        $offsetStyleParrafo = "padding-left: {$offsetParrafoMm}mm;";
                    } elseif ($offsetParrafoMm < 0) {
                        $offsetStyleParrafo = 'padding-right: ' . abs($offsetParrafoMm) . 'mm;';
                    }
                @endphp
                @if($contenidoParrafo !== '')
                    <div class="pld-custom-block" style="text-align: {{ $alineacionParrafo }}; {{ $offsetStyleParrafo }}">
                        {!! nl2br(e($contenidoParrafo)) !!}
                    </div>
                @endif
            @elseif($tipoBloque === 'firmas')
                @php $renderizoCierreFirmas = true; @endphp
                @include('pdf.partials.cierre-firmas-plantilla', [
                    'soloParte' => 'cierre_firmas',
                    'usarEjemplos' => true,
                ])
            @endif
        @endforeach

        @if(!$renderizoDatosBd)
            <div class="preview-bd-box">
                <div class="preview-bd-title">Vista Previa de Datos del Sistema (Base de Datos)</div>
                <p class="preview-bd-desc">Contenido principal generado desde base de datos para {{ $plantillaDoc->nombre_pld }}.</p>
            </div>
        @endif

        @if(!$renderizoCierreFirmas)
            @include('pdf.partials.cierre-firmas-plantilla', [
                'soloParte' => 'cierre_firmas',
                'usarEjemplos' => true,
            ])
        @endif
    @else
        @include('pdf.partials.encabezado-plantilla', ['usarEjemplos' => true])

        <div class="preview-bd-box">
            <div class="preview-bd-title">Vista Previa de Datos del Sistema (Base de Datos)</div>
            <p class="preview-bd-desc">Contenido principal generado desde base de datos para {{ $plantillaDoc->nombre_pld }}.</p>
        </div>

        @include('pdf.partials.cierre-firmas-plantilla', ['usarEjemplos' => true])
    @endif
</body>
</html>
