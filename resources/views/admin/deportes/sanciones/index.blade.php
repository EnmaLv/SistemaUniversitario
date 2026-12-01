<x-app-layout>

    @include('components.alert')

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">
                        Sanciones por préstamos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        <i class="fas fa-ban mr-1" style="color:var(--color-primary)"></i>
                        Personas sancionadas por devolución vencida, daño o pérdida · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>
            </div>

            <div x-data="{ filtrosAbiertos: {{ $estado !== 'activa' ? 'true' : 'false' }} }">
                <div class="mb-3 flex flex-col gap-4 rounded-2xl border p-2.5 shadow-sm lg:flex-row lg:items-center"
                    style="background-color:var(--bg-card);border-color:var(--border-color);">
                    <form action="{{ route('admin.deportes.sanciones.index') }}" method="GET" class="relative w-full">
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
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border text-gray-600 shadow-sm transition-all hover:border-red-300 hover:bg-red-50 hover:text-red-600 active:scale-95 dark:border-gray-800/50 dark:text-gray-300 dark:hover:border-red-800 dark:hover:bg-red-950/50"
                        style="border-color:var(--border-color);" title="Filtros">
                        <i class="fas fa-filter text-sm"></i>
                    </button>
                </div>

                <div x-show="filtrosAbiertos" x-transition class="mb-3 rounded-2xl border p-3 shadow-sm"
                    style="background-color:var(--bg-card);border-color:var(--border-color);">
                    <form action="{{ route('admin.deportes.sanciones.index') }}" method="GET"
                        class="flex flex-col gap-4 sm:flex-row sm:items-end">
                        <input type="hidden" name="q" value="{{ $buscar }}">

                        <div class="flex-1">
                            <label class="mb-2 ml-1 block text-[13px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Estado</label>
                            <select name="estado" class="w-full rounded-xl border px-3 py-2 text-sm"
                                style="background-color:var(--input-bg);border-color:var(--border-color);color:var(--text-main);">
                                <option value="activa" @selected($estado === 'activa')>Activas</option>
                                <option value="levantada" @selected($estado === 'levantada')>Levantadas</option>
                                <option value="todas" @selected(! in_array($estado, ['activa', 'levantada'], true))>Todas</option>
                            </select>
                        </div>

                        <div class="mb-0.5 flex gap-2">
                            <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-red-700 px-4 py-2 text-xs font-extrabold text-white shadow-md transition-all hover:bg-red-800 active:scale-95">
                                <i class="fas fa-check text-[10px]"></i> Aplicar
                            </button>
                            <a href="{{ route('admin.deportes.sanciones.index') }}"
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
                                <th class="w-[22%] px-4 py-3">Motivo</th>
                                <th class="w-[24%] px-4 py-3">Qué se prestó</th>
                                <th class="w-[110px] px-3 py-3 text-center">Fecha</th>
                                <th class="w-[115px] px-3 py-3 text-center">Estado</th>
                                <th class="w-[100px] px-3 py-3 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="fade-in">
                            @forelse ($sanciones as $sancion)
                                <x-table-row :id="$sancion->id_snd" class="align-middle">
                                    <td class="whitespace-nowrap px-4 py-3 text-center font-bold" style="color:var(--text-muted);">
                                        {{ ($sanciones->currentPage() - 1) * $sanciones->perPage() + $loop->iteration }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold" style="color:var(--text-main);">{{ $sancion->persona?->nombres_per }} {{ $sancion->persona?->apellidos_per }}</p>
                                        <p class="mt-0.5 text-xs" style="color:var(--text-muted);">C.I. {{ $sancion->persona?->cedula_per }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-sm leading-5" style="color:var(--text-main);">
                                        {{ \Illuminate\Support\Str::limit($sancion->motivo_snd, 70) }}
                                    </td>
                                    <td class="px-4 py-3 text-sm leading-5" style="color:var(--text-main);">
                                        {{ $sancion->prestamo?->resumenProductos() ?: '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-center text-xs" style="color:var(--text-main);">
                                        {{ $sancion->fecha_sancion_snd?->format('d/m/Y') ?: '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-center">
                                        @if ($sancion->estaActiva())
                                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[10px] font-black uppercase tracking-wide text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
                                                <i class="fas fa-ban text-[9px]"></i> Activa
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-black uppercase tracking-wide text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                <i class="fas fa-check-circle text-[9px]"></i> Levantada
                                            </span>
                                        @endif
                                    </td>
                                    <x-table-actions :id="$sancion->id_snd" baseUrl="admin/deportes/sanciones" :edit="false" :toggle="false" class="px-3 py-3" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-xs font-bold uppercase tracking-wider text-gray-400">
                                        <i class="fas fa-ban fa-3x mb-3" style="opacity: 0.1"></i>
                                        <p>No se encontraron sanciones.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t flex justify-center" style="border-color:var(--border-color);">
                    {{ $sanciones->appends(request()->query())->links('components.pagination') }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
