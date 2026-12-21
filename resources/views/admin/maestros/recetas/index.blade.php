<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            {{-- Encabezado --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Recetas y Platos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per ?? auth()->user()->name }}</span> ·
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @canRoute('admin.maestros.recetas.create')
                        <a href="{{ route('admin.maestros.recetas.create') }}"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nueva Receta</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Buscador + Estado --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">
                <form action="{{ route('admin.maestros.recetas.index') }}" method="GET" class="relative w-full">
                    <input type="hidden" name="estado" value="{{ request('estado', 1) }}">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ request('buscar') }}"
                        placeholder="Buscar receta o ingrediente..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500 transition-all">
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl border" style="border-color: var(--border-color);">
                        <span class="text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Activas</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="estadoToggle" class="sr-only peer" {{ request('estado', 1) == 1 ? 'checked' : '' }}>
                            <div class="w-10 h-6 bg-gray-300 dark:bg-gray-700 rounded-full peer peer-checked:bg-red-700 transition-colors relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-4"></div>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Tabla unificada --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto" id="printArea">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center" style="width: 72px;">#</th>
                                <th class="px-6 py-4 text-left">Receta / Plato</th>
                                <th class="px-6 py-4 text-left">Ingredientes por Porción</th>
                                <th class="px-6 py-4 text-center" style="width: 130px;">Estado</th>
                                <th class="px-6 py-4 text-center" style="width: 120px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($recetas as $receta)
                                @php
                                    $ingredientes = $receta->recetaIngredientes;
                                    $totalIngredientes = $ingredientes->count();
                                    $mostrarToggle = $totalIngredientes > 3;
                                @endphp
                                <x-table-row :id="$receta->id_rct">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($recetas->currentPage() - 1) * $recetas->perPage() + $loop->iteration }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 align-top">
                                        <div class="font-bold text-sm" style="color: var(--text-main);">
                                            {{ $receta->nombre_rct }}
                                        </div>
                                        @if (!empty($receta->descripcion_rct))
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 max-w-xs line-clamp-2">
                                                {{ $receta->descripcion_rct }}
                                            </p>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 align-top">
                                        @if ($ingredientes->isEmpty())
                                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-dashed border-amber-300 dark:border-amber-800 bg-amber-50/50 dark:bg-amber-950/20 px-2.5 py-1 text-[11px] font-semibold text-amber-700 dark:text-amber-300">
                                                <i class="fas fa-exclamation-triangle text-[10px]"></i> Sin ingredientes asignados
                                            </span>
                                        @else
                                            <div id="receta-ings-{{ $receta->id_rct }}" class="flex flex-wrap gap-1.5 max-w-md">
                                                @foreach ($ingredientes as $idx => $ing)
                                                    @php
                                                        $cantFmt = rtrim(rtrim(number_format((float) $ing->cantidad_porcion_rci, 2, '.', ''), '0'), '.');
                                                    @endphp
                                                    <span class="ingrediente-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-white/5 text-[11px] {{ $mostrarToggle && $idx >= 3 ? 'hidden' : '' }}">
                                                        <span class="font-bold" style="color: var(--text-main);">{{ optional($ing->producto)->nombre_pdt ?? 'Eliminado' }}</span>
                                                        <span class="text-gray-500 dark:text-gray-400">{{ $cantFmt }} {{ optional($ing->unidad)->nombre_unm ?? '' }}</span>
                                                    </span>
                                                @endforeach
                                            </div>
                                            @if ($mostrarToggle)
                                                <button type="button"
                                                    onclick="event.stopPropagation(); toggleIngredientesReceta({{ $receta->id_rct }}, this)"
                                                    data-expanded="0"
                                                    data-extra="{{ $totalIngredientes - 3 }}"
                                                    class="mt-1.5 inline-flex items-center gap-1 text-[11px] font-bold text-red-700 hover:text-red-900 dark:text-red-400">
                                                    <span>+{{ $totalIngredientes - 3 }} más</span>
                                                </button>
                                            @endif
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($receta->status_id == 1)
                                            <span class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900">
                                                <i class="fas fa-check-circle"></i> Activo
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900">
                                                <i class="fas fa-times-circle"></i> Inactivo
                                            </span>
                                        @endif
                                    </td>

                                    <x-table-actions
                                        :id="$receta->id_rct"
                                        baseUrl="admin/maestros/recetas"
                                        :status="$receta->status_id == 1"
                                        :show="false" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-utensils text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay recetas registradas
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($recetas->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $recetas->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.getElementById('estadoToggle')?.addEventListener('change', function () {
            const params = new URLSearchParams(window.location.search);
            params.set('estado', this.checked ? 1 : 0);
            window.location.href = "{{ route('admin.maestros.recetas.index') }}?" + params.toString();
        });

        function toggleIngredientesReceta(recetaId, btn) {
            const chips = document.querySelectorAll(`#receta-ings-${recetaId} .ingrediente-chip`);
            const expanded = btn.dataset.expanded === '1';
            chips.forEach((chip, idx) => {
                if (idx >= 3) chip.classList.toggle('hidden', expanded);
            });
            btn.dataset.expanded = expanded ? '0' : '1';
            btn.querySelector('span').textContent = expanded ? `+${btn.dataset.extra} más` : 'Ver menos';
        }
    </script>
</x-app-layout>
