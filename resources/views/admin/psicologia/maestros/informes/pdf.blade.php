<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe Psicológico {{ $informe->codigo_ips }}</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'psicologia_informe'])
    <style>
        .meta { text-align: center; font-size: 10px; color: #374151; border-bottom: 2px solid #991b1b; padding-bottom: 8px; margin-bottom: 16px; }
        .box { border: 1px solid #d1d5db; border-radius: 6px; padding: 12px 14px; margin-bottom: 14px; background: #f9fafb; }
        .box-title { font-size: 10px; font-weight: bold; text-transform: uppercase; color: #991b1b; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; margin-bottom: 8px; }
        table.info { width: 100%; border-collapse: collapse; }
        table.info td { padding: 3px 6px; font-size: 11px; vertical-align: top; }
        .section { margin-bottom: 14px; }
        .section h3 { font-size: 11px; font-weight: bold; text-transform: uppercase; color: #111827; border-left: 3px solid #991b1b; padding-left: 8px; margin-bottom: 6px; }
        .section p { margin: 0; text-align: justify; white-space: pre-line; font-size: 11px; }
        .note-footer { margin-top: 16px; border-top: 1px solid #e5e7eb; padding-top: 8px; font-size: 9px; color: #6b7280; text-align: center; }
    </style>
</head>
<body>
    @php
        $pacienteNombre = $pacientePersona ? trim($pacientePersona->nombres_per . ' ' . $pacientePersona->apellidos_per) : 'N/A';
        $psicologoNombre = $psicologoPersona ? trim($psicologoPersona->nombres_per . ' ' . $psicologoPersona->apellidos_per) : 'Psicólogo Tratante';
        $cedulaPaciente = $pacientePersona->cedula_per ?? '-';
        $fechaEval = !empty($informe->fecha_emision_ips)
            ? \Carbon\Carbon::parse($informe->fecha_emision_ips)->format('d/m/Y')
            : ($informe->created_at ? \Carbon\Carbon::parse($informe->created_at)->format('d/m/Y') : now()->format('d/m/Y'));
        $tokensDoc = [
            'codigo'           => $informe->codigo_ips ?? '',
            'paciente_nombre'  => $pacienteNombre,
            'paciente_cedula'  => $cedulaPaciente,
            'cedula'           => $cedulaPaciente,
            'psicologo_nombre' => $psicologoNombre,
            'fecha_evaluacion' => $fechaEval,
            'fecha_emision'    => now()->format('d/m/Y'),
        ];
    @endphp
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'psicologia_informe'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'psicologia_informe', 'tokensDoc' => $tokensDoc ?? []])

    <div class="meta">
        <strong>Código:</strong> {{ $informe->codigo_ips }} &nbsp;|&nbsp;
        <strong>Fecha de Emisión:</strong> {{ now()->format('d/m/Y') }} &nbsp;|&nbsp;
        <strong>Lapso:</strong> {{ optional($informe->lapso)->codigo_laa ?? 'Vigente' }}
    </div>

    <div class="box">
        <div class="box-title">Datos de Identificación del Estudiante / Paciente</div>
        <table class="info">
            <tr>
                <td style="width: 55%;"><strong>Nombres y Apellidos:</strong> {{ $pacientePersona ? trim($pacientePersona->nombres_per . ' ' . $pacientePersona->apellidos_per) : 'N/A' }}</td>
                <td style="width: 45%;"><strong>Cédula de Identidad:</strong> V-{{ $pacientePersona->cedula_per ?? '-' }}</td>
            </tr>
            <tr>
                <td><strong>Programa / PNF Actual:</strong> {{ optional($pnfActual)->nombre_prg ?? 'No especificado' }}</td>
                <td><strong>Semestre / Trayecto:</strong> {{ $pacientePersona->semestre_per ?? '-' }}</td>
            </tr>
            <tr>
                <td><strong>Sede Académica:</strong> {{ $sedeNombre }}</td>
                <td><strong>Tipo de Informe:</strong> {{ ucfirst(str_replace('_', ' ', $informe->tipo_informe_ips)) }}</td>
            </tr>
            @if ($informe->orientacionCambioPnf)
                <tr>
                    <td colspan="2">
                        <strong>Trámite de Cambio de PNF:</strong>
                        {{ optional($informe->orientacionCambioPnf->programaOrigen)->nombre_prg ?? 'Sin PNF origen' }}
                        &rarr;
                        {{ optional($informe->orientacionCambioPnf->programaDestino)->nombre_prg ?? '-' }}
                        @if ($informe->orientacionCambioPnf->recomendacion_final_ocp)
                            ({{ ucfirst(str_replace('_', ' ', $informe->orientacionCambioPnf->recomendacion_final_ocp)) }})
                        @endif
                    </td>
                </tr>
            @endif
        </table>
    </div>

    @if ($informe->motivo_referencia_ips)
        <div class="section">
            <h3>Motivo de Solicitud / Referencia</h3>
            <p>{{ $informe->motivo_referencia_ips }}</p>
        </div>
    @endif

    <div class="section">
        <h3>Síntesis de Atención / Evaluación Emitible</h3>
        <p>{{ $informe->resumen_emitible_ips }}</p>
    </div>

    @if ($informe->recomendaciones_ips)
        <div class="section">
            <h3>Recomendaciones</h3>
            <p>{{ $informe->recomendaciones_ips }}</p>
        </div>
    @endif

    <div style="margin-top: 14px; font-size: 10px; color: #374151;">
        <strong>Profesional Tratante:</strong> {{ $psicologoNombre }} — Psicólogo / Área de Salud Mental UPTP
    </div>

    <div class="note-footer">
        Documento emitido con fines administrativos e institucionales. La historia clínica y notas privadas de sesión permanecen bajo reserva profesional.
    </div>

    @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'psicologia_informe', 'tokensDoc' => $tokensDoc ?? []])
</body>
</html>
