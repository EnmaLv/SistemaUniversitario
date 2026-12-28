<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Lotes
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per ?? auth()->user()->name }}</span>
                        · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>
            </div>

            @if ($hayLotesVencidosSinMerma)
                <div class="rounded-2xl border shadow-sm overflow-hidden mb-4"
                    style="background-color: var(--bg-card); border-color: var(--border-color); border-left: 6px solid #dc2626;">

                    <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">

                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-lg bg-rose-100 dark:bg-rose-900/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-extrabold text-rose-800 dark:text-rose-300">
                                    Productos vencidos detectados
                                </h3>
                                <p class="mt-1 text-xs text-rose-700 dark:text-rose-400 leading-relaxed">
                                    Existen lotes vencidos que aún se encuentran en el inventario.
                                    Se recomienda realizar la <strong>merma</strong> para mantener el stock correcto.
                                </p>
                            </div>
                        </div>

                        @canRoute('admin.movimientos.lotes.mermar')
                            <form action="{{ route('admin.movimientos.lotes.mermar') }}" method="POST" class="shrink-0">
                                @csrf
                                <button type="submit"
                                    onclick="confirmarMerma(event, this)"
                                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                                    <i class="fas fa-trash-alt text-xs"></i>
                                    <span>Mermar productos vencidos</span>
                                </button>
                            </form>
                        @endcanRoute
                    </div>
                </div>
            @endif

            {{-- Card de Buscador + Filtros --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">

                <form id="lotesSearchForm" action="{{ route('admin.movimientos.lotes.index') }}" method="GET"
                    class="relative w-full">
                    <input type="hidden" name="fecha_desde" value="{{ request('fecha_desde') }}">
                    <input type="hidden" name="fecha_hasta" value="{{ request('fecha_hasta') }}">
                    <input type="hidden" name="estado" value="{{ request('estado') }}">
                    @if ($tiposProducto->count() <= 1)
                        <input type="hidden" name="tipo"
                            value="{{ \App\Support\Inventario\FiltroTipoProducto::valorUrl($tipoProducto) }}">
                    @endif

                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ $buscar ?? '' }}"
                        placeholder="Buscar por código de lote..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    @if ($tiposProducto->count() > 1)
                        <x-filtro-tipo-producto :tipos="$tiposProducto" :seleccionado="$tipoProducto"
                            form="lotesSearchForm" :etiqueta="false" />
                    @endif

                    <button type="button" id="filtersToggle"
                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-950/50 hover:text-red-600 hover:border-red-300 dark:hover:border-red-800 shadow-sm active:scale-95 transition-all"
                        title="Filtros">
                        <i class="fas fa-filter text-sm"></i>
                    </button>
                </div>
            </div>

            {{-- Filtros colapsables --}}
            @php
                $hayFiltrosLotes = request('fecha_desde') || request('fecha_hasta') || (request('estado') !== null && request('estado') !== '');
            @endphp
            <div id="filters" style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="{{ $hayFiltrosLotes ? '' : 'hidden' }} p-3 rounded-2xl border shadow-sm mb-3">
                <form action="{{ route('admin.movimientos.lotes.index') }}" method="GET"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                    <input type="hidden" name="buscar" value="{{ $buscar ?? '' }}">
                    <input type="hidden" name="tipo" value="{{ \App\Support\Inventario\FiltroTipoProducto::valorUrl($tipoProducto) }}">

                    <div>
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Desde
                        </label>
                        <input type="date" name="fecha_desde" id="fecha_desde"
                            value="{{ request('fecha_desde') }}"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                    </div>

                    <div>
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Hasta
                        </label>
                        <input type="date" name="fecha_hasta" id="fecha_hasta"
                            value="{{ request('fecha_hasta') }}"
                            max="{{ now()->format('Y-m-d') }}"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                    </div>

                    <div>
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Estado
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-toggle-on text-xs"></i>
                            </span>
                            <select name="estado"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                <option value="">Todos</option>
                                <option value="1" {{ request('estado') === '1' ? 'selected' : '' }}>Activos</option>
                                <option value="0" {{ request('estado') === '0' ? 'selected' : '' }}>Merma</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex gap-2 mb-0.5">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-red-700 hover:bg-red-800 text-white font-extrabold text-xs shadow-md shadow-red-600/20 active:scale-95 transition-all">
                            <i class="fas fa-check text-[10px]"></i> Aplicar
                        </button>
                        <a href="{{ route('admin.movimientos.lotes.index') }}"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-times text-[10px]"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">

                <div id="printArea" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <th class="px-2.5 py-3.5 text-center">#</th>
                                <th class="px-2.5 py-3.5 text-center">Lote</th>
                                <th class="px-2.5 py-3.5 text-left">Producto</th>
                                <th class="px-2.5 py-3.5 text-left">Proveedor</th>
                                <th class="px-2.5 py-3.5 text-center">Entrada</th>
                                <th class="px-2.5 py-3.5 text-center">Vencimiento</th>
                                <th class="px-2.5 py-3.5 text-center">Restante</th>
                                <th class="px-2.5 py-3.5 text-center">Unid.</th>
                                <th class="px-2.5 py-3.5 text-center">Gramos</th>
                                <th class="px-2.5 py-3.5 text-center">Estado</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($lotes as $lote)
                                @php
                                    $isExpired = (bool) $lote->is_expired;
                                    $isOut     = $lote->cantidad_sede !== null && $lote->cantidad_sede <= 0;
                                    $isNear    = !$isExpired && !$isOut && $lote->days_to_expire <= 7;
                                @endphp

                                <x-table-row :id="$lote->id_lot ?? $loop->iteration">
                                    <td class="px-2.5 py-3 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 text-[11px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($lotes->currentPage() - 1) * $lotes->perPage() + $loop->iteration }}
                                        </span>
                                    </td>

                                    <td class="px-2.5 py-3 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-black rounded-md border border-gray-300 dark:border-gray-800 font-mono text-gray-600 dark:text-gray-300">
                                            <i class="fas fa-barcode text-[9px] opacity-60"></i>
                                            {{ $lote->codigo_lote_lot }}
                                        </span>
                                    </td>

                                    <td class="px-2.5 py-3 font-bold max-w-[150px] truncate" title="{{ $lote->producto->nombre_pdt ?? '—' }}" style="color: var(--text-main);">
                                        {{ $lote->producto->nombre_pdt ?? '—' }}
                                    </td>

                                    <td class="px-2.5 py-3 text-gray-500 dark:text-gray-400 max-w-[120px] truncate" title="{{ $lote->proveedor->nombre_contacto_prv ?? '—' }}">
                                        {{ $lote->proveedor->nombre_contacto_prv ?? '—' }}
                                    </td>

                                    <td class="px-2.5 py-3 text-center whitespace-nowrap text-gray-500 dark:text-gray-400 tabular-nums">
                                        {{ \Carbon\Carbon::parse($lote->fecha_entrada_lot)->format('d/m/Y') }}
                                    </td>

                                    <td class="px-2.5 py-3 text-center whitespace-nowrap text-gray-500 dark:text-gray-400 tabular-nums">
                                        @if ($lote->no_aplica_vencimiento)
                                            <span class="italic text-gray-400">—</span>
                                        @else
                                            {{ \Carbon\Carbon::parse($lote->fecha_vencimiento_lot)->format('d/m/Y') }}
                                        @endif
                                    </td>

                                    <td class="px-2.5 py-3 text-center whitespace-nowrap">
                                        @if ($lote->no_aplica_vencimiento)
                                            <span class="italic text-gray-400">—</span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-black rounded-md border border-gray-300 dark:border-gray-800 text-gray-600 dark:text-gray-300 tabular-nums">
                                                <i class="fas fa-hourglass-half text-[9px] opacity-60"></i>
                                                {{ round($lote->days_to_expire) }}d
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-2.5 py-3 text-center whitespace-nowrap font-black tabular-nums" style="color: var(--text-main);">
                                        {{ round($lote->cantidad_sede) }}
                                    </td>

                                    <td class="px-2.5 py-3 text-center whitespace-nowrap text-gray-500 dark:text-gray-400 tabular-nums">
                                        {{ number_format(round($lote->cantidad_gramos_sede), 0, ',', '.') }} g
                                    </td>

                                    <td class="px-2.5 py-3 text-center whitespace-nowrap">
                                        @if ($lote->no_aplica_vencimiento)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider rounded-md border border-gray-300 dark:border-gray-700 text-gray-500 dark:text-gray-400">
                                                <i class="fas fa-minus-circle"></i>
                                                No aplica
                                            </span>
                                        @elseif ($isOut)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider rounded-md border border-gray-300 dark:border-gray-700 text-gray-500 dark:text-gray-400">
                                                <i class="fas fa-circle text-[6px]"></i>
                                                Agotado
                                            </span>
                                        @elseif ($isExpired)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider rounded-md bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900">
                                                <i class="fas fa-circle-xmark"></i>
                                                Vencido
                                            </span>
                                        @elseif ($isNear)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-900">
                                                <i class="fas fa-clock"></i>
                                                Cerca de vencer
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900">
                                                <i class="fas fa-check-circle"></i>
                                                Vigente
                                            </span>
                                        @endif
                                    </td>
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="10"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-box-open text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No se encontraron lotes con los criterios actuales.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($lotes->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $lotes->onEachSide(1)->links('components.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.getElementById('filtersToggle').addEventListener('click', function() {
            document.getElementById('filters').classList.toggle('hidden');
        });
    </script>
</x-app-layout>
