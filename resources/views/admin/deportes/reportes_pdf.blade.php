<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reportes de Deportes</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .periodo { border: 1px solid #d1d5db; padding: 8px; margin: 12px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th { background: #7f1d1d; color: white; text-align: left; }
        th, td { border: 1px solid #d1d5db; padding: 6px; }
        h2 { font-size: 14px; margin: 12px 0 6px; }
    </style>
</head>
<body>
    <h1>Reportes de préstamos y sanciones</h1>
    <div class="periodo">Período: {{ $datos['fechaInicio']->format('d/m/Y') }} - {{ $datos['fechaFin']->format('d/m/Y') }}</div>

    @if (in_array($datos['tipoReporte'], ['todos', 'prestamos'], true))
        <h2>Préstamos</h2>
        <table>
            <thead><tr><th>Persona</th><th>Cédula</th><th>Préstamo</th><th>Estado</th><th>Fecha</th></tr></thead>
            <tbody>
            @forelse ($datos['prestamosAnteriores'] as $prestamo)
                <tr>
                    <td>{{ $prestamo->persona ? trim($prestamo->persona->nombres_per . ' ' . $prestamo->persona->apellidos_per) : '-' }}</td>
                    <td>{{ $prestamo->persona?->cedula_per ?? '-' }}</td>
                    <td>{{ $prestamo->resumenProductos() }}</td>
                    <td>{{ \App\Models\Deporte\PrestamoDeportivo::etiquetaEstado($prestamo->estado_prd) }}</td>
                    <td>{{ $prestamo->fecha_prestamo_prd?->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No hay préstamos registrados en el período.</td></tr>
            @endforelse
            </tbody>
        </table>
    @endif

    @if (in_array($datos['tipoReporte'], ['todos', 'sanciones'], true))
        <h2>Sanciones</h2>
        <table>
            <thead><tr><th>Estudiante</th><th>Cédula</th><th>Motivo</th><th>Estado</th><th>Fecha</th></tr></thead>
            <tbody>
            @forelse ($datos['sanciones'] as $sancion)
                <tr>
                    <td>{{ $sancion->persona ? trim($sancion->persona->nombres_per . ' ' . $sancion->persona->apellidos_per) : '-' }}</td>
                    <td>{{ $sancion->persona?->cedula_per ?? '-' }}</td>
                    <td>{{ $sancion->motivo_snd }}</td>
                    <td>{{ $sancion->estaActiva() ? 'Activa' : 'Levantada' }}</td>
                    <td>{{ $sancion->fecha_sancion_snd?->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No hay sanciones registradas en el período.</td></tr>
            @endforelse
            </tbody>
        </table>
    @endif
</body>
</html>
