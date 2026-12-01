<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Reporte Estadístico de {{ $modulo }}</title>
    <style>
        @page {
            margin: 30px 40px 60px 40px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background-color: #ffffff;
            margin: 0;
            padding: 0;
            color: #1f2937;
            font-size: 9.5px;
            line-height: 1.5;
        }

        .institutional-header {
            text-align: center;
            padding-top: 0;
            margin-bottom: 18px;
        }

        .header-image {
            max-height: 95px;
            width: 100%;
            object-fit: contain;
        }

        .document-title {
            text-align: left;
            margin-bottom: 4px;
        }

        .document-title h1 {
            font-size: 15px;
            margin: 0;
            font-weight: normal;
            color: #111827;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .document-title p {
            margin: 2px 0 0 0;
            font-size: 9px;
            color: #6b7280;
            letter-spacing: 0.3px;
        }

        .document-header-line {
            border-bottom: 1px solid #1f4e3d;
            margin-top: 8px;
            margin-bottom: 18px;
        }

        .metadata {
            margin-bottom: 20px;
        }

        .metadata table {
            width: 100%;
            border-collapse: collapse;
        }

        .metadata td {
            padding: 6px 12px 6px 0;
            font-size: 9px;
            vertical-align: top;
            border-right: 1px solid #e5e7eb;
        }

        .metadata td:last-child {
            border-right: none;
            padding-right: 0;
        }

        .metadata td:first-child {
            padding-left: 0;
        }

        .meta-label {
            display: block;
            font-size: 7.5px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #9ca3af;
            margin-bottom: 3px;
        }

        .meta-value {
            display: block;
            font-size: 10px;
            color: #111827;
        }

        .section-title {
            font-size: 8.5px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #1f4e3d;
            border-bottom: 1px solid #1f4e3d;
            padding-bottom: 4px;
            margin: 18px 0 12px 0;
        }

        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .kpi-table td {
            padding: 6px 12px 6px 0;
            vertical-align: top;
        }

        .kpi-label {
            display: block;
            font-size: 7.5px;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: #9ca3af;
            margin-bottom: 3px;
        }

        .kpi-value {
            display: block;
            font-size: 16px;
            color: #111827;
        }

        .dist-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .dist-table td {
            padding: 4px 6px 4px 0;
            font-size: 9px;
            vertical-align: middle;
        }

        .dist-label {
            width: 34%;
            color: #374151;
        }

        .dist-bar-cell {
            width: 52%;
        }

        .dist-bar-bg {
            width: 100%;
            height: 6px;
            background-color: #f3f4f6;
            border-radius: 2px;
            overflow: hidden;
        }

        .dist-bar-fill {
            height: 6px;
            background-color: #1f4e3d;
        }

        .dist-val {
            width: 14%;
            text-align: right;
            color: #111827;
            font-weight: bold;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }

        .data-table th {
            text-align: left;
            font-size: 7.5px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #6b7280;
            border-bottom: 1px solid #d1d5db;
            padding: 6px 4px;
        }

        .data-table td {
            padding: 5px 4px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 9px;
            color: #1f2937;
        }

        .data-table td.num {
            text-align: right;
            font-weight: bold;
            color: #111827;
        }

        .signatures {
            margin-top: 38px;
            page-break-inside: avoid;
        }

        .signatures table {
            width: 100%;
            border-collapse: collapse;
        }

        .signatures td {
            width: 50%;
            text-align: center;
            padding: 0 28px;
            vertical-align: top;
        }

        .signature-line {
            border-top: 1px solid #374151;
            width: 75%;
            margin: 0 auto 6px auto;
        }

        .signature-name {
            font-size: 9.5px;
            font-weight: bold;
            color: #111827;
        }

        .signature-role {
            font-size: 7.5px;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: #9ca3af;
            margin-top: 2px;
        }

        .footer {
            position: fixed;
            bottom: -40px;
            left: 0;
            right: 0;
            height: 28px;
            border-top: 1px solid #e5e7eb;
            padding-top: 6px;
            font-size: 7.5px;
            color: #9ca3af;
        }

        .footer table {
            width: 100%;
            border-collapse: collapse;
        }

        .footer td.left {
            text-align: left;
        }

        .footer td.right {
            text-align: right;
        }

        .page-num:before {
            content: counter(page);
        }
    </style>
</head>

<body>
    <div class="institutional-header">
        @php
            $encabezadoPath = public_path('img/encabezado.png');
            $cintilloBase64 = file_exists($encabezadoPath)
                ? 'data:image/png;base64,' . base64_encode(file_get_contents($encabezadoPath))
                : null;
        @endphp
        @if ($cintilloBase64)
            <img src="{{ $cintilloBase64 }}" class="header-image" alt="Encabezado Institucional">
        @endif
    </div>

    <div class="document-title">
        <h1>REPORTE ESTADÍSTICO</h1>
        <p>{{ $subtitulo }}</p>
    </div>
    <div class="document-header-line"></div>

    <div class="metadata">
        <table>
            <tr>
                <td style="width: 32%;">
                    <span class="meta-label">PERÍODO</span>
                    <span class="meta-value">{{ \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') }}</span>
                </td>
                <td style="width: 22%;">
                    <span class="meta-label">TIPO</span>
                    <span class="meta-value">{{ ucfirst($periodo ?? 'Mensual') }}</span>
                </td>
                <td style="width: 22%;">
                    <span class="meta-label">ALCANCE</span>
                    <span class="meta-value">Completo</span>
                </td>
                <td style="width: 24%;">
                    <span class="meta-label">GENERADO</span>
                    <span class="meta-value">{{ now()->format('d/m/Y H:i') }}</span>
                </td>
            </tr>
        </table>
    </div>

    @php
        $scalars = [];
        $distributions = [];
        foreach ($resumen as $key => $value) {
            if (is_array($value)) {
                $distributions[$key] = $value;
            } elseif (is_scalar($value) || $value === null) {
                $scalars[$key] = $value ?? 0;
            }
        }
        $kpis = array_slice($scalars, 0, 6, true);
        $formatLabel = fn(string $k) => ucfirst(str_replace('_', ' ', $k));
    @endphp

    @if (!empty($kpis))
        <div class="section-title">RESUMEN EJECUTIVO</div>
        <table class="kpi-table">
            <tr>
                @foreach ($kpis as $key => $val)
                    <td style="width: {{ round(100 / count($kpis), 2) }}%;">
                        <span class="kpi-label">{{ strtoupper($formatLabel($key)) }}</span>
                        <span class="kpi-value">{{ is_bool($val) ? ($val ? 'Sí' : 'No') : $val }}</span>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    @foreach ($distributions as $distKey => $items)
        <div class="section-title">{{ strtoupper($formatLabel($distKey)) }}</div>
        @if (empty($items))
            <p style="color: #9ca3af; font-style: italic; margin: 4px 0 12px 0;">Sin datos registrados en el período.</p>
        @else
            @php
                $numericItems = array_filter($items, fn($v) => is_numeric($v));
                $maxVal = !empty($numericItems) ? max(1, max($numericItems)) : 1;
            @endphp
            @if (count($numericItems) === count($items))
                <table class="dist-table">
                    @foreach ($items as $itemKey => $itemVal)
                        <tr>
                            <td class="dist-label">{{ $itemKey }}</td>
                            <td class="dist-bar-cell">
                                <div class="dist-bar-bg">
                                    <div class="dist-bar-fill" style="width: {{ min(100, round(($itemVal / $maxVal) * 100, 1)) }}%;"></div>
                                </div>
                            </td>
                            <td class="dist-val">{{ $itemVal }}</td>
                        </tr>
                    @endforeach
                </table>
            @else
                @php
                    $firstItem = reset($items);
                    $isUniformAssoc = is_array($firstItem) && !empty($firstItem) && collect($items)->every(fn($v) => is_array($v) && array_keys($v) === array_keys($firstItem));
                    $subCols = $isUniformAssoc ? array_keys($firstItem) : [];
                @endphp
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Concepto</th>
                            @if ($isUniformAssoc)
                                @foreach ($subCols as $col)
                                    <th style="text-align: right;">{{ $formatLabel((string) $col) }}</th>
                                @endforeach
                            @else
                                <th style="text-align: right;">Valor</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $itemKey => $itemVal)
                            <tr>
                                <td>{{ is_string($itemKey) ? $itemKey : ($itemVal['nombre'] ?? $itemVal['label'] ?? $itemKey) }}</td>
                                @if ($isUniformAssoc && is_array($itemVal))
                                    @foreach ($subCols as $col)
                                        <td class="num">{{ is_array($itemVal[$col] ?? null) ? implode(' · ', array_map(fn($k, $v) => "{$k}: {$v}", array_keys($itemVal[$col]), $itemVal[$col])) : ($itemVal[$col] ?? 0) }}</td>
                                    @endforeach
                                @elseif (is_array($itemVal))
                                    <td class="num">{{ implode(' · ', array_map(fn($k, $v) => "{$k}: " . (is_array($v) ? implode(', ', $v) : $v), array_keys($itemVal), $itemVal)) }}</td>
                                @else
                                    <td class="num">{{ $itemVal }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @endif
    @endforeach

    @if (!empty($scalars))
        <div class="section-title">MÉTRICAS DETALLADAS</div>
        <table class="data-table">
            <tbody>
                @foreach ($scalars as $key => $val)
                    <tr>
                        <td>{{ $formatLabel($key) }}</td>
                        <td class="num">{{ is_bool($val) ? ($val ? 'Sí' : 'No') : $val }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="signatures">
        <table>
            <tr>
                <td>
                    <div class="signature-line"></div>
                    <div class="signature-name">Coordinación de {{ $modulo }}</div>
                    <div class="signature-role">Sello y firma</div>
                </td>
                <td>
                    <div class="signature-line"></div>
                    <div class="signature-name">Dirección de Bienestar Estudiantil</div>
                    <div class="signature-role">Sello y firma</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        <table>
            <tr>
                <td class="left">
                    UPTP · Reporte Estadístico del Módulo {{ $modulo }} · {{ now()->format('d/m/Y H:i') }}
                </td>
                <td class="right">
                    Página <span class="page-num"></span>
                </td>
            </tr>
        </table>
    </div>
</body>

</html>
