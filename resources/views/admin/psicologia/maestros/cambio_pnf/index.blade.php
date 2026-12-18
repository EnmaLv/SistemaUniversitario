<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Orientación Vocacional / Cambio de PNF
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        {{ $esStaff ? 'Seguimiento de trámites, exposición de motivos e informes de cambio de PNF.' : 'Solicita tu evaluación de orientación vocacional para cambio de PNF.' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if ($esStaff)
                        <a href="{{ route('admin.psicologia.maestros.cambio_pnf.reporte') }}"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-chart-bar text-indigo-600 dark:text-indigo-400"></i>
                            <span>Reporte General</span>
                        </a>
                    @else
                        <a href="{{ route('admin.psicologia.maestros.citas.index') }}"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-calendar-alt text-indigo-600 dark:text-indigo-400"></i>
                            <span>Mis Citas</span>
                        </a>
                        @if (empty($tieneCitaActiva))
                            <a href="{{ route('admin.psicologia.maestros.cambio_pnf.create') }}"
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                                <i class="fas fa-plus text-xs"></i>
                                <span>Solicitar Cambio de PNF</span>
                            </a>
                        @endif
                    @endif
                </div>
            </div>

            @if (!empty($lapsoActivo))
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-4 mb-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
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
                <div class="mb-4 rounded-2xl border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/40 p-5 flex items-start gap-3">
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
                {{-- Card de Buscador + Filtros --}}
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">

                    <form action="{{ route('admin.psicologia.maestros.cambio_pnf.index') }}" method="GET"
                        class="relative w-full">
                        <input type="hidden" name="estado_ocp" value="{{ request('estado_ocp') }}">
                        <input type="hidden" name="laa_id" value="{{ request('laa_id') }}">

                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" name="buscar" value="{{ request('buscar') }}"
                            placeholder="Buscar estudiante por nombre, apellido o cédula..."
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                    </form>

                    <div class="flex items-center gap-3 shrink-0">
                        <button type="button" id="filtersToggle"
                            class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:text-indigo-600 hover:border-indigo-300 dark:hover:border-indigo-800 shadow-sm active:scale-95 transition-all"
                            title="Filtros">
                            <i class="fas fa-filter text-sm"></i>
                        </button>
                    </div>
                </div>

                {{-- Filtros colapsables --}}
                <div id="filters" style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="{{ request('estado_ocp') || request('laa_id') ? '' : 'hidden' }} p-3 rounded-2xl border shadow-sm mb-3">
                    <form method="GET" action="{{ route('admin.psicologia.maestros.cambio_pnf.index') }}"
                        class="flex flex-col sm:flex-row sm:items-end gap-4">
                        <input type="hidden" name="buscar" value="{{ request('buscar') }}">

                        <div class="flex-1">
                            <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                                Estado
                            </label>
                            <select name="estado_ocp"
                                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                                <option value="">Todos</option>
                                <option value="pendiente" {{ request('estado_ocp') === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                                <option value="en_evaluacion" {{ request('estado_ocp') === 'en_evaluacion' ? 'selected' : '' }}>En evaluación</option>
                                <option value="informe_emitido" {{ request('estado_ocp') === 'informe_emitido' ? 'selected' : '' }}>Informe emitido</option>
                                <option value="completado" {{ request('estado_ocp') === 'completado' ? 'selected' : '' }}>Completado</option>
                            </select>
                        </div>

                        <div class="flex-1">
                            <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                                Lapso Académico
                            </label>
                            <select name="laa_id"
                                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                                <option value="">Todos</option>
                                @foreach ($lapsos as $lap)
                                    <option value="{{ $lap->id_laa }}" {{ (string) request('laa_id') === (string) $lap->id_laa ? 'selected' : '' }}>
                                        {{ $lap->codigo_laa }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex gap-2 mb-0.5">
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white font-extrabold text-xs shadow-md active:scale-95 transition-all">
                                <i class="fas fa-check text-[10px]"></i> Aplicar
                            </button>
                            <a href="{{ route('admin.psicologia.maestros.cambio_pnf.index') }}"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                                <i class="fas fa-times text-[10px]"></i> Limpiar
                            </a>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                @if ($esStaff)
                                    <th class="px-6 py-4 text-center">Estudiante</th>
                                @endif
                                <th class="px-6 py-4 text-center">PNF Origen → Destino</th>
                                <th class="px-6 py-4 text-center">Lapso</th>
                                <th class="px-6 py-4 text-center">Psicólogo</th>
                                <th class="px-6 py-4 text-center">Exposición de Motivos</th>
                                <th class="px-6 py-4 text-center">Estado / Dictamen</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($casos as $caso)
                                @php
                                    $estPer = optional($caso->estudiante)->persona;
                                    $psiPer = optional($caso->psicologo)->persona;
                                @endphp
                                <x-table-row :id="$caso->id_ocp">
                                    @if ($esStaff)
                                        <td class="px-6 py-4 text-center whitespace-nowrap">
                                            <p class="font-bold" style="color: var(--text-main);">
                                                {{ $estPer ? trim($estPer->nombres_per . ' ' . $estPer->apellidos_per) : 'N/A' }}
                                            </p>
                                            <p class="text-[11px] text-gray-500 dark:text-gray-400">V-{{ $estPer->cedula_per ?? '-' }}</p>
                                        </td>
                                    @endif
                                    <td class="px-6 py-4 text-center">
                                        <p class="font-bold" style="color: var(--text-main);">
                                            {{ optional($caso->programaOrigen)->nombre_prg ?? 'Sin PNF origen' }}
                                            <i class="fas fa-arrow-right mx-1 text-indigo-600 dark:text-indigo-400"></i>
                                            {{ optional($caso->programaDestino)->nombre_prg ?? 'N/A' }}
                                        </p>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 line-clamp-1 max-w-xs mx-auto">{{ $caso->motivo_estudiante_ocp }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold" style="color: var(--text-main);">
                                        {{ optional($caso->lapso)->codigo_laa ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $psiPer ? trim($psiPer->nombres_per . ' ' . $psiPer->apellidos_per) : 'Por asignar' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($caso->requiere_exposicion_motivos_ocp)
                                            @if ($caso->exposicion_consignada_ocp)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                    <i class="fas fa-check-circle"></i> Consignada
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                                    <i class="fas fa-exclamation-triangle"></i> Requerida en físico
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-gray-400">No requerida</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                            {{ str_replace('_', ' ', $caso->estado_ocp) }}
                                        </span>
                                        @if ($caso->recomendacion_final_ocp)
                                            <span class="block mt-1 text-[10px] font-bold text-gray-500 uppercase">
                                                {{ str_replace('_', ' ', $caso->recomendacion_final_ocp) }}
                                            </span>
                                        @endif
                                    </td>

                                    <x-table-actions :id="$caso->id_ocp">
                                        <a href="{{ route('admin.psicologia.maestros.cambio_pnf.show', $caso->id_ocp) }}"
                                            onclick="event.stopPropagation()"
                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-sky-500 hover:bg-sky-100 dark:hover:bg-sky-950/50 transition-colors"
                                            title="Ver caso">
                                            <i class="fas fa-eye text-xs"></i>
                                        </a>
                                        @if (!$esStaff && empty($tieneCitaActiva) && $caso->estado_ocp !== 'completado')
                                            <a href="{{ route('admin.psicologia.maestros.cambio_pnf.create', ['ocp_id' => $caso->id_ocp]) }}"
                                                onclick="event.stopPropagation()"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors"
                                                title="Reagendar Cita">
                                                <i class="fas fa-calendar-plus text-xs"></i>
                                            </a>
                                        @endif
                                    </x-table-actions>
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="{{ $esStaff ? 7 : 6 }}"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-exchange-alt text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay solicitudes de Cambio de PNF registradas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if (method_exists($casos, 'hasPages') && $casos->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $casos->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    @if ($esStaff)
        <script>
            document.getElementById('filtersToggle')?.addEventListener('click', function() {
                document.getElementById('filters')?.classList.toggle('hidden');
            });
        </script>
    @endif
</x-app-layout>
