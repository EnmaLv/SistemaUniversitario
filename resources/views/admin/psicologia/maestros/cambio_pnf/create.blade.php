<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight flex items-center gap-3" style="color: var(--text-main);">
                        <i class="fas fa-exchange-alt text-red-800 dark:text-red-400"></i>
                        <span>{{ !empty($ocpExistente) ? 'Agendar Seguimiento - Cambio de PNF' : 'Solicitar Cita de Cambio de PNF' }}</span>
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                        Nota importante: Las citas de orientación vocacional para Cambio de PNF no pueden cancelarse; en caso de inconveniente solo podrás solicitar posponerla.
                    </p>
                </div>
                <a href="{{ route('admin.psicologia.maestros.cambio_pnf.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border text-xs font-bold"
                    style="border-color: var(--border-color); color: var(--text-main);">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>

            @if (!empty($lapsoActivo))
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-4 flex items-center gap-3">
                    <i class="fas fa-calendar-check text-indigo-600"></i>
                    <p class="text-xs sm:text-sm font-bold" style="color: var(--text-main);">
                        Lapso Académico Activo: {{ $lapsoActivo->codigo_laa }} ({{ \Carbon\Carbon::parse($lapsoActivo->fecha_inicio_laa)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($lapsoActivo->fecha_fin_laa)->format('d/m/Y') }})
                    </p>
                </div>
            @endif

            @if (!empty($ocpExistente) && $ocpExistente->requiere_exposicion_motivos_ocp && !$ocpExistente->exposicion_consignada_ocp)
                <div class="rounded-2xl border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/40 p-5 flex items-start gap-3">
                    <i class="fas fa-exclamation-triangle text-amber-600 text-xl mt-0.5"></i>
                    <p class="text-xs sm:text-sm font-bold text-amber-900 dark:text-amber-200">
                        Inasistencia registrada: Debe presentar obligatoriamente una Exposición de Motivos física en su próxima cita de orientación vocacional.
                    </p>
                </div>
            @endif

            @if (!empty($tieneCitaActiva))
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-8 text-center">
                    <i class="fas fa-clock text-3xl text-amber-500 mb-3"></i>
                    <h2 class="text-lg font-extrabold" style="color: var(--text-main);">Ya tienes una cita pendiente o confirmada</h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1 mb-5">Debes esperar a que concluya tu cita activa para agendar una nueva.</p>
                    <a href="{{ route('admin.psicologia.maestros.citas.index') }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                        Ir a Mis Citas
                    </a>
                </div>
            @elseif ($psicologos->isEmpty())
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-8 text-center">
                    <i class="fas fa-user-md text-3xl text-amber-500 mb-3"></i>
                    <h2 class="text-lg font-extrabold" style="color: var(--text-main);">No hay psicólogos disponibles en tu sede</h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">Vuelve más tarde o consulta con Bienestar Estudiantil.</p>
                </div>
            @else
                <form method="POST" action="{{ route('admin.psicologia.maestros.cambio_pnf.store') }}" class="space-y-6">
                    @csrf
                    @if (!empty($ocpExistente))
                        <input type="hidden" name="ocp_id" value="{{ $ocpExistente->id_ocp }}">
                    @endif
                    <input type="hidden" name="fecha_solicitada" id="pnf_fecha_solicitada" value="{{ old('fecha_solicitada') }}">
                    <input type="hidden" name="bloque" id="pnf_bloque" value="{{ old('bloque') }}">
                    <input type="hidden" name="hora_solicitada" id="pnf_hora_solicitada" value="{{ old('hora_solicitada') }}">

                    @if ($errors->any())
                        <div class="p-4 rounded-2xl border border-rose-200 bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                            @foreach ($errors->all() as $error)
                                <p><i class="fas fa-circle-exclamation mr-1"></i>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                        class="rounded-2xl border p-6 space-y-4 shadow-sm">
                        <h3 class="text-base font-extrabold" style="color: var(--text-main);">1. Datos del Cambio de PNF</h3>

                        @if (!empty($ocpExistente))
                            <div class="rounded-xl border p-4 bg-gray-50/50 dark:bg-gray-900/30 text-xs space-y-1" style="border-color: var(--border-color);">
                                <p><strong>PNF Origen:</strong> {{ optional($ocpExistente->programaOrigen)->nombre_prg ?? 'No especificado' }}</p>
                                <p><strong>PNF Destino:</strong> {{ optional($ocpExistente->programaDestino)->nombre_prg ?? '-' }}</p>
                                <p><strong>Motivo registrado:</strong> {{ $ocpExistente->motivo_estudiante_ocp }}</p>
                            </div>
                        @else
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">PNF Actual (Origen)</label>
                                    <input type="text" readonly value="{{ $prgOrigen->nombre_prg ?? 'Sin PNF asignado en sistema' }}"
                                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm opacity-75">
                                </div>
                                <div>
                                    <label for="prg_destino_id" class="block text-xs font-bold uppercase text-gray-500 mb-1">PNF Destino Solicitado</label>
                                    <select id="prg_destino_id" name="prg_destino_id" required
                                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm">
                                        <option value="">Selecciona el PNF destino...</option>
                                        @foreach ($programas as $prog)
                                            @if (!$prgOrigen || (int) $prgOrigen->id_prg !== (int) $prog->id_prg)
                                                <option value="{{ $prog->id_prg }}" {{ old('prg_destino_id') == $prog->id_prg ? 'selected' : '' }}>
                                                    {{ $prog->nombre_prg }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label for="motivo_estudiante_ocp" class="block text-xs font-bold uppercase text-gray-500 mb-1">Motivo de la Solicitud de Cambio de PNF</label>
                                <textarea id="motivo_estudiante_ocp" name="motivo_estudiante_ocp" rows="3" maxlength="1000" required
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                    class="w-full rounded-xl border p-3 text-sm"
                                    placeholder="Explica tus razones académicas y vocacionales para solicitar el cambio...">{{ old('motivo_estudiante_ocp') }}</textarea>
                            </div>
                        @endif
                    </div>

                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                        class="rounded-2xl border p-6 space-y-4 shadow-sm">
                        <h3 class="text-base font-extrabold" style="color: var(--text-main);">2. Psicólogo Disponible en tu Sede</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($psicologos as $psi)
                                @php
                                    $nombre = trim(($psi->nombres_per ?? '') . ' ' . ($psi->apellidos_per ?? '')) ?: $psi->username_use;
                                @endphp
                                <label class="cursor-pointer block">
                                    <input type="radio" name="psicologo_id" value="{{ $psi->id_use }}" class="peer sr-only pnf-psi-radio"
                                        {{ old('psicologo_id') == $psi->id_use ? 'checked' : '' }} required>
                                    <div style="border-color: var(--border-color);"
                                        class="p-4 rounded-xl border peer-checked:border-red-800 peer-checked:ring-2 peer-checked:ring-red-800/30 peer-checked:bg-red-50/30 dark:peer-checked:bg-red-950/20 flex items-center gap-3 transition-all">
                                        <span class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 flex items-center justify-center font-extrabold text-sm">
                                            {{ mb_substr($nombre, 0, 1) }}
                                        </span>
                                        <div>
                                            <p class="text-sm font-bold" style="color: var(--text-main);">{{ $nombre }}</p>
                                            <p class="text-[11px] text-gray-500">Psicólogo de Sede</p>
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                        class="rounded-2xl border p-6 space-y-4 shadow-sm">
                        <h3 class="text-base font-extrabold" style="color: var(--text-main);">3. Fecha Exacta y Bloque Horario</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Fecha Exacta Disponible</label>
                                <select id="pnf_fecha_select" required onchange="renderPnfSlots()"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                    class="w-full rounded-xl border px-3.5 py-2.5 text-sm">
                                    <option value="">Selecciona primero un psicólogo...</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Bloque Horario Exacto</label>
                                <select id="pnf_bloque_select" required onchange="syncPnfHidden()"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                    class="w-full rounded-xl border px-3.5 py-2.5 text-sm">
                                    <option value="">Selecciona una fecha...</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t" style="border-color: var(--border-color);">
                            <a href="{{ route('admin.psicologia.maestros.cambio_pnf.index') }}"
                                class="px-5 py-2.5 rounded-xl border text-xs font-bold"
                                style="border-color: var(--border-color); color: var(--text-main);">Cancelar</a>
                            <button type="submit" id="pnfSubmitBtn" disabled
                                class="px-6 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs sm:text-sm font-extrabold disabled:opacity-50">
                                <i class="fas fa-paper-plane mr-1"></i> Enviar Solicitud y Agendar Cita
                            </button>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <script>
        let pnfDisponibilidad = {};

        function pad2(n) {
            return n < 10 ? '0' + n : '' + n;
        }

        function parsePnfHora24(slotText) {
            const m = (slotText || '').match(/(\d{1,2}):(\d{2})\s*(AM|PM)?/i);
            if (!m) return '';
            let h = parseInt(m[1], 10);
            const ap = (m[3] || '').toUpperCase();
            if (ap === 'PM' && h < 12) h += 12;
            if (ap === 'AM' && h === 12) h = 0;
            return `${pad2(h)}:${m[2]}`;
        }

        function syncPnfHidden() {
            const fecha = document.getElementById('pnf_fecha_select')?.value || '';
            const bloque = document.getElementById('pnf_bloque_select')?.value || '';
            document.getElementById('pnf_fecha_solicitada').value = fecha;
            document.getElementById('pnf_bloque').value = bloque;
            document.getElementById('pnf_hora_solicitada').value = parsePnfHora24(bloque);
            const btn = document.getElementById('pnfSubmitBtn');
            if (btn) btn.disabled = !(fecha && bloque);
        }

        function renderPnfSlots() {
            const fecha = document.getElementById('pnf_fecha_select')?.value;
            const bloqueSelect = document.getElementById('pnf_bloque_select');
            const slots = (fecha && pnfDisponibilidad[fecha]) ? pnfDisponibilidad[fecha] : [];
            bloqueSelect.innerHTML = '';
            if (slots.length === 0) {
                bloqueSelect.innerHTML = '<option value="">Sin bloques disponibles</option>';
            } else {
                slots.forEach(slot => {
                    const opt = document.createElement('option');
                    opt.value = slot;
                    opt.textContent = slot;
                    bloqueSelect.appendChild(opt);
                });
            }
            syncPnfHidden();
        }

        document.querySelectorAll('.pnf-psi-radio').forEach(radio => {
            radio.addEventListener('change', function() {
                const psiId = this.value;
                const fechaSelect = document.getElementById('pnf_fecha_select');
                fechaSelect.innerHTML = '<option value="">Cargando fechas del lapso...</option>';
                fetch(`{{ route('admin.psicologia.maestros.citas.available_slots') }}?psicologo_id=${psiId}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(data => {
                    pnfDisponibilidad = data.disponibilidad || {};
                    const fechas = Object.keys(pnfDisponibilidad).sort();
                    fechaSelect.innerHTML = '';
                    if (fechas.length === 0) {
                        fechaSelect.innerHTML = '<option value="">Sin fechas disponibles en este lapso</option>';
                    } else {
                        fechas.forEach(f => {
                            const opt = document.createElement('option');
                            opt.value = f;
                            opt.textContent = f;
                            fechaSelect.appendChild(opt);
                        });
                    }
                    renderPnfSlots();
                });
            });
            if (radio.checked) {
                radio.dispatchEvent(new Event('change'));
            }
        });
    </script>
</x-app-layout>
