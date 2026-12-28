<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Rutas de transporte
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per }}</span> ·
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @canRoute('admin.transporte.maestros.bus_rutas.create')
                        <a href="{{ route('admin.transporte.maestros.bus_rutas.create') }}"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 min-h-[40px] px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nueva ruta</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de Buscador + Estado --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex items-center gap-2">
                <form action="{{ route('admin.transporte.maestros.bus_rutas.index') }}" method="GET" class="relative flex-1 min-w-0">
                    <input type="hidden" name="estado" value="{{ request('estado', 1) }}">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar ruta..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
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

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto" id="printArea">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">#</th>
                                <th class="px-6 py-4 text-center">Nombre</th>
                                <th class="px-6 py-4 text-center">Origen → Destino</th>
                                <th class="px-6 py-4 text-center">Distancia</th>
                                <th class="px-6 py-4 text-center">Horarios</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($rutas as $ruta)
                                <x-table-row :id="$ruta->id_rtr">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($rutas->currentPage() - 1) * $rutas->perPage() + $loop->iteration }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center font-bold" style="color: var(--text-main);">{{ $ruta->nombre_rtr }}</td>
                                    <td class="px-6 py-4 text-center" style="color: var(--text-main);">
                                        @if ($ruta->paradas && $ruta->paradas->isNotEmpty())
                                            {{ $ruta->paradas->first()->nombre_ptr }}
                                            <i class="fas fa-arrow-right mx-1" style="color: var(--color-primary);"></i>
                                            {{ $ruta->paradas->last()->nombre_ptr }}
                                        @else
                                            <span class="text-gray-500 dark:text-gray-400">Sin paradas trazadas</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">{{ $ruta->distancia_km_rtr }} km</td>
                                    <td class="px-6 py-4 text-center">
                                        @forelse($ruta->horarios as $horario)
                                            <span class="inline-flex items-center gap-1 m-0.5 px-2.5 py-1 text-[10px] font-black rounded-lg border {{ $horario->tipo_viaje_hrt === 'entrada' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border-emerald-200 dark:border-emerald-900' : 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border-rose-200 dark:border-rose-900' }}">
                                                {{ substr($horario->hora_salida_hrt, 0, 5) }}
                                                {{ $horario->tipo_viaje_hrt === 'entrada' ? 'Entrada' : 'Salida' }}
                                            </span>
                                        @empty
                                            <span class="text-gray-500 dark:text-gray-400">Sin horarios</span>
                                        @endforelse
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($ruta->estaActivo())
                                            <span class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-[10px] font-black text-emerald-600 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-400"><i class="fas fa-check-circle"></i> Activa</span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1 text-[10px] font-black text-rose-600 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-400"><i class="fas fa-times-circle"></i> Inactiva</span>
                                        @endif
                                    </td>
                                    <x-table-actions :id="$ruta->id_rtr" baseUrl="admin/transporte/maestros/bus_rutas" :status="$ruta->status_id == 1" :show="false" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">No hay rutas registradas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($rutas->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $rutas->onEachSide(1)->appends(request()->query())->links('components.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @push('js')
        <script>
            document.getElementById('estadoToggle')?.addEventListener('change', function () {
                const params = new URLSearchParams(window.location.search);
                params.set('estado', this.checked ? '1' : '0');
                window.location.href = "{{ route('admin.transporte.maestros.bus_rutas.index') }}?" + params.toString();
            });
        </script>
    @endpush
</x-app-layout>
