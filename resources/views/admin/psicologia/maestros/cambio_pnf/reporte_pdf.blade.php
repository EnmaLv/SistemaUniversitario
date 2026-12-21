<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte General de Cambio de PNF</title>
    @include('pdf.partials.estilo-institucional', ['codigoPlantilla' => 'psicologia_cambio_pnf'])
    <style>
        .sub-header { text-align: center; border-bottom: 2px solid #991b1b; padding-bottom: 8px; margin-bottom: 14px; font-size: 11px; color: #4b5563; }
        .stats { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .stats td { border: 1px solid #d1d5db; padding: 6px 10px; text-align: center; background: #f9fafb; }
        .stats .val { font-size: 15px; font-weight: bold; color: #111827; display: block; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data th { background: #991b1b; color: #ffffff; padding: 6px; font-size: 10px; text-align: left; text-transform: uppercase; }
        table.data td { border-bottom: 1px solid #e5e7eb; padding: 6px; font-size: 10px; }
        .footer-meta { margin-top: 14px; font-size: 9px; text-align: right; color: #6b7280; }
    </style>
</head>
<body>
    @php
        $casosCol = collect($casos ?? []);
        $totalCasos = $resumen['total'] ?? $casosCol->count();
        if ($casosCol->count() === 1) {
            $casoUnico = $casosCol->first();
            $personaCaso = optional($casoUnico->estudiante)->persona;
            $estNombre = $personaCaso ? trim(($personaCaso->nombres_per ?? '') . ' ' . ($personaCaso->apellidos_per ?? '')) : 'N/A';
            $estCedula = $personaCaso->cedula_per ?? '-';
            $pnfOrigen = optional($casoUnico->programaOrigen)->nombre_prg ?? 'Sin PNF origen';
            $pnfDestino = optional($casoUnico->programaDestino)->nombre_prg ?? '-';
        } else {
            $consolidadoTexto = 'Consolidado (' . $totalCasos . ' casos)';
            $estNombre = $consolidadoTexto;
            $estCedula = 'Varios';
            $pnfOrigen = 'Varios';
            $pnfDestino = 'Varios';
        }
        $tokensDoc = [
            'total_casos'       => $totalCasos,
            'pendientes'        => $resumen['pendientes'] ?? 0,
            'en_evaluacion'     => $resumen['en_evaluacion'] ?? 0,
            'completados'       => $resumen['completados'] ?? 0,
            'estudiante_nombre' => $estNombre,
            'estudiante_cedula' => $estCedula,
            'pnf_origen'        => $pnfOrigen,
            'pnf_destino'       => $pnfDestino,
            'fecha_emision'     => now()->format('d/m/Y'),
        ];
    @endphp
    @include('pdf.partials.cintillo-pie', ['codigoPlantilla' => 'psicologia_cambio_pnf'])
    @include('pdf.partials.encabezado-plantilla', ['codigoPlantilla' => 'psicologia_cambio_pnf', 'tokensDoc' => $tokensDoc ?? []])

    <div class="sub-header">
        <strong>Reporte General de Solicitudes de Cambio de PNF</strong>
    </div>

    <table class="stats">
        <tr>
            <td>Total Casos <span class="val">{{ $resumen['total'] }}</span></td>
            <td>Pendientes <span class="val">{{ $resumen['pendientes'] }}</span></td>
            <td>En Evaluación <span class="val">{{ $resumen['en_evaluacion'] }}</span></td>
            <td>Informe Emitido <span class="val">{{ $resumen['informe_emitido'] }}</span></td>
            <td>Completados <span class="val">{{ $resumen['completados'] }}</span></td>
            <td>Con Exposición Requerida <span class="val">{{ $resumen['con_exposicion'] }}</span></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Estudiante</th>
                <th>Cédula</th>
                <th>Sede</th>
                <th>Lapso</th>
                <th>PNF Origen</th>
                <th>PNF Destino</th>
                <th>Exposición Motivos</th>
                <th>Estado</th>
                <th>Recomendación</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($casos as $c)
                @php $p = optional($c->estudiante)->persona; @endphp
                <tr>
                    <td>{{ $p ? trim($p->nombres_per . ' ' . $p->apellidos_per) : 'N/A' }}</td>
                    <td>{{ $p->cedula_per ?? '-' }}</td>
                    <td>{{ optional(optional($p)->sede)->nombre_sed ?? '-' }}</td>
                    <td>{{ optional($c->lapso)->codigo_laa ?? '-' }}</td>
                    <td>{{ optional($c->programaOrigen)->nombre_prg ?? 'Sin PNF origen' }}</td>
                    <td>{{ optional($c->programaDestino)->nombre_prg ?? '-' }}</td>
                    <td>{{ $c->requiere_exposicion_motivos_ocp ? ($c->exposicion_consignada_ocp ? 'Consignada' : 'Requerida') : 'No requerida' }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $c->estado_ocp)) }}</td>
                    <td>{{ $c->recomendacion_final_ocp ? ucfirst(str_replace('_', ' ', $c->recomendacion_final_ocp)) : 'Pendiente' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer-meta">
        Generado el {{ now()->format('d/m/Y g:i A') }}
    </div>

    @include('pdf.partials.cierre-firmas-plantilla', ['codigoPlantilla' => 'psicologia_cambio_pnf', 'tokensDoc' => $tokensDoc ?? []])
</body>
</html>
