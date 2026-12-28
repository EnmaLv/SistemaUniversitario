<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Vehículos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per ?? auth()->user()->name }}</span> ·
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @canRoute('admin.transporte.maestros.bus_vehiculos.create')
                        <a href="{{ route('admin.transporte.maestros.bus_vehiculos.create') }}"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 min-h-[40px] px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nuevo Vehículo</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de Buscador + Estado --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">

                <form action="{{ route('admin.transporte.maestros.bus_vehiculos.index') }}" method="GET" id="filterForm"
                    class="flex flex-col sm:flex-row items-center gap-3 w-full">

                    <div class="relative w-full lg:w-48 shrink-0">
                        <select name="estado" onchange="this.form.submit()"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full min-h-[40px] py-2 px-3 rounded-xl border text-xs font-bold focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                            <option value="todos" {{ request('estado') == 'todos' || !request('estado') ? 'selected' : '' }}>
                                Todos los estados</option>
                            <option value="disponible" {{ request('estado') == 'disponible' ? 'selected' : '' }}>Disponible</option>
                            <option value="en_ruta" {{ request('estado') == 'en_ruta' ? 'selected' : '' }}>En Ruta</option>
                            <option value="mantenimiento" {{ request('estado') == 'mantenimiento' ? 'selected' : '' }}>Mantenimiento</option>
                        </select>
                    </div>

                    <div class="relative w-full">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" name="buscar" value="{{ request('buscar') }}"
                            placeholder="Buscar placa, unidad, serial, color o caucho..."
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full min-h-[40px] pl-10 pr-10 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                        <button type="submit"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-red-600 transition-colors">
                            <i class="fas fa-arrow-right text-xs"></i>
                        </button>
                    </div>
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl border"
                        style="border-color: var(--border-color);">
                        <span class="text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Activos</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="estadoToggle" class="sr-only peer"
                                {{ request('activo', 1) == 1 ? 'checked' : '' }}>
                            <div
                                class="w-10 h-6 bg-gray-300 dark:bg-gray-700 rounded-full peer peer-checked:bg-red-700 transition-colors relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-4">
                            </div>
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
                                <th class="px-6 py-4 text-center">Unidad / Placa</th>
                                <th class="px-6 py-4 text-center">Marca / Modelo</th>
                                <th class="px-6 py-4 text-center">Especificaciones</th>
                                <th class="px-6 py-4 text-center">Cauchos</th>
                                <th class="px-6 py-4 text-center">Combustible / A/A</th>
                                <th class="px-6 py-4 text-center">Capacidad</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($vehiculos as $vehiculo)
                                @php
                                    $tipoLabel = \App\Models\BusVehiculo::TIPOS_VEHICULO[$vehiculo->tipo_vehiculo_vtr ?? 'autobus'] ?? ucfirst((string) $vehiculo->tipo_vehiculo_vtr);
                                    $transLabel = \App\Models\BusVehiculo::TRANSMISIONES[$vehiculo->transmision_vtr ?? 'manual'] ?? ucfirst((string) $vehiculo->transmision_vtr);
                                @endphp
                                <x-table-row :id="$vehiculo->id_vtr">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($vehiculos->currentPage() - 1) * $vehiculos->perPage() + $loop->iteration }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center justify-center gap-2 font-bold" style="color: var(--text-main);">
                                            <i class="fas fa-bus text-red-600 dark:text-red-500"></i>
                                            <span>{{ $vehiculo->placa_vtr }}</span>
                                        </div>
                                        <div class="mt-0.5 flex items-center justify-center gap-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                                            @if($vehiculo->numero_unidad_vtr)
                                                <span class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-white/10 font-bold">{{ $vehiculo->numero_unidad_vtr }}</span>
                                            @endif
                                            <span>{{ $tipoLabel }}</span>
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="font-bold" style="color: var(--text-main);">
                                            {{ $vehiculo->modelo->busMarca->nombre_mav ?? '-' }} /
                                            {{ $vehiculo->modelo->nombre_mov ?? '-' }}
                                        </div>
                                        <div class="text-[11px] mt-0.5 text-gray-500 dark:text-gray-400">
                                            {{ $vehiculo->anio_vtr }} · {{ $vehiculo->color_vtr }}
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="font-semibold" style="color: var(--text-main);">
                                            {{ number_format((float) $vehiculo->peso_vtr, 0) }} kg · {{ $transLabel }}
                                        </div>
                                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                            {{ $vehiculo->cantidad_cilindros_vtr }} cil.
                                            @if($vehiculo->cilindrada_litros_vtr)
                                                · {{ number_format((float) $vehiculo->cilindrada_litros_vtr, 1) }} L
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="font-bold" style="color: var(--text-main);">
                                            {{ $vehiculo->cantidad_cauchos_vtr ?? 6 }} uds ({{ $vehiculo->cantidad_ejes_vtr ?? 2 }} ejes)
                                        </div>
                                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                            {{ $vehiculo->medida_cauchos_vtr ?: 'Sin medida' }}
                                            @if($vehiculo->presion_cauchos_psi_vtr)
                                                · {{ $vehiculo->presion_cauchos_psi_vtr }} PSI
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span title="Urbano: {{ $vehiculo->consumo_urbano_vtr }} L/km | Carretera: {{ $vehiculo->consumo_carretera_vtr }} L/km | Ralentí: {{ $vehiculo->consumo_ralenti_vtr }} L/h">
                                            {{ $vehiculo->tipoCombustible->nombre_tcb ?? '-' }}
                                            <i class="fas fa-info-circle text-gray-400 text-xs"></i>
                                        </span>
                                        @if($vehiculo->tiene_aire_acondicionado_vtr)
                                            <div class="mt-1">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                                                    <i class="fas fa-snowflake"></i> A/A +{{ number_format((float) ($vehiculo->recargo_consumo_aa_pct_vtr > 0 ? $vehiculo->recargo_consumo_aa_pct_vtr : 8), 0) }}%
                                                </span>
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold"
                                        style="color: var(--text-main);">
                                        {{ $vehiculo->capacidad_pasajeros_vtr }} pas.
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        {!! $vehiculo->estado_badge !!}
                                    </td>

                                    <x-table-actions :id="$vehiculo->id_vtr" baseUrl="admin/transporte/maestros/bus_vehiculos"
                                        :status="$vehiculo->status_id == 1" :show="false" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-bus text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay vehículos registrados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($vehiculos->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $vehiculos->onEachSide(1)->links('components.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.getElementById('estadoToggle').addEventListener('change', function() {
            const params = new URLSearchParams(window.location.search);
            params.set('activo', this.checked ? 1 : 0);
            window.location.href = "{{ route('admin.transporte.maestros.bus_vehiculos.index') }}?" + params
                .toString();
        });
    </script>
</x-app-layout>
