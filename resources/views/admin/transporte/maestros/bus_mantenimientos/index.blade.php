<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Mantenimientos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per ?? auth()->user()->name }}</span> ·
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @canRoute('admin.transporte.maestros.bus_mantenimientos.create')
                        <a href="{{ route('admin.transporte.maestros.bus_mantenimientos.create') }}"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 min-h-[40px] px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nuevo Mantenimiento</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de Buscador + Filtros --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3">
                <form action="{{ route('admin.transporte.maestros.bus_mantenimientos.index') }}" method="GET"
                    class="flex flex-col lg:flex-row lg:items-center gap-3">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" name="buscar" value="{{ request('buscar') }}"
                            placeholder="Buscar título, placa, unidad, medida o posición de caucho..."
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                    </div>

                    <select name="categoria_servicio" onchange="this.form.submit()"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full lg:w-52 min-h-[40px] px-3.5 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                        <option value="">Todas las categorías</option>
                        @foreach(\App\Models\BusMantenimiento::CATEGORIAS_SERVICIO as $clave => $etiqueta)
                            <option value="{{ $clave }}" {{ request('categoria_servicio') == $clave ? 'selected' : '' }}>
                                {{ $etiqueta }}
                            </option>
                        @endforeach
                    </select>

                    <select name="estado" onchange="this.form.submit()"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full lg:w-44 min-h-[40px] px-3.5 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                        <option value="">Todos los estados</option>
                        <option value="pendiente"  {{ request('estado') == 'pendiente'  ? 'selected' : '' }}>Pendiente</option>
                        <option value="en_proceso" {{ request('estado') == 'en_proceso' ? 'selected' : '' }}>En Proceso</option>
                        <option value="completado" {{ request('estado') == 'completado' ? 'selected' : '' }}>Completado</option>
                    </select>

                    <button type="submit"
                        class="w-full lg:w-auto min-h-[40px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all shrink-0">
                        <i class="fas fa-search text-xs"></i>
                        <span>Buscar</span>
                    </button>
                </form>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">

                <div class="overflow-x-auto" id="printArea">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">#</th>
                                <th class="px-6 py-4 text-center">Vehículo</th>
                                <th class="px-6 py-4 text-center">Servicio / Detalle</th>
                                <th class="px-6 py-4 text-center">Tipo</th>
                                <th class="px-6 py-4 text-center">Fecha</th>
                                <th class="px-6 py-4 text-center">Costo</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($mantenimientos as $m)
                                @php
                                    $categoriaLabel = \App\Models\BusMantenimiento::CATEGORIAS_SERVICIO[$m->categoria_servicio_mnv ?? 'general'] ?? 'General';
                                @endphp
                                <x-table-row :id="$m->id_mnv">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($mantenimientos->currentPage() - 1) * $mantenimientos->perPage() + $loop->iteration }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold" style="color: var(--text-main);">
                                        <div>{{ $m->vehiculo->placa_vtr ?? '-' }}</div>
                                        @if($m->vehiculo?->numero_unidad_vtr)
                                            <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">
                                                {{ $m->vehiculo->numero_unidad_vtr }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center" style="color: var(--text-main);">
                                        <div class="font-bold">{{ $m->titulo_mnv }}</div>
                                        <div class="mt-1 flex flex-wrap items-center justify-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-gray-300">
                                                <i class="fas fa-tools text-[9px]"></i>
                                                {{ $categoriaLabel }}
                                            </span>
                                            @if($m->cambio_cauchos_mnv)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-900">
                                                    <i class="fas fa-compact-disc"></i>
                                                    {{ $m->cantidad_cauchos_cambiados_mnv ?? 0 }} caucho(s)
                                                    @if($m->medida_caucho_colocado_mnv)
                                                        · {{ $m->medida_caucho_colocado_mnv }}
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                        @if($m->cambio_cauchos_mnv && $m->posicion_cauchos_mnv)
                                            <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                                                Posición: {{ $m->posicion_cauchos_mnv }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if($m->tipo_mnv === 'preventivo')
                                            <span class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900">
                                                Preventivo
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900">
                                                Correctivo
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $m->fecha_mnv->format('d/m/Y') }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold" style="color: var(--text-main);">
                                        {{ $m->costo_mnv ? number_format($m->costo_mnv, 2) : '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        {!! $m->estado_badge !!}
                                    </td>
                                    <x-table-actions :id="$m->id_mnv" baseUrl="admin/transporte/maestros/bus_mantenimientos" :show="false" :edit="false" :toggle="false">
                                        @canRoute('admin.transporte.maestros.bus_mantenimientos.edit')
                                            @if($m->estado_mnv === 'pendiente')
                                                <form action="{{ route('admin.transporte.maestros.bus_mantenimientos.cambiar_estado', $m) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="estado" value="en_proceso">
                                                    <button type="submit" onclick="event.stopPropagation()"
                                                        class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-red-700 hover:bg-red-100 dark:hover:bg-red-950/50 transition-colors"
                                                        title="Pasar a En Proceso">
                                                        <i class="fas fa-play text-xs"></i>
                                                    </button>
                                                </form>
                                            @elseif($m->estado_mnv === 'en_proceso')
                                                <form action="{{ route('admin.transporte.maestros.bus_mantenimientos.cambiar_estado', $m) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="estado" value="completado">
                                                    <button type="submit" onclick="event.stopPropagation()"
                                                        class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors"
                                                        title="Completar mantenimiento">
                                                        <i class="fas fa-check text-xs"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            <a href="{{ route('admin.transporte.maestros.bus_mantenimientos.edit', $m) }}"
                                                onclick="event.stopPropagation()"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-amber-500 hover:bg-amber-100 dark:hover:bg-amber-950/50 transition-colors"
                                                title="Editar">
                                                <i class="fas fa-edit text-xs"></i>
                                            </a>
                                        @endcanRoute
                                        @canRoute('admin.transporte.maestros.bus_mantenimientos.destroy')
                                            <form action="{{ route('admin.transporte.maestros.bus_mantenimientos.destroy', $m) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" onclick="event.stopPropagation(); confirmEliminar(event, this)"
                                                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                    title="Eliminar">
                                                    <i class="fas fa-trash-alt text-xs"></i>
                                                </button>
                                            </form>
                                        @endcanRoute
                                    </x-table-actions>
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-tools text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay mantenimientos registrados
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($mantenimientos->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $mantenimientos->onEachSide(1)->links('components.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @push('js')
        <script>
            function confirmEliminar(event, button) {
                event.preventDefault();
                Swal.fire({
                    title: '¿Estás seguro?',
                    text: '¿Desea eliminar este mantenimiento? Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#991b1b',
                    cancelButtonColor: '#4b5563',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) button.closest('form').submit();
                });
            }
        </script>
    @endpush
</x-app-layout>
