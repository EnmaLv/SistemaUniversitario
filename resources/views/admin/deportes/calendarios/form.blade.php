@php
    $editando = $actividad !== null;
    $sedeActual = old('sed_id', $actividad?->sed_id ?? \App\Support\Sedes\SedeActiva::idParaCrear());
    $tipoInicial = old('tipo_cld', $actividad?->tipo_acb ?? 'esporadica');
    $diasMarcados = old('dias', $actividad?->dias() ?? []);
    $conInscripcion = (bool) old('con_inscripcion_cld', $actividad ? $actividad->con_inscripcion_acb : false);
    $publicarHomepage = (bool) old('publicar_homepage_acb', $actividad ? $actividad->publicar_homepage_acb : false);
    $alcanceActual = old('alcance_acb', $actividad?->alcance_acb ?? \App\Models\Deporte\DeporteCalendario::ALCANCE_TODOS);
    $lapsoActual = old('laa_id', $actividad?->laa_id ?? $lapsoActivo?->id_laa);
    $tabActual = old('tab_id', $actividad?->tab_id);
    $bloquesJs = collect($bloquesIniciales)->values()->map(fn ($b, $i) => [
        'clave'       => 'b' . $i,
        'id'          => $b['id'] ?? null,
        'acd_id'      => (string) ($b['acd_id'] ?? ''),
        'epd_id'      => (string) ($b['epd_id'] ?? ''),
        'hora_inicio' => (string) ($b['hora_inicio'] ?? ''),
        'hora_fin'    => (string) ($b['hora_fin'] ?? ''),
        'cupo'        => (string) ($b['cupo'] ?? ''),
    ])->all();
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
                        {{ $editando ? 'Editar actividad' : 'Crear actividad o jornada' }}
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Configura fecha, alcance y bloques de cancha sin choques de horario.
                    </p>
                </div>
                @include('admin.deportes.partials.volver', [
                    'fallback' => $editando ? route('admin.deportes.calendarios.show', $actividad->id_acb) : route('admin.deportes.calendarios.index'),
                    'boton'    => true,
                ])
            </div>

            @include('admin.deportes.partials.errores')

            @if ($lapsos->isEmpty())
                <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs font-semibold text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
                    No hay un lapso académico activo configurado. La actividad se guardará sin lapso asociado.
                </div>
            @endif

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm p-5 sm:p-6 mb-8">

                <form method="POST"
                    action="{{ $editando ? route('admin.deportes.calendarios.update', $actividad->id_acb) : route('admin.deportes.calendarios.store') }}"
                    x-data="{
                        tipo: @js($tipoInicial),
                        bloques: @js($bloquesJs),
                        contador: {{ count($bloquesJs) }},
                        agregar() {
                            const ultimo = this.bloques[this.bloques.length - 1] || {};
                            this.bloques.push({ clave: 'n' + (this.contador++), id: null, acd_id: '', epd_id: '', hora_inicio: ultimo.hora_inicio || '', hora_fin: ultimo.hora_fin || '', cupo: '' });
                        },
                        quitar(indice) {
                            if (this.bloques.length > 1) { this.bloques.splice(indice, 1); }
                        }
                    }"
                    class="space-y-6 rd-prevent-double-submit">
                    @csrf
                    @if ($editando)
                        @method('PUT')
                    @endif

                    {{-- SECCIÓN 1: Identificación --}}
                    <div>
                        <p class="text-[11px] font-black uppercase tracking-widest text-gray-400 mb-4">Datos generales</p>
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                            <div class="md:col-span-6">
                                <label for="nombre_cld" class="{{ $labelClass }}">Nombre <span class="text-rose-600">*</span></label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r" style="border-color: var(--border-color);">
                                        <i class="fas fa-tag text-sm"></i>
                                    </span>
                                    <input id="nombre_cld" type="text" name="nombre_cld" maxlength="255" required
                                        value="{{ old('nombre_cld', $actividad?->nombre_acb) }}"
                                        placeholder="Ej: Jornada deportiva de Informática 631"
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

                            <div class="{{ $lapsos->isNotEmpty() ? 'md:col-span-3' : 'md:col-span-6' }}">
                                <label for="tab_id" class="{{ $labelClass }}">Categoría</label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <select id="tab_id" name="tab_id" style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                        <option value="">Automática</option>
                                        @foreach ($tiposActividad as $tipoTab)
                                            <option value="{{ $tipoTab->id_tab }}" @selected((string) $tabActual === (string) $tipoTab->id_tab)>{{ $tipoTab->nombre_tab }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- SECCIÓN 2: Programación --}}
                    <div class="border-t pt-6" style="border-color: var(--border-color);">
                        <p class="text-[11px] font-black uppercase tracking-widest text-gray-400 mb-4">Programación</p>

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                            <div class="md:col-span-6">
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-3.5 transition-all"
                                    :class="tipo === 'esporadica' ? 'ring-2 ring-red-700 border-red-700/40' : ''"
                                    style="border-color: var(--border-color);">
                                    <input type="radio" name="tipo_cld" value="esporadica" x-model="tipo" class="text-red-800 focus:ring-red-600">
                                    <span>
                                        <span class="block text-sm font-bold" style="color: var(--text-main);">Una sola fecha</span>
                                        <span class="block text-xs" style="color: var(--text-muted);">Jornada puntual, práctica o exhibición</span>
                                    </span>
                                </label>
                            </div>
                            <div class="md:col-span-6">
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-3.5 transition-all"
                                    :class="tipo === 'recurrente' ? 'ring-2 ring-red-700 border-red-700/40' : ''"
                                    style="border-color: var(--border-color);">
                                    <input type="radio" name="tipo_cld" value="recurrente" x-model="tipo" class="text-red-800 focus:ring-red-600">
                                    <span>
                                        <span class="block text-sm font-bold" style="color: var(--text-main);">Recurrente semanal</span>
                                        <span class="block text-xs" style="color: var(--text-muted);">Entrenamientos en días fijos durante un rango</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div x-show="tipo === 'esporadica'" class="mt-4 grid grid-cols-1 md:grid-cols-12 gap-4">
                            <div class="md:col-span-4">
                                <label for="fecha" class="{{ $labelClass }}">Fecha del evento <span class="text-rose-600">*</span></label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <input id="fecha" type="date" name="fecha"
                                        value="{{ old('fecha', $actividad?->esEsporadica() ? $actividad->fecha_inicio_acb->format('Y-m-d') : '') }}"
                                        style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                </div>
                            </div>
                        </div>

                        <div x-show="tipo === 'recurrente'" x-cloak class="mt-4 space-y-4">
                            <div>
                                <p class="{{ $labelClass }}">Días de la semana <span class="text-rose-600">*</span></p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach (\App\Models\Deporte\DeporteCalendario::DIAS_LEGIBLES as $clave => $nombreDia)
                                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border px-3 py-2 text-xs font-bold" style="border-color: var(--border-color); color: var(--text-main);">
                                            <input type="checkbox" name="dias[]" value="{{ $clave }}" @checked(in_array($clave, (array) $diasMarcados, true))>
                                            {{ $nombreDia }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                <div class="md:col-span-4">
                                    <label for="fecha_inicio_cld" class="{{ $labelClass }}">Desde <span class="text-rose-600">*</span></label>
                                    <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                        <input id="fecha_inicio_cld" type="date" name="fecha_inicio_cld"
                                            value="{{ old('fecha_inicio_cld', $actividad?->esRecurrente() ? $actividad->fecha_inicio_acb->format('Y-m-d') : '') }}"
                                            style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                    </div>
                                </div>
                                <div class="md:col-span-4">
                                    <label for="fecha_fin_cld" class="{{ $labelClass }}">Hasta <span class="text-rose-600">*</span></label>
                                    <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                        <input id="fecha_fin_cld" type="date" name="fecha_fin_cld"
                                            value="{{ old('fecha_fin_cld', $actividad?->esRecurrente() ? $actividad->fecha_fin_acb->format('Y-m-d') : '') }}"
                                            style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- SECCIÓN 3: Alcance y sede --}}
                    <div class="border-t pt-6" style="border-color: var(--border-color);">
                        <p class="text-[11px] font-black uppercase tracking-widest text-gray-400 mb-4">Sede, alcance y visibilidad</p>

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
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

                            <div class="md:col-span-3">
                                <label for="alcance_acb" class="{{ $labelClass }}">Alcance</label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <select id="alcance_acb" name="alcance_acb" style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                        @foreach ($alcances as $claveAlcance => $etiquetaAlcance)
                                            <option value="{{ $claveAlcance }}" @selected($alcanceActual === $claveAlcance)>{{ $etiquetaAlcance }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="md:col-span-4">
                                <label for="prg_id" class="{{ $labelClass }}">PNF <span class="normal-case font-medium text-gray-400">(opcional)</span></label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <select id="prg_id" name="prg_id" style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                        <option value="">Todas las carreras</option>
                                        @foreach ($programas as $programa)
                                            <option value="{{ $programa->id_prg }}" @selected((string) old('prg_id', $actividad?->prg_id) === (string) $programa->id_prg)>{{ $programa->nombre_prg }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <label for="seccion_cld" class="{{ $labelClass }}">Sección</label>
                                <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                    <input id="seccion_cld" type="text" name="seccion_cld" maxlength="50"
                                        value="{{ old('seccion_cld', $actividad?->seccion_acb) }}" placeholder="Ej: 631"
                                        style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-3.5" style="border-color: var(--border-color);">
                                <input type="hidden" name="con_inscripcion_cld" value="0">
                                <input type="checkbox" name="con_inscripcion_cld" value="1" @checked($conInscripcion)>
                                <span>
                                    <span class="block text-sm font-bold" style="color: var(--text-main);">Requiere inscripción previa</span>
                                    <span class="block text-xs" style="color: var(--text-muted);">Habilita control de cupos e inscritos por bloque.</span>
                                </span>
                            </label>

                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-3.5" style="border-color: var(--border-color);">
                                <input type="hidden" name="publicar_homepage_acb" value="0">
                                <input type="checkbox" name="publicar_homepage_acb" value="1" @checked($publicarHomepage)>
                                <span>
                                    <span class="block text-sm font-bold" style="color: var(--text-main);">Publicar en el Homepage</span>
                                    <span class="block text-xs" style="color: var(--text-muted);">Visible en la página principal para inscripción o preinscripción externa.</span>
                                </span>
                            </label>
                        </div>

                        <div class="mt-4">
                            <label for="descripcion_cld" class="{{ $labelClass }}">Descripción <span class="normal-case font-medium text-gray-400">(opcional)</span></label>
                            <textarea id="descripcion_cld" name="descripcion_cld" rows="2" maxlength="2000"
                                placeholder="Requisitos, indumentaria u observaciones..."
                                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500">{{ old('descripcion_cld', $actividad?->descripcion_acb) }}</textarea>
                        </div>
                    </div>

                    {{-- SECCIÓN 4: Bloques --}}
                    <div class="border-t pt-6" style="border-color: var(--border-color);">
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <p class="text-[11px] font-black uppercase tracking-widest text-gray-400">Bloques de disciplina y espacio</p>
                            <button type="button" @click="agregar()"
                                class="inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-1.5 text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                                style="border-color: var(--border-color); color: var(--text-main);">
                                <i class="fas fa-plus text-[10px]"></i> Agregar bloque
                            </button>
                        </div>

                        @if ($disciplinas->isEmpty() || $espacios->isEmpty())
                            <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs font-semibold text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
                                Registra al menos una disciplina y un espacio deportivo antes de crear actividades.
                            </div>
                        @endif

                        <div class="space-y-3">
                            <template x-for="(bloque, indice) in bloques" :key="bloque.clave">
                                <div class="rounded-xl border p-4" style="border-color: var(--border-color); background-color: rgba(0,0,0,0.015);">
                                    <div class="mb-3 flex items-center justify-between">
                                        <span class="text-xs font-black uppercase tracking-wider" style="color: var(--text-muted);" x-text="'Bloque ' + (indice + 1)"></span>
                                        <button type="button" x-show="bloques.length > 1" @click="quitar(indice)"
                                            class="text-xs font-bold text-rose-600 hover:text-rose-800">
                                            Quitar
                                        </button>
                                    </div>
                                    <input type="hidden" :name="'bloques[' + indice + '][id]'" :value="bloque.id ?? ''">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                                        <div class="sm:col-span-1 lg:col-span-3">
                                            <label class="{{ $labelClass }}">Disciplina</label>
                                            <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                                <select :name="'bloques[' + indice + '][acd_id]'" x-model="bloque.acd_id" required style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                                    <option value="">Seleccione...</option>
                                                    @foreach ($disciplinas as $disciplina)
                                                        <option value="{{ $disciplina->id_acd }}">{{ $disciplina->nombre_acd }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="sm:col-span-1 lg:col-span-4">
                                            <label class="{{ $labelClass }}">Espacio</label>
                                            <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                                <select :name="'bloques[' + indice + '][epd_id]'" x-model="bloque.epd_id" required style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                                    <option value="">Seleccione...</option>
                                                    @foreach ($espacios as $espacio)
                                                        <option value="{{ $espacio->id_epd }}">{{ $espacio->nombre_epd }}{{ $sedes->count() > 1 ? ' (' . ($espacio->sede?->nombre_sed ?? '') . ')' : '' }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="sm:col-span-1 lg:col-span-2">
                                            <label class="{{ $labelClass }}">Inicio</label>
                                            <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                                <input type="time" :name="'bloques[' + indice + '][hora_inicio]'" x-model="bloque.hora_inicio" required style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                            </div>
                                        </div>
                                        <div class="sm:col-span-1 lg:col-span-2">
                                            <label class="{{ $labelClass }}">Fin</label>
                                            <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                                <input type="time" :name="'bloques[' + indice + '][hora_fin]'" x-model="bloque.hora_fin" required style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                            </div>
                                        </div>
                                        <div class="sm:col-span-2 lg:col-span-1">
                                            <label class="{{ $labelClass }}">Cupo</label>
                                            <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                                <input type="number" min="1" step="1" :name="'bloques[' + indice + '][cupo]'" x-model="bloque.cupo" placeholder="∞" style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 border-t pt-5" style="border-color: var(--border-color);">
                        <a href="{{ $editando ? route('admin.deportes.calendarios.show', $actividad->id_acb) : route('admin.deportes.calendarios.index') }}"
                            class="inline-flex items-center justify-center rounded-xl border px-4 py-2.5 text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            Cancelar
                        </a>
                        @canRoute($editando ? 'admin.deportes.calendarios.update' : 'admin.deportes.calendarios.store')
                            <button type="submit"
                                class="rd-submit-btn inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 hover:bg-red-900 px-6 py-2.5 text-sm font-extrabold text-white shadow-md active:scale-95 transition-all">
                                <i class="fas fa-check text-xs"></i> Guardar actividad
                            </button>
                        @endcanRoute
                    </div>
                </form>
            </div>
        </div>
    </div>
    <style>[x-cloak] { display: none !important; }</style>
</x-app-layout>
