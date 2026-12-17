<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight flex items-center gap-3" style="color: var(--text-main);">
                        <i class="fas fa-exchange-alt text-red-800 dark:text-red-400"></i>
                        <span>Orientación Vocacional / Cambio de PNF</span>
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                        {{ $esStaff ? 'Seguimiento de trámites, exposición de motivos e informes de cambio de PNF.' : 'Solicita tu evaluación de orientación vocacional para cambio de PNF.' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($esStaff)
                        <a href="{{ route('admin.psicologia.maestros.cambio_pnf.reporte') }}"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-gray-800 transition-all"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-chart-bar text-indigo-600"></i>
                            <span>Reporte General</span>
                        </a>
                    @else
                        <a href="{{ route('admin.psicologia.maestros.citas.index') }}"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-gray-800 transition-all"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Mis Citas</span>
                        </a>
                        @if (empty($tieneCitaActiva))
                            <a href="{{ route('admin.psicologia.maestros.cambio_pnf.create') }}"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs sm:text-sm font-extrabold shadow-md transition-all">
                                <i class="fas fa-plus"></i>
                                <span>Solicitar Cambio de PNF</span>
                            </a>
                        @endif
                    @endif
                </div>
            </div>

            @if (!empty($lapsoActivo))
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                            <i class="fas fa-calendar-check"></i>
                        </span>
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-wider text-gray-400">Lapso Académico Vigente</p>
                            <p class="text-sm font-extrabold" style="color: var(--text-main);">
                                {{ $lapsoActivo->codigo_laa }} · {{ \Carbon\Carbon::parse($lapsoActivo->fecha_inicio_laa)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($lapsoActivo->fecha_fin_laa)->format('d/m/Y') }}
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            @if (!$esStaff && !empty($tieneExposicionPendiente))
                <div class="rounded-2xl border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/40 p-5 flex items-start gap-3">
                    <i class="fas fa-exclamation-triangle text-amber-600 dark:text-amber-400 text-xl mt-0.5"></i>
                    <div>
                        <h3 class="text-sm font-extrabold text-amber-900 dark:text-amber-200 uppercase tracking-tight">Exposición de Motivos Obligatoria</h3>
                        <p class="text-xs sm:text-sm font-semibold text-amber-800 dark:text-amber-300 mt-1">
                            Inasistencia registrada: Debe presentar obligatoriamente una Exposición de Motivos física en su próxima cita de orientación vocacional.
                        </p>
                    </div>
                </div>
            @endif

            @if ($esStaff)
                <form method="GET" action="{{ route('admin.psicologia.maestros.cambio_pnf.index') }}"
                    style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-4 grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Buscar Estudiante / Cédula</label>
                        <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Nombre, apellido o cédula..."
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Estado</label>
                        <select name="estado_ocp" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-sm">
                            <option value="">Todos</option>
                            <option value="pendiente" {{ request('estado_ocp') === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                            <option value="en_evaluacion" {{ request('estado_ocp') === 'en_evaluacion' ? 'selected' : '' }}>En evaluación</option>
                            <option value="informe_emitido" {{ request('estado_ocp') === 'informe_emitido' ? 'selected' : '' }}>Informe emitido</option>
                            <option value="completado" {{ request('estado_ocp') === 'completado' ? 'selected' : '' }}>Completado</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Lapso Académico</label>
                        <select name="laa_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-sm">
                            <option value="">Todos</option>
                            @foreach ($lapsos as $lap)
                                <option value="{{ $lap->id_laa }}" {{ (string) request('laa_id') === (string) $lap->id_laa ? 'selected' : '' }}>
                                    {{ $lap->codigo_laa }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                            <i class="fas fa-search mr-1"></i> Filtrar
                        </button>
                        <a href="{{ route('admin.psicologia.maestros.cambio_pnf.index') }}"
                            class="px-4 py-2 rounded-xl border text-xs font-bold" style="border-color: var(--border-color); color: var(--text-main);">
                            Limpiar
                        </a>
                    </div>
                </form>
            @endif

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b text-[11px] font-black uppercase tracking-wider text-gray-400" style="border-color: var(--border-color);">
                                @if ($esStaff)
                                    <th class="px-5 py-4">Estudiante</th>
                                @endif
                                <th class="px-5 py-4">PNF Origen → Destino</th>
                                <th class="px-5 py-4">Lapso</th>
                                <th class="px-5 py-4">Psicólogo</th>
                                <th class="px-5 py-4">Exposición de Motivos</th>
                                <th class="px-5 py-4 text-center">Estado / Dictamen</th>
                                <th class="px-5 py-4 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--border-color);">
                            @forelse ($casos as $caso)
                                @php
                                    $estPer = optional($caso->estudiante)->persona;
                                    $psiPer = optional($caso->psicologo)->persona;
                                @endphp
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                                    @if ($esStaff)
                                        <td class="px-5 py-4">
                                            <p class="font-extrabold" style="color: var(--text-main);">
                                                {{ $estPer ? trim($estPer->nombres_per . ' ' . $estPer->apellidos_per) : 'N/A' }}
                                            </p>
                                            <p class="text-[11px] text-gray-500">V-{{ $estPer->cedula_per ?? '-' }}</p>
                                        </td>
                                    @endif
                                    <td class="px-5 py-4">
                                        <p class="font-bold" style="color: var(--text-main);">
                                            {{ optional($caso->programaOrigen)->nombre_prg ?? 'Sin PNF origen' }}
                                            <i class="fas fa-arrow-right mx-1 text-red-700"></i>
                                            {{ optional($caso->programaDestino)->nombre_prg ?? 'N/A' }}
                                        </p>
                                        <p class="text-[11px] text-gray-500 line-clamp-1 max-w-xs">{{ $caso->motivo_estudiante_ocp }}</p>
                                    </td>
                                    <td class="px-5 py-4 font-bold" style="color: var(--text-main);">
                                        {{ optional($caso->lapso)->codigo_laa ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4" style="color: var(--text-main);">
                                        {{ $psiPer ? trim($psiPer->nombres_per . ' ' . $psiPer->apellidos_per) : 'Por asignar' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($caso->requiere_exposicion_motivos_ocp)
                                            @if ($caso->exposicion_consignada_ocp)
                                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                    <i class="fas fa-check-circle mr-1"></i> Consignada
                                                </span>
                                            @else
                                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                                    <i class="fas fa-exclamation-triangle mr-1"></i> Requerida en físico
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-gray-400">No requerida</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                            {{ str_replace('_', ' ', $caso->estado_ocp) }}
                                        </span>
                                        @if ($caso->recomendacion_final_ocp)
                                            <span class="block mt-1 text-[10px] font-bold text-gray-500 uppercase">
                                                {{ str_replace('_', ' ', $caso->recomendacion_final_ocp) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-right space-x-1">
                                        <a href="{{ route('admin.psicologia.maestros.cambio_pnf.show', $caso->id_ocp) }}"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border text-xs font-bold hover:bg-gray-100 dark:hover:bg-gray-800"
                                            style="border-color: var(--border-color); color: var(--text-main);">
                                            <i class="fas fa-eye"></i> Ver caso
                                        </a>
                                        @if (!$esStaff && empty($tieneCitaActiva) && $caso->estado_ocp !== 'completado')
                                            <a href="{{ route('admin.psicologia.maestros.cambio_pnf.create', ['ocp_id' => $caso->id_ocp]) }}"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-bold">
                                                <i class="fas fa-calendar-plus"></i> Reagendar Cita
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $esStaff ? 7 : 6 }}" class="px-6 py-12 text-center text-gray-400">
                                        No hay solicitudes de Cambio de PNF registradas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (method_exists($casos, 'links'))
                    <div class="p-4 border-t" style="border-color: var(--border-color);">
                        {{ $casos->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
