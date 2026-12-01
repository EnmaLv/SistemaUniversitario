<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>{{ $titulo ?? 'Reporte de Estadísticas' }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            background-color: #ffffff;
            margin: 0;
            padding: 0;
            color: #333333;
        }

        .institutional-header {
            background-color: #ffffff;
            padding: 15px 30px;
            border-bottom: 4px solid #d41002;
            margin-bottom: 0;
        }

        .header-content {
            display: table;
            width: 100%;
        }

        .header-left,
        .header-right {
            display: table-cell;
            vertical-align: middle;
            width: 20%;
        }

        .header-center {
            display: table-cell;
            vertical-align: middle;
            text-align: center;
            width: 60%;
        }

        .header-left img,
        .header-right img {
            max-height: 70px;
            width: auto;
        }

        .header-center h1 {
            font-size: 16px;
            color: #333;
            margin: 0 0 5px 0;
            font-weight: bold;
            text-transform: uppercase;
        }

        .header-center h2 {
            font-size: 14px;
            color: #d41002;
            margin: 0;
            font-weight: bold;
        }

        .header-center p {
            font-size: 11px;
            color: #666;
            margin: 5px 0 0 0;
        }

        .decorative-lines {
            height: 8px;
            background: linear-gradient(to bottom,
                    #d41002 0%, #d41002 33%,
                    #333 33%, #333 66%,
                    #ffc107 66%, #ffc107 100%);
            margin-bottom: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: 20px 40px;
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

        .section-header {
            background-color: #f5f5f5;
            padding: 10px 16px;
            border-left: 5px solid #d41002;
            margin: 22px 0 12px 0;
        }

        .section-header h3 {
            margin: 0;
            font-size: 13px;
            color: #333;
            text-transform: uppercase;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            font-size: 12px;
        }

        thead th {
            background-color: #d41002;
            color: #ffffff;
            text-align: left;
            padding: 9px 12px;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 11px;
        }

        tbody td {
            padding: 8px 12px;
            border-bottom: 1px solid #eeeeee;
            color: #333333;
        }

        tbody tr:nth-child(even) {
            background-color: #fafafa;
        }

        .text-right {
            text-align: right;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 3px solid #d41002;
            text-align: center;
            font-size: 11px;
            color: #666;
        }

        .footer p {
            margin: 5px 0;
            line-height: 1.5;
        }

        .footer strong {
            color: #333;
            font-size: 12px;
        }
    </style>
</head>

<body>
    <div class="institutional-header">
        <div class="header-content">
            <div class="header-left">
                @php
                    $logoPath = public_path('img/ministerioLogo.webp');
                    if (file_exists($logoPath)) {
                        $logoData = base64_encode(file_get_contents($logoPath));
                        echo '<img src="data:image/webp;base64,' . $logoData . '" alt="Logo Ministerio">';
                    }
                @endphp
            </div>
            <div class="header-center">
                <h1>Universidad Politécnica Territorial del Estado Portuguesa</h1>
                <h2>{{ $titulo ?? 'Reporte de Estadísticas' }}</h2>
                <p>Dirección de Bienestar Estudiantil</p>
            </div>
            <div class="header-right" style="text-align: right;">
                @php
                    $uptpPath = public_path('img/uptpLogo.png');
                    if (file_exists($uptpPath)) {
                        $uptpData = base64_encode(file_get_contents($uptpPath));
                        echo '<img src="data:image/png;base64,' . $uptpData . '" alt="Logo UPTP">';
                    }
                @endphp
            </div>
        </div>
    </div>
    <div class="decorative-lines"></div>

    <div class="container">
        <div class="document-info">
            <p><strong>Módulo:</strong> {{ $modulo ?? 'Sistema' }}</p>
            @if(!empty($fechaInicio) || !empty($fechaFin))
                <p><strong>Período:</strong> {{ $fechaInicio ?? 'Inicio' }} al {{ $fechaFin ?? 'Actualidad' }}</p>
            @endif
            <p><strong>Fecha de emisión:</strong> {{ now()->format('d/m/Y h:i A') }}</p>
        </div>

        @if(!empty($indicadores))
            <div class="section-header">
                <h3>Resumen General</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Indicador</th>
                        <th class="text-right">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($indicadores as $label => $valor)
                        <tr>
                            <td>{{ $label }}</td>
                            <td class="text-right"><strong>{{ $valor }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if(!empty($tablas))
            @foreach($tablas as $tabla)
                @if(!empty($tabla['filas']))
                    <div class="section-header">
                        <h3>{{ $tabla['titulo'] }}</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>{{ $tabla['col1'] ?? 'Concepto' }}</th>
                                <th class="text-right">{{ $tabla['col2'] ?? 'Cantidad' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tabla['filas'] as $clave => $cantidad)
                                <tr>
                                    <td>{{ $clave }}</td>
                                    <td class="text-right"><strong>{{ $cantidad }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            @endforeach
        @endif

        <div class="footer">
            <p><strong>Sistema de Gestión Universitaria - Bienestar Estudiantil</strong></p>
            <p>Documento generado automáticamente el {{ now()->format('d/m/Y \a \l\a\s h:i A') }}</p>
        </div>
    </div>
</body>

</html>
