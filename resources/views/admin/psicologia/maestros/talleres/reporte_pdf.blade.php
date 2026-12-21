<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Estadístico de Asistencia a Talleres</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'psicologia_talleres'])
    <style>
        .sub-header { text-align: center; border-bottom: 2px solid #991b1b; padding-bottom: 8px; margin-bottom: 14px; font-size: 10px; color: #4b5563; }
        table.summary { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.summary td { width: 25%; border: 1px solid #d1d5db; padding: 6px 8px; vertical-align: top; }
        table.summary h4 { margin: 0 0 4px; font-size: 9px; text-transform: uppercase; color: #991b1b; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th { background: #991b1b; color: #ffffff; padding: 6px; font-size: 9px; text-align: left; text-transform: uppercase; }
        table.data td { border-bottom: 1px solid #e5e7eb; padding: 5px 6px; font-size: 9px; }
        .footer-meta { margin-top: 14px; font-size: 9px; text-align: right; color: #6b7280; }
    </style>
</head>
<body>
    @php
        $asistenciasCol = collect($asistencias ?? []);
        $periodoTalleres = (!empty($fecha_desde) || !empty($fecha_hasta))
            ? (($fecha_desde ?? 'Inicio') . ' al ' . ($fecha_hasta ?? 'Hoy'))
            : (!empty($resumen['por_lapso']) ? implode(', ', array_keys($resumen['por_lapso'])) : 'Actual');
        $totalTalleres = isset($talleres) && is_countable($talleres)
            ? count($talleres)
            : $asistenciasCol->pluck('nombre_acb')->filter()->unique()->count();
        $tokensDoc = [
            'periodo'             => $periodoTalleres ?: 'Actual',
            'total_talleres'      => $totalTalleres,
            'total_participantes' => $resumen['total_asistencias'] ?? $asistenciasCol->count(),
            'fecha_emision'       => now()->format('d/m/Y'),
        ];
    @endphp
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'psicologia_talleres'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'psicologia_talleres', 'tokensDoc' => $tokensDoc ?? []])

    <div class="sub-header">
        <strong>Listado Nominal y Estadísticas de Asistencia a Talleres ({{ $resumen['total_asistencias'] }} asistentes)</strong>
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

    <div class="footer-meta">
        Generado el {{ now()->format('d/m/Y g:i A') }}
    </div>

    @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'psicologia_talleres', 'tokensDoc' => $tokensDoc ?? []])
</body>
</html>
