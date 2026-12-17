<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe Psicológico {{ $informe->codigo_ips }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; margin: 28px 34px; line-height: 1.5; }
        .header { text-align: center; border-bottom: 2px solid #991b1b; padding-bottom: 12px; margin-bottom: 18px; }
        .header .inst { font-size: 10px; font-weight: bold; color: #4b5563; text-transform: uppercase; letter-spacing: 0.5px; }
        .header h1 { margin: 4px 0; font-size: 16px; color: #991b1b; text-transform: uppercase; }
        .header .meta { font-size: 10px; color: #374151; }
        .box { border: 1px solid #d1d5db; border-radius: 6px; padding: 12px 14px; margin-bottom: 14px; background: #f9fafb; }
        .box-title { font-size: 10px; font-weight: bold; text-transform: uppercase; color: #991b1b; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; margin-bottom: 8px; }
        table.info { width: 100%; border-collapse: collapse; }
        table.info td { padding: 3px 6px; font-size: 11px; vertical-align: top; }
        .section { margin-bottom: 14px; }
        .section h3 { font-size: 11px; font-weight: bold; text-transform: uppercase; color: #111827; border-left: 3px solid #991b1b; padding-left: 8px; margin-bottom: 6px; }
        .section p { margin: 0; text-align: justify; white-space: pre-line; font-size: 11px; }
        .signatures { width: 100%; border-collapse: collapse; margin-top: 52px; }
        .signatures td { width: 50%; text-align: center; padding: 0 22px; vertical-align: bottom; }
        .sig-line { border-top: 1px solid #111827; padding-top: 6px; margin-top: 48px; font-size: 10px; }
        .stamp-note { font-size: 9px; color: #6b7280; margin-top: 4px; }
        .footer { margin-top: 26px; border-top: 1px solid #e5e7eb; padding-top: 8px; font-size: 9px; color: #6b7280; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="inst">República Bolivariana de Venezuela<br>Universidad Politécnica Territorial del Oeste de Sucre "Clodosbaldo Russián"</div>
        <h1>Informe Psicológico Emitible</h1>
        <div class="meta">
            <strong>Código:</strong> {{ $informe->codigo_ips }} &nbsp;|&nbsp;
            <strong>Fecha de Emisión:</strong> {{ now()->format('d/m/Y') }} &nbsp;|&nbsp;
            <strong>Lapso:</strong> {{ optional($informe->lapso)->codigo_laa ?? 'Vigente' }}
        </div>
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

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-line">
                    <strong>{{ $psicologoPersona ? trim($psicologoPersona->nombres_per . ' ' . $psicologoPersona->apellidos_per) : 'Psicólogo Tratante' }}</strong><br>
                    Psicólogo / Área de Salud Mental UPTP
                </div>
                <div class="stamp-note">Firma manuscrita y sello húmedo del profesional</div>
            </td>
            <td>
                <div class="sig-line">
                    <strong>Dirección de Bienestar Estudiantil</strong><br>
                    Recepción y Validación Institucional
                </div>
                <div class="stamp-note">Firma y sello húmedo de Bienestar Estudiantil</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Documento emitido con fines administrativos e institucionales. La historia clínica y notas privadas de sesión permanecen bajo reserva profesional.
    </div>
</body>
</html>
