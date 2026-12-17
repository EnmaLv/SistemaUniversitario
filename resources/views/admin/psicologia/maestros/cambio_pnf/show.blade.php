<x-app-layout>
    @php
        $user = auth()->user();
        $esPsicologo = $user && ($user->esPsicologo() || $user->esSuperAdmin());
        $estPer = optional($caso->estudiante)->persona;
        $psiPer = optional($caso->psicologo)->persona;
    @endphp
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight flex items-center gap-3" style="color: var(--text-main);">
                        <i class="fas fa-exchange-alt text-red-800 dark:text-red-400"></i>
                        <span>Caso Cambio de PNF #{{ $caso->id_ocp }}</span>
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                        {{ optional($caso->programaOrigen)->nombre_prg ?? 'Sin PNF origen' }} → {{ optional($caso->programaDestino)->nombre_prg ?? 'N/A' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.psicologia.maestros.cambio_pnf.index') }}"
                        class="px-4 py-2 rounded-xl border text-xs font-bold"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        <i class="fas fa-arrow-left mr-1"></i> Volver
                    </a>
                    @if ($esPsicologo)
                        <a href="{{ route('admin.psicologia.maestros.informes.create', ['ocp_id' => $caso->id_ocp, 'paciente_use_id' => $caso->estudiante_use_id, 'tipo_informe_ips' => 'cambio_pnf']) }}"
                            class="px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold shadow-sm">
                            <i class="fas fa-file-signature mr-1"></i> Emitir Informe de Cambio de PNF
                        </a>
                    @endif
                </div>
            </div>

            @if ($caso->requiere_exposicion_motivos_ocp && !$caso->exposicion_consignada_ocp)
                <div class="rounded-2xl border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/40 p-5 flex items-start gap-3">
                    <i class="fas fa-exclamation-triangle text-amber-600 text-xl mt-0.5"></i>
                    <div>
                        <p class="text-sm font-extrabold text-amber-900 dark:text-amber-200">
                            Inasistencia registrada: Debe presentar obligatoriamente una Exposición de Motivos física en su próxima cita de orientación vocacional.
                        </p>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-6 space-y-3 shadow-sm text-xs sm:text-sm">
                    <h3 class="text-sm font-extrabold uppercase tracking-wider text-gray-400">Datos del Estudiante y Trámite</h3>
                    <p><strong>Estudiante:</strong> {{ $estPer ? trim($estPer->nombres_per . ' ' . $estPer->apellidos_per) : 'N/A' }} (V-{{ $estPer->cedula_per ?? '-' }})</p>
                    <p><strong>Sede:</strong> {{ optional(optional($estPer)->sede)->nombre_sed ?? 'Sin sede' }}</p>
                    <p><strong>PNF Origen:</strong> {{ optional($caso->programaOrigen)->nombre_prg ?? 'No especificado' }}</p>
                    <p><strong>PNF Destino:</strong> {{ optional($caso->programaDestino)->nombre_prg ?? '-' }}</p>
                    <p><strong>Lapso:</strong> {{ optional($caso->lapso)->codigo_laa ?? '-' }}</p>
                    <p><strong>Psicólogo asignado:</strong> {{ $psiPer ? trim($psiPer->nombres_per . ' ' . $psiPer->apellidos_per) : 'Por asignar' }}</p>
                    <div class="pt-2 border-t" style="border-color: var(--border-color);">
                        <p class="font-bold text-xs uppercase text-gray-400 mb-1">Motivo expuesto por el estudiante</p>
                        <p class="italic text-gray-600 dark:text-gray-300">"{{ $caso->motivo_estudiante_ocp }}"</p>
                    </div>
                </div>

                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-6 space-y-4 shadow-sm">
                    <h3 class="text-sm font-extrabold uppercase tracking-wider text-gray-400">Estado y Evaluación Vocacional</h3>

                    @if ($esPsicologo)
                        <form method="POST" action="{{ route('admin.psicologia.maestros.cambio_pnf.evaluacion', $caso->id_ocp) }}" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Estado del Caso</label>
                                <select name="estado_ocp" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                    class="w-full rounded-xl border px-3 py-2 text-sm">
                                    <option value="pendiente" {{ $caso->estado_ocp === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                                    <option value="en_evaluacion" {{ $caso->estado_ocp === 'en_evaluacion' ? 'selected' : '' }}>En evaluación</option>
                                    <option value="informe_emitido" {{ $caso->estado_ocp === 'informe_emitido' ? 'selected' : '' }}>Informe emitido</option>
                                    <option value="completado" {{ $caso->estado_ocp === 'completado' ? 'selected' : '' }}>Completado</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Recomendación Vocacional Final</label>
                                <select name="recomendacion_final_ocp" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                    class="w-full rounded-xl border px-3 py-2 text-sm">
                                    <option value="">-- Sin definir aún --</option>
                                    <option value="favorable" {{ $caso->recomendacion_final_ocp === 'favorable' ? 'selected' : '' }}>Favorable para el cambio</option>
                                    <option value="no_favorable" {{ $caso->recomendacion_final_ocp === 'no_favorable' ? 'selected' : '' }}>No favorable</option>
                                    <option value="en_seguimiento" {{ $caso->recomendacion_final_ocp === 'en_seguimiento' ? 'selected' : '' }}>En seguimiento</option>
                                </select>
                            </div>
                            <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
                                <input type="checkbox" name="exposicion_consignada_ocp" value="1"
                                    {{ $caso->exposicion_consignada_ocp ? 'checked' : '' }}
                                    class="rounded border-gray-300 text-red-800 focus:ring-red-800">
                                <span>El estudiante consignó su Exposición de Motivos en físico</span>
                            </label>
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Observación sobre Exposición de Motivos</label>
                                <textarea name="observacion_exposicion_ocp" rows="2"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                    class="w-full rounded-xl border p-3 text-xs">{{ old('observacion_exposicion_ocp', $caso->observacion_exposicion_ocp) }}</textarea>
                            </div>
                            <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                                <i class="fas fa-save mr-1"></i> Guardar Evaluación Vocacional
                            </button>
                        </form>
                    @else
                        <div class="space-y-3 text-xs sm:text-sm">
                            <p><strong>Estado actual:</strong> <span class="uppercase font-extrabold text-indigo-600">{{ str_replace('_', ' ', $caso->estado_ocp) }}</span></p>
                            <p><strong>Exposición de Motivos:</strong>
                                @if ($caso->requiere_exposicion_motivos_ocp)
                                    {{ $caso->exposicion_consignada_ocp ? 'Consignada en físico' : 'Pendiente por consignar en físico' }}
                                @else
                                    No requerida
                                @endif
                            </p>
                            @if ($caso->recomendacion_final_ocp)
                                <p><strong>Dictamen vocacional:</strong> {{ ucfirst(str_replace('_', ' ', $caso->recomendacion_final_ocp)) }}</p>
                            @endif
                            @if (empty($tieneCitaActiva) && $caso->estado_ocp !== 'completado')
                                <div class="pt-3">
                                    <a href="{{ route('admin.psicologia.maestros.cambio_pnf.create', ['ocp_id' => $caso->id_ocp]) }}"
                                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                                        <i class="fas fa-calendar-plus"></i> Agendar Nueva Cita para este Caso
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-6 space-y-4 shadow-sm">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-gray-400">Historial de Citas del Trámite</h3>
                @if ($caso->citas->isEmpty())
                    <p class="text-xs text-gray-500">Sin citas registradas aún.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b text-[10px] font-black uppercase text-gray-400" style="border-color: var(--border-color);">
                                    <th class="py-2 pr-4">Fecha</th>
                                    <th class="py-2 pr-4">Hora</th>
                                    <th class="py-2 pr-4">Estado</th>
                                    <th class="py-2 pr-4">Exposición Motivos</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y" style="border-color: var(--border-color);">
                                @foreach ($caso->citas as $c)
                                    <tr>
                                        <td class="py-2.5 pr-4 font-bold">{{ $c->fecha_cps ? \Carbon\Carbon::parse($c->fecha_cps)->format('d/m/Y') : '-' }}</td>
                                        <td class="py-2.5 pr-4">{{ $c->hora_cps ? \Carbon\Carbon::parse($c->hora_cps)->format('g:i A') : '-' }}</td>
                                        <td class="py-2.5 pr-4 font-bold uppercase">{{ $c->estado_cita_cps === 'no_asistio' ? 'No asistió' : ucfirst($c->estado_cita_cps) }}</td>
                                        <td class="py-2.5 pr-4">
                                            {{ $c->exige_exposicion_motivos_cps ? 'Exigida en físico' : 'Regular' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-6 space-y-4 shadow-sm">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-gray-400">Informes Emitidos Asociados</h3>
                @if ($caso->informes->isEmpty())
                    <p class="text-xs text-gray-500">Aún no se ha emitido un informe psicológico de cambio de PNF para este trámite.</p>
                @else
                    <div class="space-y-2">
                        @foreach ($caso->informes as $inf)
                            <div class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl border" style="border-color: var(--border-color);">
                                <div class="text-xs">
                                    <p class="font-extrabold">{{ $inf->codigo_ips }} · {{ ucfirst($inf->estado_ips) }}</p>
                                    <p class="text-gray-500">{{ \Carbon\Carbon::parse($inf->created_at)->format('d/m/Y g:i A') }}</p>
                                </div>
                                <div class="flex gap-2">
                                    <a href="{{ route('admin.psicologia.maestros.informes.show', $inf->id_ips) }}"
                                        class="px-3 py-1.5 rounded-lg border text-xs font-bold" style="border-color: var(--border-color);">Ver Informe</a>
                                    @if ($inf->estado_ips === 'emitido')
                                        <a href="{{ route('admin.psicologia.maestros.informes.pdf', $inf->id_ips) }}" target="_blank"
                                            class="px-3 py-1.5 rounded-lg bg-red-800 text-white text-xs font-bold">
                                            <i class="fas fa-file-pdf mr-1"></i> PDF
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
