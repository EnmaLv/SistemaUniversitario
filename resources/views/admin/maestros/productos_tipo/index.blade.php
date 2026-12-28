<x-app-layout>
    @php
        $formato = fn ($valor) => \App\Support\Inventario\UnidadCompra::numero((float) $valor);
        $activos = (int) request('activo', 1) === 1;
        $etiquetaTipo = collect($tipos)->mapWithKeys(fn ($tipo) => [$tipo['id'] => $tipo]);
        $filtrosTipo = ['' => 'Todos'] + collect($tipos)->map(fn ($tipo) => $tipo['filtro'])->all();
        $esImplementos = $config['ruta'] === 'admin.deportes.implementos';
    @endphp

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        {{ $config['plural'] }}
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        {{ $config['descripcion'] }} Existencias de {{ $sedeNombre }}.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @canRoute($config['ruta'] . '.create')
                        <a href="{{ route($config['ruta'] . '.create', array_filter(['tipo' => $tipoElegido])) }}"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>{{ $config['nuevo'] }}</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de Buscador + Estado + Filtros --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">

                <form action="{{ route($config['ruta'] . '.index') }}" method="GET"
                    class="relative w-full">
                    <input type="hidden" name="activo" value="{{ $activos ? 1 : 0 }}">
                    <input type="hidden" name="categoria" value="{{ request('categoria') }}">
                    @if ($tipoElegido)
                        <input type="hidden" name="tipo" value="{{ $tipoElegido }}">
                    @endif

                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ request('buscar') }}"
                        placeholder="Buscar por nombre o código..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    {{-- Toggle estado --}}
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl border"
                        style="border-color: var(--border-color);">
                        <span class="text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Activos</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="estadoToggle" class="sr-only peer"
                                {{ $activos ? 'checked' : '' }}>
                            <div
                                class="w-10 h-6 bg-gray-300 dark:bg-gray-700 rounded-full peer peer-checked:bg-red-700 transition-colors relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-4">
                            </div>
                        </label>
                    </div>

                    {{-- Botón filtros --}}
                    <button type="button" id="filtersToggle"
                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-950/50 hover:text-red-600 hover:border-red-300 dark:hover:border-red-800 shadow-sm active:scale-95 transition-all"
                        title="Filtros">
                        <i class="fas fa-filter text-sm"></i>
                    </button>
                </div>
            </div>

            {{-- Filtros colapsables --}}
            <div id="filters" style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="{{ request('categoria') || $tipoElegido ? '' : 'hidden' }} p-3 rounded-2xl border shadow-sm mb-3 space-y-3">
                @if (count($filtrosTipo) > 1)
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Tipo:</span>
                        @foreach ($filtrosTipo as $clave => $texto)
                            @php $marcado = (string) $tipoElegido === (string) $clave; @endphp
                            <a href="{{ route($config['ruta'] . '.index', array_filter(array_merge(request()->except(['page', 'categoria', 'tipo']), ['tipo' => $clave]), fn ($valor) => $valor !== '' && $valor !== null)) }}"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold border {{ $marcado ? 'bg-red-800 text-white border-red-800' : 'border-gray-200 dark:border-gray-700' }}"
                                style="{{ $marcado ? '' : 'color: var(--text-main);' }}">{{ $texto }}</a>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route($config['ruta'] . '.index') }}" method="GET"
                    class="flex flex-col sm:flex-row sm:items-end gap-4">
                    <input type="hidden" name="activo" value="{{ $activos ? 1 : 0 }}">
                    <input type="hidden" name="buscar" value="{{ request('buscar') }}">
                    @if ($tipoElegido)
                        <input type="hidden" name="tipo" value="{{ $tipoElegido }}">
                    @endif

                    <div class="flex-1">
                        <label
                            class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Categoría
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-th-list text-xs"></i>
                            </span>
                            <select name="categoria"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                <option value="">Todas las categorías</option>
                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria->id_cap }}" @selected($categoriaElegida === (int) $categoria->id_cap)>
                                        {{ $categoria->nombre_cap }}@if (! $tipoElegido) ({{ $etiquetaTipo[(int) $categoria->tpr_id]['filtro'] ?? '' }})@endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex gap-2 mb-0.5">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-red-700 hover:bg-red-800 text-white font-extrabold text-xs shadow-md shadow-red-600/20 active:scale-95 transition-all">
                            <i class="fas fa-check text-[10px]"></i> Aplicar
                        </button>
                        <a href="{{ route($config['ruta'] . '.index', ['activo' => $activos ? 1 : 0]) }}"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-times text-[10px]"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">

                <div class="overflow-x-auto" id="printArea">
                    <table class="{{ $esImplementos ? 'w-full table-fixed' : 'w-full' }} text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="{{ $esImplementos ? 'w-[100px] px-4 py-4' : 'px-6 py-4' }} text-center">Código</th>
                                <th class="{{ $esImplementos ? 'w-[22%] px-4 py-4' : 'px-6 py-4' }} text-center">Nombre</th>
                                <th class="{{ $esImplementos ? 'w-[18%] px-4 py-4' : 'px-6 py-4' }} text-center">Tipo y categoría</th>
                                <th class="{{ $esImplementos ? 'w-[155px] px-3 py-4' : 'px-6 py-4' }} text-center">Se compra por</th>
                                <th class="{{ $esImplementos ? 'w-[155px] px-3 py-4' : 'px-6 py-4' }} text-center">Precio vigente</th>
                                <th class="{{ $esImplementos ? 'w-[170px] px-3 py-4' : 'px-6 py-4' }} text-center">Existencia en {{ $sedeNombre }}</th>
                                <th class="{{ $esImplementos ? 'w-[100px] px-3 py-4' : 'px-6 py-4' }} text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($productos as $producto)
                                @php
                                    $unidadCompra = \App\Support\Inventario\UnidadCompra::de($producto);
                                    $costo = $producto->precioProducto?->costo_usd_ppr;
                                    $estado = \App\Models\InventarioTotal::clasificar((float) $producto->existencia_convertida, $producto->stock_minimo_pdt, $producto->stock_maximo_pdt);
                                    $estilo = [
                                        'agotado' => ['bg-red-50 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-400 dark:border-red-900', 'Agotado'],
                                        'bajo_minimo' => ['bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-900', 'Bajo el mínimo'],
                                        'sobre_maximo' => ['bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-950/40 dark:text-violet-400 dark:border-violet-900', 'Sobre el máximo'],
                                        'normal' => ['bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-900', 'Normal'],
                                    ][$estado];
                                @endphp
                                <x-table-row :id="$producto->id_pdt">
                                    <td class="{{ $esImplementos ? 'px-4 py-4' : 'px-6 py-4' }} text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ $producto->codigo_pdt }}
                                        </span>
                                    </td>
                                    <td class="{{ $esImplementos ? 'px-4 py-4' : 'px-6 py-4' }} text-center whitespace-nowrap font-bold" style="color: var(--text-main);">
                                        {{ $producto->nombre_pdt }}
                                    </td>
                                    <td class="{{ $esImplementos ? 'px-4 py-4' : 'px-6 py-4' }} text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        @php $tipoFila = $etiquetaTipo[(int) ($producto->categoria->tpr_id ?? 0)] ?? null; @endphp
                                        @if ($tipoFila)
                                            <span class="inline-flex items-center gap-1 font-bold" style="color: var(--text-main);"><i class="fas {{ $tipoFila['icono'] }} text-[10px]"></i> {{ $tipoFila['etiqueta'] }}</span>
                                        @endif
                                        <span class="block">{{ $producto->categoria->nombre_cap ?? '—' }}</span>
                                    </td>
                                    <td class="{{ $esImplementos ? 'px-3 py-4' : 'px-6 py-4' }} text-center whitespace-nowrap" style="color: var(--text-main);">
                                        {{ $unidadCompra->unidad }}
                                        @if ($unidadCompra->modo === \App\Support\Inventario\UnidadCompra::MODO_ENVASE)
                                            <span class="block text-[10px] text-gray-500 dark:text-gray-400">trae {{ $formato($unidadCompra->factor) }} {{ $unidadCompra->unidadBase }}</span>
                                        @endif
                                    </td>
                                    <td class="{{ $esImplementos ? 'px-3 py-4' : 'px-6 py-4' }} text-center whitespace-nowrap" style="color: var(--text-main);">
                                        @if ($costo !== null)
                                            <span class="font-bold">{{ number_format((float) $costo, 2, ',', '.') }} USD</span>
                                            <span class="block text-[10px] text-gray-500 dark:text-gray-400">
                                                {{ $unidadCompra->precioPor() }}@if ($tasa) · ≈ {{ number_format((float) $costo * $tasa['valor'], 2, ',', '.') }} Bs @endif
                                            </span>
                                        @else
                                            <span class="text-gray-500 dark:text-gray-400">Sin precio</span>
                                        @endif
                                    </td>
                                    <td class="{{ $esImplementos ? 'px-3 py-4' : 'px-6 py-4' }} text-center whitespace-nowrap">
                                        <span class="font-bold" style="color: var(--text-main);">{{ $formato($producto->existencia_convertida ?? 0) }} {{ $unidadCompra->unidadBase }}</span>
                                        <span class="mt-1 flex justify-center">
                                            <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-black rounded-lg border {{ $estilo[0] }}"
                                                title="Mínimo {{ $producto->stock_minimo_pdt ?? '—' }} · Máximo {{ $producto->stock_maximo_pdt ?? '—' }}">
                                                {{ $estilo[1] }}
                                            </span>
                                        </span>
                                    </td>
                                    <x-table-actions :id="$producto->id_pdt" :baseUrl="$config['url']" :show="false" :status="(int) $producto->status_id === 1" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas {{ $config['icono'] }} text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        @if (request()->filled('buscar') || request()->filled('categoria') || $tipoElegido || ! $activos)
                                            No hay resultados con estos filtros. Cambia la búsqueda, elige "Todos" o vuelve a "Activos".
                                        @else
                                            {{ $config['vacio'] }}
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($productos->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $productos->onEachSide(1)->links('partials.pagination') }}
                    </div>
                @endif
            </div>

            @if (! $tasa)
                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                    <i class="fas fa-info-circle mr-1"></i> No hay tasa del dólar registrada, por eso los precios solo se muestran en dólares.
                </p>
            @endif
        </div>
    </div>

    <script>
        document.getElementById('estadoToggle').addEventListener('change', function() {
            const params = new URLSearchParams(window.location.search);
            params.set('activo', this.checked ? 1 : 0);
            window.location.href = "{{ route($config['ruta'] . '.index') }}?" + params.toString();
        });

        document.getElementById('filtersToggle').addEventListener('click', function() {
            document.getElementById('filters').classList.toggle('hidden');
        });
    </script>
</x-app-layout>
