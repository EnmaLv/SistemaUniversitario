<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Pacientes</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'psicologia_historia_listado'])
    <style>
        .header {
            text-align: center;
            margin-bottom: 16px;
        }
        .header p {
            margin: 4px 0 0;
            color: #666;
            font-size: 11px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
        }
        th {
            background-color: #374151;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9fafb;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    @php
        $partesFiltro = [];
        if (!empty($search)) {
            $partesFiltro[] = 'Búsqueda: ' . $search;
        }
        if (!empty($filterNames['fecha_desde']) && !empty($filterNames['fecha_hasta'])) {
            $partesFiltro[] = 'Fechas: ' . \Carbon\Carbon::parse($filterNames['fecha_desde'])->format('d/m/Y') . ' al ' . \Carbon\Carbon::parse($filterNames['fecha_hasta'])->format('d/m/Y');
        }
        if (!empty($filterNames['pnf'])) $partesFiltro[] = 'PNF: ' . $filterNames['pnf'];
        if (!empty($filterNames['edad'])) $partesFiltro[] = 'Edad: ' . $filterNames['edad'];
        if (!empty($filterNames['enfermedad'])) $partesFiltro[] = 'Enfermedad: ' . $filterNames['enfermedad'];
        if (!empty($filterNames['prioridad'])) $partesFiltro[] = 'Prioridad: ' . $filterNames['prioridad'];
        if (!empty($filterNames['avance'])) $partesFiltro[] = 'Avance: ' . $filterNames['avance'];
        if (!empty($filterNames['estado_animo'])) $partesFiltro[] = 'Ánimo: ' . $filterNames['estado_animo'];

        $tokensDoc = [
            'filtro_aplicado' => count($partesFiltro) > 0 ? implode(' | ', $partesFiltro) : 'Todas las historias',
            'total_historias' => is_countable($historias ?? null) ? count($historias) : 0,
            'fecha_emision'   => date('d/m/Y'),
        ];
    @endphp
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'psicologia_historia_listado'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'psicologia_historia_listado', 'tokensDoc' => $tokensDoc ?? []])
    <main>
    <div class="header">
        @if(!empty($search))
            <p>Pacientes filtrados por: <strong>"{{ $search }}"</strong></p>
        @else
            <p>Listado general de pacientes atendidos</p>
        @endif
        
        @php
            $filtros = [];
            if (!empty($filterNames['fecha_desde']) && !empty($filterNames['fecha_hasta'])) {
                $filtros[] = 'Fechas: ' . \Carbon\Carbon::parse($filterNames['fecha_desde'])->format('d/m/Y') . ' al ' . \Carbon\Carbon::parse($filterNames['fecha_hasta'])->format('d/m/Y');
            }
            if (!empty($filterNames['pnf'])) $filtros[] = 'PNF: ' . $filterNames['pnf'];
            if (!empty($filterNames['edad'])) $filtros[] = 'Edad: ' . $filterNames['edad'];
            if (!empty($filterNames['enfermedad'])) $filtros[] = 'Enfermedad: ' . $filterNames['enfermedad'];
            if (!empty($filterNames['prioridad'])) $filtros[] = 'Prioridad: ' . $filterNames['prioridad'];
            if (!empty($filterNames['avance'])) $filtros[] = 'Avance: ' . $filterNames['avance'];
            if (!empty($filterNames['estado_animo'])) $filtros[] = 'Ánimo: ' . $filterNames['estado_animo'];
        @endphp

        @if(count($filtros) > 0)
            <p style="font-style: italic; color: #4B5563; font-size: 11px;">Filtros: {{ implode(' | ', $filtros) }}</p>
        @endif
        
        <p>Fecha de emisión: {{ date('d/m/Y') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Nombres</th>
                <th>Apellidos</th>
                <th>Cédula</th>
                <th>PNF / Carrera</th>
                <th>Edad</th>
                <th>F. Nacimiento</th>
                <th>Teléfono</th>
                <th>Sesiones</th>
            </tr>
        </thead>
        <tbody>
            @foreach($historias as $historia)
                @php $paciente = $historia['paciente']; @endphp
                <tr>
                    <td>{{ $paciente->persona->nombres_per ?? '' }}</td>
                    <td>{{ $paciente->persona->apellidos_per ?? '' }}</td>
                    <td>{{ $paciente->persona->cedula_per ?? '' }}</td>
                    <td>{{ $paciente->persona?->personaPnf->first()?->pnf?->nombre_prg ?? 'N/A' }}</td>
                    <td>{{ $paciente->persona->fecha_nacimiento_per ? \Carbon\Carbon::parse($paciente->persona->fecha_nacimiento_per)->age : 'N/A' }}</td>
                    <td>{{ $paciente->persona->fecha_nacimiento_per ? \Carbon\Carbon::parse($paciente->persona->fecha_nacimiento_per)->format('d/m/Y') : 'N/A' }}</td>
                    <td>{{ $paciente->persona->telefono_per ?? 'N/A' }}</td>
                    <td style="text-align: center;">{{ $historia['citas_realizadas'] ?? 0 }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </main>

    @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'psicologia_historia_listado', 'tokensDoc' => $tokensDoc ?? []])

    <script type="text/php">
        if (isset($pdf)) {
            $x = 750;
            $y = 570;
            $text = "Página {PAGE_NUM} de {PAGE_COUNT}";
            $font = $fontMetrics->get_font("helvetica", "normal");
            $size = 9;
            $color = array(0,0,0);
            $word_space = 0.0;  //  default
            $char_space = 0.0;  //  default
            $angle = 0.0;   //  default
            $pdf->page_text($x, $y, $text, $font, $size, $color, $word_space, $char_space, $angle);
        }
    </script>
</body>
</html>
