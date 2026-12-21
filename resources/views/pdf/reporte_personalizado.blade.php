@php
    $formatoGlobal = $formatoGlobal ?? \App\Services\FormatoDocumentoService::formatoGlobal();
    $tokensDoc = $tokensDoc ?? [];
    $usarEjemplos = $usarEjemplos ?? false;
    $columnasActivas = $columnasActivas ?? [];
    $filas = $filas ?? [];
    $totales = $totales ?? [];
    $mostrarIndice = $mostrarIndice ?? true;
    $mostrarTotales = $mostrarTotales ?? true;
    $accentColor = $formatoGlobal->color_acento_fig ?: '#991b1b';

    $haySumables = false;
    foreach ($columnasActivas as $col) {
        if (!empty($col['sumable'])) {
            $haySumables = true;
            break;
        }
    }
    $colspanVacio = count($columnasActivas) + ($mostrarIndice ? 1 : 0);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $plantillaDoc->nombre_pld ?? 'Reporte Personalizado' }}</title>
    @include('pdf.partials.estilo-institucional')
    <style>
        .rep-custom-table-wrap {
            margin: 3mm 0 4mm 0;
        }
        .rep-custom-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            background-color: #ffffff;
        }
        .rep-custom-table thead {
            display: table-header-group;
        }
        .rep-custom-table tr {
            page-break-inside: avoid;
        }
        .rep-custom-table th {
            background-color: {{ $accentColor }};
            color: #ffffff;
            font-weight: bold;
            padding: 2mm 2.2mm;
            border: 1px solid #d1d5db;
            font-size: 8.5pt;
        }
        .rep-custom-table td {
            padding: 1.7mm 2.2mm;
            border: 1px solid #e5e7eb;
            color: #1f2937;
            vertical-align: top;
        }
        .rep-custom-table tbody tr.rep-row-alt td {
            background-color: #f9fafb;
        }
        .rep-custom-table tfoot td {
            background-color: #f3f4f6;
            color: #111827;
            font-weight: bold;
            border-top: 1.5px solid {{ $accentColor }};
            padding: 1.8mm 2.2mm;
        }
        .rep-custom-empty {
            text-align: center;
            color: #6b7280;
            font-style: italic;
            padding: 5mm 3mm;
        }
    </style>
</head>
<body>
    @include('pdf.partials.cintillo-pie')

    @include('pdf.partials.encabezado-plantilla', [
        'tokensDoc' => $tokensDoc,
        'usarEjemplos' => $usarEjemplos,
    ])

    @if(!empty($tieneTabla) && $plantillaDoc->bloqueVisible('datos_bd'))
        <div class="rep-custom-table-wrap">
            <table class="rep-custom-table">
                <thead>
                    <tr>
                        @if($mostrarIndice)
                            <th style="width: 5%; text-align: center;">#</th>
                        @endif
                        @foreach($columnasActivas as $col)
                            @php
                                $align = in_array($col['alineacion'] ?? 'left', ['left', 'center', 'right'], true)
                                    ? $col['alineacion']
                                    : 'left';
                            @endphp
                            <th style="text-align: {{ $align }};">
                                {{ $col['etiqueta'] ?? $col['clave'] }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($filas as $idx => $fila)
                        <tr class="{{ $idx % 2 === 1 ? 'rep-row-alt' : '' }}">
                            @if($mostrarIndice)
                                <td style="text-align: center; color: #4b5563;">{{ $idx + 1 }}</td>
                            @endif
                            @foreach($columnasActivas as $col)
                                @php
                                    $cClave = $col['clave'];
                                    $align = in_array($col['alineacion'] ?? 'left', ['left', 'center', 'right'], true)
                                        ? $col['alineacion']
                                        : 'left';
                                @endphp
                                <td style="text-align: {{ $align }};">
                                    {{ $fila[$cClave] ?? '-' }}
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ max(1, $colspanVacio) }}" class="rep-custom-empty">
                                Sin registros en el período seleccionado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($mostrarTotales && $haySumables && !empty($filas))
                    <tfoot>
                        <tr>
                            @php
                                $etiquetaTotalColocada = false;
                            @endphp
                            @if($mostrarIndice)
                                <td style="text-align: center;">TOTAL</td>
                                @php $etiquetaTotalColocada = true; @endphp
                            @endif
                            @foreach($columnasActivas as $col)
                                @php
                                    $cClave = $col['clave'];
                                    $align = in_array($col['alineacion'] ?? 'left', ['left', 'center', 'right'], true)
                                        ? $col['alineacion']
                                        : 'left';
                                @endphp
                                @if(!empty($col['sumable']))
                                    <td style="text-align: {{ $align }};">
                                        {{ $totales[$cClave] ?? '0' }}
                                    </td>
                                @elseif(!$etiquetaTotalColocada)
                                    <td style="text-align: left;">TOTAL</td>
                                    @php $etiquetaTotalColocada = true; @endphp
                                @else
                                    <td></td>
                                @endif
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    @endif

    @include('pdf.partials.cierre-firmas-plantilla', [
        'tokensDoc' => $tokensDoc,
        'usarEjemplos' => $usarEjemplos,
    ])
</body>
</html>
