<x-app-layout>

    @include('components.alert')

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">
                        Préstamos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        <i class="fas fa-hand-holding mr-1" style="color:var(--color-primary)"></i>
                        Aquí ves lo que se prestó, a quién y si ya lo devolvió · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                @canRoute('admin.deportes.prestamos.create')
                    <a href="{{ route('admin.deportes.prestamos.create') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 px-5 py-2.5 text-sm font-extrabold text-white shadow-lg transition-all hover:bg-red-900 active:scale-95">
                        <i class="fas fa-plus text-xs"></i>
                        <span>Nuevo préstamo</span>
                    </a>
                @endcanRoute
            </div>

            <div x-data="{ filtrosAbiertos: false }">
                <div class="mb-3 flex flex-col gap-4 rounded-2xl border p-2.5 shadow-sm lg:flex-row lg:items-center"
                    style="background-color:var(--bg-card);border-color:var(--border-color);">
                    <form action="{{ route('admin.deportes.prestamos.index') }}" method="GET" class="relative w-full">
                        <input type="hidden" name="tipo" value="{{ $tipo }}">
                        <input type="hidden" name="estado" value="{{ $estado }}">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" name="q" value="{{ $buscar }}"
                            placeholder="Buscar por cédula o nombre..."
                            class="w-full rounded-xl border py-2.5 pl-10 pr-4 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500"
                            style="background-color:var(--input-bg);border-color:var(--border-color);color:var(--text-main);">
                    </form>

                    <button type="button" @click="filtrosAbiertos = !filtrosAbiertos"
                        :aria-expanded="filtrosAbiertos.toString()" aria-controls="panel-filtros-prestamos"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border text-gray-600 shadow-sm transition-all hover:border-red-300 hover:bg-red-50 hover:text-red-600 active:scale-95 dark:border-gray-800/50 dark:text-gray-300 dark:hover:border-red-800 dark:hover:bg-red-950/50"
                        style="border-color:var(--border-color);" title="Filtros">
                        <i class="fas fa-filter text-sm"></i>
                    </button>
                </div>

                <div id="panel-filtros-prestamos" x-show="filtrosAbiertos" x-cloak x-transition class="mb-3 rounded-2xl border p-3 shadow-sm"
                    style="background-color:var(--bg-card);border-color:var(--border-color);">
                    <form action="{{ route('admin.deportes.prestamos.index') }}" method="GET"
                        class="flex flex-col gap-4 sm:flex-row sm:items-end">
                        <input type="hidden" name="q" value="{{ $buscar }}">

                        <div class="flex-1">
                            <label class="mb-2 ml-1 block text-[13px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Tipo</label>
                            <select name="tipo" class="w-full rounded-xl border px-3 py-2 text-sm"
                                style="background-color:var(--input-bg);border-color:var(--border-color);color:var(--text-main);">
                                <option value="">Todos los tipos</option>
                                @foreach (array_keys(\App\Models\Deporte\PrestamoDeportivo::TIPOS_PRODUCTO) as $opcion)
                                    <option value="{{ $opcion }}" @selected($tipo === $opcion)>{{ $opcion === 'oficina' ? 'Oficina' : 'Deportivo' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex-1">
                            <label class="mb-2 ml-1 block text-[13px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Estado</label>
                            <select name="estado" class="w-full rounded-xl border px-3 py-2 text-sm"
                                style="background-color:var(--input-bg);border-color:var(--border-color);color:var(--text-main);">
                                <option value="">Todos los estados</option>
                                @foreach (['activo', 'vencido', 'sancionado', 'devuelto', 'repuesto'] as $opcion)
                                    <option value="{{ $opcion }}" @selected($estado === $opcion)>{{ \App\Models\Deporte\PrestamoDeportivo::etiquetaEstado($opcion) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-0.5 flex gap-2">
                            <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-red-700 px-4 py-2 text-xs font-extrabold text-white shadow-md transition-all hover:bg-red-800 active:scale-95">
                                <i class="fas fa-check text-[10px]"></i> Aplicar
                            </button>
                            <a href="{{ route('admin.deportes.prestamos.index') }}"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl border px-4 py-2 text-xs font-extrabold"
                                style="border-color:var(--border-color);background-color:var(--input-bg);color:var(--text-main);">
                                <i class="fas fa-times text-[10px]"></i> Limpiar
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border shadow-sm"
                style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="overflow-x-auto">
                    <table class="w-full table-fixed border-collapse text-left">
                        <thead>
                            <tr class="border-b text-[13px] font-black uppercase tracking-wider" style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                                <th class="w-14 px-4 py-3 text-center">#</th>
                                <th class="w-[20%] px-4 py-3">Persona</th>
                                <th class="w-[26%] px-4 py-3">Qué se prestó</th>
                                <th class="w-[145px] px-3 py-3 text-center">Desde</th>
                                <th class="w-[145px] px-3 py-3 text-center">Hasta</th>
                                <th class="w-[125px] px-3 py-3 text-center">Estado</th>
                                <th class="w-[100px] px-3 py-3 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="fade-in">
                            @forelse ($prestamos as $prestamo)
                                <x-table-row :id="$prestamo->id_prd" class="align-middle">
                                    <td class="whitespace-nowrap px-4 py-3 text-center font-bold" style="color:var(--text-muted);">
                                        {{ ($prestamos->currentPage() - 1) * $prestamos->perPage() + $loop->iteration }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold" style="color:var(--text-main);">{{ $prestamo->persona?->nombres_per }} {{ $prestamo->persona?->apellidos_per }}</p>
                                        <p class="mt-0.5 text-xs" style="color:var(--text-muted);">C.I. {{ $prestamo->persona?->cedula_per }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-extrabold uppercase {{ $prestamo->esDeOficina() ? 'bg-violet-50 text-violet-700 dark:bg-violet-950/40 dark:text-violet-300' : 'bg-orange-50 text-orange-700 dark:bg-orange-950/40 dark:text-orange-300' }}">
                                            <i class="fas {{ $prestamo->esDeOficina() ? 'fa-pen' : 'fa-futbol' }}"></i>
                                            {{ $prestamo->esDeOficina() ? 'Oficina' : 'Deportivo' }}
                                        </span>
                                        <p class="mt-1 text-sm font-semibold leading-5" style="color:var(--text-main);">{{ $prestamo->resumenProductos() }}</p>
                                        <p class="mt-0.5 text-[11px] leading-4" style="color:var(--text-muted);">{{ $prestamo->motivo_prd }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-center text-xs" style="color:var(--text-main);">
                                        {{ $prestamo->fecha_prestamo_prd?->format('d/m/Y') }}
                                        <span class="block text-[10px]" style="color:var(--text-muted);">{{ $prestamo->fecha_prestamo_prd?->format('h:i A') }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-center text-xs" style="color:var(--text-main);">
                                        {{ $prestamo->fecha_devolucion_esperada_prd?->format('d/m/Y') }}
                                        <span class="block text-[10px]" style="color:var(--text-muted);">{{ $prestamo->fecha_devolucion_esperada_prd?->format('h:i A') }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        @include('admin.deportes.prestamos._estado', ['estado' => $prestamo->estado_prd])
                                        @if ($prestamo->tiene_sancion_activa)
                                            <p class="mt-1 text-[10px] font-bold uppercase text-rose-600"><i class="fas fa-ban"></i> Sanción activa</p>
                                        @endif
                                    </td>
                                    <x-table-actions :id="$prestamo->id_prd" baseUrl="admin/deportes/prestamos" :edit="false" :toggle="false" class="px-3 py-3" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-xs font-bold uppercase tracking-wider text-gray-400">
                                        <i class="fas fa-hand-holding fa-3x mb-3" style="opacity: 0.1"></i>
                                        <p>No hay préstamos con esos filtros.</p>
                                        <p class="mt-1 normal-case font-medium tracking-normal">Para prestar algo pulsa "Nuevo préstamo" y escribe la cédula de la persona.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t flex justify-center" style="border-color:var(--border-color);">
                    {{ $prestamos->appends(request()->query())->links('components.pagination') }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
