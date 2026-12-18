<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Expediente Clínico - {{ $paciente->persona->nombres_per }}</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'psicologia_historia_reporte'])
    <style>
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

        .segment-title {
            font-size: 11px;
            font-weight: bold;
            color: #374151;
            text-transform: uppercase;
            margin-bottom: 5px;
            margin-top: 15px;
        }
        .segment-content {
            font-size: 11px;
            color: #374151;
            line-height: 1.5;
            background-color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 15px;
        }
        .disease-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 8px;
        }

        .disease-tag {
            background-color: transparent;
            color: #374151;
            border-radius: 4px;
            padding: 3px 8px;
            font-size: 9px;
            font-weight: bold;
            white-space: nowrap;
            line-height: 1.2;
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
        $cedulaPaciente = $paciente->persona->cedula_per ?? '';
        $tokensDoc = [
            'codigo'           => $historia->id_hcl ?? '',
            'numero_historia'  => !empty($historia->id_hcl) ? ('HC-' . $historia->id_hcl) : 'HC-01',
            'paciente_nombre'  => $pacienteNombre,
            'paciente_cedula'  => $cedulaPaciente,
            'cedula'           => $cedulaPaciente,
            'psicologo_nombre' => $psicologoNombre,
            'fecha_apertura'   => !empty($historia->created_at) ? \Carbon\Carbon::parse($historia->created_at)->format('d/m/Y') : date('d/m/Y'),
            'fecha_emision'    => date('d/m/Y'),
        ];
    @endphp
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'psicologia_historia_reporte'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'psicologia_historia_reporte', 'tokensDoc' => $tokensDoc ?? []])

    <main>
    <div class="doc-subtitle">{{ strtoupper($psicologoNombre) }} | PSICÓLOGO</div>

    <div class="patient-card">
        <div class="patient-name">{{ $paciente->persona->nombres_per }} {{ $paciente->persona->apellidos_per }}</div>
        <div class="patient-meta">
            <span>Sesiones Totales: {{ $stats['realizadas'] }}</span>
            <span>N° Expediente: {{ $historia->id_hcl }}</span>
        </div>
    </div>

    <div class="section-title">INFORMACIÓN PERSONAL</div>
    <table class="info-grid">
        <tr>
            <td>
                <div class="info-label">Cédula: {{ $paciente->persona->cedula_per ?? 'No registrada' }} </div>
            </td>
            <td>
                <div class="info-label">Teléfono: {{ $paciente->persona->telefono_per ?? 'No registrado' }}</div>
                
            </td>
        </tr>
        <tr>
            <td>
                @php
                    $edad = 'No registrada';
                    if(!empty($paciente->persona->fecha_nacimiento_per)) {
                        $edad = \Carbon\Carbon::parse($paciente->persona->fecha_nacimiento_per)->age . ' años';
                    }
                @endphp
                <div class="info-label">Edad y Nacimiento: {{ $edad }} ({{ !empty($paciente->persona->fecha_nacimiento_per) ? \Carbon\Carbon::parse($paciente->persona->fecha_nacimiento_per)->format('d/m/Y') : 'N/A' }})</div>
            </td>
            <td>
                <div class="info-label">Perfil Académico: {{ $paciente->perfil_academico ?? 'No registrado' }}
                    @if(($paciente->perfil_academico ?? '') === 'Estudiante')
                        - {{ $paciente->pnf ?? 'N/A' }} (Semestre: {{ $paciente->persona->semestre_per ?? 'N/A' }})
                    @endif
                </div>
            </td>
        </tr>
    </table>

    @foreach($seccionesPersonalizadas as $seccion)
        <div class="section-title">{{ $seccion->titulo_hsp }}</div>
        @if($seccion->descripcion_general_hsp)
            <div style="font-size: 10px; color: #6b7280; margin-bottom: 10px;">{{ $seccion->descripcion_general_hsp }}</div>
        @endif
        
        @foreach($seccion->segmentos as $segmento)
            <div class="segment-title">{{ $segmento->titulo_hsm }}</div>
            <div class="segment-content">
                {!! nl2br(e(strip_tags($segmento->contenido_hsm ?? 'Sin información registrada.'))) !!}
                
                @php
                    $contextoSeg = 'seg_' . $segmento->id_hsm;
                    $enfermedadesSeg = $enfermedadesVinculadas[$contextoSeg] ?? [];
                @endphp
                @if(count($enfermedadesSeg) > 0)
                    <div style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed #e5e7eb;">
                        <strong>Trastornos o Condiciones Presentes:</strong><br>
                        @foreach($enfermedadesSeg as $enf)
                            <span class="disease-tag">{{ $enf->nombre_efm }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
    @endforeach

    </main>

    @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'psicologia_historia_reporte', 'tokensDoc' => $tokensDoc ?? []])
</body>
</html>
