<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Constancia de Asistencia - {{ $paciente->persona->nombres_per }}</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'psicologia_constancia'])
    <style>
        .doc-subtitle {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            text-align: center;
            margin-bottom: 16px;
        }
        .content-body {
            margin-top: 20px;
            font-size: 13px;
            color: #374151;
            text-align: justify;
        }
        .salutation {
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 24px;
            color: #111827;
        }
        .text-paragraph {
            text-indent: 30px;
            margin-bottom: 20px;
        }
        .confidentiality-notice {
            background-color: #f9fafb;
            border-left: 3px solid #6b7280;
            padding: 12px 18px;
            font-size: 11px;
            color: #4b5563;
            margin-top: 24px;
            margin-bottom: 30px;
            font-style: italic;
        }
    </style>
</head>
<body>
    @php
        $pacienteNombre = trim(($paciente->persona->nombres_per ?? '') . ' ' . ($paciente->persona->apellidos_per ?? ''));
        $psicologoNombre = trim(($psicologo->persona->nombres_per ?? '') . ' ' . ($psicologo->persona->apellidos_per ?? ''));
        $cedulaPaciente = $paciente->persona->cedula_per ?? '';
        $tokensDoc = [
            'codigo'           => $cita->id_cps ?? '',
            'paciente_nombre'  => $pacienteNombre,
            'paciente_cedula'  => $cedulaPaciente,
            'cedula'           => $cedulaPaciente,
            'psicologo_nombre' => $psicologoNombre,
            'fecha_cita'       => $cita->fecha_cps ? $cita->fecha_cps->format('d/m/Y') : 'No registrada',
            'hora_cita'        => $cita->hora_cps ? \Carbon\Carbon::parse($cita->hora_cps)->format('g:i A') : ($cita->bloque_propuesto_cps ?: 'No registrada'),
            'fecha_emision'    => now()->format('d/m/Y'),
        ];
    @endphp
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'psicologia_constancia'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'psicologia_constancia', 'tokensDoc' => $tokensDoc ?? []])

    <main>
        <div class="doc-subtitle">Psic. {{ strtoupper($psicologoNombre) }}</div>

        <div class="content-body">
            <div class="salutation">A QUIEN PUEDA INTERESAR:</div>

            <div class="text-paragraph">
                Por medio de la presente se hace constar formalmente que el/la ciudadano(a) 
                <strong>{{ $paciente->persona->nombres_per }} {{ $paciente->persona->apellidos_per }}</strong>, 
                titular de la cédula de identidad 
                <strong>{{ $paciente->persona->cedula_per ?? 'No registrada' }}</strong>, 
                asistió a la consulta psicológica en el día 
                <strong>{{ $cita->fecha_cps ? $cita->fecha_cps->translatedFormat('d \d\e F \d\e Y') : 'No registrada' }}</strong> 
                a las 
                <strong>{{ $cita->hora_cps ? \Carbon\Carbon::parse($cita->hora_cps)->format('g:i A') : 'No registrada' }}</strong>, 
                siendo atendido(a) en el área correspondiente por el/la profesional de la psicología 
                <strong>Psic. {{ $psicologo->persona->nombres_per }} {{ $psicologo->persona->apellidos_per }}</strong>.
            </div>

            <div class="text-paragraph">
                Se expide esta constancia a petición de la parte interesada, en la Ciudad de Acarigua, estado Portuguesa, a partir de los 
                <strong>{{ date('d') }} días del mes de {{ \Carbon\Carbon::now()->translatedFormat('F') }} de {{ date('Y') }}</strong>.
            </div>

            <div class="confidentiality-notice">
                <strong>Nota de Confidencialidad:</strong> De conformidad con el artículo 15 del Código de Ética Profesional del Psicólogo, 
                la información clínica compartida durante la sesión es de carácter estrictamente confidencial. Por lo tanto, esta constancia 
                se limita a certificar únicamente la asistencia de la persona a su cita, sin revelar diagnósticos, tratamientos o detalles clínicos.
            </div>
        </div>

    </main>

    @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'psicologia_constancia', 'tokensDoc' => $tokensDoc ?? []])
</body>
</html>
