<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight flex items-center gap-3" style="color: var(--text-main);">
                        <i class="fas fa-chart-bar text-red-800 dark:text-red-400"></i>
                        <span>Estadísticas y Listado de Asistencia a Talleres</span>
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                        Listado nominal y distribución estadística agrupada por PNF, Semestre, Sede y Lapso Académico.
                    </p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('admin.psicologia.maestros.talleres.index') }}"
                        class="px-4 py-2 rounded-xl border text-xs font-bold"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        <i class="fas fa-arrow-left mr-1"></i> Talleres
                    </a>
                    <a href="{{ route('admin.psicologia.maestros.talleres.reporte.pdf', request()->query()) }}" target="_blank"
                        class="px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold shadow-sm">
                        <i class="fas fa-file-pdf mr-1"></i> Exportar PDF
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.psicologia.maestros.talleres.reporte') }}"
                style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-4 grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Taller</label>
                    <select name="acb_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-xs">
                        <option value="">Todos</option>
                        @foreach ($talleresLista as $tl)
                            <option value="{{ $tl->id_acb }}" {{ (string) request('acb_id') === (string) $tl->id_acb ? 'selected' : '' }}>{{ $tl->nombre_acb }}</option>
                        @endforeach
                    </select>
                </div>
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
                    <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">PNF</label>
                    <select name="prg_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-xs">
                        <option value="">Todos</option>
                        @foreach ($programas as $p)
                            <option value="{{ $p->id_prg }}" {{ (string) request('prg_id') === (string) $p->id_prg ? 'selected' : '' }}>{{ $p->nombre_prg }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Semestre</label>
                    <input type="text" name="semestre_aab" value="{{ request('semestre_aab') }}" placeholder="Ej. 1, II..."
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-xs">
                </div>
                <div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold w-full">Filtrar</button>
                </div>
            </form>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <p class="text-[10px] font-bold uppercase text-gray-400">Total Asistentes Presentes</p>
                    <p class="text-2xl font-black mt-1" style="color: var(--text-main);">{{ $resumen['total_asistencias'] }}</p>
                </div>
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <p class="text-[10px] font-bold uppercase text-gray-400">Desde Pre-registro</p>
                    <p class="text-2xl font-black mt-1 text-emerald-600">{{ $resumen['preregistrados_asistentes'] }}</p>
                </div>
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <p class="text-[10px] font-bold uppercase text-gray-400">Asistencia Directa por Cédula</p>
                    <p class="text-2xl font-black mt-1 text-indigo-600">{{ $resumen['espontaneos'] }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <h3 class="text-xs font-extrabold uppercase text-gray-400 mb-3">Por PNF</h3>
                    @forelse ($resumen['por_pnf'] as $k => $v)
                        <div class="flex justify-between text-xs py-1 border-b" style="border-color: var(--border-color);">
                            <span class="font-semibold">{{ $k }}</span><span class="font-black">{{ $v }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">Sin datos.</p>
                    @endforelse
                </div>
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <h3 class="text-xs font-extrabold uppercase text-gray-400 mb-3">Por Semestre</h3>
                    @forelse ($resumen['por_semestre'] as $k => $v)
                        <div class="flex justify-between text-xs py-1 border-b" style="border-color: var(--border-color);">
                            <span class="font-semibold">{{ $k }}</span><span class="font-black">{{ $v }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">Sin datos.</p>
                    @endforelse
                </div>
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <h3 class="text-xs font-extrabold uppercase text-gray-400 mb-3">Por Sede</h3>
                    @forelse ($resumen['por_sede'] as $k => $v)
                        <div class="flex justify-between text-xs py-1 border-b" style="border-color: var(--border-color);">
                            <span class="font-semibold">{{ $k }}</span><span class="font-black">{{ $v }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">Sin datos.</p>
                    @endforelse
                </div>
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4">
                    <h3 class="text-xs font-extrabold uppercase text-gray-400 mb-3">Por Lapso Académico</h3>
                    @forelse ($resumen['por_lapso'] as $k => $v)
                        <div class="flex justify-between text-xs py-1 border-b" style="border-color: var(--border-color);">
                            <span class="font-semibold">{{ $k }}</span><span class="font-black">{{ $v }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">Sin datos.</p>
                    @endforelse
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b text-[10px] font-black uppercase text-gray-400" style="border-color: var(--border-color);">
                                <th class="px-5 py-3">Nombres</th>
                                <th class="px-5 py-3">Apellidos</th>
                                <th class="px-5 py-3">Cédula</th>
                                <th class="px-5 py-3">PNF</th>
                                <th class="px-5 py-3">Semestre</th>
                                <th class="px-5 py-3">Taller</th>
                                <th class="px-5 py-3">Sede / Lapso</th>
                                <th class="px-5 py-3">Fecha</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--border-color);">
                            @forelse ($asistencias as $a)
                                <tr>
                                    <td class="px-5 py-3 font-bold">{{ $a->nombres_per }}</td>
                                    <td class="px-5 py-3 font-bold">{{ $a->apellidos_per }}</td>
                                    <td class="px-5 py-3">V-{{ $a->cedula_per }}</td>
                                    <td class="px-5 py-3">{{ $a->nombre_prg ?: 'Sin PNF' }}</td>
                                    <td class="px-5 py-3">{{ $a->semestre_aab ?: '-' }}</td>
                                    <td class="px-5 py-3">{{ $a->nombre_acb }}</td>
                                    <td class="px-5 py-3">{{ $a->nombre_sed ?: '-' }} · {{ $a->codigo_laa ?: '-' }}</td>
                                    <td class="px-5 py-3">{{ \Carbon\Carbon::parse($a->fecha_sab)->format('d/m/Y') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-8 text-center text-gray-400">Sin registros de asistencia para los filtros aplicados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
