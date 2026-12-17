@php
    $estiloCampo = 'background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);';
    $vigentes = $inscripciones->where('estado_iab', '!=', \App\Models\Deporte\InscripcionDeportiva::ESTADO_RETIRADO)->count();
    $cupo = $bloque?->cupo_maximo_bab;
    $lleno = $cupo !== null && $vigentes >= $cupo;
    $porcentaje = $cupo ? min(100, round($vigentes * 100 / $cupo)) : 0;
    $estados = [
        'inscrito'   => ['Inscrito', 'bg-emerald-100 text-emerald-700'],
        'asistio'    => ['Asistió', 'bg-sky-100 text-sky-700'],
        'no_asistio' => ['No asistió', 'bg-amber-100 text-amber-700'],
        'retirado'   => ['Retirado', 'bg-gray-200 text-gray-600'],
    ];
    $actividadBloque = $bloque?->calendario;
    $admite = $bloque && $actividadBloque && $bloque->estaActivo() && $actividadBloque->estaActiva() && $actividadBloque->con_inscripcion_acb && ! $actividadBloque->esTorneo();
    $pendientesPre = $preinscripciones->where('estado_pea', \App\Models\Bienestar\PreinscripcionExternaActividad::ESTADO_PENDIENTE)->count();
    $tabInicial = request('tab') === 'preinscripciones' || (! $bloque && $pendientesPre > 0) ? 'preinscripciones' : 'inscritos';
@endphp
<x-app-layout>

    @include('components.alert')

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]" x-data="{ tab: @js($tabInicial) }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">
                        Inscripciones
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        <i class="fas fa-user-plus mr-1" style="color:var(--color-primary)"></i>
                        Anota manualmente a rezagados por cédula y gestiona las preinscripciones externas recibidas desde el Homepage.
                    </p>
                </div>

                <div class="inline-flex rounded-xl border p-1" style="background-color:var(--bg-card);border-color:var(--border-color);">
                    <button type="button" @click="tab = 'inscritos'"
                        :class="tab === 'inscritos' ? 'bg-red-800 text-white shadow' : ''"
                        class="rounded-lg px-4 py-2 text-xs font-extrabold transition-all"
                        :style="tab === 'inscritos' ? '' : 'color:var(--text-main);'">
                        <i class="fas fa-users mr-1"></i> Inscritos e inscripción manual
                    </button>
                    <button type="button" @click="tab = 'preinscripciones'"
                        :class="tab === 'preinscripciones' ? 'bg-red-800 text-white shadow' : ''"
                        class="rounded-lg px-4 py-2 text-xs font-extrabold transition-all"
                        :style="tab === 'preinscripciones' ? '' : 'color:var(--text-main);'">
                        <i class="fas fa-user-clock mr-1"></i> Preinscripciones externas recibidas
                        @if ($pendientesPre > 0)
                            <span class="ml-1 inline-flex items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-black text-gray-900">{{ $pendientesPre }}</span>
                        @endif
                    </button>
                </div>
            </div>

            @include('admin.deportes.partials.errores')

            <div class="mb-6 rounded-2xl border p-3 shadow-sm"
                style="background-color:var(--bg-card);border-color:var(--border-color);">
                <form method="GET" action="{{ route('admin.deportes.inscripciones.index') }}">
                    <label for="filtro_hde_id" class="mb-2 ml-1 block text-[13px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        Actividad y bloque
                    </label>
                    <div class="flex items-stretch overflow-hidden rounded-xl border focus-within:ring-2 focus-within:ring-red-500"
                        style="border-color:var(--border-color);">
                        <span class="flex items-center justify-center border-r px-3.5 text-gray-400"
                            style="border-color:var(--border-color);background-color:var(--input-bg);">
                            <i class="fas fa-calendar-check text-xs"></i>
                        </span>
                        <select id="filtro_hde_id" name="hde_id" onchange="this.form.submit()"
                            class="w-full border-0 px-3 py-2.5 text-sm font-medium outline-none"
                            style="background-color:var(--input-bg);color:var(--text-main);">
                            <option value="">Elige una actividad (o visualiza todas las preinscripciones pendientes)...</option>
                            @foreach ($actividades as $opcionActividad)
                                <optgroup label="{{ $opcionActividad->nombre_acb }} · {{ $opcionActividad->descripcionCuando() }}">
                                    @foreach ($opcionActividad->horarios as $opcion)
                                        <option value="{{ $opcion->id_bab }}" @selected($bloque && (int) $bloque->id_bab === (int) $opcion->id_bab)>
                                            {{ $opcion->actividad?->nombre_acd }} · {{ $opcion->espacio?->nombre_epd }} · {{ $opcion->horas() }} ({{ $opcion->inscritos_count }}{{ $opcion->cupo_maximo_bab ? ' de ' . $opcion->cupo_maximo_bab : '' }} inscritos)
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <noscript><button type="submit" class="mt-2 rounded-xl bg-red-700 px-4 py-2 text-sm font-bold text-white">Ver</button></noscript>
                </form>
            </div>

            <div x-show="tab === 'inscritos'">
                <div class="mb-6 rounded-2xl border p-4 text-sm shadow-sm" style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                    <p class="mb-2 font-extrabold"><i class="fas fa-info-circle mr-1" style="color:var(--color-primary);"></i> ¿Cómo funciona?</p>
                    <ol class="list-decimal space-y-1 pl-5" style="color:var(--text-muted);">
                        <li>Los estudiantes UPTP pueden autoinscribirse desde la Intranet o tras iniciar sesión desde el Homepage.</li>
                        <li>Aquí puedes inscribir manualmente por cédula a rezagados o participantes ya registrados en el sistema.</li>
                        <li>Las personas externas que llenaron el formulario del Homepage aparecen en la pestaña <strong>Preinscripciones externas recibidas</strong> para que confirmes o descartes su cupo.</li>
                        <li><strong>Torneos:</strong> no se inscriben personas sueltas; se gestionan por equipos dentro de la pantalla del torneo.</li>
                    </ol>
                </div>

                @if (! $bloque)
                    <div class="rounded-2xl border border-dashed p-10 text-center" style="border-color:var(--border-color);color:var(--text-muted);background-color:var(--bg-card);">
                        <i class="fas fa-hand-pointer fa-2x mb-3" style="opacity:.3"></i>
                        @if ($actividades->isEmpty())
                            <p class="text-sm font-semibold">No hay actividades vigentes que pidan inscripción.</p>
                            <p class="text-sm">Crea una actividad en "Actividades y jornadas" y marca "Requiere inscripción previa".</p>
                        @else
                            <p class="text-sm font-semibold">Elige arriba una actividad para ver sus inscritos y anotar personas.</p>
                        @endif
                    </div>
                @elseif ($actividadBloque?->esTorneo())
                    <div class="rounded-2xl border p-6 text-sm shadow-sm" style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                        <p class="font-bold">Este bloque pertenece a un torneo.</p>
                        <p style="color:var(--text-muted);">En los torneos las personas participan como integrantes de un equipo. Agrégalas desde la pantalla del torneo.</p>
                        @if ($bloque->torneos->first())
                            <a href="{{ route('admin.deportes.torneos.show', $bloque->torneos->first()->id_tde) }}" class="mt-3 inline-flex items-center gap-2 rounded-xl bg-red-800 px-4 py-2 text-sm font-extrabold text-white hover:bg-red-900">
                                <i class="fas fa-trophy text-xs"></i> Ir al torneo
                            </a>
                        @endif
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <div class="space-y-6">
                            <div class="rounded-2xl border p-5 shadow-sm space-y-3" style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                                <p class="text-lg font-extrabold">{{ $actividadBloque?->nombre_acb }}</p>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-1">
                                    <div>
                                        <p class="text-[11px] font-extrabold uppercase tracking-wider" style="color:var(--text-muted);">Disciplina</p>
                                        <p class="mt-0.5 text-sm font-semibold">{{ $bloque->actividad?->nombre_acd }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-extrabold uppercase tracking-wider" style="color:var(--text-muted);">Espacio</p>
                                        <p class="mt-0.5 text-sm font-semibold">{{ $bloque->espacio?->nombre_epd }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-extrabold uppercase tracking-wider" style="color:var(--text-muted);">Cuándo</p>
                                        <p class="mt-0.5 text-sm font-semibold">{{ $bloque->descripcionCuando() }}</p>
                                    </div>
                                </div>
                                <div class="border-t pt-3" style="border-color:var(--border-color);">
                                    <p class="text-[11px] font-extrabold uppercase tracking-wider" style="color:var(--text-muted);">Cupos</p>
                                    @if ($cupo === null)
                                        <p class="mt-1 text-sm font-semibold">{{ $vigentes }} inscritos · sin límite</p>
                                    @else
                                        <p class="mt-1 text-sm font-semibold {{ $lleno ? 'text-red-700' : '' }}">{{ $vigentes }} de {{ $cupo }} ({{ max(0, $cupo - $vigentes) }} libres)</p>
                                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                            <div class="h-2 rounded-full {{ $lleno ? 'bg-red-700' : 'bg-emerald-500' }}" style="width: {{ $porcentaje }}%"></div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @if ($admite)
                                @canRoute('admin.deportes.inscripciones.store')
                                <form method="POST" action="{{ route('admin.deportes.inscripciones.store') }}" class="rounded-2xl border p-5 shadow-sm space-y-3" style="background-color:var(--bg-card);border-color:var(--border-color);">
                                    @csrf
                                    <input type="hidden" name="hde_id" value="{{ $bloque->id_bab }}">
                                    <h3 class="text-sm font-black uppercase tracking-wider" style="color:var(--text-muted);">Inscribir persona</h3>
                                    @if ($lleno)
                                        <p class="rounded-xl bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">Ya no hay cupos. Solo podrás inscribir a alguien si otra persona se retira.</p>
                                    @endif
                                    <div>
                                        <label for="cedula" class="mb-1 block text-sm font-bold" style="color:var(--text-main);">Cédula</label>
                                        <div class="flex gap-2">
                                            <input id="cedula" type="text" name="cedula" maxlength="20" required value="{{ old('cedula') }}" placeholder="Ej. 12345678" autocomplete="off"
                                                class="w-full rounded-xl border px-3 py-2.5 text-sm" style="{{ $estiloCampo }}">
                                            <button type="button" id="btnBuscarPersona" class="rounded-xl border px-3 text-sm font-bold" style="border-color:var(--border-color);color:var(--text-main);" title="Buscar persona">
                                                <i class="fas fa-search"></i>
                                            </button>
                                        </div>
                                        <p id="resultadoPersona" class="mt-2 text-xs font-semibold" style="color:var(--text-muted);"></p>
                                    </div>
                                    <div>
                                        <label for="observaciones_ide" class="mb-1 block text-sm font-bold" style="color:var(--text-main);">Observaciones</label>
                                        <textarea id="observaciones_ide" name="observaciones_ide" rows="2" maxlength="1000" class="w-full rounded-xl border px-3 py-2 text-sm" style="{{ $estiloCampo }}" placeholder="Condición médica, talla, etc.">{{ old('observaciones_ide') }}</textarea>
                                    </div>
                                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-red-800 px-4 py-2.5 text-sm font-extrabold text-white shadow-lg hover:bg-red-900">
                                        <i class="fas fa-user-plus text-xs"></i> Inscribir
                                    </button>
                                </form>
                                @endcanRoute
                            @else
                                <p class="rounded-2xl border p-4 text-sm font-semibold" style="border-color:var(--border-color);color:var(--text-muted);background-color:var(--bg-card);">
                                    {{ $actividadBloque && ! $actividadBloque->con_inscripcion_acb ? 'Esta actividad es abierta: no lleva inscripción, solo se toma la asistencia.' : 'Esta actividad está cancelada o terminada: no admite inscripciones nuevas.' }}
                                </p>
                            @endif
                        </div>

                        <div class="lg:col-span-2 rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                            <div class="flex items-center justify-between border-b p-4" style="border-color:var(--border-color);">
                                <h3 class="text-lg font-extrabold" style="color:var(--text-main);">Inscritos</h3>
                                @canRoute('admin.deportes.calendarios.show')
                                <a href="{{ route('admin.deportes.calendarios.show', $bloque->acb_id) }}" class="inline-flex items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-bold" style="border-color:var(--border-color);color:var(--text-main);">
                                    <i class="fas fa-clipboard-check text-[10px]"></i> Ver eventos y asistencia
                                </a>
                                @endcanRoute
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full table-fixed border-collapse text-left">
                                    <thead>
                                        <tr class="border-b text-[12px] font-black uppercase tracking-wider" style="border-color:var(--border-color);color:var(--text-main);">
                                            <th class="w-[115px] px-3 py-3">Cédula</th>
                                            <th class="w-[26%] px-3 py-3">Nombre</th>
                                            <th class="w-[18%] px-3 py-3">Perfil / Origen</th>
                                            <th class="w-[95px] px-3 py-3 text-center">Inscrito</th>
                                            <th class="w-[105px] px-3 py-3 text-center">Estado</th>
                                            <th class="w-[90px] px-3 py-3 text-center">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($inscripciones as $inscripcion)
                                            @php
                                                [$etiquetaEstado] = $estados[$inscripcion->estado_iab] ?? [$inscripcion->estado_iab];
                                                $claseEstado = match ($inscripcion->estado_iab) {
                                                    'inscrito'   => 'border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
                                                    'asistio'    => 'border border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300',
                                                    'no_asistio' => 'border border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
                                                    'retirado'   => 'border border-gray-200 bg-gray-100 text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400',
                                                    default      => 'border border-gray-200 bg-gray-100 text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400',
                                                };
                                            @endphp
                                            <tr class="border-b text-sm {{ $inscripcion->estaVigente() ? '' : 'opacity-60' }}" style="border-color:var(--border-color);color:var(--text-main);">
                                                <td class="whitespace-nowrap px-3 py-3 font-mono text-xs">{{ $inscripcion->persona?->cedula_per }}</td>
                                                <td class="px-3 py-3 font-semibold">
                                                    {{ $inscripcion->persona ? \App\Support\Deportes\ServicioInscripcion::nombre($inscripcion->persona) : '-' }}
                                                    @if ($inscripcion->observaciones_iab)
                                                        <span class="block text-xs font-normal" style="color:var(--text-muted);">{{ \Illuminate\Support\Str::limit($inscripcion->observaciones_iab, 60) }}</span>
                                                    @endif
                                                </td>
                                                <td class="px-3 py-3 text-xs" style="color:var(--text-muted);">
                                                    {{ $inscripcion->persona?->perfil?->nombre_perfil ?? '-' }}
                                                    <span class="block text-[10px] font-bold uppercase">{{ $inscripcion->etiquetaOrigen() }}</span>
                                                </td>
                                                <td class="whitespace-nowrap px-3 py-3 text-center text-xs" style="color:var(--text-muted);">{{ $inscripcion->fecha_registro_iab?->format('d/m/Y') }}</td>
                                                <td class="px-3 py-3 text-center"><span class="inline-flex rounded-lg px-2 py-1 text-[10px] font-black uppercase {{ $claseEstado }}">{{ $etiquetaEstado }}</span></td>
                                                <td class="px-3 py-3 text-center">
                                                    @if ($inscripcion->estaVigente())
                                                        @canRoute('admin.deportes.inscripciones.destroy')
                                                        <form method="POST" action="{{ route('admin.deportes.inscripciones.destroy', $inscripcion->id_iab) }}" class="inline"
                                                            data-confirmar="¿Retirar la inscripción?" data-confirmar-texto="Se liberará el cupo. El historial de asistencia se conserva." data-confirmar-boton="Sí, retirar">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-bold text-red-700 hover:bg-red-50">
                                                                <i class="fas fa-user-minus text-[10px]"></i> Retirar
                                                            </button>
                                                        </form>
                                                        @endcanRoute
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="px-6 py-10 text-center text-sm" style="color:var(--text-muted);">Aún no hay inscritos. Escribe una cédula en el recuadro "Inscribir persona" para anotar a la primera.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div x-show="tab === 'preinscripciones'" x-cloak>
                <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                    <div class="border-b p-4" style="border-color:var(--border-color);">
                        <h3 class="text-lg font-extrabold" style="color:var(--text-main);">
                            <i class="fas fa-user-clock mr-1" style="color:var(--color-primary);"></i> Preinscripciones externas recibidas
                        </h3>
                        <p class="text-xs" style="color:var(--text-muted);">
                            Al confirmar una preinscripción, el sistema registra o vincula a la persona con perfil <strong>Estudiante externo</strong> (sin crear usuario de intranet) e inserta su inscripción formal ocupando un cupo.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b text-[12px] font-black uppercase tracking-wider" style="border-color:var(--border-color);color:var(--text-main);">
                                    <th class="px-4 py-3">Solicitante</th>
                                    <th class="px-4 py-3">Actividad y bloque</th>
                                    <th class="px-4 py-3">Contacto y procedencia</th>
                                    <th class="px-4 py-3 text-center">Estado</th>
                                    <th class="px-4 py-3 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y" style="border-color:var(--border-color);">
                                @forelse ($preinscripciones as $pre)
                                    @php
                                        $clasePre = match ($pre->estado_pea) {
                                            'confirmada' => 'border border-emerald-200 bg-emerald-50 text-emerald-700',
                                            'descartada' => 'border border-gray-200 bg-gray-100 text-gray-600',
                                            default      => 'border border-amber-200 bg-amber-50 text-amber-800',
                                        };
                                    @endphp
                                    <tr class="text-sm" style="color:var(--text-main);">
                                        <td class="px-4 py-3">
                                            <p class="font-bold">{{ $pre->nombreCompleto() }}</p>
                                            <p class="font-mono text-xs" style="color:var(--text-muted);">
                                                {{ $pre->nacionalidad_pea }}-{{ $pre->cedula_pea }} · {{ $pre->genero_pea }}
                                                @if ($pre->fecha_nacimiento_pea)
                                                    · Nac. {{ $pre->fecha_nacimiento_pea->format('d/m/Y') }}
                                                @endif
                                            </p>
                                        </td>
                                        <td class="px-4 py-3 text-xs">
                                            <p class="font-bold">{{ $pre->actividadBienestar?->nombre_acb ?? '-' }}</p>
                                            <p style="color:var(--text-muted);">
                                                {{ $pre->bloque?->detalleDeporte?->actividadDeportiva?->nombre_acd ?? 'Bloque asignado' }}
                                                @if ($pre->bloque)
                                                    · {{ $pre->bloque->horas() }}
                                                @endif
                                            </p>
                                        </td>
                                        <td class="px-4 py-3 text-xs" style="color:var(--text-muted);">
                                            <p><i class="fas fa-phone mr-1"></i> {{ $pre->telefono_pea }}</p>
                                            @if ($pre->correo_pea)
                                                <p><i class="fas fa-envelope mr-1"></i> {{ $pre->correo_pea }}</p>
                                            @endif
                                            @if ($pre->institucion_procedencia_pea)
                                                <p><i class="fas fa-building mr-1"></i> {{ $pre->institucion_procedencia_pea }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex rounded-lg px-2.5 py-1 text-[10px] font-black uppercase {{ $clasePre }}">{{ $pre->estado_pea }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            @if ($pre->estaPendiente())
                                                <div class="flex flex-wrap items-center justify-center gap-2">
                                                    @if (\Illuminate\Support\Facades\Route::has('admin.deportes.inscripciones.preinscripciones.confirmar'))
                                                        @canRoute('admin.deportes.inscripciones.preinscripciones.confirmar')
                                                        <form method="POST" action="{{ route('admin.deportes.inscripciones.preinscripciones.confirmar', $pre->id_pea) }}"
                                                            data-confirmar="¿Confirmar e inscribir a {{ $pre->nombreCompleto() }}?" data-confirmar-texto="Se creará su ficha de participante externo (sin usuario) y ocupará un cupo." data-confirmar-boton="Sí, confirmar">
                                                            @csrf
                                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-extrabold text-white hover:bg-emerald-800">
                                                                <i class="fas fa-check text-[10px]"></i> Confirmar
                                                            </button>
                                                        </form>
                                                        @endcanRoute
                                                    @endif
                                                    @if (\Illuminate\Support\Facades\Route::has('admin.deportes.inscripciones.preinscripciones.descartar'))
                                                        @canRoute('admin.deportes.inscripciones.preinscripciones.descartar')
                                                        <form method="POST" action="{{ route('admin.deportes.inscripciones.preinscripciones.descartar', $pre->id_pea) }}"
                                                            data-confirmar="¿Descartar preinscripción?" data-confirmar-texto="El solicitante no ocupará cupo en la actividad." data-confirmar-boton="Sí, descartar">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg border px-3 py-1.5 text-xs font-bold text-red-700 hover:bg-red-50" style="border-color:var(--border-color);">
                                                                <i class="fas fa-times text-[10px]"></i> Descartar
                                                            </button>
                                                        </form>
                                                        @endcanRoute
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-xs" style="color:var(--text-muted);">{{ $pre->updated_at?->format('d/m/Y') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center text-sm" style="color:var(--text-muted);">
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
