<?php

namespace App\Services\Deporte;

use App\Models\Deporte\PrestamoDeportivo;
use App\Models\Deporte\SancionDeportiva;
use App\Support\Sedes\SedeActiva;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DeporteHomeService
{
    public function __construct(private PrestamoService $prestamos)
    {
    }

    public function datos(array $filtros = []): array
    {
        $this->prestamos->marcarVencidos();

        [$inicio, $fin] = $this->periodo(
            (string) ($filtros['periodo'] ?? '30dias'),
            isset($filtros['fecha_inicio']) ? (string) $filtros['fecha_inicio'] : null,
            isset($filtros['fecha_fin']) ? (string) $filtros['fecha_fin'] : null,
        );

        $tipoReporte = in_array((string) ($filtros['tipo_reporte'] ?? 'todos'), ['todos', 'prestamos', 'sanciones'], true)
            ? (string) ($filtros['tipo_reporte'] ?? 'todos')
            : 'todos';
        $estado = trim((string) ($filtros['estado'] ?? ''));
        $buscar = trim((string) ($filtros['buscar'] ?? ''));

        $prestamosPeriodo = PrestamoDeportivo::query()
            ->whereBetween('fecha_prestamo_prd', [$inicio, $fin]);

        $prestamosHoy = (clone $prestamosPeriodo)->count();
        $prestamosSemana = PrestamoDeportivo::query()
            ->whereBetween('fecha_prestamo_prd', [Carbon::today()->subDays(6)->startOfDay(), Carbon::today()->endOfDay()])
            ->count();

        $prestamosVencidos = PrestamoDeportivo::query()
            ->with(['persona', 'producto', 'detalles.producto'])
            ->where('estado_prd', PrestamoDeportivo::ESTADO_VENCIDO)
            ->whereBetween('fecha_prestamo_prd', [$inicio, $fin])
            ->when($buscar !== '', fn ($consulta) => $consulta->whereHas('persona', fn ($persona) => $persona->where(fn ($filtro) => $filtro
                ->whereRaw('LOWER(cedula_per) LIKE ?', ['%' . mb_strtolower($buscar) . '%'])
                ->orWhereRaw('LOWER(nombres_per) LIKE ?', ['%' . mb_strtolower($buscar) . '%'])
                ->orWhereRaw('LOWER(apellidos_per) LIKE ?', ['%' . mb_strtolower($buscar) . '%']))))
            ->orderBy('fecha_devolucion_esperada_prd')
            ->get();

        $prestamosAnteriores = PrestamoDeportivo::query()
            ->with(['persona', 'producto', 'detalles.producto'])
            ->whereBetween('fecha_prestamo_prd', [$inicio, $fin])
            ->when($estado !== '' && $tipoReporte !== 'sanciones', fn ($consulta) => $consulta->where('estado_prd', $estado))
            ->when($buscar !== '', fn ($consulta) => $consulta->whereHas('persona', fn ($persona) => $persona->where(fn ($filtro) => $filtro
                ->whereRaw('LOWER(cedula_per) LIKE ?', ['%' . mb_strtolower($buscar) . '%'])
                ->orWhereRaw('LOWER(nombres_per) LIKE ?', ['%' . mb_strtolower($buscar) . '%'])
                ->orWhereRaw('LOWER(apellidos_per) LIKE ?', ['%' . mb_strtolower($buscar) . '%']))))
            ->orderByDesc('fecha_prestamo_prd')
            ->limit(8)
            ->get();

        $sancionesPeriodo = SancionDeportiva::query()
            ->whereBetween('fecha_sancion_snd', [$inicio->toDateString(), $fin->toDateString()]);

        $sanciones = SancionDeportiva::query()
            ->with(['persona', 'prestamo.producto', 'prestamo.detalles.producto'])
            ->whereBetween('fecha_sancion_snd', [$inicio->toDateString(), $fin->toDateString()])
            ->when($estado !== '' && $tipoReporte !== 'prestamos', fn ($consulta) => $consulta->where('estado_snd', $estado))
            ->when($buscar !== '', fn ($consulta) => $consulta->whereHas('persona', fn ($persona) => $persona->where(fn ($filtro) => $filtro
                ->whereRaw('LOWER(cedula_per) LIKE ?', ['%' . mb_strtolower($buscar) . '%'])
                ->orWhereRaw('LOWER(nombres_per) LIKE ?', ['%' . mb_strtolower($buscar) . '%'])
                ->orWhereRaw('LOWER(apellidos_per) LIKE ?', ['%' . mb_strtolower($buscar) . '%']))))
            ->orderByDesc('fecha_sancion_snd')
            ->limit(8)
            ->get();

        $totalSanciones = (clone $sancionesPeriodo)->count();
        $estudiantesSancionados = (clone $sancionesPeriodo)->whereNotNull('per_id')->distinct()->count('per_id');

        $detallesSanciones = (clone $sancionesPeriodo)
            ->with('persona')
            ->get()
            ->groupBy('per_id')
            ->map(fn ($registros) => (object) [
                'persona' => $registros->first()->persona,
                'total' => $registros->count(),
            ])
            ->sortBy(fn ($estudiante) => mb_strtolower(trim(($estudiante->persona?->nombres_per ?? '') . ' ' . ($estudiante->persona?->apellidos_per ?? ''))))
            ->values();

        $sedeId = SedeActiva::id();

        return [
            'prestamosHoy' => $tipoReporte === 'sanciones' ? 0 : $prestamosHoy,
            'prestamosSemana' => $tipoReporte === 'sanciones' ? 0 : $prestamosSemana,
            'prestamosVencidos' => in_array($tipoReporte, ['todos', 'prestamos'], true) ? $prestamosVencidos : collect(),
            'prestamosAnteriores' => in_array($tipoReporte, ['todos', 'prestamos'], true) ? $prestamosAnteriores : collect(),
            'totalSanciones' => $tipoReporte === 'prestamos' ? 0 : $totalSanciones,
            'estudiantesSancionados' => $tipoReporte === 'prestamos' ? 0 : $estudiantesSancionados,
            'sanciones' => in_array($tipoReporte, ['todos', 'sanciones'], true) ? $sanciones : collect(),
            'detallesSanciones' => $detallesSanciones,
            'fechaInicio' => $inicio,
            'fechaFin' => $fin,
            'periodo' => (string) ($filtros['periodo'] ?? '30dias'),
            'tipoReporte' => $tipoReporte,
            'estado' => $estado,
            'buscar' => $buscar,
            'sedeNombre' => $sedeId ? DB::table('sede')->where('id_sed', $sedeId)->value('nombre_sed') : null,
        ];
    }

    private function periodo(string $periodo, ?string $fechaInicio, ?string $fechaFin): array
    {
        $hoy = Carbon::today();

        return match ($periodo) {
            'hoy' => [$hoy->copy()->startOfDay(), $hoy->copy()->endOfDay()],
            '7dias' => [$hoy->copy()->subDays(6)->startOfDay(), $hoy->copy()->endOfDay()],
            '30dias' => [$hoy->copy()->subDays(29)->startOfDay(), $hoy->copy()->endOfDay()],
            'este_mes' => [$hoy->copy()->startOfMonth()->startOfDay(), $hoy->copy()->endOfMonth()->endOfDay()],
            'mes_anterior' => [$hoy->copy()->subMonth()->startOfMonth()->startOfDay(), $hoy->copy()->subMonth()->endOfMonth()->endOfDay()],
            'personalizado' => $this->periodoPersonalizado($fechaInicio, $fechaFin, $hoy),
            default => [$hoy->copy()->subDays(29)->startOfDay(), $hoy->copy()->endOfDay()],
        };
    }

    private function periodoPersonalizado(?string $fechaInicio, ?string $fechaFin, Carbon $hoy): array
    {
        try {
            $inicio = $fechaInicio ? Carbon::parse($fechaInicio)->startOfDay() : $hoy->copy()->subDays(29)->startOfDay();
            $fin = $fechaFin ? Carbon::parse($fechaFin)->endOfDay() : $hoy->copy()->endOfDay();

            return $inicio->lte($fin) ? [$inicio, $fin] : [$fin, $inicio];
        } catch (\Throwable) {
            return [$hoy->copy()->subDays(29)->startOfDay(), $hoy->copy()->endOfDay()];
        }
    }
}
