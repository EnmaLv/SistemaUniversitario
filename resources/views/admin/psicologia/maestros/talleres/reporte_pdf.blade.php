<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Estadístico de Asistencia a Talleres</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #991b1b; padding-bottom: 10px; margin-bottom: 14px; }
        .header h2 { margin: 0; font-size: 14px; color: #991b1b; text-transform: uppercase; }
        .header p { margin: 3px 0 0; font-size: 10px; color: #4b5563; }
        table.summary { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.summary td { width: 25%; border: 1px solid #d1d5db; padding: 6px 8px; vertical-align: top; }
        table.summary h4 { margin: 0 0 4px; font-size: 9px; text-transform: uppercase; color: #991b1b; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th { background: #991b1b; color: #ffffff; padding: 6px; font-size: 9px; text-align: left; text-transform: uppercase; }
        table.data td { border-bottom: 1px solid #e5e7eb; padding: 5px 6px; font-size: 9px; }
        .footer { margin-top: 16px; font-size: 9px; text-align: right; color: #6b7280; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Universidad Politécnica Territorial del Oeste de Sucre "Clodosbaldo Russián"</h2>
        <p>Bienestar Estudiantil - Área de Psicología</p>
        <p><strong>Listado Nominal y Estadísticas de Asistencia a Talleres ({{ $resumen['total_asistencias'] }} asistentes)</strong></p>
    </div>

    <table class="summary">
        <tr>
            <td>
                <h4>Resumen General</h4>
                Total asistentes: <strong>{{ $resumen['total_asistencias'] }}</strong><br>
                Pre-registrados: <strong>{{ $resumen['preregistrados_asistentes'] }}</strong><br>
                Directos por cédula: <strong>{{ $resumen['espontaneos'] }}</strong>
            </td>
            <td>
                <h4>Por PNF</h4>
                @foreach ($resumen['por_pnf'] as $k => $v)
                    {{ $k }}: <strong>{{ $v }}</strong><br>
                @endforeach
            </td>
            <td>
                <h4>Por Semestre</h4>
                @foreach ($resumen['por_semestre'] as $k => $v)
                    Sem. {{ $k }}: <strong>{{ $v }}</strong><br>
                @endforeach
            </td>
            <td>
                <h4>Por Sede / Lapso</h4>
                @foreach ($resumen['por_sede'] as $k => $v)
                    {{ $k }}: <strong>{{ $v }}</strong><br>
                @endforeach
                @foreach ($resumen['por_lapso'] as $k => $v)
                    Lapso {{ $k }}: <strong>{{ $v }}</strong><br>
                @endforeach
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Nombres</th>
                <th>Apellidos</th>
                <th>Cédula</th>
                <th>PNF</th>
                <th>Semestre</th>
                <th>Taller</th>
                <th>Sede</th>
                <th>Lapso</th>
                <th>Fecha</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($asistencias as $a)
                <tr>
                    <td>{{ $a->nombres_per }}</td>
                    <td>{{ $a->apellidos_per }}</td>
                    <td>V-{{ $a->cedula_per }}</td>
                    <td>{{ $a->nombre_prg ?: 'Sin PNF' }}</td>
                    <td>{{ $a->semestre_aab ?: '-' }}</td>
                    <td>{{ $a->nombre_acb }}</td>
                    <td>{{ $a->nombre_sed ?: '-' }}</td>
                    <td>{{ $a->codigo_laa ?: '-' }}</td>
                    <td>{{ \Carbon\Carbon::parse($a->fecha_sab)->format('d/m/Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Generado el {{ now()->format('d/m/Y g:i A') }}
    </div>
</body>
</html>
