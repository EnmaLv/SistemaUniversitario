<?php

namespace App\Services\Comedor;

use App\Models\DetalleRegistroDiario;
use App\Models\Lote;
use App\Models\Modulo;
use App\Models\Producto;
use App\Models\Receta;
use App\Models\RecetaIngrediente;
use App\Models\SobranteComedor;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ComedorHomeService
{
    /**
     * Devuelve todos los datos iniciales del panel estadístico de Comedor.
     */
    public function getDashboardData(array $filtros = []): array
    {
        $fechaInicio = $filtros['start_date'] ?? Carbon::now()->subDays(30)->toDateString();
        $fechaFin    = $filtros['end_date']   ?? Carbon::now()->toDateString();

        $registros = $this->consultarRegistros($filtros, $fechaInicio, $fechaFin);
        $resumen   = $this->calcularResumen($registros, $fechaInicio, $fechaFin);

        return [
            'fechaInicio' => $fechaInicio,
            'fechaFin'    => $fechaFin,
            'registros'   => $registros,
            'resumen'     => $resumen,
            'pnfs'        => $this->pnfsDisponibles(),
        ];
    }

    /**
     * Query armada con joins para obtener los registros diarios + datos de persona y PNF.
     */
    protected function consultarRegistros(array $f, string $inicio, string $fin)
    {
        $query = \App\Support\Sedes\SedeActiva::filtrar(DB::table('registro_comedor as r'), 'r.sed_id')
            ->join('persona as p', 'r.per_id', '=', 'p.id_per')
            ->leftJoin('persona_programa as pp', 'r.pep_id', '=', 'pp.id_pep')
            ->leftJoin('programa as n', 'pp.prg_id', '=', 'n.id_prg')
            ->whereNull('r.deleted_at')
            ->whereBetween('r.fecha_comedor_rgc', [$inicio, $fin])
            ->select(
                'r.id_rgc',
                'r.fecha_comedor_rgc',
                'r.hora_comedor_rgc',
                'r.per_id',
                'r.pep_id',
                'p.nombres_per',
                'p.apellidos_per',
                'p.genero_per',
                'n.id_prg',
                'n.nombre_prg'
            );

        if (!empty($f['pnf_id'])) {
            $query->where('n.id_prg', $f['pnf_id']);
        }

        return $query->orderBy('r.fecha_comedor_rgc', 'desc')->get();
    }

    /**
     * Lista de PNF disponibles para el filtro.
     */
    protected function pnfsDisponibles()
    {
        return Cache::remember('comedor.pnfs_disponibles', 600, function () {
            return DB::table('programa')->orderBy('nombre_prg')->get(['id_prg', 'nombre_prg']);
        });
    }

    /**
     * IDs de productos que pertenecen al módulo "comedor" (categoría → tipo_producto → módulo).
     */
    protected function productosDelComedor(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('comedor.productos_ids', 600, function () {
            return DB::table('producto as p')
                ->join('categoria_producto as c', 'c.id_cap', '=', 'p.cap_id')
                ->join('tipo_producto as tp', 'tp.id_tpr', '=', 'c.tpr_id')
                ->join('modulo as m', 'm.id_mod', '=', 'tp.mod_id')
                ->where('m.key_mod', 'comedor')
                ->whereNull('p.deleted_at')
                ->pluck('p.id_pdt')
                ->map(fn ($id) => (int) $id)
                ->all();
        });
    }

    /**
     * Toda la lógica de cálculo del resumen.
     */
    protected function calcularResumen($registros, $fechaInicio, $fechaFin): array
    {
        $hoy    = Carbon::now();
        $limite = Carbon::now()->addDays(7);

        // ── Productos del comedor ──
        $productosIds = $this->productosDelComedor();

        // ── Porciones servidas (detalle_registro_diarios) ──
        $totalPorciones = (float) DetalleRegistroDiario::whereBetween('fecha_drc', [$fechaInicio, $fechaFin])
            ->sum('cantidad_servida_drc');

        // ── Sobrantes (agregado en SQL) ──
        $sobrantesAgrupados = SobranteComedor::whereBetween('fecha_sbc', [$fechaInicio, $fechaFin])
            ->selectRaw("COALESCE(NULLIF(TRIM(motivo_sbc), ''), 'Sin motivo') AS motivo, COALESCE(SUM(cantidad_sobrante_sbc), 0) AS total")
            ->groupByRaw("COALESCE(NULLIF(TRIM(motivo_sbc), ''), 'Sin motivo')")
            ->orderByDesc('total')
            ->get();

        $totalSobrantes = (float) $sobrantesAgrupados->sum('total');
        $sobrantesMotivos = $sobrantesAgrupados
            ->mapWithKeys(fn ($s) => [$s->motivo => (float) $s->total])
            ->toArray();

        // ── Recetas ──
        $totalRecetas = Receta::where('status_id', Receta::STATUS_ACTIVO)->count();

        // ── Lotes del comedor ──
        $lotesVencidos  = 0;
        $lotesPorVencer = 0;
        $lotesVigentes  = 0;

        if (! empty($productosIds)) {
            $hoyStr    = $hoy->toDateString();
            $limiteStr = $limite->toDateString();
            $statsLotes = DB::table('lote')
                ->whereIn('pdt_id', $productosIds)
                ->where('status_id', 1)
                ->whereNull('deleted_at')
                ->selectRaw(
                    "COUNT(*) FILTER (WHERE fecha_vencimiento_lot IS NOT NULL AND fecha_vencimiento_lot <= ?) AS vencidos,
                     COUNT(*) FILTER (WHERE fecha_vencimiento_lot IS NOT NULL AND fecha_vencimiento_lot > ? AND fecha_vencimiento_lot <= ?) AS por_vencer,
                     COUNT(*) FILTER (WHERE fecha_vencimiento_lot IS NULL OR fecha_vencimiento_lot > ?) AS vigentes",
                    [$hoyStr, $hoyStr, $limiteStr, $limiteStr]
                )
                ->first();

            $lotesVencidos  = (int) ($statsLotes->vencidos ?? 0);
            $lotesPorVencer = (int) ($statsLotes->por_vencer ?? 0);
            $lotesVigentes  = (int) ($statsLotes->vigentes ?? 0);
        }

        // ── Top ingredientes (productos del comedor) por gramos usados en recetas ──
        $topProductos = [];
        if (!empty($productosIds)) {
            $topProductos = RecetaIngrediente::query()
                ->join('producto as p', 'p.id_pdt', '=', 'receta_ingrediente.pdt_id')
                ->whereIn('receta_ingrediente.pdt_id', $productosIds)
                ->where('receta_ingrediente.status_id', RecetaIngrediente::STATUS_ACTIVO)
                ->select('receta_ingrediente.pdt_id', 'p.nombre_pdt', DB::raw('SUM(receta_ingrediente.cantidad_convertida_rci) as total_gramos'))
                ->groupBy('receta_ingrediente.pdt_id', 'p.nombre_pdt')
                ->orderByDesc('total_gramos')
                ->take(8)
                ->get()
                ->mapWithKeys(function ($item) {
                    $nombre = $item->nombre_pdt ?? ('Producto #' . $item->pdt_id);
                    return [$nombre => (float) $item->total_gramos];
                })
                ->toArray();
        }

        // ── Top recetas por número de ingredientes ──
        $topRecetas = Receta::where('status_id', Receta::STATUS_ACTIVO)
            ->select(['id_rct', 'nombre_rct'])
            ->withCount('recetaIngredientes')
            ->orderByDesc('receta_ingredientes_count')
            ->take(8)
            ->get()
            ->mapWithKeys(fn ($r) => [$r->nombre_rct => $r->receta_ingredientes_count])
            ->toArray();

        // ── Agrupaciones ──
        $resumen = [
            'total_servicios'      => $registros->count(),
            'total_personas'       => 0,
            'total_porciones'      => $totalPorciones,
            'total_sobrantes'      => round($totalSobrantes, 2),
            'total_recetas'        => $totalRecetas,
            'total_productos'      => count($productosIds),
            'lotes_vencidos'       => $lotesVencidos,
            'lotes_por_vencer'     => $lotesPorVencer,
            'lotes_vigentes'       => $lotesVigentes,
            'servicios_promedio'   => 0,
            'hora_pico'            => 'N/A',
            'comparativa_servicios' => 0,
            'genero' => ['masculino' => 0, 'femenino' => 0, 'otro' => 0],
            'por_hora'              => [],
            'por_pnf'               => [],
            'por_dia'               => [],
            'flujo_semanal'         => [],
            'top_productos'         => $topProductos,
            'top_recetas'           => $topRecetas,
            'sobrantes_por_motivo'  => [],
        ];

        $personas       = [];
        $horasBloques   = [];
        $pnfBloques     = [];
        $diaBloques     = [];
        $semanaBloques  = [];

        foreach ($registros as $r) {
            $personas[$r->per_id] = true;

            // Género
            $genero = strtolower(trim($r->genero_per ?? ''));
            if (in_array($genero, ['masculino', 'hombre', 'm'])) {
                $resumen['genero']['masculino']++;
            } elseif (in_array($genero, ['femenino', 'mujer', 'f'])) {
                $resumen['genero']['femenino']++;
            } else {
                $resumen['genero']['otro']++;
            }

            // Hora
            if ($r->hora_comedor_rgc) {
                try {
                    $bloque = Carbon::parse($r->hora_comedor_rgc)->format('h:00 A');
                    $horasBloques[$bloque] = ($horasBloques[$bloque] ?? 0) + 1;
                } catch (\Exception $e) {
                    // ignorar hora inválida
                }
            }

            // PNF
            $pnfNombre = $r->nombre_prg ?: 'Sin PNF';
            $pnfBloques[$pnfNombre] = ($pnfBloques[$pnfNombre] ?? 0) + 1;

            // Fecha
            if ($r->fecha_comedor_rgc) {
                $fecha = Carbon::parse($r->fecha_comedor_rgc);

                $diaKey = $fecha->format('Y-m-d');
                $diaBloques[$diaKey] = ($diaBloques[$diaKey] ?? 0) + 1;

                $semanaKey = $fecha->format('W-Y');
                $semanaBloques[$semanaKey] = ($semanaBloques[$semanaKey] ?? 0) + 1;
            }
        }

        $resumen['total_personas'] = count($personas);

        // Promedio semanal
        if ($resumen['total_servicios'] > 0 && $fechaInicio && $fechaFin) {
            $semanas = max(1, Carbon::parse($fechaInicio)->diffInDays(Carbon::parse($fechaFin))) / 7;
            $resumen['servicios_promedio'] = round($resumen['total_servicios'] / max(0.1, $semanas), 1);
        }

        // Ordenar
        arsort($horasBloques);
        arsort($pnfBloques);
        ksort($diaBloques);
        ksort($semanaBloques);

        $resumen['por_hora']        = $horasBloques;
        $resumen['por_pnf']         = $pnfBloques;
        $resumen['por_dia']         = $diaBloques;
        $resumen['flujo_semanal']   = $semanaBloques;
        $resumen['hora_pico']       = !empty($horasBloques) ? array_key_first($horasBloques) : 'N/A';

        // Sobrantes por motivo (precalculado en SQL)
        $resumen['sobrantes_por_motivo'] = $sobrantesMotivos;

        // Comparativa vs período anterior
        if ($fechaInicio && $fechaFin) {
            $inicio     = Carbon::parse($fechaInicio);
            $fin        = Carbon::parse($fechaFin);
            $dias       = $inicio->diffInDays($fin);
            $prevFin    = $inicio->copy()->subDay();
            $prevInicio = $prevFin->copy()->subDays($dias);

            $prev = \App\Support\Sedes\SedeActiva::filtrar(DB::table('registro_comedor'), 'sed_id')
                ->whereNull('deleted_at')
                ->whereBetween('fecha_comedor_rgc', [
                    $prevInicio->toDateString(),
                    $prevFin->toDateString(),
                ])->count();

            if ($prev > 0) {
                $resumen['comparativa_servicios'] = round(
                    (($resumen['total_servicios'] - $prev) / $prev) * 100, 1
                );
            } elseif ($resumen['total_servicios'] > 0) {
                $resumen['comparativa_servicios'] = 100;
            }
        }

        return $resumen;
    }
}