<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Reporte de Compras Detallado</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'compras_detalle'])
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #333333;
        }

        .container {
            width: 100%;
            margin: 0 auto;
        }

        .document-info {
            text-align: right;
            margin-bottom: 25px;
            padding: 10px;
            background-color: #f9f9f9;
            border-left: 3px solid #d41002;
            font-size: 12px;
        }

        .document-info p {
            margin: 3px 0;
            color: #666;
        }

        .document-info strong {
            color: #d41002;
        }

        .compra-item {
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 2px solid #eee;
        }

        .compra-item:last-child {
            border-bottom: none;
        }

        .compra-header {
            background-color: #f5f5f5;
            padding: 15px 20px;
            border-left: 5px solid #d41002;
            margin-bottom: 20px;
        }

        .compra-header h2 {
            font-size: 16px;
            margin: 0 0 8px 0;
            color: #d41002;
            font-weight: bold;
        }

        .compra-header p {
            font-size: 13px;
            margin: 0;
            color: #666;
        }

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

        .info-label,
        .info-value {
            display: table-cell;
            padding: 10px 15px;
            font-size: 13px;
            border-bottom: 1px solid #e0e0e0;
        }

        .info-label {
            font-weight: bold;
            color: #333;
            width: 35%;
            background-color: #f0f0f0;
        }

        .info-value {
            color: #666;
        }

        .section-title {
            font-size: 15px;
            font-weight: bold;
            color: #333;
            margin: 25px 0 15px 0;
            padding: 8px 15px;
            background-color: #f0f0f0;
            border-left: 4px solid #d41002;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .product-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .product-table th,
        .product-table td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: left;
        }

        .product-table th {
            background-color: #e8e8e8;
            color: #333;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
            text-align: center;
        }

        .product-table tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .product-table td.center {
            text-align: center;
        }

        .product-table td.right {
            text-align: right;
        }

        .observaciones-section {
            background-color: #fffbf0;
            padding: 12px 15px;
            border-left: 4px solid #ffc107;
            margin: 15px 0;
            border: 1px solid #ffe082;
        }

        .observaciones-section p {
            margin: 0;
            font-size: 12px;
            line-height: 1.5;
            color: #666;
        }

        .observaciones-section strong {
            color: #f57c00;
        }

        .total-section {
            margin-top: 20px;
            padding: 15px 20px;
            background-color: #f5f5f5;
            border: 2px solid #d41002;
            text-align: right;
        }

        .total-section .total-label {
            font-size: 15px;
            font-weight: bold;
            color: #333;
            margin-right: 15px;
        }

        .total-section .total-valor {
            font-size: 18px;
            font-weight: bold;
            color: #d41002;
        }

        .empty-state {
            text-align: center;
            padding: 60px 30px;
        }

        .empty-state p {
            font-size: 15px;
            color: #666;
            margin: 0;
        }

        @media print {
            .compra-item {
                page-break-inside: avoid;
            }
        }
    </style>
</head>

<body>
    @php
        $comprasCol = collect($compras);
        $primeraCompra = $comprasCol->first();
        $totalComprasStr = number_format($comprasCol->sum('total_cmp'), 2, ',', '.') . ' Bs';
        $tokensDoc = [
            'fecha_emision' => now()->format('d/m/Y'),
            'hora_emision'  => now()->format('H:i:s'),
            'modulo'        => 'Compras',
            'total_compras' => $comprasCol->count(),
            'total'         => $totalComprasStr,
            'numero_compra' => $comprasCol->count() === 1 ? ($primeraCompra->id_cmp ?? 'N/A') : ($comprasCol->count() . ' registradas'),
            'fecha_compra'  => $comprasCol->count() === 1 && !empty($primeraCompra->fecha_compra_cmp)
                ? \Carbon\Carbon::parse($primeraCompra->fecha_compra_cmp)->format('d/m/Y')
                : now()->format('d/m/Y'),
            'proveedor'     => $comprasCol->count() === 1
                ? ($primeraCompra->proveedor_empresa ?? 'N/A')
                : ($comprasCol->pluck('proveedor_empresa')->filter()->unique()->count() . ' proveedores'),
            'responsable'   => optional(auth()->user())->name ?? 'Administración',
            'monto_total'   => $totalComprasStr,
        ];
    @endphp
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'compras_detalle'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'compras_detalle', 'tokensDoc' => $tokensDoc ?? []])

    <div class="container">
        <div class="document-info">
            <p><strong>Total de compras:</strong> {{ $comprasCol->count() }}</p>
            <p>Fecha de generación: {{ now()->format('d/m/Y') }}</p>
            <p>Hora: {{ now()->format('H:i:s') }}</p>
        </div>

        @forelse ($compras as $compra)
            <div class="compra-item">
                <div class="compra-header">
                    <h2>COMPRA N° {{ $compra->id_cmp ?? 'N/A' }}</h2>
                    <p>Proveedor: {{ $compra->proveedor_empresa }}</p>
                </div>

                <div class="info-grid">
                    <div class="info-row">
                        <div class="info-label">Fecha de Compra:</div>
                        <div class="info-value">{{ \Carbon\Carbon::parse($compra->fecha_compra_cmp)->format('d/m/Y H:i') }}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Registro en Sistema:</div>
                        <div class="info-value">{{ \Carbon\Carbon::parse($compra->created_at)->format('d/m/Y H:i:s') }}
                        </div>
                    </div>
                </div>

                <h3 class="section-title">Detalle de Productos</h3>

                <table class="product-table">
                    <thead>
                        <tr>
                            <th style="width: 40%;">Producto</th>
                            <th style="width: 12%;">Cantidad</th>
                            <th style="width: 12%;">Unidad</th>
                            <th style="width: 18%;">Precio Unit.</th>
                            <th style="width: 18%;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($compra->detalles as $detalle)
                            <tr>
                                <td>{{ $detalle->producto_nombre }}</td>
                                <td class="right">{{ number_format($detalle->cantidad_dcm, 2, ',', '.') }}</td>
                                <td class="center">{{ $detalle->unidad_abreviatura }}</td>
                                <td class="right">{{ number_format($detalle->precio_unitario_dcm, 2, ',', '.') }} Bs</td>
                                <td class="right">{{ number_format($detalle->subtotal_dcm, 2, ',', '.') }} Bs</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($compra->observacion_cmp)
                    <div class="observaciones-section">
                        <p><strong>Observaciones:</strong> {{ $compra->observacion_cmp }}</p>
                    </div>
                @endif

                <div class="total-section">
                    <span class="total-label">TOTAL DE LA COMPRA:</span>
                    <span class="total-valor">{{ number_format($compra->total_cmp, 2, ',', '.') }} Bs</span>
                </div>
            </div>
        @empty
            <div class="empty-state">
                <p>No se encontraron registros de compras con los criterios especificados.</p>
            </div>
        @endforelse
    </div>

    @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'compras_detalle', 'tokensDoc' => $tokensDoc ?? []])
</body>

</html>
