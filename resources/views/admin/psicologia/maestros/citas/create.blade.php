@php
    $moduloActivo = strtolower(session('modulo_activo', 'general'));
    $esPsicologia = in_array($moduloActivo, ['psicologia', 'psicología', 'mental']);
    $themeColor = $esPsicologia ? 'indigo' : 'red';
    $btnClass = $esPsicologia ? 'bg-red-800 hover:bg-red-900 text-white' : 'bg-red-800 hover:bg-red-900 text-white';
    $focusRingClass = 'focus:ring-indigo-500/20 focus:border-indigo-500';
@endphp

<x-app-layout>
    <div class="pt-8 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            @if (!empty($lapsoActivo))
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                            <i class="fas fa-calendar-check"></i>
                        </span>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Lapso Académico Activo</p>
                            <p class="text-sm font-extrabold" style="color: var(--text-main);">
                                {{ $lapsoActivo->codigo_laa }} · Del {{ \Carbon\Carbon::parse($lapsoActivo->fecha_inicio_laa)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($lapsoActivo->fecha_fin_laa)->format('d/m/Y') }}
                            </p>
                        </div>
                    </div>
                    <span class="text-xs font-bold px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                        Solo fechas exactas dentro del lapso
                    </span>
                </div>
            @endif

            @if (!empty($tieneCitaPendiente))
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border shadow-sm p-8 sm:p-12 text-center max-w-2xl mx-auto">
                    <div
                        class="w-16 h-16 rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mx-auto mb-4 text-2xl border border-indigo-100 dark:border-indigo-900/30">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight mb-2" style="color: var(--text-main);">
                        Ya tienes una solicitud activa
                    </h2>
                    <p class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400 max-w-md mx-auto mb-6 leading-relaxed">
                        No puedes enviar otra solicitud hasta que tu cita actual sea procesada, cancelada o finalizada.
                    </p>
                    <a href="{{ route('admin.psicologia.maestros.citas.index') }}"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-extrabold text-xs sm:text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-arrow-left text-xs"></i>
                        <span>Ver mis citas</span>
                    </a>
                </div>
            @elseif($psicologos->isEmpty())
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border border-amber-200 dark:border-amber-900/40 shadow-sm p-8 sm:p-12 text-center max-w-2xl mx-auto">
                    <div
                        class="w-16 h-16 rounded-2xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center mx-auto mb-4 text-2xl border border-amber-100 dark:border-amber-900/30">
                        <i class="fas fa-triangle-exclamation"></i>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight mb-2" style="color: var(--text-main);">
                        Sin psicólogos disponibles
                    </h2>
                    <p class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400 max-w-md mx-auto mb-6 leading-relaxed">
                        No hay psicólogos con horarios activos en tu sede en este momento. Vuelve más tarde.
                    </p>
                    <a href="{{ route('admin.psicologia.maestros.citas.index') }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-bold text-xs sm:text-sm transition-all active:scale-95">
                        <i class="fas fa-arrow-left text-xs"></i>
                        <span>Volver</span>
                    </a>
                </div>
            @else
                <form method="POST" action="{{ route('admin.psicologia.maestros.citas.store') }}" id="citaForm">
                    @csrf
                    <input type="hidden" name="fecha_solicitada" id="fecha_solicitada" value="{{ old('fecha_solicitada') }}">
                    <input type="hidden" name="bloque" id="bloque_exacto" value="{{ old('bloque') }}">
                    <input type="hidden" name="hora_solicitada" id="hora_solicitada" value="{{ old('hora_solicitada') }}">
                    <input type="hidden" name="bloques_sugeridos_cps" id="bloques_sugeridos_cps" value="{{ old('bloques_sugeridos_cps') }}">

                    <div class="space-y-6">
                        @if ($errors->any())
                            <div class="p-4 bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-700 dark:text-rose-400 rounded-2xl text-xs sm:text-sm font-medium">
                                <strong class="font-bold flex items-center gap-2 mb-1">
                                    <i class="fas fa-circle-exclamation"></i> Corrige los errores:
                                </strong>
                                <ul class="list-disc list-inside space-y-0.5 ml-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                            class="rounded-2xl border shadow-sm overflow-hidden transition-all">
                            <div class="p-4 sm:p-6 border-b" style="border-color: var(--border-color);">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-xs border border-indigo-100 dark:border-indigo-900/30">
                                        1
                                    </div>
                                    <div>
                                        <h3 class="text-base sm:text-lg font-extrabold tracking-tight" style="color: var(--text-main);">
                                            Elige tu psicólogo
                                        </h3>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                                            Selecciona al profesional disponible en tu sede para ver su calendario.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="p-4 sm:p-6">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="psicologoCards">
                                    @foreach ($psicologos as $psicologo)
                                        @php
                                            $firstName = explode(' ', trim($psicologo->nombres_per ?? ''))[0] ?? '';
                                            $firstLastName = explode(' ', trim($psicologo->apellidos_per ?? ''))[0] ?? '';
                                            $fullName = trim("$firstName $firstLastName") ?: $psicologo->username_use;
                                            $photoPath = $psicologo->profile_photo_path ?? null;
                                            $hasPhoto = !empty($photoPath);
                                            $initialN = mb_substr($firstName ?: $psicologo->username_use, 0, 1);
                                            $initialA = mb_substr($firstLastName, 0, 1);
                                            $initials = strtoupper($initialN . $initialA);
                                        @endphp
                                        <button type="button"
                                            class="psicologo-card group relative flex items-center gap-3.5 p-3.5 sm:p-4 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-900/30 hover:border-indigo-400 transition-all duration-200 text-left cursor-pointer"
                                            data-psicologo-id="{{ $psicologo->id_use }}"
                                            data-psicologo-name="{{ $fullName }}">
                                            <div class="flex-shrink-0">
                                                @if ($hasPhoto)
                                                    <img class="w-12 h-12 rounded-xl object-cover border border-gray-200 dark:border-gray-700 shadow-sm"
                                                        src="{{ route('media.profile_photos', basename($photoPath)) }}"
                                                        alt="{{ $fullName }}">
                                                @else
                                                    <div
                                                        class="w-12 h-12 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm border border-indigo-100 dark:border-indigo-900/30 shadow-sm">
                                                        {{ $initials }}
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <h4 class="text-sm font-bold truncate leading-tight" style="color: var(--text-main);">
                                                    {{ $fullName }}
                                                </h4>
                                                <p class="text-[11px] font-medium text-gray-500 dark:text-gray-400 mt-0.5">
                                                    Especialista en Psicología
                                                </p>
                                            </div>
                                            <div
                                                class="psicologo-check hidden flex-shrink-0 w-6 h-6 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs shadow-sm">
                                                <i class="fas fa-check"></i>
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                                <input type="hidden" name="psicologo_id" id="psicologo_id" value="{{ old('psicologo_id') }}">
                            </div>
                        </div>

                        <div id="paso2" style="background-color: var(--bg-card); border-color: var(--border-color); display:none;"
                            class="rounded-2xl border shadow-sm overflow-hidden transition-all duration-300">
                            <div class="p-4 sm:p-6 border-b" style="border-color: var(--border-color);">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-xs border border-indigo-100 dark:border-indigo-900/30">
                                        2
                                    </div>
                                    <div>
                                        <h3 class="text-base sm:text-lg font-extrabold tracking-tight" style="color: var(--text-main);">
                                            Selecciona 1 fecha exacta
                                        </h3>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                                            Elige el día exacto en el que asistirás a consulta dentro del lapso vigente.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="p-4 sm:p-6">
                                <div class="bg-gray-50/50 dark:bg-gray-900/40 rounded-xl p-4 border border-gray-100 dark:border-gray-800/80">
                                    <h4 id="calMonthLabel"
                                        class="text-center font-extrabold text-sm tracking-wide uppercase mb-4" style="color: var(--text-main);">
                                    </h4>
                                    <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-bold text-gray-400 dark:text-gray-500 mb-2">
                                        <div>Dom</div>
                                        <div>Lun</div>
                                        <div>Mar</div>
                                        <div>Mié</div>
                                        <div>Jue</div>
                                        <div>Vie</div>
                                        <div>Sáb</div>
                                    </div>
                                    <div id="calendarGrid" class="grid grid-cols-7 gap-1"></div>
                                </div>
                            </div>
                        </div>

                        <div id="paso3" style="background-color: var(--bg-card); border-color: var(--border-color); display:none;"
                            class="rounded-2xl border shadow-sm overflow-hidden transition-all duration-300">
                            <div class="p-4 sm:p-6 border-b" style="border-color: var(--border-color);">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-xs border border-indigo-100 dark:border-indigo-900/30">
                                        3
                                    </div>
                                    <div>
                                        <h3 class="text-base sm:text-lg font-extrabold tracking-tight" style="color: var(--text-main);">
                                            Selecciona 1 bloque horario exacto
                                        </h3>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 font-medium leading-relaxed">
                                            Elige el bloque exacto disponible para la fecha seleccionada.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="p-4 sm:p-6 space-y-4">
                                <div id="slotsContainer" class="grid grid-cols-2 sm:grid-cols-3 gap-2"></div>
                                <p id="slotsEmpty" class="hidden text-xs text-gray-400 dark:text-gray-500 text-center py-4 font-medium italic">
                                    El psicólogo no tiene bloques disponibles para esa fecha.
                                </p>
                            </div>
                        </div>

                        <div id="paso4" style="background-color: var(--bg-card); border-color: var(--border-color); display:none;"
                            class="rounded-2xl border shadow-sm overflow-hidden transition-all duration-300">
                            <div class="p-4 sm:p-6 border-b" style="border-color: var(--border-color);">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-xs border border-indigo-100 dark:border-indigo-900/30">
                                        4
                                    </div>
                                    <div>
                                        <h3 class="text-base sm:text-lg font-extrabold tracking-tight" style="color: var(--text-main);">
                                            Motivo de consulta
                                        </h3>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                                            Explica brevemente la razón por la cual solicitas la atención psicológica.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="p-4 sm:p-6 space-y-2">
                                <textarea id="motivo" name="motivo" rows="3" maxlength="100"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                    class="w-full text-xs sm:text-sm p-4 rounded-xl border {{ $focusRingClass }} transition-all resize-none"
                                    placeholder="Describe brevemente el motivo de tu consulta..." required>{{ old('motivo') }}</textarea>
                                <p class="text-[11px] font-medium text-gray-400 dark:text-gray-500 text-right"><span id="motivoCount">0</span>/100</p>
                            </div>
                        </div>

                        <div id="pasoResumen" style="background-color: var(--bg-card); border-color: var(--border-color); display:none;"
                            class="rounded-2xl border shadow-sm overflow-hidden transition-all duration-300">
                            <div class="p-4 sm:p-6 border-b" style="border-color: var(--border-color);">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-black text-xs border border-emerald-100 dark:border-emerald-900/30">
                                        <i class="fas fa-check-double text-xs"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-base sm:text-lg font-extrabold tracking-tight" style="color: var(--text-main);">
                                            Resumen de tu solicitud
                                        </h3>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                                            Verifica la fecha y hora exacta elegida antes de enviar.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="p-4 sm:p-6 space-y-4">
                                <div class="bg-gray-50/50 dark:bg-gray-900/30 rounded-xl p-4 border border-gray-100 dark:border-gray-800 space-y-3 text-xs sm:text-sm font-medium">
                                    <div class="flex items-center justify-between gap-4 pb-2 border-b border-gray-100 dark:border-gray-800/60">
                                        <span class="text-gray-500 dark:text-gray-400">Psicólogo</span>
                                        <span id="resumenPsicologo" class="font-bold text-right" style="color: var(--text-main);">-</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-4 pb-2 border-b border-gray-100 dark:border-gray-800/60">
                                        <span class="text-gray-500 dark:text-gray-400">Fecha exacta</span>
                                        <span id="resumenFecha" class="font-bold text-right" style="color: var(--text-main);">-</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-4">
                                        <span class="text-gray-500 dark:text-gray-400">Hora / Bloque exacto</span>
                                        <span id="resumenBloque" class="font-bold text-right" style="color: var(--text-main);">-</span>
                                    </div>
                                </div>

                                <div class="flex flex-col items-end gap-3 pt-2">
                                    <p id="minBlocksHelpText" class="text-xs text-rose-600 dark:text-rose-400 font-medium flex items-center gap-1.5">
                                        <i class="fas fa-circle-exclamation text-xs"></i>
                                        <span>Debes seleccionar 1 fecha exacta y 1 bloque horario disponible, e indicar tu motivo.</span>
                                    </p>
                                    <div class="flex items-center justify-end gap-3 w-full sm:w-auto">
                                        <a href="{{ route('admin.psicologia.maestros.citas.index') }}"
                                            class="px-5 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-bold text-xs sm:text-sm transition-all active:scale-95 text-center">
                                            Cancelar
                                        </a>
                                        <button type="submit" id="submitBtn"
                                            class="px-6 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-extrabold text-xs sm:text-sm shadow-md active:scale-95 transition-all disabled:opacity-50 disabled:cursor-not-allowed disabled:active:scale-100"
                                            disabled>
                                            Enviar solicitud
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const state = {
                psicologoId: document.getElementById('psicologo_id')?.value || null,
                psicologoName: '',
                startDate: new Date('{{ $ventanaAgenda['min_date'] ?? now()->toDateString() }}T00:00:00'),
                endDate: new Date('{{ $ventanaAgenda['max_date'] ?? now()->addDays(30)->toDateString() }}T00:00:00'),
                fechaSeleccionada: null,
                bloqueSeleccionado: null,
                disponibilidad: {}
            };

            const paso2 = document.getElementById('paso2');
            const paso3 = document.getElementById('paso3');
            const paso4 = document.getElementById('paso4');
            const pasoResumen = document.getElementById('pasoResumen');
            const calendarGrid = document.getElementById('calendarGrid');
            const calMonthLabel = document.getElementById('calMonthLabel');
            const slotsContainer = document.getElementById('slotsContainer');
            const slotsEmpty = document.getElementById('slotsEmpty');
            const hiddenFecha = document.getElementById('fecha_solicitada');
            const hiddenBloque = document.getElementById('bloque_exacto');
            const hiddenHora = document.getElementById('hora_solicitada');
            const hiddenBloquesLegacy = document.getElementById('bloques_sugeridos_cps');
            const hiddenPsicologoId = document.getElementById('psicologo_id');
            const submitBtn = document.getElementById('submitBtn');
            const motivoInput = document.getElementById('motivo');
            const motivoCount = document.getElementById('motivoCount');

            const MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

            function pad(n) {
                return n < 10 ? '0' + n : '' + n;
            }

            function toYMD(d) {
                return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
            }

            function showStep(el) {
                if (el && el.style.display === 'none') {
                    el.style.display = '';
                }
            }

            function parseHora24(slotText) {
                const m = (slotText || '').match(/(\d{1,2}):(\d{2})\s*(AM|PM)?/i);
                if (!m) return '';
                let h = parseInt(m[1], 10);
                const min = m[2];
                const ampm = (m[3] || '').toUpperCase();
                if (ampm === 'PM' && h < 12) h += 12;
                if (ampm === 'AM' && h === 12) h = 0;
                return `${pad(h)}:${min}`;
            }

            function updateSummary() {
                document.getElementById('resumenPsicologo').textContent = state.psicologoName || '-';
                document.getElementById('resumenFecha').textContent = state.fechaSeleccionada || '-';
                document.getElementById('resumenBloque').textContent = state.bloqueSeleccionado || '-';

                hiddenFecha.value = state.fechaSeleccionada || '';
                hiddenBloque.value = state.bloqueSeleccionado || '';
                hiddenHora.value = parseHora24(state.bloqueSeleccionado);
                hiddenBloquesLegacy.value = (state.fechaSeleccionada && state.bloqueSeleccionado)
                    ? `${state.fechaSeleccionada}|${state.bloqueSeleccionado}`
                    : '';

                const isValidMotivo = motivoInput?.value.trim().length > 0;
                const canSubmit = Boolean(state.psicologoId && state.fechaSeleccionada && state.bloqueSeleccionado && isValidMotivo);
                if (submitBtn) submitBtn.disabled = !canSubmit;

                const helpText = document.getElementById('minBlocksHelpText');
                if (helpText) {
                    helpText.classList.toggle('hidden', canSubmit);
                }
            }

            document.querySelectorAll('.psicologo-card').forEach(card => {
                card.addEventListener('click', function() {
                    document.querySelectorAll('.psicologo-card').forEach(c => {
                        c.classList.remove('border-indigo-500', 'bg-indigo-50/40', 'ring-2', 'ring-indigo-500/30');
                        c.querySelector('.psicologo-check')?.classList.add('hidden');
                    });

                    this.classList.add('border-indigo-500', 'bg-indigo-50/40', 'ring-2', 'ring-indigo-500/30');
                    this.querySelector('.psicologo-check')?.classList.remove('hidden');

                    state.psicologoId = this.dataset.psicologoId;
                    state.psicologoName = this.dataset.psicologoName;
                    hiddenPsicologoId.value = state.psicologoId;

                    state.fechaSeleccionada = null;
                    state.bloqueSeleccionado = null;
                    state.disponibilidad = {};

                    showStep(paso2);
                    if (calendarGrid) {
                        calendarGrid.innerHTML = '<div class="col-span-7 text-center py-4 text-gray-500 text-sm">Cargando disponibilidad del lapso...</div>';
                    }

                    fetch(`{{ route('admin.psicologia.maestros.citas.available_slots') }}?psicologo_id=${state.psicologoId}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(r => r.json())
                    .then(data => {
                        state.disponibilidad = data.disponibilidad || {};
                        if (data.min_date) state.startDate = new Date(data.min_date + 'T00:00:00');
                        if (data.max_date) state.endDate = new Date(data.max_date + 'T00:00:00');
                        renderCalendar();
                        renderSlots();
                        showStep(paso4);
                        showStep(pasoResumen);
                        updateSummary();
                    })
                    .catch(() => {
                        if (calendarGrid) {
                            calendarGrid.innerHTML = '<div class="col-span-7 text-center py-4 text-rose-500 text-sm">Error cargando disponibilidad.</div>';
                        }
                    });
                });
            });

            function renderCalendar() {
                if (!calendarGrid) return;
                calendarGrid.innerHTML = '';

                if (state.startDate > state.endDate) {
                    calMonthLabel.textContent = 'Sin fechas abiertas en el lapso actual';
                    calendarGrid.innerHTML = '<div class="col-span-7 text-center py-6 text-sm text-rose-500 font-bold">El período del lapso académico vigente ya finalizó o no tiene fechas futuras.</div>';
                    return;
                }

                calMonthLabel.textContent = `${state.startDate.getDate()} de ${MESES[state.startDate.getMonth()]} - ${state.endDate.getDate()} de ${MESES[state.endDate.getMonth()]}`;

                let dCounter = new Date(state.startDate);
                const allDays = [];
                while (dCounter <= state.endDate) {
                    allDays.push(new Date(dCounter));
                    dCounter.setDate(dCounter.getDate() + 1);
                }

                const firstDayOfWeek = allDays[0].getDay();
                for (let i = 0; i < firstDayOfWeek; i++) {
                    const emptyCell = document.createElement('div');
                    emptyCell.className = 'py-2';
                    calendarGrid.appendChild(emptyCell);
                }

                allDays.forEach(d => {
                    const ymd = toYMD(d);
                    const isAvailable = state.disponibilidad[ymd] && state.disponibilidad[ymd].length > 0;
                    const isSelected = state.fechaSeleccionada === ymd;

                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.dataset.date = ymd;

                    let baseClasses = 'relative flex items-center justify-center h-10 w-full rounded-xl text-sm font-bold transition-all duration-200 ';
                    if (!isAvailable) {
                        baseClasses += 'bg-gray-100 dark:bg-gray-800 text-gray-400 dark:text-gray-600 cursor-not-allowed opacity-50';
                    } else if (isSelected) {
                        baseClasses += 'bg-red-800 text-white shadow-md ring-2 ring-red-800/30 cursor-pointer';
                    } else {
                        baseClasses += 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-gray-700 hover:border-indigo-400 cursor-pointer';
                    }

                    btn.className = baseClasses;
                    btn.innerHTML = `<span>${d.getDate()}</span>`;

                    if (isAvailable) {
                        btn.addEventListener('click', () => {
                            state.fechaSeleccionada = ymd;
                            state.bloqueSeleccionado = null;
                            renderCalendar();
                            renderSlots();
                            updateSummary();
                        });
                    }
                    calendarGrid.appendChild(btn);
                });
            }

            function renderSlots() {
                slotsContainer.innerHTML = '';
                slotsEmpty.classList.add('hidden');
                showStep(paso3);

                if (!state.fechaSeleccionada) {
                    slotsEmpty.textContent = 'Selecciona una fecha en el calendario superior para ver los bloques disponibles.';
                    slotsEmpty.classList.remove('hidden');
                    return;
                }

                const slots = state.disponibilidad[state.fechaSeleccionada] || [];
                if (slots.length === 0) {
                    slotsEmpty.textContent = 'El psicólogo no tiene bloques disponibles para esa fecha.';
                    slotsEmpty.classList.remove('hidden');
                    return;
                }

                slots.forEach(slot => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    const selected = state.bloqueSeleccionado === slot;
                    btn.className = selected
                        ? 'flex items-center justify-center gap-2 px-4 py-3 rounded-xl border-2 border-red-800 bg-red-800 text-white text-xs sm:text-sm font-bold shadow-md transition-all'
                        : 'flex items-center justify-center gap-2 px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-200 hover:border-indigo-400 transition-all';
                    btn.innerHTML = `<i class="far fa-clock text-xs"></i><span>${slot}</span>`;
                    btn.addEventListener('click', () => {
                        state.bloqueSeleccionado = slot;
                        renderSlots();
                        updateSummary();
                    });
                    slotsContainer.appendChild(btn);
                });
            }

            if (motivoInput && motivoCount) {
                motivoCount.textContent = motivoInput.value.length;
                motivoInput.addEventListener('input', () => {
                    motivoCount.textContent = motivoInput.value.length;
                    updateSummary();
                });
            }

            if (hiddenPsicologoId?.value) {
                const card = document.querySelector(`.psicologo-card[data-psicologo-id="${hiddenPsicologoId.value}"]`);
                if (card) card.click();
            }
        });
    </script>
</x-app-layout>
