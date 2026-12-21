<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Movimiento de Inventario</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'admin_movimiento_inventario'])
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #333333;
        }

        /* Sección de Filtros/Metadata */
        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 20px;
            background-color: #fafafa;
            border: 1px solid #e0e0e0;
        }

        .info-row {
            display: table-row;
        }

        .info-cell {
            display: table-cell;
            padding: 12px 15px;
            font-size: 11px;
            width: 50%;
            vertical-align: top;
            line-height: 1.6;
        }

        .info-cell strong {
            color: #d41002;
            display: block;
            margin-bottom: 5px;
        }

        .info-cell:last-child {
            text-align: right;
        }

        /* Tabla de Datos */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 11px;
        }

        .data-table th {
            background-color: #e8e8e8;
            color: #333;
            padding: 10px 8px;
            font-size: 10px;
            text-transform: uppercase;
            text-align: left;
            font-weight: bold;
            border: 1px solid #ccc;
        }

        .data-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .data-table tbody tr:hover {
            background-color: #fff5f5;
        }

        .data-table td.center {
            text-align: center;
        }

        .data-table td.right {
            text-align: right;
        }

        /* Badges */
        .badge {
            padding: 3px 8px;
            border-radius: 3px;
            color: #fff;
            font-size: 9px;
            text-transform: uppercase;
            font-weight: bold;
            display: inline-block;
        }

        .badge-egreso {
            background-color: #e67e22;
        }

        .badge-ingreso {
            background-color: #27ae60;
        }

        /* Para impresión */
        @media print {
            .data-table {
                page-break-inside: auto;
            }

            .data-table tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
        }
    </style>
</head>

<body>
    @php
        $fechaDesdeVal = $filtro['fecha_desde'] ?? ($fecha_desde ?? null);
        $fechaHastaVal = $filtro['fecha_hasta'] ?? ($fecha_hasta ?? null);
        $tokensDoc = [
            'fecha_emision'     => \Carbon\Carbon::now()->format('d/m/Y H:i'),
            'modulo'            => 'Administración / Inventario',
            'fecha_desde'       => $fechaDesdeVal ?? 'Hoy',
            'fecha_hasta'       => $fechaHastaVal ?? 'N/A',
            'tipo_producto'     => $filtro['tipo_producto_nombre'] ?? 'Todos',
            'total'             => $movimiento->count(),
            'tipo_movimiento'   => $filtro['tipo_producto_nombre'] ?? ($tipo_producto ?? $tipo ?? 'General'),
            'periodo'           => ($fechaDesdeVal || $fechaHastaVal) ? (($fechaDesdeVal ?? 'Inicio') . ' al ' . ($fechaHastaVal ?? 'Hoy')) : 'General',
            'total_movimientos' => $movimiento->count(),
            'almacen'           => 'Almacén Institucional',
        ];
    @endphp
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'admin_movimiento_inventario'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'admin_movimiento_inventario', 'tokensDoc' => $tokensDoc ?? []])

    <!-- Información de Filtros -->
    <div class="info-grid">
        <div class="info-row">
            <div class="info-cell">
                <strong>RANGO DE BÚSQUEDA:</strong>
                Desde: {{ $filtro['fecha_desde'] ?? 'Hoy' }}<br>
                Hasta: {{ $filtro['fecha_hasta'] ?? 'N/A' }}<br>
                Tipo de producto: {{ $filtro['tipo_producto_nombre'] ?? 'Todos' }}
            </div>
            <div class="info-cell">
                <strong>GENERADO EL:</strong> {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}<br>
                <strong>TOTAL MOVIMIENTOS:</strong> {{ $movimiento->count() }}
            </div>
        </div>
    </div>

    <!-- Tabla de Movimientos -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 12%;">FECHA</th>
                <th style="width: 20%;">LOTE</th>
                <th style="width: 20%;">PRODUCTO / ÍTEM</th>
                <th style="width: 15%;">TIPO</th>
                <th style="width: 10%;">CANT. (g)</th>
                <th style="width: 15%;">SEDE</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($movimiento as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($item->fecha_movimiento_moi)->format('d/m/Y') }}</td>
                    <td><strong>{{ $item->lote->codigo_lote_lot ?? 'N/A' }}</strong></td>
                    <td><strong>{{ $item->producto->nombre_pdt ?? 'N/A' }}</strong></td>
                    <td>
                        <span
                            class="badge {{ strtoupper($item->tipo_movimiento_moi) == 'ENTRADA' ? 'badge-ingreso' : 'badge-egreso' }}">
                            {{ $item->tipo_movimiento_moi }}
                        </span>
                    </td>
                    <td class="right">{{ number_format($item->cantidad_convertida_moi, 2, ',', '.') }}</td>
                    <td>{{ $item->sede->nombre_sed ?? 'N/A' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'admin_movimiento_inventario', 'tokensDoc' => $tokensDoc ?? []])
</body>

</html>
