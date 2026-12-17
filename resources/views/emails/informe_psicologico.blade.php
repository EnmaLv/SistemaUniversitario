<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe Psicológico {{ $informe->codigo_ips }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5; background-color: #f9fafb; padding: 20px;">
    <div style="max-width: 620px; margin: 0 auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px;">
        <h2 style="margin: 0 0 8px; color: #991b1b; font-size: 18px;">
            Bienestar Estudiantil - Área de Psicología (UPTP)
        </h2>
        <p style="margin: 0 0 16px; font-size: 13px; color: #4b5563;">
            Se remite adjunto el <strong>Informe Psicológico Emitible</strong> código <strong>{{ $informe->codigo_ips }}</strong>.
        </p>

        <div style="background: #f3f4f6; border-radius: 8px; padding: 14px; font-size: 13px; margin-bottom: 16px;">
            <p style="margin: 4px 0;"><strong>Estudiante / Paciente:</strong> {{ $nombrePaciente }}</p>
            <p style="margin: 4px 0;"><strong>Cédula:</strong> {{ optional(optional($informe->paciente)->persona)->cedula_per ?? '-' }}</p>
            <p style="margin: 4px 0;"><strong>Tipo de Informe:</strong> {{ ucfirst(str_replace('_', ' ', $informe->tipo_informe_ips)) }}</p>
            <p style="margin: 4px 0;"><strong>Psicólogo Tratante:</strong>
                {{ trim((optional(optional($informe->psicologo)->persona)->nombres_per ?? '') . ' ' . (optional(optional($informe->psicologo)->persona)->apellidos_per ?? '')) }}
            </p>
        </div>

        <p style="font-size: 12px; color: #6b7280; margin: 0;">
            Nota institucional: Este documento contiene únicamente el resumen emitible autorizado. Para validez administrativa, debe imprimirse y consignarse con firma autógrafa y sello húmedo del profesional tratante y de Bienestar Estudiantil.
        </p>
    </div>
</body>
</html>
