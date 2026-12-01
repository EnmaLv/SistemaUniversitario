<x-app-layout>
    <style>[x-cloak] { display: none !important; }</style>

    @include('components.alert')

    @php
        $formato = fn ($valor) => \App\Support\Inventario\UnidadCompra::numero((float) $valor);
        $activos = (int) request('activo', 1) === 1;
        $etiquetaTipo = collect($tipos)->mapWithKeys(fn ($tipo) => [$tipo['id'] => $tipo]);
        $filtrosTipo = ['' => 'Todos'] + collect($tipos)->map(fn ($tipo) => $tipo['filtro'])->all();
        $esImplementos = $config['ruta'] === 'admin.deportes.implementos';
    @endphp

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">{{ $config['plural'] }}</h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium" style="color:var(--text-muted);">
                        <i class="fas {{ $config['icono'] }} mr-1" style="color:var(--color-primary)"></i>
                        {{ $config['descripcion'] }} Existencias de {{ $sedeNombre }}.
                    </p>
                </div>
                @canRoute($config['ruta'] . '.create')
                    <a href="{{ route($config['ruta'] . '.create', array_filter(['tipo' => $tipoElegido])) }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 px-5 py-2.5 text-sm font-extrabold text-white shadow-lg transition-all hover:bg-red-900 active:scale-95">
                        <i class="fas fa-plus text-xs"></i> {{ $config['nuevo'] }}
                    </a>
                @endcanRoute
            </div>

            <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                @if ($esImplementos)
                    <div x-data="{ filtrosAbiertos: false }">
                        <div class="mb-3 flex items-center gap-2 rounded-2xl border p-2.5 shadow-sm"
                            style="background-color:var(--bg-card);border-color:var(--border-color);">
                            <form action="{{ route($config['ruta'] . '.index') }}" method="GET" class="relative flex-1">
                                <input type="hidden" name="activo" value="{{ $activos ? 1 : 0 }}">
                                @if ($tipoElegido)
                                    <input type="hidden" name="tipo" value="{{ $tipoElegido }}">
                                @endif
                                @if ($categoriaElegida)
                                    <input type="hidden" name="categoria" value="{{ $categoriaElegida }}">
                                @endif
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                                    <i class="fas fa-search text-sm"></i>
                                </div>
                                <input type="text" name="buscar" value="{{ request('buscar') }}"
                                    placeholder="Buscar por nombre o código..."
                                    class="w-full rounded-xl border py-2.5 pl-10 pr-24 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500"
                                    style="background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);">
                                <button type="submit"
                                    class="absolute right-1.5 top-1/2 inline-flex -translate-y-1/2 items-center gap-1.5 rounded-lg bg-red-800 px-3 py-1.5 text-xs font-extrabold text-white hover:bg-red-900"
                                    title="Buscar">
                                    <i class="fas fa-search text-[10px]"></i> Buscar
                                </button>
                            </form>

                            <button type="button" @click="filtrosAbiertos = !filtrosAbiertos"
                                :aria-expanded="filtrosAbiertos.toString()" aria-controls="panel-filtros-implementos"
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border text-gray-600 shadow-sm transition-all hover:border-red-300 hover:bg-red-50 hover:text-red-600 active:scale-95 dark:border-gray-800/50 dark:text-gray-300 dark:hover:border-red-800 dark:hover:bg-red-950/50"
                                style="border-color:var(--border-color);" title="Filtros">
                                <i class="fas fa-filter text-sm"></i>
                            </button>
                        </div>

                        <div id="panel-filtros-implementos" x-show="filtrosAbiertos" x-cloak x-transition
                            class="mb-3 rounded-2xl border p-3 shadow-sm"
                            style="background-color:var(--bg-card);border-color:var(--border-color);">
                            <form action="{{ route($config['ruta'] . '.index') }}" method="GET">
                                <input type="hidden" name="activo" value="{{ $activos ? 1 : 0 }}">
                                <input type="hidden" name="buscar" value="{{ request('buscar') }}">
                                @if ($tipoElegido)
                                    <input type="hidden" name="tipo" value="{{ $tipoElegido }}">
                                @endif

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                                    <div>
                                        <span class="mb-1.5 ml-1 block text-[13px] font-black uppercase tracking-wider" style="color:var(--text-muted);">Tipo</span>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($filtrosTipo as $clave => $texto)
                                                @php $marcado = (string) $tipoElegido === (string) $clave; @endphp
                                                <a href="{{ route($config['ruta'] . '.index', array_filter(array_merge(request()->except(['page', 'categoria', 'tipo']), ['tipo' => $clave]), fn ($valor) => $valor !== '' && $valor !== null)) }}"
                                                    class="rounded-lg border px-3 py-1.5 text-xs font-bold {{ $marcado ? 'border-red-800 bg-red-800 text-white' : '' }}"
                                                    style="{{ $marcado ? '' : 'border-color:var(--border-color);color:var(--text-main);' }}">{{ $texto }}</a>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div>
                                        <span class="mb-1.5 ml-1 block text-[13px] font-black uppercase tracking-wider" style="color:var(--text-muted);">Estado</span>
                                        <div class="flex flex-wrap gap-2">
                                            <a href="{{ route($config['ruta'] . '.index', array_merge(request()->except('page'), ['activo' => 1])) }}"
                                                class="rounded-lg border px-3 py-1.5 text-xs font-bold {{ $activos ? 'border-red-800 bg-red-800 text-white' : '' }}"
                                                style="{{ $activos ? '' : 'border-color:var(--border-color);color:var(--text-main);' }}">Activos</a>
                                            <a href="{{ route($config['ruta'] . '.index', array_merge(request()->except('page'), ['activo' => 0])) }}"
                                                class="rounded-lg border px-3 py-1.5 text-xs font-bold {{ ! $activos ? 'border-red-800 bg-red-800 text-white' : '' }}"
                                                style="{{ ! $activos ? '' : 'border-color:var(--border-color);color:var(--text-main);' }}">Inactivos</a>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="mb-1.5 ml-1 block text-[13px] font-black uppercase tracking-wider" style="color:var(--text-muted);">Categoría</label>
                                        <select name="categoria" class="w-full rounded-xl border px-3 py-2 text-sm"
                                            style="background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);">
                                            <option value="">Todas las categorías</option>
                                            @foreach ($categorias as $categoria)
                                                <option value="{{ $categoria->id_cap }}" @selected($categoriaElegida === (int) $categoria->id_cap)>
                                                    {{ $categoria->nombre_cap }}@if (! $tipoElegido) ({{ $etiquetaTipo[(int) $categoria->tpr_id]['filtro'] ?? '' }})@endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <span class="mb-1.5 ml-1 block text-[13px] font-black uppercase tracking-wider" style="color:var(--text-muted);">Acciones</span>
                                        <div class="flex gap-2">
                                            <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-red-800 px-4 py-2 text-xs font-extrabold text-white hover:bg-red-900">
                                                <i class="fas fa-check text-[10px]"></i> Aplicar
                                            </button>
                                            <a href="{{ route($config['ruta'] . '.index', ['activo' => $activos ? 1 : 0]) }}"
                                                class="inline-flex items-center justify-center gap-1.5 rounded-xl border px-4 py-2 text-xs font-extrabold"
                                                style="border-color:var(--border-color);background-color:var(--input-bg);color:var(--text-main);">
                                                <i class="fas fa-times text-[10px]"></i> Limpiar
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="p-3 border-b" style="border-color:var(--border-color);">
                        <div class="flex flex-wrap items-center gap-2 mb-3">
                            <span class="text-[11px] font-black uppercase tracking-wider" style="color:var(--text-muted);">Tipo:</span>
                            @foreach ($filtrosTipo as $clave => $texto)
                                @php $marcado = (string) $tipoElegido === (string) $clave; @endphp
                                <a href="{{ route($config['ruta'] . '.index', array_filter(array_merge(request()->except(['page', 'categoria', 'tipo']), ['tipo' => $clave]), fn ($valor) => $valor !== '' && $valor !== null)) }}"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold border {{ $marcado ? 'bg-red-800 text-white border-red-800' : '' }}"
                                    style="{{ $marcado ? '' : 'border-color:var(--border-color);color:var(--text-main);' }}">{{ $texto }}</a>
                            @endforeach
                        </div>
                        <form action="{{ route($config['ruta'] . '.index') }}" method="GET">
                            <input type="hidden" name="activo" value="{{ $activos ? 1 : 0 }}">
                            @if ($tipoElegido)
                                <input type="hidden" name="tipo" value="{{ $tipoElegido }}">
                            @endif
                            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                                <div class="flex-1 flex items-center gap-2">
                                    <a href="{{ route($config['ruta'] . '.index', array_merge(request()->except('page'), ['activo' => 1])) }}"
                                        class="px-3 py-1.5 rounded-lg text-xs font-bold border {{ $activos ? 'bg-red-800 text-white border-red-800' : '' }}"
                                        style="{{ $activos ? '' : 'border-color:var(--border-color);color:var(--text-main);' }}">Activos</a>
                                    <a href="{{ route($config['ruta'] . '.index', array_merge(request()->except('page'), ['activo' => 0])) }}"
                                        class="px-3 py-1.5 rounded-lg text-xs font-bold border {{ ! $activos ? 'bg-red-800 text-white border-red-800' : '' }}"
                                        style="{{ ! $activos ? '' : 'border-color:var(--border-color);color:var(--text-main);' }}">Inactivos</a>
                                </div>
                                <div class="flex w-full flex-col sm:flex-row gap-2 lg:w-auto">
                                    <select name="categoria" class="rounded-xl border px-3 py-2.5 text-sm outline-none"
                                        style="background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);">
                                        <option value="">Todas las categorías</option>
                                        @foreach ($categorias as $categoria)
                                            <option value="{{ $categoria->id_cap }}" @selected($categoriaElegida === (int) $categoria->id_cap)>{{ $categoria->nombre_cap }}@if (! $tipoElegido) ({{ $etiquetaTipo[(int) $categoria->tpr_id]['filtro'] ?? '' }})@endif</option>
                                        @endforeach
                                    </select>
                                    <div class="flex min-w-0 flex-1 items-center gap-2 rounded-xl border px-3 py-2.5 lg:w-80" style="background-color:var(--input-bg);border-color:var(--input-border);">
                                        <i class="fas fa-search text-gray-400"></i>
                                        <input type="text" name="buscar" value="{{ request('buscar') }}" class="w-full border-0 bg-transparent text-sm outline-none"
                                            style="color:var(--text-main);" placeholder="Buscar por nombre o código...">
                                    </div>
                                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-red-900">
                                        <i class="fas fa-search text-xs"></i> Buscar
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="{{ $esImplementos ? 'w-full table-fixed' : 'w-full' }} border-collapse text-left">
                        <thead>
                            <tr class="border-b text-[13px] font-black uppercase tracking-wider" style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                                <th class="{{ $esImplementos ? 'w-[100px] px-4 py-3' : 'px-6 py-4' }} text-center">Código</th>
                                <th class="{{ $esImplementos ? 'w-[22%] px-4 py-3' : 'px-6 py-4' }}">Nombre</th>
                                <th class="{{ $esImplementos ? 'w-[18%] px-4 py-3' : 'px-6 py-4' }}">Tipo y categoría</th>
                                <th class="{{ $esImplementos ? 'w-[155px] px-3 py-3' : 'px-6 py-4' }} text-center">Se compra por</th>
                                <th class="{{ $esImplementos ? 'w-[155px] px-3 py-3' : 'px-6 py-4' }} text-center">Precio vigente</th>
                                <th class="{{ $esImplementos ? 'w-[170px] px-3 py-3' : 'px-6 py-4' }} text-center">Existencia en {{ $sedeNombre }}</th>
                                <th class="{{ $esImplementos ? 'w-[100px] px-3 py-3' : 'px-6 py-4' }} text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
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
                                <x-table-row :id="$producto->id_pdt" class="border-b" style="border-color:var(--border-color);">
                                    <td class="{{ $esImplementos ? 'px-4 py-3' : 'px-6 py-4' }} text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg border" style="border-color:var(--border-color);color:var(--text-muted);">
                                            {{ $producto->codigo_pdt }}
                                        </span>
                                    </td>
                                    <td class="{{ $esImplementos ? 'px-4 py-3' : 'px-6 py-4' }} font-bold text-sm" style="color:var(--text-main);">{{ $producto->nombre_pdt }}</td>
                                    <td class="{{ $esImplementos ? 'px-4 py-3' : 'px-6 py-4' }} text-xs" style="color:var(--text-muted);">
                                        @php $tipoFila = $etiquetaTipo[(int) ($producto->categoria->tpr_id ?? 0)] ?? null; @endphp
                                        @if ($tipoFila)
                                            <span class="inline-flex items-center gap-1 font-bold" style="color:var(--text-main);"><i class="fas {{ $tipoFila['icono'] }} text-[10px]"></i> {{ $tipoFila['etiqueta'] }}</span>
                                        @endif
                                        <span class="block">{{ $producto->categoria->nombre_cap ?? '—' }}</span>
                                    </td>
                                    <td class="{{ $esImplementos ? 'px-3 py-3' : 'px-6 py-4' }} text-center text-xs whitespace-nowrap" style="color:var(--text-main);">
                                        {{ $unidadCompra->unidad }}
                                        @if ($unidadCompra->modo === \App\Support\Inventario\UnidadCompra::MODO_ENVASE)
                                            <span class="block text-[10px]" style="color:var(--text-muted);">trae {{ $formato($unidadCompra->factor) }} {{ $unidadCompra->unidadBase }}</span>
                                        @endif
                                    </td>
                                    <td class="{{ $esImplementos ? 'px-3 py-3' : 'px-6 py-4' }} text-center text-xs whitespace-nowrap" style="color:var(--text-main);">
                                        @if ($costo !== null)
                                            <span class="font-bold">{{ number_format((float) $costo, 2, ',', '.') }} USD</span>
                                            <span class="block text-[10px]" style="color:var(--text-muted);">
                                                {{ $unidadCompra->precioPor() }}@if ($tasa) · ≈ {{ number_format((float) $costo * $tasa['valor'], 2, ',', '.') }} Bs @endif
                                            </span>
                                        @else
                                            <span style="color:var(--text-muted);">Sin precio</span>
                                        @endif
                                    </td>
                                    <td class="{{ $esImplementos ? 'px-3 py-3' : 'px-6 py-4' }} text-center whitespace-nowrap">
                                        <span class="font-bold text-xs" style="color:var(--text-main);">{{ $formato($producto->existencia_convertida ?? 0) }} {{ $unidadCompra->unidadBase }}</span>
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
                                    <td colspan="7" class="px-6 py-12 text-center text-sm" style="color:var(--text-muted);">
                                        <i class="fas {{ $config['icono'] }} text-3xl mb-3 block opacity-40"></i>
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
                    <div class="p-4 border-t flex justify-center" style="border-color:var(--border-color);">
                        {{ $productos->onEachSide(1)->links('partials.pagination') }}
                    </div>
                @endif
            </div>

            @if (! $tasa)
                <p class="mt-3 text-xs" style="color:var(--text-muted);">
                    <i class="fas fa-info-circle mr-1"></i> No hay tasa del dólar registrada, por eso los precios solo se muestran en dólares.
                </p>
            @endif
        </div>
    </div>
</x-app-layout>
