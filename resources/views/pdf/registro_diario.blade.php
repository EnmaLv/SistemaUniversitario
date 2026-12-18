<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Reporte Registro Diario</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'comedor_registro_diario'])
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
            margin-bottom: 25px;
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

        /* Empty State */
        .empty-state {
            border: 2px dashed #d41002;
            padding: 30px;
            text-align: center;
            color: #d41002;
            font-weight: 600;
            margin: 20px 0;
            background-color: #fff5f5;
            border-radius: 4px;
        }

        /* Resumen por PNF */
        .resumen-section {
            margin-top: 30px;
            padding: 20px;
            background-color: #f9f9f9;
            border: 1px solid #e0e0e0;
            border-radius: 4px;
        }

        .resumen-section h3 {
            font-size: 16px;
            color: #333;
            margin: 0 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #d41002;
            font-weight: bold;
        }

        .item-pnf {
            padding: 12px 0;
            border-bottom: 1px solid #e5e5e5;
            overflow: hidden;
        }

        .item-pnf:last-child {
            border-bottom: none;
        }

        .item-pnf-info {
            float: left;
            width: 75%;
        }

        .item-pnf-nombre {
            font-size: 13px;
            color: #333;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .item-pnf-subtitle {
            font-size: 10px;
            color: #888;
        }

        .item-pnf-cantidad {
            float: right;
            width: 25%;
            text-align: right;
            font-size: 20px;
            font-weight: bold;
            color: #d41002;
            line-height: 1;
        }

        .clearfix {
            clear: both;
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

            .resumen-section {
                page-break-inside: avoid;
            }
        }
    </style>
</head>

<body>
    @php
        $fechaGeneracion = \Carbon\Carbon::now()->format('d/m/Y H:i');
        $fechaJornada = (!empty($fecha_desde) && !empty($fecha_hasta))
            ? ($fecha_desde === $fecha_hasta ? $fecha_desde : ($fecha_desde . ' al ' . $fecha_hasta))
            : ($fecha_desde ?? $fecha_hasta ?? now()->format('d/m/Y'));
        $tokensDoc = [
            'fecha_emision'    => $fechaGeneracion,
            'modulo'           => 'Comedor',
            'fecha_desde'      => $fecha_desde ?? '—',
            'fecha_hasta'      => $fecha_hasta ?? '—',
            'total'            => $registros->count(),
            'fecha_jornada'    => $fechaJornada,
            'turno'            => $turno ?? 'Servicio General',
            'total_comensales' => $registros->count(),
            'menu_servido'     => $menu_servido ?? 'Menú institucional',
        ];
    @endphp
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'comedor_registro_diario'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'comedor_registro_diario', 'tokensDoc' => $tokensDoc ?? []])

    <!-- Información de Filtros -->
    <div class="info-grid">
        <div class="info-row">
            <div class="info-cell">
                <strong>RANGO SOLICITADO:</strong>
                Desde: {{ $fecha_desde ?? '—' }}<br>
                Hasta: {{ $fecha_hasta ?? '—' }}
            </div>
            <div class="info-cell">
                <strong>GENERADO EL:</strong> {{ $fechaGeneracion }}<br>
                <strong>TOTAL DE REGISTROS:</strong> {{ $registros->count() }}
            </div>
        </div>
    </div>

    @if ($registros->isEmpty())
        <div class="empty-state">
            No se encontraron registros para los filtros seleccionados.
        </div>
    @else
        <!-- Tabla de Registros -->
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 20%;">Cedula</th>
                    <th style="width: 20%;">Nombre</th>
                    <th style="width: 20%;">Apellido</th>
                    <th style="width: 20%;">PNF</th>
                    <th style="width: 20%;">Direccion</th>
                    <th style="width: 15%;">Fecha Registro</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($registros as $index => $registro)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td>{{ $registro->cedula_per ?? '—' }}</td>
                        <td>{{ $registro->nombres_per ?? '—' }}</td>
                        <td>{{ $registro->apellidos_per ?? '—' }}</td>
                        <td>{{ $registro->nombre_prg ?? '—' }}</td>
                        <td>{{ $registro->sector_dir ?? '—' }}</td>
                        <td class="center">
                            @if (!empty($registro->fecha_comedor_rgc))
                                {{ \Carbon\Carbon::parse($registro->fecha_comedor_rgc)->format('d/m/Y') }}
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Resumen por PNF -->
        <div class="resumen-section">
            <h3>Resumen por Programa Nacional de Formación (PNF)</h3>

            @foreach ($registros_pnf as $registro)
                <div class="item-pnf">
                    <div class="item-pnf-info">
                        <div class="item-pnf-nombre">{{ $registro->nombre_prg }}</div>
                        <div class="item-pnf-subtitle">Estudiantes registrados en este PNF</div>
                    </div>

                    <div class="item-pnf-cantidad">
                        {{ $registro->total_registros }}
                    </div>

                    <div class="clearfix"></div>
                </div>
            @endforeach
        </div>
    @endif

    @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'comedor_registro_diario', 'tokensDoc' => $tokensDoc ?? []])
</body>

</html>
