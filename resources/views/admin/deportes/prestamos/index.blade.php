<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Préstamos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Aquí ves los implementos deportivos prestados, a quién y si ya los devolvió · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @canRoute('admin.deportes.prestamos.create')
                        <a href="{{ route('admin.deportes.prestamos.create') }}"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 min-h-[40px] px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nuevo préstamo</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            <div x-data="{ filtrosAbiertos: {{ $estado !== '' ? 'true' : 'false' }} }">
                {{-- Card de Buscador + Filtros --}}
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-2.5 rounded-2xl border shadow-sm mb-3 flex items-center gap-2">
                    <form action="{{ route('admin.deportes.prestamos.index') }}" method="GET" class="relative flex-1 min-w-0">
                        <input type="hidden" name="tipo" value="{{ $tipo }}">
                        <input type="hidden" name="estado" value="{{ $estado }}">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" name="q" value="{{ $buscar }}"
                            placeholder="Buscar por cédula o nombre..."
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                    </form>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="filtrosAbiertos = !filtrosAbiertos"
                            class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-950/50 hover:text-red-600 hover:border-red-300 dark:hover:border-red-800 shadow-sm active:scale-95 transition-all"
                            title="Filtros">
                            <i class="fas fa-filter text-sm"></i>
                        </button>
                    </div>
                </div>

                {{-- Filtros colapsables --}}
                <div x-show="filtrosAbiertos" x-transition
                    style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-3 rounded-2xl border shadow-sm mb-3">
                    <form action="{{ route('admin.deportes.prestamos.index') }}" method="GET"
                        class="flex flex-col sm:flex-row sm:items-end gap-3 sm:gap-4">
                        <input type="hidden" name="q" value="{{ $buscar }}">

                        <div class="flex-1 min-w-0">
                            <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                                Estado
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                                style="border-color: var(--border-color);">
                                <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-circle-half-stroke text-xs"></i>
                                </span>
                                <select name="estado"
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full min-h-[40px] px-3 py-2 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                    <option value="">Todos los estados</option>
                                    @foreach (['activo', 'vencido', 'sancionado', 'devuelto', 'repuesto'] as $opcion)
                                        <option value="{{ $opcion }}" @selected($estado === $opcion)>{{ \App\Models\Deporte\PrestamoDeportivo::etiquetaEstado($opcion) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="flex gap-2 mb-0.5 w-full sm:w-auto">
                            <button type="submit"
                                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white font-extrabold text-xs shadow-md shadow-red-600/20 active:scale-95 transition-all">
                                <i class="fas fa-check text-[10px]"></i> Aplicar
                            </button>
                            <a href="{{ route('admin.deportes.prestamos.index') }}"
                                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                                <i class="fas fa-times text-[10px]"></i> Limpiar
                            </a>
                        </div>
                    </form>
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
                                <th class="px-6 py-4 text-center">Persona</th>
                                <th class="px-6 py-4 text-center">Qué se prestó</th>
                                <th class="px-6 py-4 text-center">Desde</th>
                                <th class="px-6 py-4 text-center">Hasta</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($prestamos as $prestamo)
                                <x-table-row :id="$prestamo->id_prd">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($prestamos->currentPage() - 1) * $prestamos->perPage() + $loop->iteration }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <p class="font-bold" style="color: var(--text-main);">{{ $prestamo->persona?->nombres_per }} {{ $prestamo->persona?->apellidos_per }}</p>
                                        <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">C.I. {{ $prestamo->persona?->cedula_per }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-extrabold uppercase bg-orange-50 text-orange-700 dark:bg-orange-950/40 dark:text-orange-300">
                                            <i class="fas fa-futbol"></i>
                                            {{ \App\Models\Deporte\PrestamoDeportivo::etiquetaTipo($prestamo->tipo_prd) }}
                                        </span>
                                        <p class="mt-1 font-semibold" style="color: var(--text-main);">{{ $prestamo->resumenProductos() }}</p>
                                        <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">{{ $prestamo->motivo_prd }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap" style="color: var(--text-main);">
                                        {{ $prestamo->fecha_prestamo_prd?->format('d/m/Y') }}
                                        <span class="block text-[10px] text-gray-500 dark:text-gray-400">{{ $prestamo->fecha_prestamo_prd?->format('h:i A') }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap" style="color: var(--text-main);">
                                        {{ $prestamo->fecha_devolucion_esperada_prd?->format('d/m/Y') }}
                                        <span class="block text-[10px] text-gray-500 dark:text-gray-400">{{ $prestamo->fecha_devolucion_esperada_prd?->format('h:i A') }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @include('admin.deportes.prestamos._estado', ['estado' => $prestamo->estado_prd])
                                        @if ($prestamo->tiene_sancion_activa)
                                            <p class="mt-1 text-[10px] font-bold uppercase text-rose-600"><i class="fas fa-ban"></i> Sanción activa</p>
                                        @endif
                                    </td>
                                    <x-table-actions :id="$prestamo->id_prd" baseUrl="admin/deportes/prestamos" :edit="false" :toggle="false" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="7"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-hand-holding text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        <p>No hay préstamos con esos filtros.</p>
                                        <p class="mt-1 normal-case font-medium">Para prestar algo pulsa "Nuevo préstamo" y escribe la cédula de la persona.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($prestamos->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $prestamos->appends(request()->query())->links('components.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
