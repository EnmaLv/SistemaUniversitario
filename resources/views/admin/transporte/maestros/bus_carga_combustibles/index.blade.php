<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Cargas de Combustible
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per ?? auth()->user()->name }}</span> ·
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @canRoute('admin.transporte.maestros.bus_carga_combustibles.create')
                        <a href="{{ route('admin.transporte.maestros.bus_carga_combustibles.create') }}"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 min-h-[40px] px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nueva Carga</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de Buscador + Filtro --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3">
                <form action="{{ route('admin.transporte.maestros.bus_carga_combustibles.index') }}" method="GET"
                    class="flex flex-col lg:flex-row lg:items-center gap-3">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" name="buscar" value="{{ request('buscar') }}"
                            placeholder="Buscar placa, tipo o nota..."
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                    </div>

                    <select name="vehiculo_id" onchange="this.form.submit()"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full lg:w-52 min-h-[40px] px-3.5 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                        <option value="">Todos los vehículos</option>
                        @foreach($vehiculos as $v)
                            <option value="{{ $v->id_vtr }}" {{ request('vehiculo_id') == $v->id_vtr ? 'selected' : '' }}>
                                {{ $v->placa_vtr }}
                            </option>
                        @endforeach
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
                                <th class="px-6 py-4 text-center">Fecha</th>
                                <th class="px-6 py-4 text-center">Vehículo</th>
                                <th class="px-6 py-4 text-center">Tipo Combustible</th>
                                <th class="px-6 py-4 text-center">Litros</th>
                                <th class="px-6 py-4 text-center">Precio / L</th>
                                <th class="px-6 py-4 text-center">Total</th>
                                <th class="px-6 py-4 text-center">KM al Llegar</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($cargas as $c)
                                <x-table-row :id="$c->id_ccb">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($cargas->currentPage() - 1) * $cargas->perPage() + $loop->iteration }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $c->fecha_ccb ? $c->fecha_ccb->format('d/m/Y') : '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold" style="color: var(--text-main);">
                                        {{ $c->vehiculo->placa_vtr ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-red-50 dark:bg-red-950/30 text-red-800 dark:text-red-300 border border-red-200 dark:border-red-900/50">
                                            {{ $c->tipoCombustible->nombre_tcb ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold" style="color: var(--text-main);">
                                        {{ number_format($c->litros_ccb, 2) }} L
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        ${{ number_format($c->precio_litro_ccb, 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-extrabold text-red-700 dark:text-red-400">
                                        ${{ number_format($c->total_ccb, 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ number_format($c->km_al_cargar_ccb, 1) }} km
                                    </td>
                                    <x-table-actions :id="$c->id_ccb" baseUrl="admin/transporte/maestros/bus_carga_combustibles" :show="false" :edit="false" :toggle="false">
                                        @canRoute('admin.transporte.maestros.bus_carga_combustibles.edit')
                                            <a href="{{ route('admin.transporte.maestros.bus_carga_combustibles.edit', $c) }}"
                                                onclick="event.stopPropagation()"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-amber-500 hover:bg-amber-100 dark:hover:bg-amber-950/50 transition-colors"
                                                title="Editar">
                                                <i class="fas fa-edit text-xs"></i>
                                            </a>
                                        @endcanRoute
                                        @canRoute('admin.transporte.maestros.bus_carga_combustibles.destroy')
                                            <form action="{{ route('admin.transporte.maestros.bus_carga_combustibles.destroy', $c) }}" method="POST" class="inline">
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
                                    <td colspan="9" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-gas-pump text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay cargas de combustible registradas
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($cargas->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $cargas->onEachSide(1)->links('components.pagination') }}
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
                    text: '¿Desea eliminar esta carga de combustible? Esta acción no se puede deshacer.',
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
