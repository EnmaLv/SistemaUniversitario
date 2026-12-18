<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $resultado['solvente'] ? 'Constancia de solvencia' : 'Constancia de no solvencia' }}</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'deportes_solvencia'])
    <style>
        .estado { text-align: center; font-size: 20px; font-weight: bold; padding: 10px; margin: 15px 0; border-radius: 6px; color: #fff; }
        .solvente { background-color: #059669; }
        .no-solvente { background-color: #b91c1c; }
        .alerta { border: 2px solid #b91c1c; background-color: #fef2f2; color: #7f1d1d; padding: 10px 14px; font-weight: bold; margin: 15px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background-color: #f3f4f6; font-size: 10px; text-transform: uppercase; }
        .meta td { border: none; padding: 2px 0; }
        .pequeno { font-size: 10px; color: #6b7280; text-align: center; margin-top: 12px; }
    </style>
</head>
<body>
    @php
        $persona = $resultado['persona'];
        $ciudadanoNombre = mb_strtoupper(trim($persona->nombres_per . ' ' . $persona->apellidos_per));
        $pnfEstudiante = $resultado['pnf'] ?? optional(optional($persona->personaPnf?->first())->pnf)->nombre_prg ?? 'Comunidad Universitaria';
        $tokensDoc = [
            'ciudadano_nombre'  => $ciudadanoNombre,
            'estudiante_nombre' => $ciudadanoNombre,
            'cedula'            => $persona->cedula_per ?? '',
            'estudiante_cedula' => $persona->cedula_per ?? '',
            'pnf'               => $pnfEstudiante,
            'estado'            => $resultado['solvente'] ? 'SOLVENTE' : 'NO SOLVENTE',
            'sede'              => $sede ?? '—',
            'emisor'            => $emisor ?: '—',
            'fecha_emision'     => $resultado['fecha']->format('d/m/Y H:i'),
        ];
    @endphp
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'deportes_solvencia'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'deportes_solvencia', 'tokensDoc' => $tokensDoc ?? []])

    <main>

        <table class="meta">
            <tr><td><strong>Fecha de emisión:</strong> {{ $resultado['fecha']->format('d/m/Y H:i') }}</td></tr>
            <tr><td><strong>Sede:</strong> {{ $sede ?? '—' }}</td></tr>
            <tr><td><strong>Emitida por:</strong> {{ $emisor ?: '—' }}</td></tr>
        </table>

        <p style="margin-top: 20px; text-align: justify;">
            Se hace constar que el/la ciudadano(a) <strong>{{ mb_strtoupper(trim($persona->nombres_per . ' ' . $persona->apellidos_per)) }}</strong>,
            titular de la cédula de identidad <strong>{{ $persona->cedula_per }}</strong>,
            @if ($resultado['solvente'])
                no posee préstamos pendientes de implementos deportivos ni de material de oficina, ni sanciones activas en el área de deportes, por lo que se encuentra
            @else
                registra los compromisos pendientes que se detallan a continuación en el área de deportes, por lo que se encuentra
            @endif
        </p>

        <div class="estado {{ $resultado['solvente'] ? 'solvente' : 'no-solvente' }}">
            {{ $resultado['solvente'] ? 'SOLVENTE' : 'NO SOLVENTE' }}
        </div>

        @if ($resultado['bloquea_titulo'])
            <div class="alerta">
                Tiene una sanción activa: NO se puede firmar la solvencia para el título hasta que la sanción se levante por devolución o reposición de lo prestado.
            </div>
        @endif

        @foreach ($resultado['modulos'] as $modulo)
            @if ($modulo['pendientes'] !== [])
                <p><strong>{{ $modulo['etiqueta'] }}</strong></p>
                <table>
                    <thead>
                        <tr><th>Compromiso</th><th>Detalle</th><th>Desde</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($modulo['pendientes'] as $pendiente)
                            <tr>
                                <td>{{ $pendiente['titulo'] }}</td>
                                <td>{{ $pendiente['detalle'] }}</td>
                                <td>{{ $pendiente['fecha'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @endforeach

        @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'deportes_solvencia', 'tokensDoc' => $tokensDoc ?? []])

        <div class="pequeno">Constancia generada por el Sistema de Bienestar Estudiantil · válida para la fecha de emisión</div>
    </main>
</body>
</html>
