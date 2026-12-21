<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nota de Sesión - Cita #{{ $cita->id_cps }}</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'psicologia_nota_sesion'])
    <style>
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 10.5px;
        }
        .meta-table th,
        .meta-table td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        .meta-table th {
            background-color: #f9fafb;
            color: #991b1b;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9px;
            letter-spacing: 0.4px;
            width: 18%;
        }
        .meta-table td {
            color: #1f2937;
            width: 32%;
        }
        .section-heading {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            color: #991b1b;
            border-bottom: 2px solid #991b1b;
            padding-bottom: 4px;
            margin: 16px 0 10px 0;
            letter-spacing: 0.4px;
        }
        .note-block {
            border: 1px solid #e5e7eb;
            border-left: 3px solid #991b1b;
            background-color: #f9fafb;
            border-radius: 4px;
            padding: 9px 12px;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }
        .note-block-title {
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #991b1b;
            margin-bottom: 4px;
            letter-spacing: 0.3px;
        }
        .note-block-body {
            font-size: 10.5px;
            color: #374151;
            line-height: 1.5;
            white-space: pre-line;
            text-align: justify;
        }
        .diag-list {
            margin: 4px 0 0 0;
            padding-left: 16px;
            font-size: 10.5px;
            color: #374151;
        }
        .diag-list li {
            margin-bottom: 2px;
        }
        .empty-notes {
            border: 1px dashed #d1d5db;
            padding: 16px;
            text-align: center;
            color: #6b7280;
            font-style: italic;
            font-size: 10.5px;
            margin-top: 10px;
        }
        .confidential-foot {
            margin-top: 14px;
            padding-top: 8px;
            border-top: 1px solid #e5e7eb;
            font-size: 9px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>
<body>
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'psicologia_nota_sesion'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'psicologia_nota_sesion', 'tokensDoc' => $tokensDoc ?? []])

    <main>
        <div class="section-heading">Datos de la Cita y Participantes</div>
        <table class="meta-table">
            <tr>
                <th>N° de Cita</th>
                <td>{{ $tokensDoc['numero_cita'] ?? ('#' . $cita->id_cps) }}</td>
                <th>Estado</th>
                <td>{{ $tokensDoc['estado_cita'] ?? '—' }}</td>
            </tr>
            <tr>
                <th>Fecha</th>
                <td>{{ $tokensDoc['fecha_cita'] ?? '—' }}</td>
                <th>Hora / Bloque</th>
                <td>{{ $tokensDoc['hora_cita'] ?? '—' }}</td>
            </tr>
            <tr>
                <th>Modalidad</th>
                <td>{{ $tokensDoc['modalidad'] ?? 'Presencial' }}</td>
                <th>Fecha de Emisión</th>
                <td>{{ $tokensDoc['fecha_emision'] ?? now()->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <th>Paciente</th>
                <td>{{ $tokensDoc['paciente_nombre'] ?? '—' }}</td>
                <th>Cédula</th>
                <td>{{ $tokensDoc['paciente_cedula'] ?? 'No registrada' }}</td>
            </tr>
            <tr>
                <th>Psicólogo(a)</th>
                <td colspan="3">{{ $tokensDoc['psicologo_nombre'] ?? '—' }}</td>
            </tr>
            @if(!empty($motivoSolicitud))
                <tr>
                    <th>Motivo de Solicitud</th>
                    <td colspan="3">{{ $motivoSolicitud }}</td>
                </tr>
            @endif
        </table>

        <div class="section-heading">Registro Clínico y Notas de Evolución</div>

        @php $tieneContenido = false; @endphp

        @if(!empty($camposDinamicos) && count($camposDinamicos) > 0)
            @foreach($camposDinamicos as $campo)
                @if(!empty(trim((string) ($campo['contenido'] ?? ''))))
                    @php $tieneContenido = true; @endphp
                    <div class="note-block">
                        <div class="note-block-title">{{ $campo['titulo'] }}</div>
                        <div class="note-block-body">{{ trim((string) $campo['contenido']) }}</div>
                    </div>
                @endif
            @endforeach
        @endif

        @if(!empty($notasEstructuradas) && is_array($notasEstructuradas))
            @if(!empty($notasEstructuradas['motivo_consulta']))
                @php $tieneContenido = true; @endphp
                <div class="note-block">
                    <div class="note-block-title">Motivo de Consulta</div>
                    <div class="note-block-body">{{ $notasEstructuradas['motivo_consulta'] }}</div>
                </div>
            @endif

            @if(!empty($notasEstructuradas['observaciones']))
                @php $tieneContenido = true; @endphp
                <div class="note-block">
                    <div class="note-block-title">Observaciones Clínicas</div>
                    <div class="note-block-body">{{ $notasEstructuradas['observaciones'] }}</div>
                </div>
            @endif

            @if(!empty($notasEstructuradas['intervenciones']))
                @php $tieneContenido = true; @endphp
                <div class="note-block">
                    <div class="note-block-title">Intervenciones / Resumen</div>
                    <div class="note-block-body">{{ $notasEstructuradas['intervenciones'] }}</div>
                </div>
            @endif

            @if(!empty($notasEstructuradas['diagnosticos']) && is_array($notasEstructuradas['diagnosticos']))
                @php $tieneContenido = true; @endphp
                <div class="note-block">
                    <div class="note-block-title">Diagnósticos (CIE-10)</div>
                    <ul class="diag-list">
                        @foreach($notasEstructuradas['diagnosticos'] as $diag)
                            <li>
                                @if(!empty($diag['codigo']))<strong>{{ $diag['codigo'] }}</strong> — @endif
                                {{ $diag['nombre'] ?? '' }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(!empty($avanceNombre) || !empty($notasEstructuradas['avance_detalle']))
                @php $tieneContenido = true; @endphp
                <div class="note-block">
                    <div class="note-block-title">Avance de Sesión</div>
                    <div class="note-block-body">
                        @if(!empty($avanceNombre))<strong>Estado:</strong> {{ $avanceNombre }}@endif
                        @if(!empty($avanceNombre) && !empty($notasEstructuradas['avance_detalle']))<br>@endif
                        @if(!empty($notasEstructuradas['avance_detalle'])){{ $notasEstructuradas['avance_detalle'] }}@endif
                    </div>
                </div>
            @endif

            @if(!empty($notasEstructuradas['plan_tratamiento']))
                @php $tieneContenido = true; @endphp
                <div class="note-block">
                    <div class="note-block-title">Plan de Tratamiento</div>
                    <div class="note-block-body">{{ $notasEstructuradas['plan_tratamiento'] }}</div>
                </div>
            @endif

            @if(!empty($notasEstructuradas['proxima_cita_fecha']))
                @php $tieneContenido = true; @endphp
                <div class="note-block">
                    <div class="note-block-title">Próxima Cita Recomendada</div>
                    <div class="note-block-body">
                        <strong>Fecha:</strong> {{ $notasEstructuradas['proxima_cita_fecha'] }}
                        @if(!empty($notasEstructuradas['proxima_cita_razon']))
                            <br><strong>Razón:</strong> {{ $notasEstructuradas['proxima_cita_razon'] }}
                        @endif
                    </div>
                </div>
            @endif
        @elseif(!empty($notasTextoPlano))
            @php $tieneContenido = true; @endphp
            <div class="note-block">
                <div class="note-block-title">Notas de la Sesión</div>
                <div class="note-block-body">{{ $notasTextoPlano }}</div>
            </div>
        @endif

        @if(!$tieneContenido)
            <div class="empty-notes">
                No se registraron notas de evolución para esta sesión.
            </div>
        @endif

        <div class="confidential-foot">
            Documento clínico de carácter estrictamente confidencial · Unidad de Atención y Orientación Psicológica UPTP.
        </div>
    </main>

    @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'psicologia_nota_sesion', 'tokensDoc' => $tokensDoc ?? []])
</body>
</html>
