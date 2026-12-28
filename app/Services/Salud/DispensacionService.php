<?php

namespace App\Services\Salud;

use App\Exceptions\Salud\StockInsuficienteException;
use App\Models\InventarioSedeLote;
use App\Models\Lote;
use App\Models\Producto;
use App\Models\salud\Consulta;
use App\Models\salud\DetalleRecetasMedica;
use App\Models\salud\Dispensacion;
use App\Models\salud\RecetasMedica;
use App\Support\Inventario\ServicioInventario;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Paso 3: dispensación de medicamentos con descuento FIFO de inventario.
 */
class DispensacionService
{
    public const SEDE_POR_DEFECTO = 1;

    public function __construct(
        private readonly ConversorDosis $conversor,
        private readonly ServicioInventario $inventario,
    ) {}

    public static function sedeDelUsuario($usuario): int
    {
        return (int) (\App\Support\Sedes\SedeActiva::idParaCrear() ?? self::SEDE_POR_DEFECTO);
    }

    /**
     * Indica si el checkbox "dispensar" del ítem viene marcado.
     */
    public static function marcadoParaDispensar(array $item): bool
    {
        return filter_var($item['dispensar'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Lotes vigentes con stock en la sede, ordenados FIFO por vencimiento.
     */
    public function lotesDisponiblesQuery(int $productoId, int $sedeId): Builder
    {
        return Lote::where('pdt_id', $productoId)
            ->where(function ($q) {
                $q->whereNull('fecha_vencimiento_lot')
                    ->orWhere('fecha_vencimiento_lot', '>=', now()->toDateString());
            })
            ->whereHas('inventarioSedeLotes', function ($q) use ($sedeId) {
                $q->where('sed_id', $sedeId)->where('cantidad_convertida_isl', '>', 0);
            })
            ->orderByRaw('fecha_vencimiento_lot IS NULL ASC')
            ->orderBy('fecha_vencimiento_lot', 'asc')
            ->orderBy('id_lot', 'asc');
    }

    /**
     * Lotes FIFO por cada detalle con cantidad pendiente.
     *
     * @return array<int, \Illuminate\Database\Eloquent\Collection>
     */
    public function lotesPorDetalle(Consulta $consulta, int $sedeId): array
    {
        if (!$consulta->receta) {
            return [];
        }

        $detallesPendientes = $consulta->receta->detalles->filter(fn ($d) => $d->cantidad_pendiente > 0);
        if ($detallesPendientes->isEmpty()) {
            return [];
        }

        $pdtIds = $detallesPendientes->pluck('pdt_id')->unique()->values()->all();
        $lotesPorProducto = Lote::whereIn('pdt_id', $pdtIds)
            ->where(function ($q) {
                $q->whereNull('fecha_vencimiento_lot')
                    ->orWhere('fecha_vencimiento_lot', '>=', now()->toDateString());
            })
            ->whereHas('inventarioSedeLotes', function ($q) use ($sedeId) {
                $q->where('sed_id', $sedeId)->where('cantidad_convertida_isl', '>', 0);
            })
            ->with(['inventarioSedeLotes' => fn($q) => $q->where('sed_id', $sedeId)])
            ->orderByRaw('fecha_vencimiento_lot IS NULL ASC')
            ->orderBy('fecha_vencimiento_lot', 'asc')
            ->orderBy('id_lot', 'asc')
            ->get()
            ->groupBy('pdt_id');

        $lotesPorDetalle = [];
        foreach ($detallesPendientes as $detalle) {
            $lotesPorDetalle[$detalle->id_drm] = $lotesPorProducto->get($detalle->pdt_id, collect());
        }

        return $lotesPorDetalle;
    }

    /**
     * Unidades de inventario que equivalen a una unidad de dosis del detalle (null si no hay conversión).
     *
     * @return array<int, float|null>
     */
    public function factoresPorDetalle(Consulta $consulta): array
    {
        if (!$consulta->receta) {
            return [];
        }

        return $consulta->receta->detalles
            ->mapWithKeys(fn($detalle) => [$detalle->id_drm => $this->conversor->factorDetalle($detalle)])
            ->all();
    }

    /**
     * Productos de salud activos con lotes vigentes y stock disponible en la sede (para emergencias).
     */
    public function productosConStockEnSede(int $sedeId): array
    {
        $hoy = now()->toDateString();

        $productos = Producto::with('unidad')
            ->where('status_id', Producto::STATUS_ACTIVO)
            ->whereHas('categoria', fn($q) => $q->where('tpr_id', RecetaService::TIPO_PRODUCTO_SALUD))
            ->whereHas('lotes', function ($q) use ($sedeId, $hoy) {
                $q->where(function ($fecha) use ($hoy) {
                    $fecha->whereNull('fecha_vencimiento_lot')
                        ->orWhere('fecha_vencimiento_lot', '>=', $hoy);
                })->whereHas('inventarioSedeLotes', function ($isl) use ($sedeId) {
                    $isl->where('sed_id', $sedeId)
                        ->where('cantidad_convertida_isl', '>', 0);
                });
            })
            ->orderBy('nombre_pdt')
            ->get();

        $productoIds = $productos->pluck('id_pdt')->all();
        $lotesPorProducto = !empty($productoIds)
            ? Lote::whereIn('pdt_id', $productoIds)
                ->where(function ($q) use ($hoy) {
                    $q->whereNull('fecha_vencimiento_lot')
                        ->orWhere('fecha_vencimiento_lot', '>=', $hoy);
                })
                ->whereHas('inventarioSedeLotes', function ($q) use ($sedeId) {
                    $q->where('sed_id', $sedeId)->where('cantidad_convertida_isl', '>', 0);
                })
                ->with(['inventarioSedeLotes' => fn($q) => $q->where('sed_id', $sedeId)])
                ->orderByRaw('fecha_vencimiento_lot IS NULL ASC')
                ->orderBy('fecha_vencimiento_lot', 'asc')
                ->orderBy('id_lot', 'asc')
                ->get()
                ->groupBy('pdt_id')
            : collect();

        return $productos->map(function (Producto $producto) use ($lotesPorProducto) {
            $lotes = $lotesPorProducto->get($producto->id_pdt, collect());

            $lotesJs = $lotes->map(function (Lote $lote) {
                $vence = $lote->fecha_vencimiento_lot
                    ? Carbon::parse($lote->fecha_vencimiento_lot)
                    : null;

                return [
                    'codigo'  => $lote->codigo_lote_lot,
                    'vence'   => $vence?->format('d/m/Y'),
                    'proximo' => $vence ? $vence->lte(now()->addDays(30)) : false,
                    'stock'   => (float) ($lote->inventarioSedeLotes->first()->cantidad_convertida_isl ?? 0),
                ];
            })->values();

            $stock = round((float) $lotesJs->sum('stock'), 2);

            return [
                'id'          => (int) $producto->id_pdt,
                'codigo'      => $producto->codigo_pdt,
                'nombre'      => $producto->nombre_pdt,
                'unidad_base' => $producto->unidad?->abreviatura_unm ?: ($producto->unidad?->nombre_unm ?? ''),
                'stock'       => $stock,
                'lotes'       => $lotesJs->all(),
            ];
        })->filter(fn($item) => $item['stock'] > 0)->values()->all();
    }

    public function stockDisponibleEnSede(int $productoId, int $sedeId): float
    {
        $loteIds = $this->lotesDisponiblesQuery($productoId, $sedeId)->pluck('id_lot');

        if ($loteIds->isEmpty()) {
            return 0.0;
        }

        return round((float) InventarioSedeLote::whereIn('lot_id', $loteIds)
            ->where('sed_id', $sedeId)
            ->sum('cantidad_convertida_isl'), 2);
    }

    public function cantidadInventario(DetalleRecetasMedica $detalle, float $cantidadDosis, $cantidadIndicada = null): ?float
    {
        $convertida = $this->conversor->aInventario($detalle, $cantidadDosis);

        if ($convertida !== null && $convertida > 0) {
            return $convertida;
        }

        $indicada = is_numeric($cantidadIndicada) ? round((float) $cantidadIndicada, 2) : 0.0;

        return $indicada > 0 ? $indicada : null;
    }

    /**
     * Registra las entregas, descuenta inventario y actualiza el estado de la receta.
     *
     * @param array $items Ítems validados, indexados por ID de detalle
     * @return array{creados:int, estado:int}
     *
     * @throws StockInsuficienteException
     */
    public function dispensar(Consulta $consulta, array $items, int $sedeId, int $usuarioId): array
    {
        $receta  = $consulta->receta;
        $creados = 0;

        DB::transaction(function () use ($consulta, $receta, $items, $sedeId, $usuarioId, &$creados) {
            $detalles = DetalleRecetasMedica::with('producto.unidad')
                ->where('rme_id', $receta->id_rme)
                ->lockForUpdate()
                ->get();

            foreach ($detalles as $detalle) {
                $item          = $items[$detalle->id_drm] ?? [];
                $cantidadInput = (float) ($item['cantidad'] ?? 0);

                if (!self::marcadoParaDispensar($item) || $cantidadInput <= 0) {
                    continue;
                }

                $cantidad = min($cantidadInput, $detalle->cantidad_pendiente);

                if ($cantidad <= 0) {
                    continue;
                }

                $cantidadInventario = $this->cantidadInventario($detalle, $cantidad, $item['cantidad_inventario'] ?? null);

                if ($cantidadInventario === null) {
                    throw StockInsuficienteException::sinCantidadInventario($detalle->producto->nombre_pdt ?? 'producto');
                }

                $this->dispensarDetalle(
                    $consulta,
                    $receta,
                    $detalle,
                    $cantidad,
                    $cantidadInventario,
                    $item['observaciones'] ?? null,
                    $sedeId,
                    $usuarioId
                );

                $creados++;
            }
        });

        // Fuera de la transacción: verificar pendientes y actualizar estado
        $estado = $this->actualizarEstadoReceta($receta, $creados);

        return ['creados' => $creados, 'estado' => $estado];
    }

    /**
     * Registra entregas directas para una atención de emergencia (sin receta previa),
     * descontando lotes FIFO en la sede y cerrando la orden interna.
     *
     * @param array<int, array{producto_id:int|string, cantidad:float|int|string, observaciones?:string|null}> $items
     * @return array{creados:int, estado:int}
     *
     * @throws StockInsuficienteException
     */
    public function dispensarEmergencia(Consulta $consulta, array $items, int $sedeId, int $usuarioId): array
    {
        $orden   = $consulta->obtenerOCrearOrdenEmergencia($consulta->medico_per_id ?? $usuarioId);
        $creados = 0;

        DB::transaction(function () use ($consulta, $orden, $items, $sedeId, $usuarioId, &$creados) {
            $ordenBloqueada = RecetasMedica::where('id_rme', $orden->id_rme)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $ordenBloqueada->estado_rme === Consulta::RECETA_CERRADA) {
                return;
            }

            $productoIds = collect($items)
                ->pluck('producto_id')
                ->map(fn($id) => (int) $id)
                ->filter()
                ->unique()
                ->all();

            $productos = Producto::with('unidad')
                ->whereIn('id_pdt', $productoIds)
                ->get()
                ->keyBy('id_pdt');

            foreach ($items as $item) {
                $productoId = (int) ($item['producto_id'] ?? 0);
                $cantidad   = round((float) ($item['cantidad'] ?? 0), 2);
                $producto   = $productos->get($productoId);

                if (!$producto || $cantidad <= 0) {
                    continue;
                }

                $unidadTexto = $producto->unidad?->abreviatura_unm ?: ($producto->unidad?->nombre_unm ?? null);

                $detalle = $ordenBloqueada->detalles()->create([
                    'pdt_id'                 => $producto->id_pdt,
                    'unm_id'                 => $producto->unm_id,
                    'cantidad_drm'           => 0,
                    'cantidad_prescrita_drm' => $cantidad,
                    'unidad_prescrita_drm'   => $unidadTexto,
                    'equivalencia_ml_drm'    => 0,
                    'frecuencia_drm'         => 'Emergencia / Urgencia',
                    'fecha_inicio_drm'       => $consulta->fecha_cme?->toDateString() ?? now()->toDateString(),
                    'fecha_fin_drm'          => $consulta->fecha_cme?->toDateString() ?? now()->toDateString(),
                    'instrucciones_drm'      => $item['observaciones'] ?? null,
                ]);

                $detalle->setRelation('producto', $producto);

                $this->dispensarDetalle(
                    $consulta,
                    $ordenBloqueada,
                    $detalle,
                    $cantidad,
                    $cantidad,
                    $item['observaciones'] ?? null,
                    $sedeId,
                    $usuarioId
                );

                $creados++;
            }

            $ordenBloqueada->update(['estado_rme' => Consulta::RECETA_CERRADA]);
        });

        $orden->refresh();

        return ['creados' => $creados, 'estado' => (int) $orden->estado_rme];
    }

    /**
     * Entrega un detalle consumiendo lotes en orden FIFO.
     * La cantidad de dosis se acumula en el detalle; el inventario se descuenta en su unidad base.
     */
    private function dispensarDetalle(
        Consulta $consulta,
        RecetasMedica $receta,
        DetalleRecetasMedica $detalle,
        float $cantidadDosis,
        float $cantidadInventario,
        ?string $observaciones,
        int $sedeId,
        int $usuarioId
    ): void {
        $nombreProducto = $detalle->producto->nombre_pdt ?? 'producto';

        $lotes = $this->lotesDisponiblesQuery($detalle->pdt_id, $sedeId)
            ->lockForUpdate()
            ->get();

        if ($lotes->isEmpty()) {
            throw StockInsuficienteException::sinStock($nombreProducto, $sedeId);
        }

        $restante = $cantidadInventario;

        foreach ($lotes as $lote) {
            if ($restante <= 0) {
                break;
            }

            $restante = round($restante - $this->descontarDeLote(
                $consulta,
                $receta,
                $detalle,
                $lote,
                $restante,
                $observaciones,
                $sedeId,
                $usuarioId
            ), 2);
        }

        if ($restante > 0) {
            throw StockInsuficienteException::faltante($nombreProducto, $restante);
        }

        $detalle->update([
            'cantidad_drm' => round((float) $detalle->cantidad_drm + $cantidadDosis, 2),
        ]);
    }

    /**
     * Descuenta de un lote lo que pueda (en unidad base) y registra dispensación + movimiento.
     *
     * @return float Cantidad base tomada de este lote (0 si no tenía stock en la sede)
     */
    private function descontarDeLote(
        Consulta $consulta,
        RecetasMedica $receta,
        DetalleRecetasMedica $detalle,
        Lote $lote,
        float $restante,
        ?string $observaciones,
        int $sedeId,
        int $usuarioId
    ): float {
        $existencia = InventarioSedeLote::where('lot_id', $lote->id_lot)
            ->where('sed_id', $sedeId)
            ->lockForUpdate()
            ->first();

        $disponible = round((float) ($existencia->cantidad_convertida_isl ?? 0), 2);
        $cantidad = round(min($disponible, $restante), 2);

        if ($cantidad <= 0) {
            return 0;
        }

        $unidadInventario = $detalle->producto->unm_id ?? $detalle->unm_id;

        $dispensacion = Dispensacion::create([
            'rme_id'                 => $receta->id_rme,
            'drm_id'                 => $detalle->id_drm,
            'pdt_id'                 => $detalle->pdt_id,
            'paciente_per_id'        => $consulta->paciente_per_id,
            'lot_id'                 => $lote->id_lot,
            'cantidad_dsm'           => $cantidad,
            'unm_id'                 => $unidadInventario,
            'sed_id'                 => $sedeId,
            'use_id'                 => $usuarioId,
            'fecha_dispensacion_dsm' => now()->toDateString(),
            'observaciones_dsm'      => $observaciones,
        ]);

        $cantidadTexto = rtrim(rtrim(number_format((float) $detalle->cantidad_prescrita_drm, 2, '.', ''), '0'), '.');
        $unidadTexto   = mb_strtolower((string) $detalle->unidad_prescrita_drm);

        $observacionMovimiento = $receta->esOrdenEmergencia()
            ? 'Dispensación de emergencia #' . $consulta->id_cme . ' · Lote ' . $lote->codigo_lote_lot
                . ' · ' . $cantidadTexto . ($unidadTexto !== '' ? ' ' . $unidadTexto : '')
            : 'Dispensación en consulta #' . $consulta->id_cme . ' · Lote ' . $lote->codigo_lote_lot
                . ' · ' . $cantidadTexto . ' ' . $unidadTexto . ' recetadas';

        $this->inventario->salidaPorConvertida($lote->id_lot, $sedeId, $cantidad, [
            'unm_id'              => $unidadInventario,
            'referencia_type_moi' => 'Dispensacion',
            'referencia_id_moi'   => $dispensacion->id_dsm,
            'use_id'              => $usuarioId,
            'observacion_moi'     => $observacionMovimiento,
        ]);

        return $cantidad;
    }

    
    /**
     * Una vez procesada la dispensación en consultorio (total, parcial o sin entregas),
     * la receta se cierra siempre y la consulta pasa a estado completado/finalizado.
     */
    private function actualizarEstadoReceta(RecetasMedica $receta, int $creados): int
    {
        $receta->update(['estado_rme' => Consulta::RECETA_CERRADA]);

        return Consulta::RECETA_CERRADA;
    }

    public function mensajeResultado(array $resultado): string
    {
        if ($resultado['creados'] === 0) {
            return 'Atención finalizada sin entregas. La consulta ha sido cerrada.';
        }

        return "Se registraron {$resultado['creados']} dispensación(es) y se descontó el inventario. La atención ha sido finalizada.";
    }
}
