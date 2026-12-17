<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight flex items-center gap-3" style="color: var(--text-main);">
                        <i class="fas fa-chart-pie text-red-800 dark:text-red-400"></i>
                        <span>Reporte General de Cambio de PNF</span>
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                        Estadísticas institucionales de orientación vocacional por lapso, sede y programa (sin datos clínicos privados).
                    </p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('admin.psicologia.maestros.cambio_pnf.index') }}"
                        class="px-4 py-2 rounded-xl border text-xs font-bold"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        <i class="fas fa-arrow-left mr-1"></i> Casos
                    </a>
                    <a href="{{ route('admin.psicologia.maestros.cambio_pnf.reporte.pdf', request()->query()) }}" target="_blank"
                        class="px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold shadow-sm">
                        <i class="fas fa-file-pdf mr-1"></i> Exportar PDF
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.psicologia.maestros.cambio_pnf.reporte') }}"
                style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-4 grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Lapso</label>
                    <select name="laa_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-xs">
                        <option value="">Todos</option>
                        @foreach ($lapsos as $lap)
                            <option value="{{ $lap->id_laa }}" {{ (string) request('laa_id') === (string) $lap->id_laa ? 'selected' : '' }}>{{ $lap->codigo_laa }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Sede</label>
                    <select name="sed_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-xs">
                        <option value="">Todas</option>
                        @foreach ($sedes as $sed)
                            <option value="{{ $sed->id_sed }}" {{ (string) request('sed_id') === (string) $sed->id_sed ? 'selected' : '' }}>{{ $sed->nombre_sed }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">PNF Origen</label>
                    <select name="prg_origen_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-xs">
                        <option value="">Todos</option>
                        @foreach ($programas as $p)
                            <option value="{{ $p->id_prg }}" {{ (string) request('prg_origen_id') === (string) $p->id_prg ? 'selected' : '' }}>{{ $p->nombre_prg }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">PNF Destino</label>
                    <select name="prg_destino_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-xs">
                        <option value="">Todos</option>
                        @foreach ($programas as $p)
                            <option value="{{ $p->id_prg }}" {{ (string) request('prg_destino_id') === (string) $p->id_prg ? 'selected' : '' }}>{{ $p->nombre_prg }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Estado</label>
                    <select name="estado_ocp" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-xs">
                        <option value="">Todos</option>
                        <option value="pendiente" {{ request('estado_ocp') === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                        <option value="en_evaluacion" {{ request('estado_ocp') === 'en_evaluacion' ? 'selected' : '' }}>En evaluación</option>
                        <option value="informe_emitido" {{ request('estado_ocp') === 'informe_emitido' ? 'selected' : '' }}>Informe emitido</option>
                        <option value="completado" {{ request('estado_ocp') === 'completado' ? 'selected' : '' }}>Completado</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold w-full">Filtrar</button>
                </div>
            </form>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <p class="text-[10px] font-bold uppercase text-gray-400">Total Solicitudes</p>
                    <p class="text-2xl font-black mt-1" style="color: var(--text-main);">{{ $resumen['total'] }}</p>
                </div>
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <p class="text-[10px] font-bold uppercase text-gray-400">Pendientes</p>
                    <p class="text-2xl font-black mt-1 text-amber-600">{{ $resumen['pendientes'] }}</p>
                </div>
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <p class="text-[10px] font-bold uppercase text-gray-400">En Evaluación</p>
                    <p class="text-2xl font-black mt-1 text-sky-600">{{ $resumen['en_evaluacion'] }}</p>
                </div>
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <p class="text-[10px] font-bold uppercase text-gray-400">Informe Emitido</p>
                    <p class="text-2xl font-black mt-1 text-indigo-600">{{ $resumen['informe_emitido'] }}</p>
                </div>
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <p class="text-[10px] font-bold uppercase text-gray-400">Completados</p>
                    <p class="text-2xl font-black mt-1 text-emerald-600">{{ $resumen['completados'] }}</p>
                </div>
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <p class="text-[10px] font-bold uppercase text-gray-400">Con Exposición</p>
                    <p class="text-2xl font-black mt-1 text-rose-600">{{ $resumen['con_exposicion'] }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-5">
                    <h3 class="text-sm font-extrabold uppercase text-gray-400 mb-3">Demanda por Transición (Origen → Destino)</h3>
                    <div class="space-y-2 text-xs">
                        @forelse ($resumen['por_transicion'] as $label => $cnt)
                            <div class="flex justify-between items-center py-1.5 border-b" style="border-color: var(--border-color);">
                                <span class="font-bold">{{ $label }}</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-black">{{ $cnt }}</span>
                            </div>
                        @empty
                            <p class="text-gray-400">Sin datos.</p>
                        @endforelse
                    </div>
                </div>
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-5">
                    <h3 class="text-sm font-extrabold uppercase text-gray-400 mb-3">Distribución por Sede</h3>
                    <div class="space-y-2 text-xs">
                        @forelse ($resumen['por_sede'] as $sedeLabel => $cnt)
                            <div class="flex justify-between items-center py-1.5 border-b" style="border-color: var(--border-color);">
                                <span class="font-bold">{{ $sedeLabel }}</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-black">{{ $cnt }}</span>
                            </div>
                        @empty
                            <p class="text-gray-400">Sin datos.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b text-[10px] font-black uppercase text-gray-400" style="border-color: var(--border-color);">
                                <th class="px-5 py-3">Estudiante</th>
                                <th class="px-5 py-3">Cédula</th>
                                <th class="px-5 py-3">Sede</th>
                                <th class="px-5 py-3">Lapso</th>
                                <th class="px-5 py-3">Origen → Destino</th>
                                <th class="px-5 py-3">Estado</th>
                                <th class="px-5 py-3">Dictamen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--border-color);">
                            @forelse ($casos as $c)
                                @php $p = optional($c->estudiante)->persona; @endphp
                                <tr>
                                    <td class="px-5 py-3 font-bold">{{ $p ? trim($p->nombres_per . ' ' . $p->apellidos_per) : 'N/A' }}</td>
                                    <td class="px-5 py-3">{{ $p->cedula_per ?? '-' }}</td>
                                    <td class="px-5 py-3">{{ optional(optional($p)->sede)->nombre_sed ?? '-' }}</td>
                                    <td class="px-5 py-3">{{ optional($c->lapso)->codigo_laa ?? '-' }}</td>
                                    <td class="px-5 py-3">{{ optional($c->programaOrigen)->nombre_prg ?? 'N/A' }} → {{ optional($c->programaDestino)->nombre_prg ?? '-' }}</td>
                                    <td class="px-5 py-3 uppercase font-bold">{{ str_replace('_', ' ', $c->estado_ocp) }}</td>
                                    <td class="px-5 py-3 uppercase">{{ $c->recomendacion_final_ocp ? str_replace('_', ' ', $c->recomendacion_final_ocp) : 'Pendiente' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-8 text-center text-gray-400">Sin registros para los filtros seleccionados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
