<x-app-layout>

    @include('components.alert')

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]" x-data="{ buscar: '' }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <a href="{{ route('admin.deportes.calendarios.show', $actividad->id_acb) }}"
                class="inline-flex items-center gap-2 text-xs font-semibold transition-opacity hover:opacity-75"
                style="color:var(--text-muted);">
                <i class="fas fa-arrow-left text-[10px]"></i> Volver a {{ $actividad->nombre_acb }}
            </a>

            <div class="mt-2 mb-6 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">Asistencia por persona</h1>
                    <p class="mt-1 text-sm" style="color:var(--text-muted);">
                        {{ $actividad->nombre_acb }} · {{ $actividad->descripcionCuando() }} · Solo cuentan sesiones cerradas.
                    </p>
                </div>
                @canRoute('admin.deportes.asistencia.historial_pdf')
                <a href="{{ route('admin.deportes.asistencia.historial_pdf', $actividad->id_acb) }}" target="_blank"
                    class="inline-flex shrink-0 items-center gap-2 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors hover:opacity-80"
                    style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                    <i class="fas fa-file-pdf text-xs text-rose-600 dark:text-rose-400"></i> Descargar PDF
                </a>
                @endcanRoute
            </div>

            {{-- Franja compacta de resumen --}}
            <div class="mb-6 rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="grid grid-cols-1 divide-y sm:grid-cols-3 sm:divide-y-0 sm:divide-x" style="border-color:var(--border-color);">
                    <div class="p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Sesiones cerradas</p>
                        <p class="mt-1 text-2xl font-black" style="color:var(--text-main);">{{ $historial['totalSesiones'] }}</p>
                    </div>
                    <div class="p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Personas registradas</p>
                        <p class="mt-1 text-2xl font-black" style="color:var(--text-main);">{{ $historial['filas']->count() }}</p>
                    </div>
                    <div class="p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Total asistencias</p>
                        <p class="mt-1 text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ $historial['filas']->sum('presentes') }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="flex flex-col gap-3 border-b px-4 py-3 sm:flex-row sm:items-center sm:justify-between" style="border-color:var(--border-color);">
                    <p class="text-xs font-bold uppercase tracking-wider" style="color:var(--text-muted);">Consolidado de asistencia</p>
                    <div class="relative sm:w-64">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <i class="fas fa-search text-xs"></i>
                        </span>
                        <input type="text" x-model="buscar" placeholder="Buscar por nombre o cédula..."
                            class="w-full rounded-xl border py-1.5 pl-8 pr-3 text-xs"
                            style="background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b text-[12px] font-black uppercase tracking-wider" style="border-color:var(--border-color);color:var(--text-muted);">
                                <th class="w-12 px-4 py-3 text-center">#</th>
                                <th class="w-32 px-4 py-3">Cédula</th>
                                <th class="px-4 py-3">Participante</th>
                                <th class="w-24 px-4 py-3 text-center">Asistió</th>
                                <th class="w-24 px-4 py-3 text-center">Faltó</th>
                                <th class="w-56 px-4 py-3">Cumplimiento</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y text-sm" style="border-color:var(--border-color);color:var(--text-main);">
                            @forelse ($historial['filas'] as $fila)
                                @php $textoBusqueda = mb_strtolower($fila->nombres_per . ' ' . $fila->apellidos_per . ' ' . $fila->cedula_per); @endphp
                                <tr x-show="buscar.trim() === '' || @js($textoBusqueda).includes(buscar.trim().toLowerCase())"
                                    class="transition-colors hover:bg-black/[0.02] dark:hover:bg-white/[0.02]">
                                    <td class="px-4 py-3 text-center text-xs font-bold" style="color:var(--text-muted);">{{ $loop->iteration }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs" style="color:var(--text-muted);">{{ $fila->cedula_per }}</td>
                                    <td class="px-4 py-3 font-semibold">{{ $fila->nombres_per }} {{ $fila->apellidos_per }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center font-bold text-emerald-600 dark:text-emerald-400">{{ $fila->presentes }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center font-bold text-rose-600 dark:text-rose-400">{{ $fila->inasistentes }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-between gap-2 text-xs font-semibold">
                                            <span>Asistió {{ $fila->presentes }} de {{ $fila->sesiones }} sesiones</span>
                                            <span>{{ $fila->porcentaje }}%</span>
                                        </div>
                                        <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                            <div class="h-1.5 rounded-full {{ $fila->porcentaje >= 75 ? 'bg-emerald-500' : ($fila->porcentaje >= 50 ? 'bg-amber-500' : 'bg-rose-600') }}" style="width: {{ $fila->porcentaje }}%"></div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-sm" style="color:var(--text-muted);">
                                        Todavía no hay sesiones con la asistencia cerrada.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
