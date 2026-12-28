<!-- LISTADO DE PACIENTES PENDIENTES -->
<div id="pendingListWrapper" class="flex flex-col flex-1 h-full min-h-0 overflow-hidden">
    <div class="flex-1 overflow-y-auto invisible-scrollbar space-y-3 pr-1">
        @if ($citasPendientes->isEmpty() && (!isset($pacientesSinCita) || $pacientesSinCita->isEmpty()))
            <div id="pendingNoResultsMessage"
                class="flex flex-col items-center justify-center p-6 text-center rounded-2xl border border-dashed border-slate-200 dark:border-slate-800 my-2">
                <svg class="w-8 h-8 text-slate-300 dark:text-slate-600 mb-2" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                </svg>
                <p class="text-xs font-medium text-slate-400 dark:text-slate-500">Sin pacientes encontrados</p>
            </div>
        @else
            <p id="pendingNoResultsMessage" class="hidden text-xs text-slate-400 dark:text-slate-500 my-2">Sin pacientes
                encontrados.</p>
            <ul id="pendingList" class="space-y-2 mb-3">
                @foreach ($citasPendientes as $cita)
                    @php
                        $prioridadClase = match (strtolower($cita->prioridad_texto_cps ?? 'media')) {
                            'baja'
                                => 'border-emerald-200/80 dark:border-emerald-900/50 hover:border-emerald-300 dark:hover:border-emerald-700 bg-emerald-50/20 dark:bg-emerald-950/10',
                            'media'
                                => 'border-red-200/80 dark:border-red-900/50 hover:border-red-300 dark:hover:border-red-700 bg-red-50/20 dark:bg-red-950/10',
                            'alta'
                                => 'border-amber-200/80 dark:border-amber-900/50 hover:border-amber-300 dark:hover:border-amber-700 bg-amber-50/20 dark:bg-amber-950/10',
                            'crítica'
                                => 'border-rose-200/80 dark:border-rose-900/50 hover:border-rose-300 dark:hover:border-rose-700 bg-rose-50/20 dark:bg-rose-950/10',
                            default
                                => 'border-red-200/80 dark:border-red-900/50 hover:border-red-300 dark:hover:border-red-700 bg-red-50/20 dark:bg-red-950/10',
                        };
                        $puntoClase = match (strtolower($cita->prioridad_texto_cps ?? 'media')) {
                            'baja' => 'bg-emerald-500 ring-emerald-100 dark:ring-emerald-950',
                            'media' => 'bg-red-700 ring-red-100 dark:ring-red-950',
                            'alta' => 'bg-amber-500 ring-amber-100 dark:ring-amber-950',
                            'crítica' => 'bg-rose-500 ring-rose-100 dark:ring-rose-950 animate-pulse',
                            default => 'bg-red-700 ring-red-100 dark:ring-red-950',
                        };
                        $isManual =
                            in_array($cita->motivo_cps, [
                                'Asignado manualmente por psicólogo',
                                'Gestionada por psicólogo',
                            ]) ||
                            str_contains($cita->motivo_cps, 'anualmente') ||
                            str_contains($cita->motivo_cps, 'estionada');
                    @endphp

                    <li class="pending-item {{ $prioridadClase }} rounded-2xl p-3 border bg-white dark:bg-slate-900 shadow-sm hover:shadow transition-all group flex items-center justify-between cursor-grab active:cursor-grabbing draggable-patient"
                        data-patient-name="{{ trim(($cita->user_nombres ?? '') . ' ' . ($cita->user_apellidos ?? '')) ?: ($cita->paciente_short_name ?: 'Paciente') }}"
                        data-patient-cedula="{{ $cita->paciente_cedula ?? '' }}" data-cita-id="{{ $cita->id_cps }}"
                        data-prioridad="{{ $cita->prioridad_texto_cps ?? 'media' }}"
                        data-bloques-sugeridos="{{ preg_replace('/(\d{1,2}:\d{2}):\d{2}/', '$1', $cita->bloques_sugeridos_cps ?? '') }}"
                        data-bloques-propuestos="{{ preg_replace('/(\d{1,2}:\d{2}):\d{2}/', '$1', $cita->bloques_propuestos_cps ?? '') }}"
                        data-bloque-propuesto="{{ $cita->bloque_propuesto_cps }}"
                        data-propuesta-estado="{{ $cita->propuesta_estado_cps ?? '' }}"
                        data-is-manual="{{ $isManual ? '1' : '0' }}" draggable="true">

                        <div class="flex items-center gap-2.5 min-w-0">
                            <!-- Drag Indicator Handle Icon -->
                            <svg class="w-3.5 h-3.5 text-slate-300 dark:text-slate-600 group-hover:text-slate-400 dark:group-hover:text-slate-500 shrink-0 transition-colors"
                                fill="currentColor" viewBox="0 0 16 16">
                                <path
                                    d="M7 2a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm3 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0zM7 5a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm3 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0zM7 8a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm3 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0zM7 11a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm3 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0zM7 14a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm3 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0z" />
                            </svg>
                            <span class="shrink-0 h-2 w-2 rounded-full ring-4 {{ $puntoClase }}"></span>
                            <span
                                class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate group-hover:text-red-600 dark:group-hover:text-red-400 transition-colors">
                                {{ $cita->paciente_short_name ?: 'Paciente' }}
                            </span>
                            @if (($cita->tipo_cita_cps ?? 'regular') === 'cambio_pnf' || !empty($cita->ocp_id))
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300 shrink-0">PNF</span>
                            @endif
                            @if (!empty($cita->exige_exposicion_motivos_cps))
                                <span title="Debe presentar Exposición de Motivos física" class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800 shrink-0">Exp.</span>
                            @endif
                        </div>

                        @php
                            $isContrapropuesta = !empty($cita->propuesta_estado_cps);

                            if ($isManual) {
                                $btnClasses =
                                    'text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-800/80 bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 dark:hover:bg-amber-900/60';
                            } elseif ($isContrapropuesta) {
                                $btnClasses =
                                    'text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800/80 bg-purple-50 dark:bg-purple-950/40 hover:bg-purple-100 dark:hover:bg-purple-900/60';
                            } else {
                                $btnClasses =
                                    'text-red-700 dark:text-red-300 border-red-200 dark:border-red-800/80 bg-red-50 dark:bg-red-950/40 hover:bg-red-100 dark:hover:bg-red-900/60';
                            }
                        @endphp

                        <div class="flex items-center gap-1.5 ml-2 shrink-0">
                            <button type="button"
                                class="xl:hidden select-pending-for-slot-btn min-h-[36px] text-[11px] font-extrabold rounded-xl px-2.5 py-1 bg-red-800 hover:bg-red-900 text-white transition-all active:scale-95 shadow-2xs"
                                data-cita-id="{{ $cita->id_cps }}"
                                data-patient-name="{{ trim(($cita->user_nombres ?? '') . ' ' . ($cita->user_apellidos ?? '')) ?: ($cita->paciente_short_name ?: 'Paciente') }}">
                                Agendar
                            </button>
                            <button type="button"
                                class="detail-btn min-h-[36px] xl:min-h-0 text-[11px] font-semibold rounded-xl px-2.5 py-1 border transition-all active:scale-95 shadow-2xs {{ $btnClasses }}"
                                data-cita-id="{{ $cita->id_cps }}"
                                data-cita-json-url="{{ route('admin.psicologia.maestros.citas.show.json', $cita->id_cps) }}"
                                data-cita-prioridad-url="{{ route('admin.psicologia.maestros.citas.update.prioridad', $cita->id_cps) }}">
                                Detalles
                            </button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        @if (isset($pacientesSinCita) && $pacientesSinCita->isNotEmpty())
            <div
                class="{{ $citasPendientes->isEmpty() ? 'mt-1' : 'mt-3' }} pt-3 border-t border-slate-100 dark:border-slate-800">
                <div class="flex items-center justify-between gap-2 mb-2 px-1">
                    <p class="text-[10px] font-bold tracking-wider uppercase text-slate-400 dark:text-slate-500">
                        Sin cita activa
                    </p>
                    <span class="hidden xl:inline text-[9px] font-semibold text-slate-400 dark:text-slate-500">Arrastra a una hora libre</span>
                    <span class="xl:hidden text-[9px] font-semibold text-slate-400 dark:text-slate-500">Toca Agendar</span>
                </div>
                <ul id="patientsWithoutAppointmentList" class="space-y-2">
                    @foreach ($pacientesSinCita as $pacienteSinCita)
                        @php
                            $nombresArr = array_filter(explode(' ', $pacienteSinCita->persona->nombres_per  ?? ''));
                            $apellidosArr = array_filter(explode(' ', $pacienteSinCita->persona->apellidos_per  ?? ''));
                            $primerNombre = !empty($nombresArr) ? array_values($nombresArr)[0] : '';
                            $primerApellido = !empty($apellidosArr) ? array_values($apellidosArr)[0] : '';
                            $shortName = trim($primerNombre . ' ' . $primerApellido) ?: 'Paciente';
                            $pacienteId = $pacienteSinCita->id_use ?? ($pacienteSinCita->id ?? $pacienteSinCita->getKey());
                            $pacienteFullName = trim($pacienteSinCita->name ?? '') ?: $shortName;
                        @endphp
                        <li class="pending-item patient-without-appointment draggable-manual-patient bg-amber-50/20 dark:bg-amber-950/10 border border-amber-200/80 dark:border-amber-900/50 hover:border-amber-300 dark:hover:border-amber-700 rounded-2xl p-3 flex items-center justify-between transition-all group cursor-grab active:cursor-grabbing shadow-sm hover:shadow"
                            draggable="true"
                            data-paciente-id="{{ $pacienteId }}"
                            data-paciente-name="{{ $pacienteFullName }}"
                            data-patient-name="{{ $pacienteFullName }}"
                            data-patient-cedula="{{ $pacienteSinCita->cedula ?? '' }}"
                            data-patient-without-appointment="true">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <svg class="w-3.5 h-3.5 text-amber-400/70 dark:text-amber-600 group-hover:text-amber-600 dark:group-hover:text-amber-400 shrink-0 transition-colors"
                                    fill="currentColor" viewBox="0 0 16 16">
                                    <path
                                        d="M7 2a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm3 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0zM7 5a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm3 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0zM7 8a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm3 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0zM7 11a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm3 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0zM7 14a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm3 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0z" />
                                </svg>
                                <span
                                    class="shrink-0 h-2 w-2 rounded-full bg-amber-500 ring-4 ring-amber-100 dark:ring-amber-950"></span>
                                <div class="min-w-0">
                                    <span
                                        class="block text-xs font-bold text-slate-800 dark:text-slate-200 truncate group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors">{{ $shortName }}</span>
                                    @if (!empty($pacienteSinCita->cedula))
                                        <span class="block text-[10px] font-mono text-slate-400 dark:text-slate-500">{{ $pacienteSinCita->cedula }}</span>
                                    @endif
                                </div>
                            </div>
                            @canRoute('admin.psicologia.maestros.agenda.crear_cita_manual')
                            <button type="button"
                                class="ml-2 shrink-0 min-h-[36px] xl:min-h-0 agregar-manual-btn text-[11px] font-semibold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 rounded-xl px-2.5 py-1 border border-amber-200 dark:border-amber-800/80 hover:bg-amber-100 dark:hover:bg-amber-900/60 transition-all active:scale-95 shadow-2xs"
                                data-paciente-id="{{ $pacienteId }}"
                                data-paciente-name="{{ $pacienteFullName }}">
                                Agendar
                            </button>
                            @endcanRoute
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    @if (isset($citasPendientes) && method_exists($citasPendientes, 'hasPages') && $citasPendientes->hasPages())
        <div class="mt-auto flex justify-center pt-3 shrink-0 border-t border-slate-100 dark:border-slate-800">
            {{ $citasPendientes->appends(request()->query())->links('admin.psicologia.maestros.agenda.partials.pagination') }}
        </div>
    @endif
</div>
