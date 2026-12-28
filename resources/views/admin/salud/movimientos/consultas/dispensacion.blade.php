<x-app-layout>
    @php
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');

        $receta = $consulta->receta;
        $paciente = $consulta->paciente;
        $pacienteNombre = trim(($paciente->nombres_per ?? '') . ' ' . ($paciente->apellidos_per ?? ''));
        $medicoNombre = trim(($consulta->medico->nombres_per ?? '') . ' ' . ($consulta->medico->apellidos_per ?? ''));
        $recetaVencida =
            $receta->fecha_vigencia_rme && \Carbon\Carbon::parse($receta->fecha_vigencia_rme)->endOfDay()->isPast();

        $dispensacionesExistentes = $receta->detalles->flatMap->dispensaciones;
        $detallesPendientes = $receta->detalles->filter(fn($d) => $d->cantidad_pendiente > 0);
        $totalPendientes = $detallesPendientes->count();

        $esEmergencia = $esEmergencia ?? $consulta->esEmergencia();
        $productosEmergencia = $productosEmergencia ?? [];
        $oldEmergenciaItems = collect(old('emergencia_items', []))->values()->all();
        $tieneRecipeImprimible = $consulta->tieneRecipeImprimible();
    @endphp

    @include('admin.salud.movimientos.consultas.partials.ui')

    <div class="pt-6 pb-16 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            @php
                $puedeVolverAReceta = auth()->user()->puedeGestionarConsultaYReceta() && $consulta->requiereRecetacion();
            @endphp

            <x-consulta-encabezado
                :titulo="$esEmergencia ? 'Dispensación de emergencia' : 'Entrega de medicamentos'"
                :descripcion="$esEmergencia
                    ? 'Selecciona medicamentos o insumos con stock en la sede para entregar de inmediato (FIFO).'
                    : 'Confirma lo que se entrega hoy en farmacia.'"
                :step="3" :consulta="$consulta"
                :volver-url="$puedeVolverAReceta
                    ? route('admin.salud.movimientos.consultas.recetacion', $consulta)
                    : route('admin.salud.movimientos.consultas.index')" :volver-texto="$puedeVolverAReceta ? 'Volver a la receta' : 'Volver a consultas'" />

            <div x-data="dispensacionForm(@js([
                'esEmergencia' => $esEmergencia,
                'productos' => $productosEmergencia,
                'oldItems' => $oldEmergenciaItems,
            ]))" class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_340px] gap-6 items-start">

                {{-- ═══════════════ COLUMNA PRINCIPAL ═══════════════ --}}
                <div class="space-y-4 min-w-0">

                    @if (!$receta->tieneItemsPendientes())
                        {{-- ── Todo entregado / Cerrado ── --}}
                        <div class="cx-card px-6 py-12 text-center">
                            <span
                                class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 mb-4">
                                <i class="fas fa-check text-xl" aria-hidden="true"></i>
                            </span>
                            <h2 class="text-lg font-bold cx-text">
                                {{ $esEmergencia ? 'Atención de emergencia cerrada' : 'No queda nada por entregar' }}
                            </h2>
                            <p class="text-sm cx-muted mt-1.5 mb-6 max-w-sm mx-auto">
                                {{ $esEmergencia
                                    ? 'La dispensación de esta emergencia ya fue registrada y cerrada.'
                                    : 'Todos los medicamentos de esta receta ya fueron entregados o procesados.' }}
                            </p>
                            <div class="flex flex-wrap items-center justify-center gap-3">
                                @if ($tieneRecipeImprimible)
                                    <a href="{{ route('admin.salud.movimientos.consultas.recipe_pdf', $consulta) }}"
                                        target="_blank" class="cx-btn cx-btn-ghost !text-rose-600 dark:!text-rose-400">
                                        <i class="fas fa-file-pdf text-xs mr-1.5" aria-hidden="true"></i>
                                        Imprimir Récipe
                                    </a>
                                @endif
                                <a href="{{ route('admin.salud.movimientos.consultas.constancia', $consulta) }}"
                                    target="_blank" class="cx-btn cx-btn-ghost !text-teal-600 dark:!text-teal-400">
                                    <i class="fas fa-file-pdf text-xs mr-1.5" aria-hidden="true"></i>
                                    Imprimir Constancia
                                </a>
                                <a href="{{ route('admin.salud.movimientos.consultas.index') }}"
                                    class="cx-btn cx-btn-primary">
                                    Volver a consultas
                                </a>
                            </div>
                        </div>
                    @elseif ($esEmergencia)
                        {{-- ── MODO EMERGENCIA: Selector rápido de productos con stock FIFO ── --}}
                        <form x-ref="dispensacionForm" id="form-dispensacion"
                            action="{{ route('admin.salud.movimientos.consultas.dispensacion.store', $consulta) }}"
                            method="POST" class="rd-prevent-double-submit space-y-4">
                            @csrf

                            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                                <div>
                                    <h2 class="cx-title">Insumos y medicamentos a entregar</h2>
                                    <p class="text-xs cx-muted mt-0.5">
                                        Busca productos con existencias vigentes en la sede (#{{ $sedeId }}) para descontar por orden FIFO.
                                    </p>
                                </div>
                                <span class="cx-badge cx-badge-rose shrink-0">
                                    <i class="fas fa-kit-medical" aria-hidden="true"></i> Emergencia sin receta
                                </span>
                            </div>

                            @if ($errors->has('emergencia_items') || $errors->has('emergencia_items.*'))
                                <div role="alert"
                                    class="p-4 rounded-xl border border-rose-200 dark:border-rose-900 bg-rose-50 dark:bg-rose-950/30 text-sm text-rose-700 dark:text-rose-300">
                                    <p class="font-semibold">Revisa los insumos seleccionados:</p>
                                    <ul class="list-disc pl-5 mt-1 space-y-0.5 text-xs">
                                        @foreach (collect($errors->get('emergencia_items'))->merge($errors->get('emergencia_items.*'))->flatten()->unique() as $msg)
                                            <li>{{ $msg }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            {{-- Buscador rápido --}}
                            <div class="cx-card p-5">
                                <label for="buscar_emergencia" class="cx-label">
                                    Agregar medicamento o insumo
                                </label>
                                @if (empty($productosEmergencia))
                                    <div
                                        class="p-3.5 rounded-xl border border-amber-200 dark:border-amber-900 bg-amber-50/70 dark:bg-amber-950/20 text-xs text-amber-800 dark:text-amber-300 flex items-start gap-2.5">
                                        <i class="fas fa-circle-info mt-0.5" aria-hidden="true"></i>
                                        <span>
                                            No hay medicamentos ni insumos con existencias vigentes en tu sede (#{{ $sedeId }}).
                                            Si no se requiere entrega física, puedes cerrar la emergencia sin entregas.
                                        </span>
                                    </div>
                                @else
                                    <div class="relative" @click.outside="abiertoBuscador = false">
                                        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-xs cx-faint pointer-events-none"
                                            aria-hidden="true"></i>
                                        <input type="text" id="buscar_emergencia" x-model="busqueda" autocomplete="off"
                                            @focus="abiertoBuscador = true; indiceActivo = 0"
                                            @input="abiertoBuscador = true; indiceActivo = 0"
                                            @keydown="teclaBuscador($event)"
                                            placeholder="Buscar por nombre o código del medicamento / insumo..."
                                            class="cx-input !pl-9">

                                        <div x-show="abiertoBuscador" x-cloak class="cx-dropdown" role="listbox">
                                            <template x-for="(p, i) in opcionesDisponibles" :key="p.id">
                                                <button type="button" class="cx-option" role="option"
                                                    :data-activo="i === indiceActivo"
                                                    @mouseenter="indiceActivo = i"
                                                    @mousedown.prevent="agregarProducto(p)">
                                                    <span class="min-w-0 flex-1">
                                                        <span class="font-semibold block truncate" x-text="p.nombre"></span>
                                                        <span x-show="p.codigo" class="text-[11px] cx-faint"
                                                            x-text="`Código: ${p.codigo}`"></span>
                                                    </span>
                                                    <span class="cx-badge cx-badge-emerald shrink-0 tabular-nums"
                                                        x-text="`${fmt(p.stock)} ${p.unidad_base}`"></span>
                                                </button>
                                            </template>
                                            <p x-show="opcionesDisponibles.length === 0"
                                                class="px-3 py-2.5 text-xs cx-muted">
                                                No hay más productos disponibles que coincidan con "<span x-text="busqueda"></span>".
                                            </p>
                                        </div>
                                    </div>
                                    <p class="cx-hint">
                                        {{ count($productosEmergencia) }} productos con stock disponible en la sede.
                                    </p>
                                @endif
                            </div>

                            {{-- Lista de ítems agregados --}}
                            <template x-if="emergenciaItems.length === 0">
                                <div class="cx-card px-6 py-8 text-center">
                                    <p class="text-sm font-semibold cx-text">Aún no has agregado insumos o medicamentos</p>
                                    <p class="text-xs cx-muted mt-1">
                                        Usa el buscador de arriba para agregar lo que se entregará al paciente, o cierra sin entregas si no se dispensó material.
                                    </p>
                                </div>
                            </template>

                            <template x-for="(item, index) in emergenciaItems" :key="item.producto.id">
                                <article class="cx-card" :style="excedeEmergencia(item) ? 'border-color:#e11d48' : ''">
                                    <input type="hidden" :name="`emergencia_items[${index}][producto_id]`"
                                        :value="item.producto.id">

                                    <div class="flex items-start justify-between gap-3 px-5 py-4">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-[15px] font-bold cx-text"
                                                    x-text="item.producto.nombre"></span>
                                                <span class="cx-badge cx-badge-sky tabular-nums"
                                                    x-text="`Disponible: ${fmt(item.producto.stock)} ${item.producto.unidad_base}`"></span>
                                            </div>
                                            <p x-show="item.producto.codigo" class="text-xs cx-muted mt-0.5"
                                                x-text="`Código: ${item.producto.codigo}`"></p>
                                        </div>
                                        <button type="button" @click="quitarProducto(index)"
                                            class="w-8 h-8 rounded-lg flex items-center justify-center cx-faint hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors shrink-0"
                                            title="Quitar de la entrega"
                                            :aria-label="`Quitar ${item.producto.nombre}`">
                                            <i class="fas fa-trash-can text-xs" aria-hidden="true"></i>
                                        </button>
                                    </div>

                                    <div
                                        class="cx-divider px-5 py-4 grid grid-cols-1 md:grid-cols-[220px_minmax(0,1fr)] gap-4">
                                        {{-- Cantidad --}}
                                        <div>
                                            <label :for="`em_cant_${item.producto.id}`" class="cx-label">
                                                Cantidad a entregar<span class="cx-req" aria-hidden="true">*</span>
                                            </label>
                                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-600"
                                                style="border-color: var(--border-color);"
                                                :style="excedeEmergencia(item) ? 'border-color:#e11d48' : ''">
                                                <input type="number" :id="`em_cant_${item.producto.id}`"
                                                    :name="`emergencia_items[${index}][cantidad]`"
                                                    x-model.number="item.cantidad" min="0.01"
                                                    :max="item.producto.stock" step="0.01" inputmode="decimal"
                                                    class="w-full min-w-0 px-3.5 py-2.5 text-base font-bold tabular-nums bg-transparent border-0 focus:ring-0 cx-text">
                                                <span
                                                    class="px-3 flex items-center text-xs font-semibold cx-muted cx-soft"
                                                    x-text="item.producto.unidad_base"></span>
                                            </div>
                                            <div class="flex items-center justify-between mt-1.5">
                                                <span class="text-xs cx-muted">
                                                    Máximo <span class="font-semibold tabular-nums"
                                                        x-text="fmt(item.producto.stock)"></span>
                                                </span>
                                                <button type="button" class="cx-link !text-xs"
                                                    x-show="item.cantidad !== item.producto.stock"
                                                    @click="item.cantidad = item.producto.stock">Usar máximo</button>
                                            </div>
                                            <p x-show="excedeEmergencia(item)" x-cloak class="cx-error">
                                                <i class="fas fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
                                                Supera las existencias de la sede.
                                            </p>
                                            <p x-show="!(item.cantidad > 0)" x-cloak class="cx-error">
                                                <i class="fas fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
                                                Indica una cantidad mayor a 0.
                                            </p>
                                        </div>

                                        {{-- Lotes FIFO + observación --}}
                                        <div class="space-y-4 min-w-0">
                                            <div>
                                                <p class="cx-label">Se tomará de (FIFO)</p>
                                                <ul class="flex flex-wrap gap-2">
                                                    <template x-for="(a, i) in asignacionEmergencia(item)"
                                                        :key="a.codigo">
                                                        <li class="inline-flex items-center gap-2 pl-2 pr-3 py-1.5 rounded-lg border text-xs"
                                                            :class="i === 0 ?
                                                                'border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/30' :
                                                                ''"
                                                            style="border-color: var(--border-color);">
                                                            <span
                                                                class="font-bold tabular-nums text-red-700 dark:text-red-300"
                                                                x-text="`${fmt(a.toma)} ${item.producto.unidad_base}`"></span>
                                                            <span class="cx-faint">del lote</span>
                                                            <span class="font-semibold cx-text"
                                                                x-text="a.codigo"></span>
                                                            <span x-show="a.vence"
                                                                :class="a.proximo ?
                                                                    'text-amber-600 dark:text-amber-400 font-semibold' :
                                                                    'cx-muted'"
                                                                x-text="`vence ${a.vence}`"></span>
                                                        </li>
                                                    </template>
                                                    <li x-show="asignacionEmergencia(item).length === 0"
                                                        class="text-xs cx-muted">Indica una cantidad para ver los lotes.</li>
                                                </ul>

                                                <div x-data="{ verTodos: false }" class="mt-2">
                                                    <button type="button" class="cx-link !text-xs"
                                                        @click="verTodos = !verTodos" :aria-expanded="verTodos">
                                                        <span
                                                            x-text="verTodos ? 'Ocultar existencias' : `Ver existencias (${fmt(item.producto.stock)} ${item.producto.unidad_base} en ${item.producto.lotes.length} ${item.producto.lotes.length === 1 ? 'lote' : 'lotes'})`"></span>
                                                    </button>
                                                    <table x-show="verTodos" x-collapse class="mt-2 w-full text-xs">
                                                        <thead>
                                                            <tr class="cx-muted text-left">
                                                                <th class="font-medium py-1 pr-3">Orden</th>
                                                                <th class="font-medium py-1 pr-3">Lote</th>
                                                                <th class="font-medium py-1 pr-3">Vence</th>
                                                                <th class="font-medium py-1 text-right">Existencias</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <template x-for="(l, i) in item.producto.lotes"
                                                                :key="l.codigo">
                                                                <tr class="cx-divider">
                                                                    <td class="py-1.5 pr-3 cx-muted tabular-nums"
                                                                        x-text="i + 1"></td>
                                                                    <td class="py-1.5 pr-3 font-semibold cx-text"
                                                                        x-text="l.codigo"></td>
                                                                    <td class="py-1.5 pr-3"
                                                                        :class="l.proximo ?
                                                                            'text-amber-600 dark:text-amber-400 font-semibold' :
                                                                            'cx-muted'"
                                                                        x-text="l.vence || 'Sin fecha'"></td>
                                                                    <td class="py-1.5 text-right font-semibold tabular-nums cx-text"
                                                                        x-text="fmt(l.stock)"></td>
                                                                </tr>
                                                            </template>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>

                                            <div>
                                                <label :for="`em_obs_${item.producto.id}`" class="cx-label">
                                                    Observación<span class="cx-opt">(opcional)</span>
                                                </label>
                                                <input type="text" :id="`em_obs_${item.producto.id}`" maxlength="255"
                                                    :name="`emergencia_items[${index}][observaciones]`"
                                                    x-model="item.observaciones"
                                                    placeholder="Ej.: aplicado en sala de emergencia"
                                                    class="cx-input">
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            </template>
                        </form>
                    @else
                        <form x-ref="dispensacionForm" id="form-dispensacion"
                            action="{{ route('admin.salud.movimientos.consultas.dispensacion.store', $consulta) }}"
                            method="POST" class="rd-prevent-double-submit space-y-4">
                            @csrf

                            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                                <div>
                                    <h2 class="cx-title">Por entregar</h2>
                                </div>
                            </div>

                            @foreach ($detallesPendientes as $detalle)
                                @php
                                    $lotesDisponibles = $lotesPorDetalle[$detalle->id_drm] ?? collect();
                                    $lotesJs = $lotesDisponibles
                                        ->map(function ($l) {
                                            $vence = $l->fecha_vencimiento_lot
                                                ? \Carbon\Carbon::parse($l->fecha_vencimiento_lot)
                                                : null;
                                            return [
                                                'codigo' => $l->codigo_lote_lot,
                                                'vence' => $vence?->format('d/m/Y'),
                                                'proximo' => $vence ? $vence->lte(now()->addDays(30)) : false,
                                                'stock' =>
                                                    (float) ($l->inventarioSedeLotes->first()
                                                        ->cantidad_convertida_isl ?? 0),
                                            ];
                                        })
                                        ->values();
                                    $stockTotalSede = $lotesJs->sum('stock');
                                    $sinStock = $stockTotalSede <= 0;
                                    $pendiente = (float) $detalle->cantidad_pendiente;
                                    $unidadNombre = mb_strtolower(
                                        $detalle->unidad_prescrita_drm ?: optional($detalle->unidad)->nombre_unm ?? '',
                                    );
                                    $unidadProducto = optional(optional($detalle->producto)->unidad);
                                    $unidadBase = $unidadProducto->abreviatura_unm ?: $unidadProducto->nombre_unm ?? '';
                                    $factor = $factores[$detalle->id_drm] ?? null;
                                    $maxDosis = $factor ? min($pendiente, $stockTotalSede / $factor) : $pendiente;
                                    $prescrita = $detalle->cantidad_prescrita_drm ?? null;
                                    $oldDispensar = old("items.{$detalle->id_drm}.dispensar");
                                    $oldCantidad = old("items.{$detalle->id_drm}.cantidad");
                                    $oldInventario = old("items.{$detalle->id_drm}.cantidad_inventario");
                                    $configDetalle = [
                                        'id' => $detalle->id_drm,
                                        'nombre' => optional($detalle->producto)->nombre_pdt ?? '—',
                                        'unidad' => $unidadNombre,
                                        'unidadBase' => $unidadBase,
                                        'factor' => $factor,
                                        'dispensar' =>
                                            !$sinStock &&
                                            ($oldDispensar === null ||
                                                filter_var($oldDispensar, FILTER_VALIDATE_BOOLEAN)),
                                        'cantidad' => $sinStock ? 0 : (float) ($oldCantidad ?? $fmt($maxDosis)),
                                        'cantidadInventario' =>
                                            $oldInventario !== null && $oldInventario !== ''
                                                ? (float) $oldInventario
                                                : null,
                                        'pendiente' => $pendiente,
                                        'stock' => $stockTotalSede,
                                        'lotes' => $lotesJs,
                                    ];
                                @endphp

                                <article x-data="registrar(crearDetalle(@js($configDetalle)))" class="cx-card transition-opacity"
                                    :class="{ 'opacity-60': !dispensar }"
                                    @error("items.{$detalle->id_drm}.cantidad") style="border-color:#e11d48" @enderror>

                                    {{-- ── Cabecera seleccionable ── --}}
                                    <label
                                        class="flex items-start gap-4 p-5 {{ $sinStock ? 'cursor-not-allowed' : 'cursor-pointer' }}">
                                        <input type="hidden" name="items[{{ $detalle->id_drm }}][dispensar]"
                                            value="0">
                                        <input type="checkbox" name="items[{{ $detalle->id_drm }}][dispensar]"
                                            value="1" x-model="dispensar" {{ $sinStock ? 'disabled' : '' }}
                                            class="mt-0.5 w-5 h-5 rounded border-gray-300 text-red-600 focus:ring-red-500 disabled:opacity-40 shrink-0">

                                        <span class="flex-1 min-w-0">
                                            <span class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                                <span class="text-[15px] font-bold cx-text">
                                                    {{ optional($detalle->producto)->nombre_pdt ?? '—' }}
                                                </span>
                                                @if ($sinStock)
                                                    <span
                                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-xs font-semibold bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300">
                                                        <i class="fas fa-ban text-[10px]" aria-hidden="true"></i> Sin
                                                        existencias
                                                    </span>
                                                @endif
                                            </span>

                                            <span class="block text-xs cx-muted mt-1">
                                                {{ $detalle->frecuencia_drm }}
                                                @if ($detalle->instrucciones_drm)
                                                    <span class="cx-faint">—</span> {{ $detalle->instrucciones_drm }}
                                                @endif
                                            </span>

                                            <span
                                                class="block text-xs mt-1 font-medium cx-muted">
                                                Falta entregar {{ $fmt($pendiente) }} {{ $unidadNombre }}
                                                
                                            </span>
                                        </span>
                                    </label>

                                    @if ($sinStock)
                                        <div
                                            class="cx-divider px-5 py-3.5 flex items-start gap-3 text-sm bg-rose-50/50 dark:bg-rose-950/20">
                                            <i class="fas fa-circle-info text-rose-500 mt-0.5" aria-hidden="true"></i>
                                            <p class="text-rose-700 dark:text-rose-300">
                                                No hay lotes vigentes con existencias en tu sede
                                                (#{{ $sedeId }}), así que no se puede entregar hoy.
                                            </p>
                                        </div>
                                    @else
                                        <div x-show="dispensar" x-collapse>
                                            <div
                                                class="cx-divider px-5 py-4 grid grid-cols-1 md:grid-cols-[220px_minmax(0,1fr)] gap-4">

                                                {{-- Cantidad --}}
                                                <div>
                                                    <label for="cantidad_{{ $detalle->id_drm }}"
                                                        class="cx-label">Cantidad recetada que se entrega</label>
                                                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-600"
                                                        style="border-color: var(--border-color);"
                                                        :style="excede ? 'border-color:#e11d48' : ''">
                                                        <input type="number" id="cantidad_{{ $detalle->id_drm }}"
                                                            name="items[{{ $detalle->id_drm }}][cantidad]"
                                                            x-model.number="cantidad" :disabled="!dispensar"
                                                            min="0.01" :max="maxCantidad" step="0.01"
                                                            inputmode="decimal"
                                                            class="w-full min-w-0 px-3.5 py-2.5 text-base font-bold tabular-nums bg-transparent border-0 focus:ring-0 cx-text">
                                                        <span
                                                            class="px-3 flex items-center text-xs font-semibold cx-muted cx-soft">{{ $unidadNombre }}</span>
                                                    </div>
                                                    <div class="flex items-center justify-between mt-1.5">
                                                        <span class="text-xs cx-muted">
                                                            Máximo <span class="font-semibold tabular-nums"
                                                                x-text="fmt(maxCantidad)"></span>
                                                        </span>
                                                        <button type="button" class="cx-link !text-xs"
                                                            x-show="cantidad !== maxCantidad"
                                                            @click="cantidad = maxCantidad">Usar máximo</button>
                                                    </div>
                                                    <p x-show="excede" x-cloak class="cx-error">
                                                        <i class="fas fa-circle-exclamation mt-0.5"
                                                            aria-hidden="true"></i>
                                                        <span
                                                            x-text="baseADescontar > stock ? 'Supera las existencias de la sede.' : 'Supera lo pendiente.'"></span>
                                                    </p>
                                                    <p x-show="dispensar && !(cantidad > 0)" x-cloak class="cx-error">
                                                        <i class="fas fa-circle-exclamation mt-0.5"
                                                            aria-hidden="true"></i>
                                                        Indica una cantidad mayor a 0.
                                                    </p>
                                                    @error("items.{$detalle->id_drm}.cantidad")
                                                        <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                                                aria-hidden="true"></i>{{ $message }}</p>
                                                    @enderror

                                                </div>

                                                {{-- Lotes + observación --}}
                                                <div class="space-y-4 min-w-0">
                                                    <div>
                                                        <p class="cx-label">Se tomará de</p>
                                                        <ul class="flex flex-wrap gap-2">
                                                            <template x-for="(a, i) in asignacion"
                                                                :key="a.codigo">
                                                                <li class="inline-flex items-center gap-2 pl-2 pr-3 py-1.5 rounded-lg border text-xs"
                                                                    :class="i === 0 ?
                                                                        'border-red-200 dark:border-red-900 bg-red-50 dark:bg-red-950/30' :
                                                                        ''"
                                                                    style="border-color: var(--border-color);">
                                                                    <span
                                                                        class="font-bold tabular-nums text-red-700 dark:text-red-300"
                                                                        x-text="`${fmt(a.toma)} ${unidadBase}`"></span>
                                                                    <span class="cx-faint">del lote</span>
                                                                    <span class="font-semibold cx-text"
                                                                        x-text="a.codigo"></span>
                                                                    <span x-show="a.vence"
                                                                        :class="a.proximo ?
                                                                            'text-amber-600 dark:text-amber-400 font-semibold' :
                                                                            'cx-muted'"
                                                                        x-text="`vence ${a.vence}`"></span>
                                                                </li>
                                                            </template>
                                                            <li x-show="asignacion.length === 0"
                                                                class="text-xs cx-muted">Indica una cantidad para ver
                                                                los lotes.</li>
                                                        </ul>

                                                        <div x-data="{ verTodos: false }" class="mt-2">
                                                            <button type="button" class="cx-link !text-xs"
                                                                @click="verTodos = !verTodos"
                                                                :aria-expanded="verTodos">
                                                                <span
                                                                    x-text="verTodos ? 'Ocultar existencias' : `Ver existencias (${fmt(stock)} ${unidadBase} en ${lotes.length} ${lotes.length === 1 ? 'lote' : 'lotes'})`"></span>
                                                            </button>
                                                            <table x-show="verTodos" x-collapse
                                                                class="mt-2 w-full text-xs">
                                                                <thead>
                                                                    <tr class="cx-muted text-left">
                                                                        <th class="font-medium py-1 pr-3">Orden</th>
                                                                        <th class="font-medium py-1 pr-3">Lote</th>
                                                                        <th class="font-medium py-1 pr-3">Vence</th>
                                                                        <th class="font-medium py-1 text-right">
                                                                            Existencias</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    <template x-for="(l, i) in lotes"
                                                                        :key="l.codigo">
                                                                        <tr class="cx-divider">
                                                                            <td class="py-1.5 pr-3 cx-muted tabular-nums"
                                                                                x-text="i + 1"></td>
                                                                            <td class="py-1.5 pr-3 font-semibold cx-text"
                                                                                x-text="l.codigo"></td>
                                                                            <td class="py-1.5 pr-3"
                                                                                :class="l.proximo ?
                                                                                    'text-amber-600 dark:text-amber-400 font-semibold' :
                                                                                    'cx-muted'"
                                                                                x-text="l.vence || 'Sin fecha'"></td>
                                                                            <td class="py-1.5 text-right font-semibold tabular-nums cx-text"
                                                                                x-text="fmt(l.stock)"></td>
                                                                        </tr>
                                                                    </template>
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>

                                                    <div>
                                                        <label for="obs_{{ $detalle->id_drm }}" class="cx-label">
                                                            Observación<span class="cx-opt">(opcional)</span>
                                                        </label>
                                                        <input type="text" id="obs_{{ $detalle->id_drm }}"
                                                            maxlength="255"
                                                            name="items[{{ $detalle->id_drm }}][observaciones]"
                                                            :disabled="!dispensar"
                                                            placeholder="Ej.: se entrega una caja de dos"
                                                            value="{{ old("items.{$detalle->id_drm}.observaciones") }}"
                                                            class="cx-input">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </form>
                    @endif

                    {{-- ── Entregas anteriores ── --}}
                    @if ($dispensacionesExistentes->isNotEmpty())
                        <details class="cx-card group" @if (!$receta->tieneItemsPendientes()) open @endif>
                            <summary
                                class="flex items-center justify-between gap-3 px-5 py-4 cursor-pointer list-none rounded-2xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-red-600">
                                <span class="flex items-center gap-3">
                                    <i class="fas fa-clock-rotate-left text-sm text-emerald-600 dark:text-emerald-400"
                                        aria-hidden="true"></i>
                                    <span class="text-sm font-semibold cx-text">Entregas anteriores</span>
                                    <span
                                        class="px-2 py-0.5 rounded-md text-xs font-semibold cx-soft cx-muted">{{ $dispensacionesExistentes->count() }}</span>
                                </span>
                                <i class="fas fa-chevron-down text-xs cx-faint transition-transform group-open:rotate-180"
                                    aria-hidden="true"></i>
                            </summary>

                            <ul class="cx-divider divide-y" style="--tw-divide-opacity:1;">
                                @foreach ($receta->detalles as $detalle)
                                    @foreach ($detalle->dispensaciones as $disp)
                                        <li class="flex items-center gap-4 px-5 py-3"
                                            style="border-color: var(--border-color);">
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-semibold cx-text truncate">
                                                    {{ optional($detalle->producto)->nombre_pdt ?? '—' }}
                                                </p>
                                                <p class="text-xs cx-muted mt-0.5">
                                                    {{ optional($disp->fecha_dispensacion_dsm)->format('d/m/Y') }},
                                                    lote {{ optional($disp->lote)->codigo_lote_lot ?? '—' }},
                                                    entregó
                                                    {{ optional(optional($disp->usuario)->persona)->nombres_per ?? '—' }}
                                                </p>
                                            </div>
                                            <span
                                                class="text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-400 shrink-0">
                                                {{ $fmt($disp->cantidad_dsm) }}
                                                <span
                                                    class="text-xs font-medium cx-muted">{{ optional($detalle->unidad)->abreviatura_unm ?? optional($detalle->unidad)->nombre_unm }}</span>
                                            </span>
                                        </li>
                                    @endforeach
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </div>

                {{-- ═══════════════ FICHA LATERAL ═══════════════ --}}
                <aside class="order-first lg:order-none lg:sticky lg:top-6 space-y-4"
                    aria-label="Datos del paciente y la receta">
                    <div class="cx-card p-5">
                        <div class="flex items-center gap-3">
                            <span
                                class="w-10 h-10 rounded-full bg-red-800 text-white flex items-center justify-center text-sm font-bold shrink-0"
                                aria-hidden="true">
                                {{ mb_strtoupper(mb_substr($paciente->nombres_per ?? '?', 0, 1) . mb_substr($paciente->apellidos_per ?? '', 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold cx-text truncate">{{ $pacienteNombre ?: 'Paciente' }}
                                </p>
                                <p class="text-xs cx-muted">C.I. {{ $paciente->cedula_per ?? 'S/C' }}</p>
                            </div>
                        </div>

                        <dl class="cx-ficha mt-4 pt-4 cx-divider space-y-3">
                            <div>
                                <dt>{{ $esEmergencia ? 'Responsable' : 'Médico' }}</dt>
                                <dd>{{ $medicoNombre ?: '—' }}</dd>
                            </div>
                            @if ($esEmergencia && $consulta->motivo_emergencia_cme)
                                <div>
                                    <dt>Motivo de emergencia</dt>
                                    <dd class="!font-medium text-rose-700 dark:text-rose-300">
                                        {{ $consulta->motivo_emergencia_cme }}
                                    </dd>
                                </div>
                            @endif
                            @if (filled($consulta->diagnostico_cme))
                                <div x-data="{ abierto: false }">
                                    <dt>Diagnóstico</dt>
                                    <dd class="!font-medium" :class="abierto ? '' : 'line-clamp-3'">
                                        {{ $consulta->diagnostico_cme }}</dd>
                                    @if (mb_strlen($consulta->diagnostico_cme ?? '') > 140)
                                        <button type="button" class="cx-link mt-1 !text-xs" @click="abierto = !abierto"
                                            x-text="abierto ? 'Ver menos' : 'Ver completo'"></button>
                                    @endif
                                </div>
                            @endif
                        </dl>
                    </div>

                    <div class="cx-card p-5">
                        <h2 class="text-sm font-semibold cx-text">{{ $esEmergencia ? 'Orden de emergencia' : 'Receta' }}</h2>
                        <dl class="cx-ficha mt-3 grid grid-cols-2 gap-3">
                            <div>
                                <dt>Emitida</dt>
                                <dd>{{ optional($receta->fecha_emision_rme)->format('d/m/Y') ?? '—' }}</dd>
                            </div>
                            @if (!$esEmergencia)
                                <div>
                                    <dt>Válida hasta</dt>
                                    <dd class="{{ $recetaVencida ? '!text-rose-600' : '' }}">
                                        {{ optional($receta->fecha_vigencia_rme)->format('d/m/Y') ?? 'Sin límite' }}
                                        @if ($recetaVencida)
                                            <span class="block text-xs font-semibold">Vencida</span>
                                        @endif
                                    </dd>
                                </div>
                            @else
                                <div>
                                    <dt>Modalidad</dt>
                                    <dd>Sin récipe</dd>
                                </div>
                            @endif
                            @if ($receta->descripcion_rme)
                                <div class="col-span-2">
                                    <dt>{{ $esEmergencia ? 'Fundamentación' : 'Indicaciones generales' }}</dt>
                                    <dd class="!font-medium">{{ $receta->descripcion_rme }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    @if ($receta->tieneItemsPendientes())
                        <div class="cx-card p-5">
                            <div class="flex items-baseline justify-between">
                                <h2 class="text-sm font-semibold cx-text">Entrega de hoy</h2>
                                <span class="text-xs font-semibold tabular-nums cx-muted"
                                    x-text="esEmergencia
                                        ? `${emergenciaItems.length} ${emergenciaItems.length === 1 ? 'ítem' : 'ítems'}`
                                        : `${seleccionados.length} de ${items.length}`"></span>
                            </div>
                            <div class="mt-3 h-1.5 rounded-full bg-gray-200 dark:bg-gray-800 overflow-hidden">
                                <div class="h-full rounded-full bg-red-800 transition-[width] duration-300"
                                    :style="`width: ${esEmergencia
                                        ? (emergenciaItems.length > 0 ? 100 : 0)
                                        : (items.length ? (seleccionados.length / items.length) * 100 : 0)}%`">
                                </div>
                            </div>
                            <p class="text-xs cx-muted mt-3" x-text="textoEstado"></p>
                        </div>
                    @endif
                </aside>

                {{-- ═══════════════ ACCIONES ═══════════════ --}}
                @if ($receta->tieneItemsPendientes())
                    <div
                        class="lg:col-span-2 cx-actionbar !mt-0 px-4 py-3 sm:px-5 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.salud.movimientos.consultas.index') }}"
                                class="cx-btn cx-btn-ghost">
                                Cancelar
                            </a>
                            @if ($tieneRecipeImprimible)
                                <a href="{{ route('admin.salud.movimientos.consultas.recipe_pdf', $consulta) }}"
                                    target="_blank" class="cx-btn cx-btn-ghost !text-rose-600 dark:!text-rose-400">
                                    <i class="fas fa-file-pdf text-xs mr-1.5" aria-hidden="true"></i>
                                    Imprimir Récipe
                                </a>
                            @endif
                            <a href="{{ route('admin.salud.movimientos.consultas.constancia', $consulta) }}"
                                target="_blank" class="cx-btn cx-btn-ghost !text-teal-600 dark:!text-teal-400">
                                <i class="fas fa-file-pdf text-xs mr-1.5" aria-hidden="true"></i>
                                Imprimir Constancia
                            </a>
                        </div>

                        <button type="button" @click="validarYConfirmar()"
                            class="rd-submit-btn cx-btn cx-btn-primary"
                            :class="{ '!bg-amber-600 hover:!bg-amber-700': cantidadSeleccionadosModal === 0 }">
                            <i class="fas text-xs"
                                :class="cantidadSeleccionadosModal === 0 ? 'fa-door-closed' : 'fa-check'"
                                aria-hidden="true"></i>
                            <span x-text="textoBoton"></span>
                        </button>
                    </div>
                @endif

                {{-- ═══════════════ MODAL DE CONFIRMACIÓN ═══════════════ --}}
                <div x-show="showModal" x-cloak x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
                    @keydown.escape.window="showModal = false" role="dialog" aria-modal="true"
                    aria-labelledby="modal-titulo">

                    <div class="relative w-full max-w-md max-h-[90dvh] overflow-y-auto cx-card shadow-2xl p-5 sm:p-6" @click.outside="showModal = false">

                        <div class="flex items-start gap-4">
                            <span class="w-11 h-11 rounded-full flex items-center justify-center shrink-0"
                                :class="{
                                    'bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400': modalType === 'warning',
                                    'bg-amber-100 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400': modalType === 'confirm' &&
                                        cantidadSeleccionadosModal === 0,
                                    'bg-red-100 text-red-600 dark:bg-red-950/60 dark:text-red-400': modalType === 'confirm' &&
                                        cantidadSeleccionadosModal > 0,
                                }">
                                <i class="fas text-lg"
                                    :class="modalType === 'warning' ? 'fa-circle-exclamation' : 'fa-clipboard-check'"
                                    aria-hidden="true"></i>
                            </span>
                            <div class="min-w-0">
                                <h3 id="modal-titulo" class="text-base font-bold cx-text" x-text="modalTitle"></h3>
                                <p class="text-sm cx-muted mt-1 leading-relaxed" x-text="modalMessage"></p>
                            </div>
                        </div>

                        {{-- Resumen de lo que se entregará --}}
                        <ul x-show="modalType === 'confirm' && resumenModal.length"
                            class="mt-5 rounded-xl cx-soft divide-y text-sm" style="--tw-divide-opacity:1;">
                            <template x-for="it in resumenModal" :key="it.id">
                                <li class="flex items-center justify-between gap-3 px-4 py-2.5"
                                    style="border-color: var(--border-color);">
                                    <span class="truncate cx-text" x-text="it.nombre"></span>
                                    <span class="font-bold tabular-nums cx-text shrink-0"
                                        x-text="`${fmt(it.cantidad)} ${it.unidad}`"></span>
                                </li>
                            </template>
                        </ul>

                        {{-- Errores a corregir --}}
                        <ul x-show="modalType === 'warning'"
                            class="mt-4 space-y-1.5 text-sm text-rose-700 dark:text-rose-300 list-disc pl-5">
                            <template x-for="it in invalidosModal" :key="it.id">
                                <li x-text="it.nombre"></li>
                            </template>
                        </ul>

                        <div class="mt-6 flex flex-col-reverse sm:flex-row gap-3">
                            <template x-if="modalType === 'warning'">
                                <button type="button" @click="showModal = false"
                                    class="cx-btn cx-btn-primary w-full">
                                    Revisar cantidades
                                </button>
                            </template>
                            <template x-if="modalType === 'confirm'">
                                <div class="flex flex-col-reverse sm:flex-row gap-3 w-full">
                                    <button type="button" @click="showModal = false"
                                        class="cx-btn cx-btn-ghost flex-1">
                                        Seguir revisando
                                    </button>
                                    <button type="button" @click="submitForm()" class="cx-btn cx-btn-primary flex-1"
                                        :class="{ '!bg-amber-600 hover:!bg-amber-700': cantidadSeleccionadosModal === 0 }"
                                        x-text="cantidadSeleccionadosModal === 0 ? 'Sí, cerrar sin entregar' : 'Sí, registrar entrega'">
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function fmt(n) {
            const num = Number(n);
            return Number.isFinite(num) ? String(+num.toFixed(2)) : '0';
        }

        function crearDetalle(cfg) {
            return {
                ...cfg,
                get maxCantidad() {
                    const porStock = this.factor ? this.stock / this.factor : this.pendiente;
                    return +Math.min(this.pendiente, porStock).toFixed(2);
                },
                get baseADescontar() {
                    if (this.factor) {
                        return +((Number(this.cantidad) || 0) * this.factor).toFixed(2);
                    }
                    return Number(this.cantidadInventario) || 0;
                },
                get faltaInventario() {
                    return this.dispensar && !this.factor && !(this.cantidadInventario > 0);
                },
                get excede() {
                    return this.dispensar && (this.cantidad > this.maxCantidad || this.baseADescontar > this.stock);
                },
                get asignacion() {
                    let restante = Math.min(this.baseADescontar, this.stock);
                    const reparto = [];
                    for (const lote of this.lotes) {
                        if (restante <= 0) break;
                        if (lote.stock <= 0) continue;
                        const toma = Math.min(lote.stock, restante);
                        reparto.push({
                            ...lote,
                            toma
                        });
                        restante = +(restante - toma).toFixed(4);
                    }
                    return reparto;
                },
            };
        }

        function normalizarTexto(texto) {
            return (texto || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
        }

        function dispensacionForm(cfg = {}) {
            const productos = Array.isArray(cfg.productos) ? cfg.productos : [];
            const oldItems = Array.isArray(cfg.oldItems) ? cfg.oldItems : [];
            const emergenciaInicial = oldItems
                .map(oldIt => {
                    const prod = productos.find(p => String(p.id) === String(oldIt.producto_id));
                    if (!prod) return null;
                    return {
                        producto: prod,
                        cantidad: Number(oldIt.cantidad) || 1,
                        observaciones: oldIt.observaciones || '',
                    };
                })
                .filter(Boolean);

            return {
                esEmergencia: !!cfg.esEmergencia,
                productosEmergencia: productos,
                emergenciaItems: emergenciaInicial,
                busqueda: '',
                abiertoBuscador: false,
                indiceActivo: 0,

                items: [],
                showModal: false,
                modalType: 'confirm',
                modalTitle: '',
                modalMessage: '',

                registrar(detalle) {
                    this.items.push(detalle);
                    return detalle;
                },

                get opcionesDisponibles() {
                    const elegidos = new Set(this.emergenciaItems.map(i => String(i.producto.id)));
                    const q = normalizarTexto(this.busqueda);
                    return this.productosEmergencia
                        .filter(p => !elegidos.has(String(p.id)))
                        .filter(p => !q || normalizarTexto(p.nombre).includes(q) || normalizarTexto(p.codigo).includes(q))
                        .slice(0, 50);
                },

                agregarProducto(prod) {
                    if (this.emergenciaItems.some(i => String(i.producto.id) === String(prod.id))) return;
                    const cantInicial = prod.stock >= 1 ? 1 : +Number(prod.stock).toFixed(2);
                    this.emergenciaItems.push({
                        producto: prod,
                        cantidad: cantInicial,
                        observaciones: '',
                    });
                    this.busqueda = '';
                    this.abiertoBuscador = false;
                    this.indiceActivo = 0;
                    this.$nextTick(() => document.getElementById(`em_cant_${prod.id}`)?.focus());
                },

                quitarProducto(index) {
                    this.emergenciaItems.splice(index, 1);
                },

                teclaBuscador(e) {
                    const lista = this.opcionesDisponibles;
                    if (e.key === 'Enter') e.preventDefault();
                    if (!lista.length) return;
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        this.abiertoBuscador = true;
                        this.indiceActivo = (this.indiceActivo + 1) % lista.length;
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        this.indiceActivo = (this.indiceActivo - 1 + lista.length) % lista.length;
                    } else if (e.key === 'Enter' && this.abiertoBuscador) {
                        this.agregarProducto(lista[this.indiceActivo]);
                    } else if (e.key === 'Escape') {
                        this.abiertoBuscador = false;
                    }
                },

                excedeEmergencia(item) {
                    return Number(item.cantidad) > Number(item.producto.stock);
                },

                asignacionEmergencia(item) {
                    const cant = Math.min(Number(item.cantidad) || 0, Number(item.producto.stock) || 0);
                    let restante = cant;
                    const reparto = [];
                    for (const lote of (item.producto.lotes || [])) {
                        if (restante <= 0) break;
                        if (lote.stock <= 0) continue;
                        const toma = Math.min(lote.stock, restante);
                        reparto.push({
                            ...lote,
                            toma
                        });
                        restante = +(restante - toma).toFixed(4);
                    }
                    return reparto;
                },

                get seleccionados() {
                    return this.items.filter(i => i.dispensar);
                },

                get invalidos() {
                    return this.seleccionados.filter(i => !(i.cantidad > 0) || i.excede || i.faltaInventario);
                },

                get invalidosEmergencia() {
                    return this.emergenciaItems
                        .filter(i => !(Number(i.cantidad) > 0) || this.excedeEmergencia(i))
                        .map(i => ({
                            id: i.producto.id,
                            nombre: i.producto.nombre
                        }));
                },

                get cantidadSeleccionadosModal() {
                    return this.esEmergencia ? this.emergenciaItems.length : this.seleccionados.length;
                },

                get resumenModal() {
                    if (this.esEmergencia) {
                        return this.emergenciaItems.map(i => ({
                            id: i.producto.id,
                            nombre: i.producto.nombre,
                            cantidad: i.cantidad,
                            unidad: i.producto.unidad_base,
                        }));
                    }
                    return this.seleccionados;
                },

                get invalidosModal() {
                    return this.esEmergencia ? this.invalidosEmergencia : this.invalidos;
                },

                get textoBoton() {
                    if (this.esEmergencia) {
                        const n = this.emergenciaItems.length;
                        return n === 0 ? 'Cerrar sin entregar' : `Registrar entrega (${n})`;
                    }
                    const n = this.seleccionados.length;
                    if (n === 0) return 'Cerrar sin entregar';
                    if (n < this.items.length) return `Registrar entrega parcial (${n})`;
                    return 'Registrar entrega';
                },

                get textoEstado() {
                    if (this.esEmergencia) {
                        const n = this.emergenciaItems.length;
                        if (n === 0) return 'No agregaste insumos: puedes cerrar la emergencia sin entregas.';
                        return `Se descontarán ${n} ${n === 1 ? 'producto' : 'productos'} por orden FIFO y la emergencia quedará completa.`;
                    }
                    const n = this.seleccionados.length,
                        total = this.items.length;
                    if (n === 0) return 'No marcaste ningún medicamento: la atención se cerrará sin entregas.';
                    if (n < total)
                        return `${total - n} quedará${total - n === 1 ? '' : 'n'} pendiente${total - n === 1 ? '' : 's'} para otra visita.`;
                    return 'Se entrega todo: la atención quedará cerrada.';
                },

                validarYConfirmar() {
                    if (this.esEmergencia) {
                        const n = this.emergenciaItems.length;
                        if (this.invalidosEmergencia.length) {
                            this.modalType = 'warning';
                            this.modalTitle = 'Revisa las cantidades';
                            this.modalMessage = 'Estos productos tienen una cantidad vacía o superior al stock disponible en la sede:';
                        } else if (n === 0) {
                            this.modalType = 'confirm';
                            this.modalTitle = '¿Cerrar la emergencia sin entregar?';
                            this.modalMessage = 'No agregaste ningún medicamento ni insumo. La emergencia se cerrará sin entregas y quedará completa.';
                        } else {
                            this.modalType = 'confirm';
                            this.modalTitle = '¿Confirmar entrega de emergencia?';
                            this.modalMessage = 'Se descontará el stock por orden FIFO en la sede y la emergencia quedará cerrada.';
                        }
                        this.showModal = true;
                        return;
                    }

                    const n = this.seleccionados.length,
                        total = this.items.length;

                    if (this.invalidos.length) {
                        this.modalType = 'warning';
                        this.modalTitle = 'Revisa las cantidades';
                        this.modalMessage =
                            'Estos medicamentos tienen una cantidad vacía, mayor a la permitida o sin cantidad a descontar del inventario:';
                    } else if (n === 0) {
                        this.modalType = 'confirm';
                        this.modalTitle = '¿Cerrar la atención sin entregar?';
                        this.modalMessage =
                            'No marcaste ningún medicamento. La atención se cerrará sin registrar entregas y ya no podrá editarse.';
                    } else if (n < total) {
                        this.modalType = 'confirm';
                        this.modalTitle = '¿Registrar entrega parcial?';
                        this.modalMessage =
                            `Se entregarán ${n} de ${total} medicamentos. Los demás quedarán pendientes para otra visita.`;
                    } else {
                        this.modalType = 'confirm';
                        this.modalTitle = '¿Registrar la entrega completa?';
                        this.modalMessage =
                            'Se entregarán todos los medicamentos y la atención quedará cerrada. No podrá modificarse.';
                    }

                    this.showModal = true;
                },

                submitForm() {
                    this.showModal = false;
                    document.getElementById('form-dispensacion')?.submit();
                },
            };
        }
    </script>
</x-app-layout>
