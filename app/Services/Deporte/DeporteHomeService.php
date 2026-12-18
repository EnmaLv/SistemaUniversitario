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
            'hoy'               => ServicioEventos::listar($hoy, $hoy, null, false),
            'proximos'          => ServicioEventos::listar($hoy->copy()->addDay(), $hoy->copy()->addDays(7), null, false)->take(8)->values(),
            'prestamosActivos'  => $prestamosActivos,
            'prestamosVencidos' => $prestamosVencidos,
            'sanciones'         => $sanciones,
            'implementos'       => $this->implementos($sedeId),
            'sedeNombre'        => $sedeId ? DB::table('sede')->where('id_sed', $sedeId)->value('nombre_sed') : null,
        ];
    }

    private function implementos(?int $sedeId): Collection
    {
        $existencias = DB::table('inventario_total')
            ->when($sedeId !== null, fn ($q) => $q->where('sed_id', $sedeId))
            ->groupBy('pdt_id')
            ->select('pdt_id')
            ->selectRaw('SUM(cantidad_convertida_total_int) AS cantidad')
            ->pluck('cantidad', 'pdt_id');

        $prestados = DB::table('detalle_prestamo_deportivo as detalle')
            ->join('prestamo_deportivo as prestamo', 'prestamo.id_prd', '=', 'detalle.prd_id')
            ->whereNull('detalle.deleted_at')
            ->whereNull('prestamo.deleted_at')
            ->whereIn('prestamo.estado_prd', [PrestamoDeportivo::ESTADO_ACTIVO, PrestamoDeportivo::ESTADO_VENCIDO])
            ->when($sedeId !== null, fn ($q) => $q->where('prestamo.sed_id', $sedeId))
            ->groupBy('detalle.pdt_id')
            ->select('detalle.pdt_id')
            ->selectRaw('SUM(detalle.cantidad_dpd) AS cantidad')
            ->pluck('cantidad', 'pdt_id');

        return TipoProducto::productosDeTipos(array_values(PrestamoDeportivo::TIPOS_PRODUCTO))
            ->where('producto.status_id', 1)
            ->orderBy('producto.nombre_pdt')
            ->get(['producto.id_pdt', 'producto.nombre_pdt', 'producto.stock_minimo_pdt', 'tipo_producto.nombre_tpr'])
            ->map(function ($producto) use ($existencias, $prestados) {
                $producto->oficina = false;
                $producto->cantidad = (float) ($existencias[$producto->id_pdt] ?? 0);
                $producto->prestados = (float) ($prestados[$producto->id_pdt] ?? 0);
                $producto->minimo = (float) $producto->stock_minimo_pdt;
                $producto->alerta = $producto->cantidad <= $producto->minimo;

                return $producto;
            })
            ->sortByDesc('alerta')
            ->values();
    }
}
