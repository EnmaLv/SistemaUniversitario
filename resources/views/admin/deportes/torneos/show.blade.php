@php
    $horario = $torneo->horario;
    $actividadTorneo = $horario?->calendario;
    $vigente = in_array($torneo->estado_tde, \App\Models\Deporte\TorneoDeportivo::ESTADOS_VIGENTES, true);
    $estiloCampo = 'background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);';
    $resumenDelegacion = session('delegacion_resumen');
    $uniInicial = old('uni_id', $universidades->isEmpty() ? '__nueva__' : '');
    $abrirModalDelegacion = $errors->hasAny(['uni_id', 'nueva_universidad_nombre', 'nueva_universidad_siglas', 'lider_delegacion_etd', 'archivo'])
        || old('_origen_form') === 'delegacion';
    $coordinadorNombre = trim(($torneo->coordinador?->persona?->nombres_per ?? '') . ' ' . ($torneo->coordinador?->persona?->apellidos_per ?? '')) ?: '—';
    $sesionAbiertaHoy = $horario
        ? \App\Models\Deporte\SesionAsistencia::query()->todasLasSedes()
            ->where('bab_id', $horario->id_bab)
            ->where('cerrada_sab', false)
            ->orderByDesc('fecha_sab')
            ->first()
        : null;
    $aplicaHoy = $horario && $actividadTorneo && $actividadTorneo->estaActiva() && $actividadTorneo->aplicaEnFecha(\Carbon\Carbon::today());
@endphp
<x-app-layout>

    @include('components.alert')

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]"
        x-data="{
            modalDelegacion: {{ $abrirModalDelegacion ? 'true' : 'false' }},
            uniSeleccionada: @js((string) $uniInicial)
        }"
        @keydown.escape.window="modalDelegacion = false">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('admin.deportes.partials.volver', ['fallback' => route('admin.deportes.torneos.index')])

            <div class="mt-2 mb-6 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">{{ $torneo->nombre_tde }}</h1>
                        @include('admin.deportes.partials.estado_torneo', ['torneo' => $torneo])
                        @if ($actividadTorneo?->publicar_homepage_acb)
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> En Homepage
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm" style="color:var(--text-muted);">
                        {{ $horario?->actividad?->nombre_acd ?? 'Sin disciplina' }}
                        @if ($torneo->modalidad_tde)
                            · {{ $torneo->modalidad_tde }}
                        @endif
                        · {{ $horario?->espacio?->nombre_epd ?? 'Sin espacio' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto shrink-0">
                    @if ($vigente && \Illuminate\Support\Facades\Route::has('admin.deportes.torneos.delegaciones.importar'))
                        @canRoute('admin.deportes.torneos.delegaciones.importar')
                        <button type="button" @click="modalDelegacion = true"
                            class="inline-flex items-center gap-2 rounded-xl bg-red-800 px-4 py-2.5 text-sm font-extrabold text-white shadow-sm transition-colors hover:bg-red-900">
                            <i class="fas fa-file-import text-xs"></i> Importar delegación
                        </button>
                        @endcanRoute
                    @endif

                    @if ($sesionAbiertaHoy)
                        @canRoute('admin.deportes.asistencia.show')
                        <a href="{{ route('admin.deportes.asistencia.show', $sesionAbiertaHoy->id_sab) }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-sm font-bold text-amber-800 transition-colors hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                            <i class="fas fa-clipboard-check text-xs"></i> Continuar asistencia
                        </a>
                        @endcanRoute
                    @elseif ($aplicaHoy)
                        @canRoute('admin.deportes.asistencia.store')
                        <form method="POST" action="{{ route('admin.deportes.asistencia.store') }}">
                            @csrf
                            <input type="hidden" name="hde_id" value="{{ $horario->id_bab }}">
                            <input type="hidden" name="fecha" value="{{ \Carbon\Carbon::today()->toDateString() }}">
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors hover:opacity-80"
                                style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                                <i class="fas fa-clipboard-check text-xs text-red-700 dark:text-red-400"></i> Tomar asistencia
                            </button>
                        </form>
                        @endcanRoute
                    @else
                        @canRoute('admin.deportes.asistencia.index')
                        <a href="{{ route('admin.deportes.asistencia.index', ['q' => $torneo->nombre_tde]) }}"
                            class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors hover:opacity-80"
                            style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                            <i class="fas fa-clipboard-check text-xs text-red-700 dark:text-red-400"></i> Asistencia
                        </a>
                        @endcanRoute
                    @endif

                    @canRoute('admin.deportes.torneos.cartel_pdf')
                    <a href="{{ route('admin.deportes.torneos.cartel_pdf', $torneo->id_tde) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors hover:opacity-80"
                        style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                        <i class="fas fa-file-pdf text-xs text-rose-600 dark:text-rose-400"></i> Cartel PDF
                    </a>
                    @endcanRoute

                    @if ($vigente)
                        @canRoute('admin.deportes.torneos.edit')
                        <a href="{{ route('admin.deportes.torneos.edit', $torneo->id_tde) }}"
                            class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors hover:opacity-80"
                            style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                            <i class="fas fa-edit text-xs text-amber-600 dark:text-amber-400"></i> Editar
                        </a>
                        @endcanRoute
                    @endif
                </div>
            </div>

            @include('admin.deportes.partials.errores')

            @if ($resumenDelegacion)
                <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200">
                    <p class="font-extrabold">Resumen de importación: {{ $resumenDelegacion['universidad'] }} — Equipo «{{ $resumenDelegacion['equipo'] }}»</p>
                    <p class="mt-1 text-xs">
                        Total filas: <strong>{{ $resumenDelegacion['total_filas'] }}</strong> ·
                        Atletas importados: <strong>{{ $resumenDelegacion['importados'] }}</strong>
                        (nuevos: {{ $resumenDelegacion['personas_creadas'] }}, actualizados: {{ $resumenDelegacion['personas_actualizadas'] }}) ·
                        Omitidos (internos UPTP): <strong>{{ $resumenDelegacion['omitidos_internos'] }}</strong> ·
                        Errores de formato: <strong>{{ $resumenDelegacion['filas_con_error'] }}</strong>
                    </p>
                    @if (! empty($resumenDelegacion['advertencias']))
                        <ul class="mt-2 list-disc pl-5 text-xs text-amber-800 dark:text-amber-300 space-y-0.5">
                            @foreach ($resumenDelegacion['advertencias'] as $adv)
                                <li>Fila {{ $adv['fila'] }}: {{ $adv['motivo'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @if (! empty($resumenDelegacion['errores']))
                        <ul class="mt-2 list-disc pl-5 text-xs text-red-700 dark:text-red-300 space-y-0.5">
                            @foreach ($resumenDelegacion['errores'] as $err)
                                <li>Fila {{ $err['fila'] }}: {{ $err['motivo'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            {{-- Franja compacta de resumen --}}
            <div class="mb-6 rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="grid grid-cols-1 divide-y sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x" style="border-color:var(--border-color);">
                    <div class="p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Cuándo</p>
                        <p class="mt-1 text-sm font-bold" style="color:var(--text-main);">{{ $horario?->descripcionCuando() ?? '—' }}</p>
                        <p class="mt-0.5 text-xs" style="color:var(--text-muted);">{{ $horario?->espacio?->nombre_epd ?? 'Sin espacio' }}</p>
                    </div>

                    <div class="p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Sede y lapso</p>
                        <p class="mt-1 text-sm font-bold" style="color:var(--text-main);">{{ $actividadTorneo?->sede?->nombre_sed ?? '—' }}</p>
                        <p class="mt-0.5 text-xs" style="color:var(--text-muted);">{{ $actividadTorneo?->lapso?->codigo_laa ?? 'Sin lapso asignado' }}</p>
                    </div>

                    <div class="p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Participación</p>
                        <p class="mt-1 text-sm font-bold" style="color:var(--text-main);">{{ $participantes }} participantes · {{ $torneo->equipos->count() }} equipos</p>
                        <p class="mt-0.5 text-xs" style="color:var(--text-muted);">Coord.: {{ $coordinadorNombre }}</p>
                    </div>

                    <div class="p-4 flex flex-col justify-center">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Estado</p>
                        @if ($vigente)
                            @canRoute('admin.deportes.torneos.update_estado')
                            <form method="POST" action="{{ route('admin.deportes.torneos.update_estado', $torneo->id_tde) }}"
                                class="mt-1.5 flex items-center gap-2"
                                data-confirmar="¿Cambiar el estado del torneo?" data-confirmar-texto="Finalizado y cancelado son estados definitivos." data-confirmar-boton="Sí, cambiar">
                                @csrf
                                @method('PATCH')
                                <select name="estado_tde" aria-label="Estado del torneo"
                                    class="min-w-0 flex-1 rounded-lg border px-2.5 py-1.5 text-xs font-semibold" style="{{ $estiloCampo }}">
                                    @foreach (\App\Models\Deporte\TorneoDeportivo::ESTADOS as $valor => $etiqueta)
                                        <option value="{{ $valor }}" @selected($torneo->estado_tde === $valor)>{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                                <button type="submit"
                                    class="shrink-0 rounded-lg border px-2.5 py-1.5 text-xs font-bold transition-colors hover:opacity-80"
                                    style="border-color:var(--border-color);color:var(--text-main);">
                                    Guardar
                                </button>
                            </form>
                            @else
                            <p class="mt-1 text-sm font-bold" style="color:var(--text-main);">{{ \App\Models\Deporte\TorneoDeportivo::ESTADOS[$torneo->estado_tde] ?? $torneo->estado_tde }}</p>
                            @endcanRoute
                        @else
                            <p class="mt-1 text-sm font-bold" style="color:var(--text-main);">{{ \App\Models\Deporte\TorneoDeportivo::ESTADOS[$torneo->estado_tde] ?? $torneo->estado_tde }}</p>
                        @endif
                    </div>
                </div>

                @if ($torneo->descripcion_tde)
                    <div class="border-t px-4 py-2.5 text-xs" style="border-color:var(--border-color);color:var(--text-muted);">
                        {{ $torneo->descripcion_tde }}
                    </div>
                @endif
            </div>

            {{-- Equipos del torneo --}}
            <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="flex flex-col gap-3 border-b p-4 sm:flex-row sm:items-center sm:justify-between" style="border-color:var(--border-color);">
                    <div>
                        <h2 class="text-base font-extrabold" style="color:var(--text-main);">
                            Equipos inscritos
                            <span class="ml-1.5 rounded-full px-2 py-0.5 text-xs font-bold" style="background-color:var(--input-bg);color:var(--text-muted);">{{ $torneo->equipos->count() }}</span>
                        </h2>
                        <p class="text-xs" style="color:var(--text-muted);">Cada persona puede pertenecer a un solo equipo en este torneo.</p>
                    </div>
                </div>

                @if ($vigente)
                    @canRoute('admin.deportes.torneos.equipos.store')
                    <form method="POST" action="{{ route('admin.deportes.torneos.equipos.store', $torneo->id_tde) }}"
                        class="flex flex-col gap-2.5 border-b p-4 sm:flex-row"
                        style="border-color:var(--border-color);background-color:var(--input-bg);">
                        @csrf
                        <input type="text" name="nombre_equipo_etd" maxlength="150" required
                            value="{{ old('_origen_form') !== 'delegacion' ? old('nombre_equipo_etd') : '' }}"
                            placeholder="Nombre del nuevo equipo..."
                            class="flex-1 rounded-xl border px-3.5 py-2 text-sm" style="background-color:var(--bg-card);border-color:var(--input-border);color:var(--text-main);">
                        <select name="prg_id" class="rounded-xl border px-3 py-2 text-sm sm:w-64" style="background-color:var(--bg-card);border-color:var(--input-border);color:var(--text-main);">
                            <option value="">Sin PNF (equipo libre)</option>
                            @foreach ($programas as $programa)
                                <option value="{{ $programa->id_prg }}" @selected((string) old('prg_id') === (string) $programa->id_prg)>{{ $programa->nombre_prg }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 px-4 py-2 text-sm font-extrabold text-white transition-colors hover:bg-red-900">
                            <i class="fas fa-plus text-xs"></i> Agregar equipo
                        </button>
                    </form>
                    @endcanRoute
                @endif

                <div class="divide-y" style="border-color:var(--border-color);">
                    @forelse ($torneo->equipos as $equipo)
                        <div class="p-4 sm:p-5 space-y-3">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-extrabold" style="color:var(--text-main);">{{ $equipo->nombre_equipo_etd }}</h3>
                                        @if ($equipo->universidad)
                                            <span class="rounded-md bg-red-50 px-2 py-0.5 text-[10px] font-extrabold uppercase text-red-800 dark:bg-red-950/40 dark:text-red-300">
                                                {{ $equipo->universidad->siglas_uni ?: $equipo->universidad->nombre_uni }}
                                            </span>
                                        @endif
                                        <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold" style="background-color:var(--input-bg);color:var(--text-muted);">
                                            {{ $equipo->integrantes->count() }} {{ $equipo->integrantes->count() === 1 ? 'integrante' : 'integrantes' }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-xs" style="color:var(--text-muted);">
                                        {{ $equipo->programa?->nombre_prg ?? ($equipo->universidad ? $equipo->universidad->nombre_uni : 'Equipo libre') }}
                                        · {{ \App\Models\Deporte\EquipoTorneo::ESTADOS[$equipo->estado_etd] ?? $equipo->estado_etd }}
                                        @if ($equipo->lider_delegacion_etd)
                                            · Líder: {{ $equipo->lider_delegacion_etd }}
                                        @endif
                                    </p>
                                </div>

                                @if ($vigente)
                                    @canRoute('admin.deportes.torneos.equipos.destroy')
                                    <form method="POST" action="{{ route('admin.deportes.torneos.equipos.destroy', $equipo->id_etd) }}"
                                        data-confirmar="¿Eliminar el equipo?" data-confirmar-texto="Se quitarán también sus integrantes." data-confirmar-boton="Sí, eliminar">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-bold text-rose-700 transition-colors hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                            title="Eliminar equipo">
                                            <i class="fas fa-trash-alt text-[10px]"></i> Eliminar
                                        </button>
                                    </form>
                                    @endcanRoute
                                @endif
                            </div>

                            @if ($equipo->integrantes->isNotEmpty())
                                <ul class="flex flex-wrap gap-1.5">
                                    @foreach ($equipo->integrantes as $integrante)
                                        @php $infoExterno = $externosPorPersona->get($integrante->per_id); @endphp
                                        <li class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs" style="border-color:var(--border-color);color:var(--text-main);">
                                            <span class="font-semibold">{{ trim(($integrante->persona?->nombres_per ?? '') . ' ' . ($integrante->persona?->apellidos_per ?? '')) }}</span>
                                            <span class="text-[11px]" style="color:var(--text-muted);">{{ $integrante->persona?->cedula_per }}</span>
                                            @if ($infoExterno?->universidad)
                                                <span class="rounded bg-red-50 px-1.5 py-0.5 text-[10px] font-bold text-red-800 dark:bg-red-950/40 dark:text-red-300" title="{{ $infoExterno->carrera_externa_pue }}">
                                                    {{ $infoExterno->universidad->siglas_uni ?: 'Ext.' }}
                                                </span>
                                            @endif
                                            @if ($vigente)
                                                @canRoute('admin.deportes.torneos.integrantes.destroy')
                                                <form method="POST" action="{{ route('admin.deportes.torneos.integrantes.destroy', $integrante->id_ied) }}" class="inline"
                                                    data-confirmar="¿Quitar al integrante?" data-confirmar-boton="Sí, quitar">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="ml-0.5 text-rose-600 transition-colors hover:text-rose-800" title="Quitar">
                                                        <i class="fas fa-times text-[10px]"></i>
                                                    </button>
                                                </form>
                                                @endcanRoute
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            @if ($vigente)
                                @canRoute('admin.deportes.torneos.integrantes.store')
                                <form method="POST" action="{{ route('admin.deportes.torneos.integrantes.store', $equipo->id_etd) }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    @csrf
                                    <input type="text" name="cedula" maxlength="2000" required
                                        placeholder="Agregar por cédula (o varias separadas por coma)"
                                        class="w-full rounded-xl border px-3 py-1.5 text-xs sm:w-80" style="{{ $estiloCampo }}">
                                    <button type="submit"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-bold transition-colors hover:opacity-80"
                                        style="border-color:var(--border-color);color:var(--text-main);">
                                        <i class="fas fa-user-plus text-[10px]"></i> Agregar
                                    </button>
                                </form>
                                @endcanRoute
                            @endif
                        </div>
                    @empty
                        <div class="p-8 text-center">
                            <p class="text-sm font-semibold" style="color:var(--text-main);">Todavía no hay equipos registrados</p>
                            <p class="mt-1 text-xs" style="color:var(--text-muted);">Agrega un equipo interno arriba o importa una delegación visitante desde Excel / CSV.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Modal bajo demanda: Importar delegación de otra universidad --}}
        @if ($vigente && \Illuminate\Support\Facades\Route::has('admin.deportes.torneos.delegaciones.importar'))
            @canRoute('admin.deportes.torneos.delegaciones.importar')
            <div x-show="modalDelegacion" x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
                @click.self="modalDelegacion = false">
                <div class="w-full max-w-2xl max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-2xl"
                    style="background-color:var(--bg-card);border-color:var(--border-color);">
                    <div class="flex items-start justify-between gap-4 border-b p-5" style="border-color:var(--border-color);">
                        <div>
                            <h3 class="text-base font-extrabold" style="color:var(--text-main);">Importar delegación visitante (Excel / CSV)</h3>
                            <p class="mt-0.5 text-xs" style="color:var(--text-muted);">Registra atletas de otra universidad sin crear cuentas internas ni alterar registros UPTP.</p>
                        </div>
                        <button type="button" @click="modalDelegacion = false" class="rounded-lg p-1.5 transition-opacity hover:opacity-70" style="color:var(--text-muted);" aria-label="Cerrar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('admin.deportes.torneos.delegaciones.importar', $torneo->id_tde) }}" enctype="multipart/form-data" class="p-5 space-y-4">
                        @csrf
                        <input type="hidden" name="_origen_form" value="delegacion">

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="uni_id" class="mb-1 block text-xs font-bold" style="color:var(--text-main);">Universidad visitante <span class="text-red-600">*</span></label>
                                <select id="uni_id" name="uni_id" x-model="uniSeleccionada" class="w-full rounded-xl border px-3 py-2 text-sm" style="{{ $estiloCampo }}">
                                    <option value="">Selecciona una universidad...</option>
                                    @foreach ($universidades as $uni)
                                        <option value="{{ $uni->id_uni }}">{{ $uni->nombre_uni }}{{ $uni->siglas_uni ? ' (' . $uni->siglas_uni . ')' : '' }}</option>
                                    @endforeach
                                    <option value="__nueva__">+ Registrar nueva universidad visitante</option>
                                </select>
                            </div>
                            <div>
                                <label for="lider_delegacion_etd" class="mb-1 block text-xs font-bold" style="color:var(--text-main);">Líder o profesor responsable <span class="text-red-600">*</span></label>
                                <input id="lider_delegacion_etd" type="text" name="lider_delegacion_etd" maxlength="190" required value="{{ old('lider_delegacion_etd') }}"
                                    placeholder="Ej. Prof. Carlos Ramírez"
                                    class="w-full rounded-xl border px-3 py-2 text-sm" style="{{ $estiloCampo }}">
                            </div>
                        </div>

                        <div x-show="uniSeleccionada === '__nueva__'" class="grid grid-cols-1 gap-3 rounded-xl border p-3 sm:grid-cols-3" style="border-color:var(--border-color);background-color:var(--input-bg);">
                            <div class="sm:col-span-2">
                                <label for="nueva_universidad_nombre" class="mb-1 block text-xs font-bold" style="color:var(--text-main);">Nombre de la universidad visitante <span class="text-red-600">*</span></label>
                                <input id="nueva_universidad_nombre" type="text" name="nueva_universidad_nombre" maxlength="255" value="{{ old('nueva_universidad_nombre') }}"
                                    placeholder="Ej. Universidad Técnica Estatal de Quevedo"
                                    class="w-full rounded-xl border px-3 py-2 text-sm" style="{{ $estiloCampo }}">
                            </div>
                            <div>
                                <label for="nueva_universidad_siglas" class="mb-1 block text-xs font-bold" style="color:var(--text-main);">Siglas</label>
                                <input id="nueva_universidad_siglas" type="text" name="nueva_universidad_siglas" maxlength="20" value="{{ old('nueva_universidad_siglas') }}"
                                    placeholder="Ej. UTEQ"
                                    class="w-full rounded-xl border px-3 py-2 text-sm" style="{{ $estiloCampo }}">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="nombre_equipo_delegacion" class="mb-1 block text-xs font-bold" style="color:var(--text-main);">Nombre del equipo <span class="text-red-600">*</span></label>
                                <input id="nombre_equipo_delegacion" type="text" name="nombre_equipo_etd" maxlength="150" required
                                    value="{{ old('_origen_form') === 'delegacion' ? old('nombre_equipo_etd') : '' }}"
                                    placeholder="Ej. Selección UTEQ Fútbol Sala"
                                    class="w-full rounded-xl border px-3 py-2 text-sm" style="{{ $estiloCampo }}">
                            </div>
                            <div>
                                <label for="archivo_delegacion" class="mb-1 block text-xs font-bold" style="color:var(--text-main);">Archivo Excel / CSV <span class="text-red-600">*</span></label>
                                <input id="archivo_delegacion" type="file" name="archivo" accept=".xlsx,.xls,.csv" required
                                    class="w-full rounded-xl border px-3 py-1.5 text-sm" style="{{ $estiloCampo }}">
                            </div>
                        </div>

                        <p class="text-[11px]" style="color:var(--text-muted);">
                            Columnas: <code>cedula, nombre, segundo_nombre, apellido, segundo_apellido, genero, fecha_nacimiento, telefono, email, carrera</code>.
                        </p>

                        <div class="flex flex-col-reverse gap-2 border-t pt-4 sm:flex-row sm:items-center sm:justify-between" style="border-color:var(--border-color);">
                            <div>
                                @if (\Illuminate\Support\Facades\Route::has('admin.deportes.torneos.delegaciones.plantilla'))
                                    <a href="{{ route('admin.deportes.torneos.delegaciones.plantilla', $torneo->id_tde) }}"
                                        class="inline-flex items-center gap-1.5 text-xs font-bold transition-opacity hover:opacity-75"
                                        style="color:var(--color-primary);">
                                        <i class="fas fa-download text-[11px]"></i> Descargar plantilla Excel
                                    </a>
                                @endif
                            </div>
                            <div class="flex items-center justify-end gap-2">
                                <button type="button" @click="modalDelegacion = false"
                                    class="rounded-xl border px-4 py-2 text-sm font-bold transition-colors hover:opacity-80"
                                    style="border-color:var(--border-color);color:var(--text-main);">
                                    Cancelar
                                </button>
                                <button type="submit"
                                    class="inline-flex items-center gap-2 rounded-xl bg-red-800 px-4 py-2 text-sm font-extrabold text-white shadow hover:bg-red-900">
                                    <i class="fas fa-file-import text-xs"></i> Importar delegación
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            @endcanRoute
        @endif
    </div>
    @include('admin.deportes.partials.confirmar')
</x-app-layout>
