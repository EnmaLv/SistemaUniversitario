@php
    $sede = $actividad->sede?->nombre_sed;
    $titulo = $torneo?->nombre_tde ?? $actividad->nombre_cld;
    $descripcion = $torneo?->descripcion_tde ?? $actividad->descripcion_cld;
    $esTorneo = $torneo !== null || $actividad->esTorneo();
    $disciplinas = $bloques->map(fn ($bloque) => $bloque->actividad?->nombre_acd)->filter()->unique()->values()->all();
    $subtitulo = $esTorneo
        ? 'Torneo de ' . (\App\Models\Deporte\DeporteCalendario::listaLegible($disciplinas) ?: 'deporte')
        : ($actividad->esRecurrente() ? 'Actividad deportiva semanal' : 'Jornada deportiva');
    $cuando = $actividad->descripcionCuando();
    $variosBloques = $bloques->count() > 1;
    $lugarEvento = trim(collect([$bloques->first()?->espacio?->nombre_epd, $sede])->filter()->implode(' · ')) ?: 'Instalaciones Deportivas';
    $disciplinaLegible = \App\Models\Deporte\DeporteCalendario::listaLegible($disciplinas) ?: $subtitulo;
    $tokensDoc = [
        'titulo'        => $titulo,
        'subtitulo'     => $subtitulo,
        'sede'          => $sede ?? '',
        'cuando'        => $cuando,
        'nombre_evento' => $titulo,
        'fecha_evento'  => $cuando,
        'lugar_evento'  => $lugarEvento,
        'disciplina'    => $disciplinaLegible,
        'fecha_emision' => now()->format('d/m/Y'),
    ];
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'deportes_cartel'])
    <style>
        .marco { border: 5px solid #7f1d1d; border-radius: 16px; padding: 16px 20px; }
        .subtitulo { text-align: center; font-size: 16px; margin-top: 4px; text-transform: uppercase; letter-spacing: 2px; color: #374151; }
        .titulo { text-align: center; font-size: {{ mb_strlen($titulo) > 40 ? 26 : 34 }}px; line-height: 1.1; font-weight: bold; margin: 8px 0 6px; color: #7f1d1d; text-transform: uppercase; }
        .etiqueta-seccion { text-align: center; font-size: 15px; font-weight: bold; color: #111827; margin-bottom: 4px; }
        .descripcion { text-align: center; font-size: 12px; color: #374151; margin: 6px 16px 0; }
        .cuando { margin: 12px auto 0; text-align: center; font-size: 18px; font-weight: bold; background: #fef2f2; border-radius: 10px; padding: 8px 12px; }
        .bloques { width: 100%; border-collapse: separate; border-spacing: 0 6px; margin-top: 12px; }
        .bloques th { background: #7f1d1d; color: #ffffff; font-size: 12px; text-transform: uppercase; padding: 7px 10px; text-align: left; }
        .bloques td { background: #fef2f2; font-size: {{ $variosBloques ? 15 : 18 }}px; font-weight: bold; padding: 8px 10px; }
        .bloques td small { display: block; font-size: 11px; font-weight: normal; color: #4b5563; }
        .inscripcion { margin-top: 14px; border: 3px dashed #7f1d1d; border-radius: 12px; padding: 12px 16px; text-align: center; }
        .inscripcion h3 { margin: 0 0 6px; font-size: 17px; text-transform: uppercase; color: #7f1d1d; }
        .inscripcion p { margin: 4px 0; font-size: 13px; }
        .pie { margin-top: 12px; text-align: center; font-size: 10px; color: #6b7280; }
    </style>
</head>
<body>
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'deportes_cartel'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'deportes_cartel', 'tokensDoc' => $tokensDoc ?? []])

    <div class="marco">
        <div class="subtitulo">{{ $subtitulo }}</div>
        <div class="titulo">{{ $titulo }}</div>
        @if ($torneo?->modalidad_tde)
            <div class="etiqueta-seccion">Modalidad {{ $torneo->modalidad_tde }}</div>
        @endif
        @if ($actividad->seccionLegible())
            <div class="etiqueta-seccion">Sección {{ $actividad->seccionLegible() }}</div>
        @endif
        @if (!empty($descripcion))
            <div class="descripcion">{{ \Illuminate\Support\Str::limit($descripcion, 240) }}</div>
        @endif

        <div class="cuando">{{ $cuando }}</div>

        <table class="bloques">
            <thead>
                <tr>
                    <th>Disciplina</th>
                    <th>Lugar</th>
                    <th>Hora</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bloques as $bloque)
                    <tr>
                        <td>{{ $bloque->actividad?->nombre_acd ?? 'Por definir' }}</td>
                        <td>{{ $bloque->espacio?->nombre_epd ?? 'Por definir' }}@if ($bloque->espacio?->ubicacion_epd)<small>{{ $bloque->espacio->ubicacion_epd }}</small>@endif</td>
                        <td>{{ $bloque->horas() }}@if (! $esTorneo && $actividad->con_inscripcion_cld && $bloque->cupo_maximo_hde !== null)<small>{{ $bloque->cupo_maximo_hde }} cupos</small>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="inscripcion">
            @if ($esTorneo)
                <h3>¿Cómo inscribir a tu equipo?</h3>
                <p>Arma tu equipo y acércate a la Coordinación de Deportes{{ $sede ? ' de la sede ' . $sede : '' }}.</p>
                <p>Lleva el nombre del equipo, el PNF que representa (si aplica) y la cédula de cada integrante.</p>
                <p><strong>Cada persona puede jugar en un solo equipo del torneo.</strong></p>
            @elseif ($actividad->con_inscripcion_cld)
                <h3>¿Cómo inscribirte?</h3>
                <p>Acércate a la Coordinación de Deportes{{ $sede ? ' de la sede ' . $sede : '' }} con tu cédula de identidad{{ $variosBloques ? ' e indica en qué disciplina quieres participar' : '' }}.</p>
                <p>Pueden participar estudiantes, docentes, administrativos y obreros de la universidad.</p>
                <p><strong>Inscripción sujeta a la disponibilidad de cupos.</strong></p>
            @else
                <h3>Entrada libre</h3>
                <p>No necesitas inscribirte: llega a la hora indicada con tu cédula de identidad.</p>
                <p>Pueden participar estudiantes, docentes, administrativos y obreros de la universidad.</p>
            @endif
        </div>

        <div class="pie">Generado el {{ now()->format('d/m/Y h:i A') }}{{ $sede ? ' · ' . $sede : '' }}</div>
    </div>

    @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'deportes_cartel', 'tokensDoc' => $tokensDoc ?? []])
</body>
</html>
