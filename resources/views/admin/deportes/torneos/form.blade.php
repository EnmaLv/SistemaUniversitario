@php
    $editando = $torneo !== null;
    $modalidadActual = old('modalidad_tde', $torneo?->modalidad_tde);
    $sedeActual = old('sed_id', $actividad?->sed_id ?? \App\Support\Sedes\SedeActiva::idParaCrear());
    $diasMarcados = (array) old('dias', $actividad?->dias() ?? []);
    $lapsoActual = old('laa_id', $actividad?->laa_id ?? $lapsoActivo?->id_laa);
    $publicarHomepage = (bool) old('publicar_homepage_acb', $actividad ? $actividad->publicar_homepage_acb : false);
    $labelClass = 'block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5';
    $wrapClass = 'flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all';
    $inputClass = 'w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none';
    $inputStyle = 'background-color: rgba(0,0,0,0.02); color: var(--text-main);';
@endphp
<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        {{ $editando ? 'Editar torneo' : 'Crear torneo' }}
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Define disciplina, espacio y fechas. Al guardar podrás armar equipos o importar delegaciones.
                    </p>
                </div>
                @include('admin.deportes.partials.volver', [
                    'fallback' => $editando ? route('admin.deportes.torneos.show', $torneo->id_tde) : route('admin.deportes.torneos.index'),
                    'boton'    => true,
                ])
            </div>

            @include('admin.deportes.partials.errores')

            @if ($lapsos->isEmpty())
                <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs font-semibold text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
                    No hay un lapso académico activo configurado. El torneo se guardará sin lapso asociado.
                </div>
            @endif

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm p-5 sm:p-6 mb-8">

                <form method="POST"
                    action="{{ $editando ? route('admin.deportes.torneos.update', $torneo->id_tde) : route('admin.deportes.torneos.store') }}"
                    class="space-y-6 rd-prevent-double-submit">
                    @csrf
                    @if ($editando)
                        @method('PUT')
                    @endif

                    {{-- SECCIÓN 1: Identificación --}}
                    <div>
                        <p class="text-[11px] font-black uppercase tracking-widest text-gray-400 mb-4">Datos del torneo</p>
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                            <div class="{{ $lapsos->isNotEmpty() ? 'md:col-span-6' : 'md:col-span-8' }}">
                                <label for="nombre_tde" class="{{ $labelClass }}">Nombre <span class="text-rose-600">*</span></label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r" style="border-color: var(--border-color);">
                                        <i class="fas fa-tag text-sm"></i>
                                    </span>
                                    <input id="nombre_tde" type="text" name="nombre_tde" maxlength="255" required
                                        value="{{ old('nombre_tde', $torneo?->nombre_tde) }}"
                                        placeholder="Ej: Copa Aniversario de Baloncesto"
                                        style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                </div>
                            </div>

                            @if ($lapsos->isNotEmpty())
                                <div class="md:col-span-3">
                                    <label for="laa_id" class="{{ $labelClass }}">Lapso académico <span class="text-rose-600">*</span></label>
                                    <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                        <select id="laa_id" name="laa_id" style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                            @foreach ($lapsos as $lapso)
                                                <option value="{{ $lapso->id_laa }}" @selected((string) $lapsoActual === (string) $lapso->id_laa)>
                                                    {{ $lapso->codigo_laa }}{{ $lapso->es_actual_laa ? ' · Actual' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @endif

                            <div class="{{ $lapsos->isNotEmpty() ? 'md:col-span-3' : 'md:col-span-4' }}">
                                <label for="modalidad_tde" class="{{ $labelClass }}">Modalidad</label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <select id="modalidad_tde" name="modalidad_tde" style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                        <option value="">Sin especificar</option>
                                        @foreach (\App\Models\Deporte\TorneoDeportivo::MODALIDADES as $modalidad)
                                            <option value="{{ $modalidad }}" @selected($modalidadActual === $modalidad)>{{ $modalidad }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="md:col-span-4">
                                <label for="acd_id" class="{{ $labelClass }}">Disciplina <span class="text-rose-600">*</span></label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <select id="acd_id" name="acd_id" required style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                        <option value="">Seleccione...</option>
                                        @foreach ($disciplinas as $disciplina)
                                            <option value="{{ $disciplina->id_acd }}" @selected((string) old('acd_id', $bloque?->acd_id) === (string) $disciplina->id_acd)>{{ $disciplina->nombre_acd }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="md:col-span-5">
                                <label for="epd_id" class="{{ $labelClass }}">Espacio <span class="text-rose-600">*</span></label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <select id="epd_id" name="epd_id" required style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                        <option value="">Seleccione...</option>
                                        @foreach ($espacios as $espacio)
                                            <option value="{{ $espacio->id_epd }}" @selected((string) old('epd_id', $bloque?->epd_id) === (string) $espacio->id_epd)>
                                                {{ $espacio->nombre_epd }}{{ $sedes->count() > 1 ? ' (' . ($espacio->sede?->nombre_sed ?? '') . ')' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="md:col-span-3">
                                <label for="sed_id" class="{{ $labelClass }}">Sede</label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <select id="sed_id" name="sed_id" style="{{ $inputStyle }}" class="{{ $inputClass }}" @disabled($sedes->count() <= 1)>
                                        @foreach ($sedes as $sede)
                                            <option value="{{ $sede->id_sed }}" @selected((int) $sedeActual === (int) $sede->id_sed)>{{ $sede->nombre_sed }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @if ($sedes->count() <= 1)
                                    <input type="hidden" name="sed_id" value="{{ $sedes->first()?->id_sed ?? $sedeActual }}">
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- SECCIÓN 2: Fechas y horario --}}
                    <div class="border-t pt-6" style="border-color: var(--border-color);">
                        <p class="text-[11px] font-black uppercase tracking-widest text-gray-400 mb-4">Fechas y horario</p>

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                            <div class="md:col-span-3">
                                <label for="fecha_inicio_cld" class="{{ $labelClass }}">Primer día <span class="text-rose-600">*</span></label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <input id="fecha_inicio_cld" type="date" name="fecha_inicio_cld" required
                                        value="{{ old('fecha_inicio_cld', $actividad?->fecha_inicio_acb?->format('Y-m-d')) }}"
                                        style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                </div>
                            </div>

                            <div class="md:col-span-3">
                                <label for="fecha_fin_cld" class="{{ $labelClass }}">Último día <span class="text-rose-600">*</span></label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <input id="fecha_fin_cld" type="date" name="fecha_fin_cld" required
                                        value="{{ old('fecha_fin_cld', $actividad?->fecha_fin_acb?->format('Y-m-d')) }}"
                                        style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                </div>
                            </div>

                            <div class="md:col-span-3">
                                <label for="hora_inicio" class="{{ $labelClass }}">Hora de inicio <span class="text-rose-600">*</span></label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <input id="hora_inicio" type="time" name="hora_inicio" required
                                        value="{{ old('hora_inicio', $bloque?->horaInicio()) }}"
                                        style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                </div>
                            </div>

                            <div class="md:col-span-3">
                                <label for="hora_fin" class="{{ $labelClass }}">Hora de fin <span class="text-rose-600">*</span></label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <input id="hora_fin" type="time" name="hora_fin" required
                                        value="{{ old('hora_fin', $bloque?->horaFin()) }}"
                                        style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <p class="{{ $labelClass }}">Días de juego <span class="normal-case font-medium text-gray-400">(opcional · vacío = todos los días del rango)</span></p>
                            <div class="flex flex-wrap gap-2">
                                @foreach (\App\Models\Deporte\DeporteCalendario::DIAS_LEGIBLES as $clave => $nombreDia)
                                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border px-3 py-2 text-xs font-bold" style="border-color: var(--border-color); color: var(--text-main);">
                                        <input type="checkbox" name="dias[]" value="{{ $clave }}" @checked(in_array($clave, $diasMarcados, true))>
                                        {{ $nombreDia }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- SECCIÓN 3: Visibilidad y reglas --}}
                    <div class="border-t pt-6 space-y-4" style="border-color: var(--border-color);">
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-3.5" style="border-color: var(--border-color);">
                            <input type="hidden" name="publicar_homepage_acb" value="0">
                            <input type="checkbox" name="publicar_homepage_acb" value="1" @checked($publicarHomepage)>
                            <span>
                                <span class="block text-sm font-bold" style="color: var(--text-main);">Publicar en el Homepage</span>
                                <span class="block text-xs" style="color: var(--text-muted);">Muestra este torneo en la página principal de Bienestar Estudiantil.</span>
                            </span>
                        </label>

                        <div>
                            <label for="descripcion_tde" class="{{ $labelClass }}">Formato y reglas <span class="normal-case font-medium text-gray-400">(opcional)</span></label>
                            <textarea id="descripcion_tde" name="descripcion_tde" rows="3" maxlength="2000"
                                placeholder="Eliminación directa, todos contra todos, requisitos de equipos..."
                                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500">{{ old('descripcion_tde', $torneo?->descripcion_tde) }}</textarea>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 border-t pt-5" style="border-color: var(--border-color);">
                        <a href="{{ $editando ? route('admin.deportes.torneos.show', $torneo->id_tde) : route('admin.deportes.torneos.index') }}"
                            class="inline-flex items-center justify-center rounded-xl border px-4 py-2.5 text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            Cancelar
                        </a>
                        @canRoute($editando ? 'admin.deportes.torneos.update' : 'admin.deportes.torneos.store')
                            <button type="submit"
                                class="rd-submit-btn inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 hover:bg-red-900 px-6 py-2.5 text-sm font-extrabold text-white shadow-md active:scale-95 transition-all">
                                <i class="fas fa-check text-xs"></i> Guardar torneo
                            </button>
                        @endcanRoute
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
