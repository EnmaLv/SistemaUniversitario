@php
    $estiloCampo = 'background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);';
    $vigentes = $inscripciones->where('estado_iab', '!=', \App\Models\Deporte\InscripcionDeportiva::ESTADO_RETIRADO)->count();
    $cupo = $bloque?->cupo_maximo_bab;
    $lleno = $cupo !== null && $vigentes >= $cupo;
    $porcentaje = $cupo ? min(100, round($vigentes * 100 / $cupo)) : 0;
    $estados = [
        'inscrito'   => 'Inscrito',
        'asistio'    => 'Asistió',
        'no_asistio' => 'No asistió',
        'retirado'   => 'Retirado',
    ];
    $actividadBloque = $bloque?->calendario;
    $admite = $bloque && $actividadBloque && $bloque->estaActivo() && $actividadBloque->estaActiva() && $actividadBloque->con_inscripcion_acb && ! $actividadBloque->esTorneo();
    $pendientesPre = $preinscripciones->where('estado_pea', \App\Models\Bienestar\PreinscripcionExternaActividad::ESTADO_PENDIENTE)->count();
    $tabInicial = request('tab') === 'preinscripciones' || (! $bloque && $pendientesPre > 0) ? 'preinscripciones' : 'inscritos';
@endphp
<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]" x-data="{ tab: @js($tabInicial) }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            @if ($bloque && $actividadBloque)
                @canRoute('admin.deportes.calendarios.show')
                <a href="{{ route('admin.deportes.calendarios.show', $bloque->acb_id) }}"
                    class="inline-flex items-center gap-2 text-xs font-semibold transition-opacity hover:opacity-75"
                    style="color:var(--text-muted);">
                    <i class="fas fa-arrow-left text-[10px]"></i> Volver a {{ $actividadBloque->nombre_acb }}
                </a>
                @endcanRoute
            @endif

            {{-- Encabezado --}}
            <div class="mt-2 mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Inscripciones
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium" style="color: var(--text-muted);">
                        Gestiona inscritos por bloque y confirma preinscripciones externas recibidas desde el Homepage.
                    </p>
                </div>

                <div class="inline-flex rounded-xl border p-1 shadow-sm self-start md:self-auto" style="background-color: var(--bg-card); border-color: var(--border-color);">
                    <button type="button" @click="tab = 'inscritos'"
                        :class="tab === 'inscritos' ? 'bg-red-800 text-white shadow' : ''"
                        class="rounded-lg px-3.5 py-2 text-xs font-extrabold transition-all"
                        :style="tab === 'inscritos' ? '' : 'color: var(--text-main);'">
                        Inscritos
                        @if ($bloque)
                            <span class="ml-1 opacity-80">({{ $vigentes }})</span>
                        @endif
                    </button>
                    <button type="button" @click="tab = 'preinscripciones'"
                        :class="tab === 'preinscripciones' ? 'bg-red-800 text-white shadow' : ''"
                        class="rounded-lg px-3.5 py-2 text-xs font-extrabold transition-all"
                        :style="tab === 'preinscripciones' ? '' : 'color: var(--text-main);'">
                        Preinscripciones externas
                        @if ($pendientesPre > 0)
                            <span class="ml-1 inline-flex items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-black text-gray-900">{{ $pendientesPre }}</span>
                        @endif
                    </button>
                </div>
            </div>

            @include('admin.deportes.partials.errores')

            {{-- Selector de actividad y bloque --}}
            <div class="mb-6 rounded-2xl border p-3 shadow-sm" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <form method="GET" action="{{ route('admin.deportes.inscripciones.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <label for="filtro_hde_id" class="shrink-0 text-xs font-bold uppercase tracking-wider px-1" style="color:var(--text-muted);">
                        Bloque
                    </label>
                    <select id="filtro_hde_id" name="hde_id" onchange="this.form.submit()"
                        class="w-full rounded-xl border px-3 py-2 text-sm font-medium outline-none focus:ring-2 focus:ring-red-500"
                        style="{{ $estiloCampo }}">
                        <option value="">Selecciona una actividad y bloque (o revisa preinscripciones pendientes)...</option>
                        @foreach ($actividades as $opcionActividad)
                            <optgroup label="{{ $opcionActividad->nombre_acb }} · {{ $opcionActividad->descripcionCuando() }}">
                                @foreach ($opcionActividad->horarios as $opcion)
                                    <option value="{{ $opcion->id_bab }}" @selected($bloque && (int) $bloque->id_bab === (int) $opcion->id_bab)>
                                        {{ $opcion->actividad?->nombre_acd }} · {{ $opcion->espacio?->nombre_epd }} · {{ $opcion->horas() }} ({{ $opcion->inscritos_count }}{{ $opcion->cupo_maximo_bab ? ' / ' . $opcion->cupo_maximo_bab : '' }} inscritos)
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="rounded-xl bg-red-800 px-4 py-2 text-sm font-bold text-white">Ver</button></noscript>
                </form>
            </div>

            {{-- Tab 1: Inscritos --}}
            <div x-show="tab === 'inscritos'">
                @if (! $bloque)
                    <div class="rounded-2xl border border-dashed p-10 text-center" style="border-color:var(--border-color);color:var(--text-muted);background-color:var(--bg-card);">
                        @if ($actividades->isEmpty())
                            <p class="text-sm font-semibold" style="color:var(--text-main);">No hay actividades vigentes con inscripción previa</p>
                            <p class="mt-1 text-xs">Crea una actividad y activa la opción "Requiere inscripción previa" para gestionar cupos aquí.</p>
                        @else
                            <p class="text-sm font-semibold" style="color:var(--text-main);">Selecciona un bloque arriba</p>
                            <p class="mt-1 text-xs">Verás la lista de inscritos, el cupo disponible y el formulario para anotar por cédula.</p>
                        @endif
                    </div>
                @elseif ($actividadBloque?->esTorneo())
                    <div class="rounded-2xl border p-6 text-sm shadow-sm flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                        <div>
                            <p class="font-bold">Este bloque pertenece a un torneo</p>
                            <p class="text-xs mt-0.5" style="color:var(--text-muted);">Los participantes de torneos se inscriben por equipos desde la pantalla del torneo.</p>
                        </div>
                        @if ($bloque->torneos->first())
                            <a href="{{ route('admin.deportes.torneos.show', $bloque->torneos->first()->id_tde) }}"
                                class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-red-800 px-4 py-2 text-xs font-extrabold text-white hover:bg-red-900">
                                Ir al torneo
                            </a>
                        @endif
                    </div>
                @else
                    {{-- Franja compacta de resumen del bloque --}}
                    <div class="mb-6 rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                        <div class="grid grid-cols-1 divide-y sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x" style="border-color:var(--border-color);">
                            <div class="p-4">
                                <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Actividad</p>
                                <p class="mt-1 text-sm font-bold truncate" style="color:var(--text-main);">{{ $actividadBloque?->nombre_acb }}</p>
                                <p class="mt-0.5 text-xs" style="color:var(--text-muted);">{{ $bloque->actividad?->nombre_acd }}</p>
                            </div>
                            <div class="p-4">
                                <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Espacio y horario</p>
                                <p class="mt-1 text-sm font-bold" style="color:var(--text-main);">{{ $bloque->espacio?->nombre_epd }}</p>
                                <p class="mt-0.5 text-xs" style="color:var(--text-muted);">{{ $bloque->descripcionCuando() }}</p>
                            </div>
                            <div class="p-4">
                                <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Cupo</p>
                                @if ($cupo === null)
                                    <p class="mt-1 text-sm font-bold" style="color:var(--text-main);">{{ $vigentes }} inscritos</p>
                                    <p class="mt-0.5 text-xs" style="color:var(--text-muted);">Sin límite de cupos</p>
                                @else
                                    <p class="mt-1 text-sm font-bold {{ $lleno ? 'text-rose-700 dark:text-rose-400' : '' }}" style="{{ $lleno ? '' : 'color:var(--text-main);' }}">
                                        {{ $vigentes }} de {{ $cupo }} ({{ max(0, $cupo - $vigentes) }} libres)
                                    </p>
                                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                        <div class="h-1.5 rounded-full {{ $lleno ? 'bg-rose-600' : 'bg-emerald-500' }}" style="width: {{ $porcentaje }}%"></div>
                                    </div>
                                @endif
                            </div>
                            <div class="p-4 flex items-center justify-start lg:justify-end">
                                @canRoute('admin.deportes.calendarios.show')
                                <a href="{{ route('admin.deportes.calendarios.show', $bloque->acb_id) }}"
                                    class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold transition-colors hover:opacity-80"
                                    style="border-color:var(--border-color);color:var(--text-main);">
                                    <i class="fas fa-clipboard-check text-[11px] text-sky-600 dark:text-sky-400"></i> Eventos y asistencia
                                </a>
                                @endcanRoute
                            </div>
                        </div>
                    </div>

                    {{-- Tabla full-width + barra rápida de inscripción manual --}}
                    <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color: var(--bg-card); border-color: var(--border-color);">
                        @if ($admite)
                            @canRoute('admin.deportes.inscripciones.store')
                            <form method="POST" action="{{ route('admin.deportes.inscripciones.store') }}"
                                class="border-b p-4 space-y-2"
                                style="border-color:var(--border-color);background-color:var(--input-bg);">
                                @csrf
                                <input type="hidden" name="hde_id" value="{{ $bloque->id_bab }}">

                                @if ($lleno)
                                    <p class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                                        Cupo completo. Solo podrás inscribir a otra persona si alguien se retira.
                                    </p>
                                @endif

                                <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
                                    <div class="flex gap-2 sm:w-72 shrink-0">
                                        <input id="cedula" type="text" name="cedula" maxlength="20" required value="{{ old('cedula') }}"
                                            placeholder="Cédula a inscribir (Ej. 12345678)" autocomplete="off"
                                            class="w-full rounded-xl border px-3 py-2 text-sm"
                                            style="background-color:var(--bg-card);border-color:var(--input-border);color:var(--text-main);">
                                        <button type="button" id="btnBuscarPersona"
                                            class="shrink-0 rounded-xl border px-3 py-2 text-xs font-bold transition-colors hover:opacity-80"
                                            style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);"
                                            title="Verificar cédula">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                    <input id="observaciones_ide" type="text" name="observaciones_ide" maxlength="1000" value="{{ old('observaciones_ide') }}"
                                        placeholder="Observaciones opcionales (condición médica, talla, etc.)"
                                        class="flex-1 rounded-xl border px-3 py-2 text-sm"
                                        style="background-color:var(--bg-card);border-color:var(--input-border);color:var(--text-main);">
                                    <button type="submit"
                                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-red-800 px-4 py-2 text-sm font-extrabold text-white transition-colors hover:bg-red-900">
                                        <i class="fas fa-user-plus text-xs"></i> Inscribir
                                    </button>
                                </div>
                                <p id="resultadoPersona" class="text-xs font-semibold empty:hidden" style="color:var(--text-muted);"></p>
                            </form>
                            @endcanRoute
                        @else
                            <div class="border-b px-4 py-3 text-xs font-semibold" style="border-color:var(--border-color);color:var(--text-muted);background-color:var(--input-bg);">
                                {{ $actividadBloque && ! $actividadBloque->con_inscripcion_acb ? 'Actividad abierta: no requiere inscripción previa, solo toma de asistencia.' : 'Actividad cancelada o finalizada: no admite nuevas inscripciones.' }}
                            </div>
                        @endif

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[12px] font-black uppercase tracking-wider">
                                        <th class="px-5 py-3.5 text-center">Cédula</th>
                                        <th class="px-5 py-3.5 text-left">Nombre</th>
                                        <th class="px-5 py-3.5 text-center">Perfil / Origen</th>
                                        <th class="px-5 py-3.5 text-center">Inscrito</th>
                                        <th class="px-5 py-3.5 text-center">Estado</th>
                                        <th class="px-5 py-3.5 text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                                    @forelse ($inscripciones as $inscripcion)
                                        @php
                                            $etiquetaEstado = $estados[$inscripcion->estado_iab] ?? $inscripcion->estado_iab;
                                            $claseEstado = match ($inscripcion->estado_iab) {
                                                'inscrito'   => 'border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
                                                'asistio'    => 'border border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300',
                                                'no_asistio' => 'border border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
                                                default      => 'border border-gray-200 bg-gray-100 text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400',
                                            };
                                        @endphp
                                        <x-table-row :id="$inscripcion->id_iab" class="{{ $inscripcion->estaVigente() ? '' : 'opacity-60' }}">
                                            <td class="px-5 py-3.5 text-center whitespace-nowrap font-mono text-xs" style="color: var(--text-main);">
                                                {{ $inscripcion->persona?->cedula_per }}
                                            </td>
                                            <td class="px-5 py-3.5 text-left font-bold" style="color: var(--text-main);">
                                                {{ $inscripcion->persona ? \App\Support\Deportes\ServicioInscripcion::nombre($inscripcion->persona) : '—' }}
                                                @if ($inscripcion->observaciones_iab)
                                                    <span class="block text-[11px] font-normal text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::limit($inscripcion->observaciones_iab, 70) }}</span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3.5 text-center text-gray-500 dark:text-gray-400">
                                                {{ $inscripcion->persona?->perfil?->nombre_perfil ?? '—' }}
                                                <span class="block text-[10px] font-bold uppercase">{{ $inscripcion->etiquetaOrigen() }}</span>
                                            </td>
                                            <td class="px-5 py-3.5 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                                {{ $inscripcion->fecha_registro_iab?->format('d/m/Y') }}
                                            </td>
                                            <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                                <span class="inline-flex rounded-lg px-2.5 py-1 text-[10px] font-black uppercase {{ $claseEstado }}">{{ $etiquetaEstado }}</span>
                                            </td>
                                            <x-table-actions :id="$inscripcion->id_iab" :show="false" :edit="false" :toggle="false">
                                                @if ($inscripcion->estaVigente())
                                                    @canRoute('admin.deportes.inscripciones.destroy')
                                                    <form method="POST" action="{{ route('admin.deportes.inscripciones.destroy', $inscripcion->id_iab) }}" class="inline"
                                                        data-confirmar="¿Retirar la inscripción?" data-confirmar-texto="Se liberará el cupo. El historial de asistencia se conserva." data-confirmar-boton="Sí, retirar">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" onclick="event.stopPropagation()"
                                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                            title="Retirar">
                                                            <i class="fas fa-trash-alt text-xs"></i>
                                                        </button>
                                                    </form>
                                                    @endcanRoute
                                                @endif
                                            </x-table-actions>
                                        </x-table-row>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-6 py-10 text-center text-xs font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                                                Aún no hay inscritos en este bloque.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Tab 2: Preinscripciones externas --}}
            <div x-show="tab === 'preinscripciones'" x-cloak>
                <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color: var(--bg-card); border-color: var(--border-color);">
                    <div class="border-b border-gray-100 dark:border-gray-800 px-5 py-3.5">
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Al confirmar una solicitud, se vincula a la persona con perfil <strong>Estudiante externo</strong> (sin crear usuario de intranet) y ocupa un cupo en el bloque.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[12px] font-black uppercase tracking-wider">
                                    <th class="px-5 py-3.5 text-left">Solicitante</th>
                                    <th class="px-5 py-3.5 text-left">Actividad y bloque</th>
                                    <th class="px-5 py-3.5 text-left">Contacto</th>
                                    <th class="px-5 py-3.5 text-center">Estado</th>
                                    <th class="px-5 py-3.5 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                                @forelse ($preinscripciones as $pre)
                                    @php
                                        $clasePre = match ($pre->estado_pea) {
                                            'confirmada' => 'border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
                                            'descartada' => 'border border-gray-200 bg-gray-100 text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400',
                                            default      => 'border border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
                                        };
                                    @endphp
                                    <x-table-row :id="$pre->id_pea">
                                        <td class="px-5 py-3.5 text-left">
                                            <p class="font-bold" style="color: var(--text-main);">{{ $pre->nombreCompleto() }}</p>
                                            <p class="font-mono text-[11px] text-gray-500 dark:text-gray-400">
                                                {{ $pre->nacionalidad_pea }}-{{ $pre->cedula_pea }} · {{ $pre->genero_pea }}
                                                @if ($pre->fecha_nacimiento_pea)
                                                    · Nac. {{ $pre->fecha_nacimiento_pea->format('d/m/Y') }}
                                                @endif
                                            </p>
                                        </td>
                                        <td class="px-5 py-3.5 text-left">
                                            <p class="font-bold" style="color: var(--text-main);">{{ $pre->actividadBienestar?->nombre_acb ?? '—' }}</p>
                                            <p class="text-gray-500 dark:text-gray-400">
                                                {{ $pre->bloque?->detalleDeporte?->actividadDeportiva?->nombre_acd ?? 'Bloque asignado' }}
                                                @if ($pre->bloque)
                                                    · {{ $pre->bloque->horas() }}
                                                @endif
                                            </p>
                                        </td>
                                        <td class="px-5 py-3.5 text-left text-gray-500 dark:text-gray-400">
                                            <p>{{ $pre->telefono_pea }}</p>
                                            @if ($pre->correo_pea)
                                                <p class="text-[11px]">{{ $pre->correo_pea }}</p>
                                            @endif
                                            @if ($pre->institucion_procedencia_pea)
                                                <p class="text-[11px]">{{ $pre->institucion_procedencia_pea }}</p>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                            <span class="inline-flex rounded-lg px-2.5 py-1 text-[10px] font-black uppercase {{ $clasePre }}">{{ $pre->estado_pea }}</span>
                                            @if (! $pre->estaPendiente() && $pre->updated_at)
                                                <div class="mt-1 text-[10px] text-gray-400">{{ $pre->updated_at->format('d/m/Y') }}</div>
                                            @endif
                                        </td>
                                        <x-table-actions :id="$pre->id_pea" :show="false" :edit="false" :toggle="false">
                                            @if ($pre->estaPendiente())
                                                @if (\Illuminate\Support\Facades\Route::has('admin.deportes.inscripciones.preinscripciones.confirmar'))
                                                    @canRoute('admin.deportes.inscripciones.preinscripciones.confirmar')
                                                    <form method="POST" action="{{ route('admin.deportes.inscripciones.preinscripciones.confirmar', $pre->id_pea) }}" class="inline"
                                                        data-confirmar="¿Confirmar e inscribir a {{ $pre->nombreCompleto() }}?" data-confirmar-texto="Se creará su ficha de participante externo (sin usuario) y ocupará un cupo." data-confirmar-boton="Sí, confirmar">
                                                        @csrf
                                                        <button type="submit" onclick="event.stopPropagation()"
                                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors"
                                                            title="Confirmar">
                                                            <i class="fas fa-check text-xs"></i>
                                                        </button>
                                                    </form>
                                                    @endcanRoute
                                                @endif
                                                @if (\Illuminate\Support\Facades\Route::has('admin.deportes.inscripciones.preinscripciones.descartar'))
                                                    @canRoute('admin.deportes.inscripciones.preinscripciones.descartar')
                                                    <form method="POST" action="{{ route('admin.deportes.inscripciones.preinscripciones.descartar', $pre->id_pea) }}" class="inline"
                                                        data-confirmar="¿Descartar preinscripción?" data-confirmar-texto="El solicitante no ocupará cupo en la actividad." data-confirmar-boton="Sí, descartar">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" onclick="event.stopPropagation()"
                                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                            title="Descartar">
                                                            <i class="fas fa-trash-alt text-xs"></i>
                                                        </button>
                                                    </form>
                                                    @endcanRoute
                                                @endif
                                            @endif
                                        </x-table-actions>
                                    </x-table-row>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center text-xs font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                                            No hay preinscripciones externas recibidas{{ $bloque ? ' para este bloque' : '' }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('admin.deportes.partials.confirmar')

    <style>[x-cloak] { display: none !important; }</style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const boton = document.getElementById('btnBuscarPersona');
            const campo = document.getElementById('cedula');
            const resultado = document.getElementById('resultadoPersona');

            if (!boton || !campo || !resultado) {
                return;
            }

            function buscar() {
                const cedula = campo.value.trim();
                if (!cedula) {
                    resultado.textContent = '';
                    return;
                }

                resultado.style.color = 'var(--text-muted)';
                resultado.textContent = 'Buscando...';

                fetch(@json(route('admin.deportes.inscripciones.buscar_persona')) + '?cedula=' + encodeURIComponent(cedula), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                    .then((respuesta) => respuesta.json().then((datos) => ({ ok: respuesta.ok, datos })))
                    .then(({ ok, datos }) => {
                        if (!ok || !datos.encontrada) {
                            resultado.style.color = '#b91c1c';
                            resultado.textContent = datos.mensaje || 'No se encontró la persona.';
                            return;
                        }

                        const persona = datos.persona;
                        resultado.style.color = persona.activa ? '#047857' : '#b45309';
                        resultado.textContent = persona.nombre + ' · ' + (persona.perfil || 'Sin perfil') + (persona.sede ? ' · ' + persona.sede : '') + (persona.activa ? '' : ' (inactiva)');
                    })
                    .catch(() => {
                        resultado.style.color = '#b91c1c';
                        resultado.textContent = 'No se pudo consultar la cédula.';
                    });
            }

            boton.addEventListener('click', buscar);
            campo.addEventListener('blur', buscar);
        });
    </script>
</x-app-layout>
