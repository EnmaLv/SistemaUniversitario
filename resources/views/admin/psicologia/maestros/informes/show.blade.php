<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight flex items-center gap-3" style="color: var(--text-main);">
                        <i class="fas fa-file-medical-alt text-red-800 dark:text-red-400"></i>
                        <span>Informe {{ $informe->codigo_ips }}</span>
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                        Estado: <strong class="uppercase">{{ $informe->estado_ips }}</strong> · Emitible para impresión y firma manuscrita.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.psicologia.maestros.informes.index') }}"
                        class="px-4 py-2 rounded-xl border text-xs font-bold"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        <i class="fas fa-arrow-left mr-1"></i> Volver
                    </a>
                    @if ($informe->estado_ips === 'emitido')
                        <a href="{{ route('admin.psicologia.maestros.informes.pdf', $informe->id_ips) }}" target="_blank"
                            class="px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold shadow-sm">
                            <i class="fas fa-print mr-1"></i> Descargar / Imprimir PDF (Firma Física)
                        </a>
                    @endif
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-6 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs sm:text-sm shadow-sm">
                <div>
                    <p class="text-[11px] font-bold uppercase text-gray-400">Estudiante / Paciente</p>
                    <p class="font-extrabold text-base">{{ $pacientePersona ? trim($pacientePersona->nombres_per . ' ' . $pacientePersona->apellidos_per) : 'N/A' }}</p>
                    <p class="text-gray-500">Cédula: V-{{ $pacientePersona->cedula_per ?? '-' }} · Sede: {{ $sedeNombre }}</p>
                    <p class="text-gray-500">PNF: {{ optional($pnfActual)->nombre_prg ?? 'No especificado' }} · Semestre: {{ $pacientePersona->semestre_per ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase text-gray-400">Emisión y Alcance</p>
                    <p><strong>Psicólogo tratante:</strong> {{ $psicologoPersona ? trim($psicologoPersona->nombres_per . ' ' . $psicologoPersona->apellidos_per) : 'N/A' }}</p>
                    <p><strong>Tipo:</strong> {{ ucfirst(str_replace('_', ' ', $informe->tipo_informe_ips)) }}</p>
                    <p><strong>Lapso:</strong> {{ optional($informe->lapso)->codigo_laa ?? '-' }}</p>
                    <p><strong>Solicitado por:</strong> {{ ucfirst($informe->solicitado_por_ips) }}</p>
                </div>
            </div>

            @if ($esPsicologoDueno || auth()->user()->esSuperAdmin())
                @php
                    $defaultResumen = $informe->resumen_emitible_ips;
                    if ($informe->estado_ips === 'solicitado' && !empty($referenciaSegura)) {
                        $tmp = [];
                        if (!empty($referenciaSegura['motivo_consulta'])) $tmp[] = "Motivo de consulta: " . $referenciaSegura['motivo_consulta'];
                        if (!empty($referenciaSegura['resumen_sesion'])) $tmp[] = "Resumen de atención: " . $referenciaSegura['resumen_sesion'];
                        if (!empty($tmp)) $defaultResumen = implode("\n", $tmp);
                    }
                @endphp
                <form method="POST" action="{{ route('admin.psicologia.maestros.informes.update', $informe->id_ips) }}"
                    style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-6 space-y-4 shadow-sm">
                    @csrf
                    @method('PUT')
                    <h3 class="text-base font-extrabold" style="color: var(--text-main);">
                        {{ $informe->estado_ips === 'solicitado' ? 'Completar y Emitir Informe Solicitado' : 'Editar Contenido Emitible del Informe' }}
                    </h3>

                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Motivo de Referencia</label>
                        <input type="text" name="motivo_referencia_ips" value="{{ old('motivo_referencia_ips', $informe->motivo_referencia_ips) }}"
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Síntesis Emitible (Información puntual autorizada)</label>
                        <textarea name="resumen_emitible_ips" rows="5" required
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border p-3.5 text-sm">{{ old('resumen_emitible_ips', $defaultResumen) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Recomendaciones</label>
                        <textarea name="recomendaciones_ips" rows="3"
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border p-3.5 text-sm">{{ old('recomendaciones_ips', $informe->recomendaciones_ips) }}</textarea>
                    </div>
                    <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
                        <input type="checkbox" name="enviado_bienestar_ips" value="1"
                            {{ $informe->enviado_bienestar_ips || $informe->estado_ips === 'solicitado' ? 'checked' : '' }}
                            class="rounded border-gray-300 text-red-800 focus:ring-red-800">
                        <span>Visible en Bandeja de Bienestar Estudiantil</span>
                    </label>
                    <div class="flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                            <i class="fas fa-check mr-1"></i> Guardar y Emitir Informe
                        </button>
                    </div>
                </form>

                @if ($informe->estado_ips === 'emitido')
                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                        class="rounded-2xl border p-6 space-y-4 shadow-sm">
                        <h3 class="text-base font-extrabold flex items-center gap-2" style="color: var(--text-main);">
                            <i class="fas fa-envelope text-red-800"></i>
                            <span>Enviar Informe por Correo Electrónico (PDF Adjunto)</span>
                        </h3>
                        <p class="text-xs text-gray-500">
                            Selecciona el destinatario institucional en 1 clic o confirma el correo de Coordinación del PNF correspondiente.
                        </p>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" onclick="document.getElementById('correo_destino_input').value='{{ $correoBienestarDefault }}'"
                                class="px-3.5 py-2 rounded-xl border text-xs font-bold hover:bg-indigo-50 dark:hover:bg-indigo-950/30"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-building mr-1 text-indigo-600"></i> Bienestar Estudiantil ({{ $correoBienestarDefault ?: 'No configurado' }})
                            </button>
                            @if (!empty($correoCoordinacionPnf))
                                <button type="button" onclick="document.getElementById('correo_destino_input').value='{{ $correoCoordinacionPnf }}'"
                                    class="px-3.5 py-2 rounded-xl border text-xs font-bold hover:bg-emerald-50 dark:hover:bg-emerald-950/30"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-graduation-cap mr-1 text-emerald-600"></i> Coordinación PNF ({{ $correoCoordinacionPnf }})
                                </button>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('admin.psicologia.maestros.informes.enviar_correo', $informe->id_ips) }}" class="flex flex-col sm:flex-row gap-3">
                            @csrf
                            <input id="correo_destino_input" type="email" name="correo_destino" required
                                value="{{ old('correo_destino', $informe->correo_destino_ips ?: ($correoCoordinacionPnf ?: $correoBienestarDefault)) }}"
                                placeholder="correo.institucional@uptp.edu.ve"
                                style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                class="flex-1 rounded-xl border px-3.5 py-2.5 text-sm">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold whitespace-nowrap">
                                <i class="fas fa-paper-plane mr-1"></i> Enviar por Correo
                            </button>
                        </form>

                        @if ($informe->enviado_correo_en_ips)
                            <p class="text-xs font-semibold text-emerald-600">
                                <i class="fas fa-check-circle mr-1"></i> Último envío: {{ $informe->correo_destino_ips }} el {{ $informe->enviado_correo_en_ips->format('d/m/Y g:i A') }}
                            </p>
                        @endif
                    </div>
                @endif
            @else
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-6 space-y-4 shadow-sm text-sm">
                    @if ($informe->motivo_referencia_ips)
                        <div>
                            <p class="text-xs font-bold uppercase text-gray-400">Motivo de Referencia</p>
                            <p>{{ $informe->motivo_referencia_ips }}</p>
                        </div>
                    @endif
                    <div>
                        <p class="text-xs font-bold uppercase text-gray-400">Síntesis Emitible</p>
                        <p class="whitespace-pre-line leading-relaxed">{{ $informe->resumen_emitible_ips }}</p>
                    </div>
                    @if ($informe->recomendaciones_ips)
                        <div>
                            <p class="text-xs font-bold uppercase text-gray-400">Recomendaciones</p>
                            <p class="whitespace-pre-line leading-relaxed">{{ $informe->recomendaciones_ips }}</p>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
