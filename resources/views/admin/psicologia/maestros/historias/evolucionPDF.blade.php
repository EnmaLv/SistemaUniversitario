<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe de Evolución - {{ $paciente->persona->nombres_per }}</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'psicologia_historia_evolucion'])
    <style>
        .disease-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;           /* espacio entre etiquetas horizontal y vertical */
            margin-top: 8px;
        }
        .doc-subtitle {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            text-align: center;
            margin-bottom: 14px;
        }

        .patient-card {
            border: none;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            background-color: transparent;
        }
        .patient-name {
            font-size: 18px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 10px;
            color: #111827;
        }
        .patient-meta {
            font-size: 11px;
            color: #374151;
            font-weight: bold;
        }
        .patient-meta span {
            background-color: transparent;
            color: #374151;
            padding: 4px 12px;
            border-radius: 10px;
            margin-right: 8px;
            display: inline-block;
        }

        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #111827;
            margin-top: 25px;
            margin-bottom: 12px;
            text-transform: uppercase;
            border-bottom: 2px solid #9ca3af;
            padding-bottom: 5px;
        }

        .info-grid {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }
        .info-grid td {
            width: 50%;
            vertical-align: top;
            padding-right: 15px;
            padding-bottom: 10px;
        }
        .info-label {
            font-size: 9px;
            font-weight: bold;
            color: #111827;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .info-value {
            border: none;
            border-radius: 8px;
            padding: 8px 12px;
            background-color: #ffffff;
            font-size: 11px;
            color: #374151;
            min-height: 20px;
        }

        /* Timeline */
        .timeline-item {
            margin-bottom: 18px;
            page-break-inside: avoid;
        }
        .timeline-header {
            width: 100%;
            margin-bottom: 8px;
        }
        .timeline-date {
            display: inline-block;
            background-color: transparent;
            color: #374151;
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .timeline-title {
            font-size: 12px;
            font-weight: bold;
            color: #111827;
            margin-top: 5px;
            margin-bottom: 5px;
        }
        .timeline-body {
            border-left: 3px solid #9ca3af;
            padding-left: 12px;
            font-size: 11px;
            color: #374151;
            line-height: 1.6;
        }

        /* Summary boxes */
        .summary-box {
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 10px;
            background-color: #ffffff;
        }
        .summary-label {
            font-size: 10px;
            font-weight: bold;
            color: #374151;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .summary-content {
            font-size: 11px;
            color: #374151;
            line-height: 1.5;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    @php
        $pacienteNombre = trim(($paciente->persona->nombres_per ?? '') . ' ' . ($paciente->persona->apellidos_per ?? ''));
        $psicologoNombre = Auth::user()?->persona
            ? trim(Auth::user()->persona->nombres_per . ' ' . Auth::user()->persona->apellidos_per)
            : (Auth::user()->name ?? '');
        $citasSelCol = collect($citasSeleccionadas ?? []);
        $primeraSel = $citasSelCol->first();
        $ultimaSel = $citasSelCol->last();
        $fechaSesionPdf = $citasSelCol->count() === 1 && !empty($primeraSel?->fecha_cps)
            ? \Carbon\Carbon::parse($primeraSel->fecha_cps)->format('d/m/Y')
            : (!empty($primeraSel?->fecha_cps) && !empty($ultimaSel?->fecha_cps)
                ? \Carbon\Carbon::parse($primeraSel->fecha_cps)->format('d/m/Y') . ' al ' . \Carbon\Carbon::parse($ultimaSel->fecha_cps)->format('d/m/Y')
                : date('d/m/Y'));
        $tokensDoc = [
            'codigo'           => $historia->id_hcl ?? '',
            'numero_historia'  => !empty($historia->id_hcl) ? ('HC-' . $historia->id_hcl) : 'HC-01',
            'numero_sesion'    => (string) $citasSelCol->count(),
            'fecha_sesion'     => $fechaSesionPdf,
            'paciente_nombre'  => $pacienteNombre,
            'cedula'           => $paciente->persona->cedula_per ?? '',
            'psicologo_nombre' => $psicologoNombre,
            'fecha_emision'    => date('d/m/Y'),
        ];
    @endphp
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'psicologia_historia_evolucion'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'psicologia_historia_evolucion', 'tokensDoc' => $tokensDoc ?? []])

    <main>
        <div class="doc-subtitle">DR. {{ strtoupper($psicologoNombre) }} | PSICOLOGO</div>

    <div class="patient-card">
        <div class="patient-name">{{ $paciente->persona->nombres_per }} {{ $paciente->persona->apellidos_per }}</div>
        <div class="patient-meta">
            <span>Sesiones: {{ $stats['realizadas'] }}</span>
            <span>N Expediente: {{ $historia->id_hcl }}</span>
        </div>
    </div>



    <div class="section-title">NOTAS DE SESION - CRONOLOGIA</div>

    @php $sesionNum = 0; @endphp
    @foreach($citasSeleccionadas as $cita)
        @php
            $sesionNum++;
            $fechaStr = $cita->fecha_cps ? $cita->fecha_cps->translatedFormat('d M Y') : 'Sin fecha';
            $motivo = $cita->motivo_cps ?? 'Consulta General';
            $notasData = null;
            if ($cita->notas_cps) {
                $notasData = json_decode($cita->notas_cps, true);
                if (json_last_error() !== JSON_ERROR_NONE) $notasData = null;
            }
        @endphp
        <div class="timeline-item">
            <div class="timeline-header">
                <span class="timeline-date">{{ $fechaStr }}</span>
            </div>
            <div class="timeline-title">Sesion No. {{ $sesionNum }} - {{ $motivo }} ({{ $fechaStr }})</div>
            <div class="timeline-body">
                @if($notasData && is_array($notasData))
                    @php
                        $camposDinamicos = $cita->campos_dinamicos ?? \App\Models\salud\CitaNotaEvolucion::obtenerPorCita($cita->id_cps);
                    @endphp
                    
                    @foreach($camposDinamicos as $campo)
                        @if(!empty(trim($campo->contenido_cno)))
                            <strong>{{ $campo->titulo_cne }}:</strong> {{ trim($campo->contenido_cno) }}<br>
                        @endif
                    @endforeach

                    @if(!empty($notasData['avance_estado']))
                        <strong>Avance:</strong> {{ ucfirst(str_replace('_', ' ', $notasData['avance_estado'])) }}
                        @if(!empty($notasData['avance_detalle']))
                            - {{ $notasData['avance_detalle'] }}
                        @endif
                        <br>
                    @endif
                    @if(!empty($notasData['diagnosticos']))
                        <strong>Diagnosticos (CIE-10):</strong><br>
                        @foreach($notasData['diagnosticos'] as $diag)
                            &nbsp;&nbsp;- {{ $diag['codigo'] ?? '' }} {{ $diag['nombre'] ?? '' }}<br>
                        @endforeach
                    @endif
                @else
                    <em>{{ $cita->notas_limpias ?? 'Sin notas registradas.' }}</em>
                @endif
            </div>
        </div>
    @endforeach



    </main>

    @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'psicologia_historia_evolucion', 'tokensDoc' => $tokensDoc ?? []])
</body>
</html>
