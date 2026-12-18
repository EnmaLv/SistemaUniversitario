<x-app-layout>
    @php
        $prefillResumen = '';
        if (!empty($referenciaPrefill['motivo_consulta'])) {
            $prefillResumen .= "Motivo de consulta: " . $referenciaPrefill['motivo_consulta'] . "\n";
        }
        if (!empty($referenciaPrefill['resumen_sesion'])) {
            $prefillResumen .= "Resumen de atención: " . $referenciaPrefill['resumen_sesion'];
        }
        $prefillResumen = trim($prefillResumen);
    @endphp
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight flex items-center gap-3" style="color: var(--text-main);">
                        <i class="fas fa-file-signature text-red-800 dark:text-red-400"></i>
                        <span>Redactar y Emitir Informe Psicológico</span>
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                        Solo se debe incluir síntesis emitible autorizada (el sistema resguarda las observaciones clínicas privadas y diagnósticos reservados).
                    </p>
                </div>
                <a href="{{ route('admin.psicologia.maestros.informes.index') }}"
                    class="px-4 py-2 rounded-xl border text-xs font-bold"
                    style="border-color: var(--border-color); color: var(--text-main);">
                    <i class="fas fa-arrow-left mr-1"></i> Volver
                </a>
            </div>

            @if (!empty($ocp))
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-4 text-xs space-y-1">
                    <p class="font-extrabold uppercase text-indigo-600"><i class="fas fa-exchange-alt mr-1"></i> Vinculado a Caso Cambio de PNF #{{ $ocp->id_ocp }}</p>
                    <p><strong>Transición:</strong> {{ optional($ocp->programaOrigen)->nombre_prg ?? 'Sin PNF origen' }} → {{ optional($ocp->programaDestino)->nombre_prg ?? '-' }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.psicologia.maestros.informes.store') }}"
                style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-6 space-y-5 shadow-sm">
                @csrf
                @if (!empty($ocpId))
                    <input type="hidden" name="ocp_id" value="{{ $ocpId }}">
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="paciente_use_id" class="block text-xs font-bold uppercase text-gray-500 mb-1">Paciente / Estudiante</label>
                        <select id="paciente_use_id" name="paciente_use_id" required
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                            <option value="">Selecciona paciente...</option>
                            @foreach ($pacientes as $pac)
                                @php $pPer = $pac->persona; @endphp
                                <option value="{{ $pac->id_use }}" {{ (string) old('paciente_use_id', $pacienteId) === (string) $pac->id_use ? 'selected' : '' }}>
                                    {{ $pPer ? trim($pPer->nombres_per . ' ' . $pPer->apellidos_per) : $pac->username_use }} (V-{{ $pPer->cedula_per ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="cps_id" class="block text-xs font-bold uppercase text-gray-500 mb-1">Cita de Referencia (Precarga Segura)</label>
                        <select id="cps_id" name="cps_id" onchange="cargarReferenciaCita(this.value)"
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                            <option value="">-- Ninguna / Redacción manual --</option>
                            @foreach ($citas as $c)
                                @php $cpPer = optional($c->paciente)->persona; @endphp
                                <option value="{{ $c->id_cps }}" {{ (string) old('cps_id', $cpsId) === (string) $c->id_cps ? 'selected' : '' }}>
                                    {{ $c->fecha_cps ? \Carbon\Carbon::parse($c->fecha_cps)->format('d/m/Y') : 'S/F' }} · {{ $cpPer ? trim($cpPer->nombres_per . ' ' . $cpPer->apellidos_per) : 'Paciente' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tipo de Informe</label>
                        <select name="tipo_informe_ips" required style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                            <option value="resumen_atencion" {{ old('tipo_informe_ips', $tipoDefault) === 'resumen_atencion' ? 'selected' : '' }}>Resumen de Atención</option>
                            <option value="cambio_pnf" {{ old('tipo_informe_ips', $tipoDefault) === 'cambio_pnf' ? 'selected' : '' }}>Orientación Vocacional / Cambio de PNF</option>
                            <option value="institucional" {{ old('tipo_informe_ips', $tipoDefault) === 'institucional' ? 'selected' : '' }}>Informe Institucional</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Solicitado Por</label>
                        <select name="solicitado_por_ips" required style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                            <option value="paciente" {{ old('solicitado_por_ips', $ocpId ? 'cambio_pnf' : 'paciente') === 'paciente' ? 'selected' : '' }}>Paciente / Estudiante</option>
                            <option value="universidad" {{ old('solicitado_por_ips') === 'universidad' ? 'selected' : '' }}>Universidad / Bienestar</option>
                            <option value="cambio_pnf" {{ old('solicitado_por_ips', $ocpId ? 'cambio_pnf' : '') === 'cambio_pnf' ? 'selected' : '' }}>Proceso de Cambio de PNF</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="motivo_referencia_ips" class="block text-xs font-bold uppercase text-gray-500 mb-1">Motivo de Referencia</label>
                    <input id="motivo_referencia_ips" type="text" name="motivo_referencia_ips"
                        value="{{ old('motivo_referencia_ips', $referenciaPrefill['motivo_consulta'] ?? '') }}"
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm" placeholder="Motivo puntual de emisión del informe...">
                </div>

                <div>
                    <label for="resumen_emitible_ips" class="block text-xs font-bold uppercase text-gray-500 mb-1">
                        Síntesis / Resumen Emitible (Solo información puntual autorizada)
                    </label>
                    <textarea id="resumen_emitible_ips" name="resumen_emitible_ips" rows="5" required maxlength="5000"
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border p-3.5 text-sm"
                        placeholder="Redacta la síntesis puntual para terceros o Coordinación (sin exponer notas clínicas privadas)...">{{ old('resumen_emitible_ips', $prefillResumen) }}</textarea>
                </div>

                <div>
                    <label for="recomendaciones_ips" class="block text-xs font-bold uppercase text-gray-500 mb-1">Recomendaciones</label>
                    <textarea id="recomendaciones_ips" name="recomendaciones_ips" rows="3" maxlength="3000"
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border p-3.5 text-sm"
                        placeholder="Sugerencias vocacionales o académicas emitibles...">{{ old('recomendaciones_ips') }}</textarea>
                </div>

                <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
                    <input type="checkbox" name="enviado_bienestar_ips" value="1" checked class="rounded border-gray-300 text-red-800 focus:ring-red-800">
                    <span>Enviar automáticamente a la Bandeja del Departamento de Bienestar Estudiantil</span>
                </label>

                <div class="flex justify-end gap-3 pt-4 border-t" style="border-color: var(--border-color);">
                    <a href="{{ route('admin.psicologia.maestros.informes.index') }}"
                        class="px-5 py-2.5 rounded-xl border text-xs font-bold"
                        style="border-color: var(--border-color); color: var(--text-main);">Cancelar</a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs sm:text-sm font-extrabold shadow-md">
                        <i class="fas fa-check-circle mr-1"></i> Emitir Informe
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function cargarReferenciaCita(cpsId) {
            if (!cpsId) return;
            fetch(`{{ url('admin/psicologia/maestros/informes/referencia-cita') }}/${cpsId}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                const motivoInput = document.getElementById('motivo_referencia_ips');
                const resumenInput = document.getElementById('resumen_emitible_ips');
                if (motivoInput && data.motivo_consulta) {
                    motivoInput.value = data.motivo_consulta;
                }
                if (resumenInput) {
                    let texto = '';
                    if (data.motivo_consulta) texto += `Motivo de consulta: ${data.motivo_consulta}\n`;
                    if (data.resumen_sesion) texto += `Resumen de atención: ${data.resumen_sesion}`;
                    resumenInput.value = texto.trim();
                }
            });
        }
    </script>
</x-app-layout>
