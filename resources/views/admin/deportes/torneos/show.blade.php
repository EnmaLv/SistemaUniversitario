@php
    $horario = $torneo->horario;
    $actividadTorneo = $horario?->calendario;
    $vigente = in_array($torneo->estado_tde, \App\Models\Deporte\TorneoDeportivo::ESTADOS_VIGENTES, true);
    $estiloCampo = 'background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);';
    $resumenDelegacion = session('delegacion_resumen');
    $uniInicial = old('uni_id', $universidades->isEmpty() ? '__nueva__' : '');
@endphp
<x-app-layout>

    @include('components.alert')

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('admin.deportes.torneos.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold" style="color:var(--text-muted);">
                <i class="fas fa-arrow-left text-xs"></i> Volver a torneos
            </a>

            <div class="mt-2 mb-6 flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">{{ $torneo->nombre_tde }}</h1>
                    <p class="mt-1 text-sm" style="color:var(--text-muted);">Arma aquí los equipos. Los participantes del torneo son los integrantes de sus equipos.</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        @include('admin.deportes.partials.estado_torneo', ['torneo' => $torneo])
                        @if ($torneo->modalidad_tde)
                            <span class="rounded-lg border px-2.5 py-1 text-[11px] font-bold uppercase" style="border-color:var(--border-color);color:var(--text-main);">{{ $torneo->modalidad_tde }}</span>
                        @endif
                        @if ($actividadTorneo?->publicar_homepage_acb)
                            <span class="rounded-lg bg-emerald-100 px-2.5 py-1 text-[11px] font-extrabold uppercase text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                                <i class="fas fa-globe text-[10px] mr-1"></i> Publicado en Homepage
                            </span>
                        @endif
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @canRoute('admin.deportes.torneos.cartel_pdf')
                    <a href="{{ route('admin.deportes.torneos.cartel_pdf', $torneo->id_tde) }}" target="_blank" class="inline-flex items-center gap-2 rounded-xl bg-red-800 px-4 py-2.5 text-sm font-extrabold text-white shadow-lg hover:bg-red-900">
                        <i class="fas fa-file-pdf text-xs"></i> Cartel PDF
                    </a>
                    @endcanRoute
                    @if ($vigente)
                        @canRoute('admin.deportes.torneos.edit')
                        <a href="{{ route('admin.deportes.torneos.edit', $torneo->id_tde) }}" class="inline-flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-bold" style="border-color:var(--border-color);color:var(--text-main);">
                            <i class="fas fa-edit text-xs"></i> Editar
                        </a>
                        @endcanRoute
                    @endif
                </div>
            </div>

            @include('admin.deportes.partials.errores')

            @if ($resumenDelegacion)
                <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-sm text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200">
                    <p class="font-extrabold"><i class="fas fa-file-excel mr-1"></i> Resumen de importación: {{ $resumenDelegacion['universidad'] }} — Equipo «{{ $resumenDelegacion['equipo'] }}»</p>
                    <p class="mt-1 text-xs">
                        Total filas: <strong>{{ $resumenDelegacion['total_filas'] }}</strong> ·
                        Atletas importados: <strong>{{ $resumenDelegacion['importados'] }}</strong>
                        (nuevos: {{ $resumenDelegacion['personas_creadas'] }}, actualizados: {{ $resumenDelegacion['personas_actualizadas'] }}) ·
                        Omitidos (miembros internos UPTP): <strong>{{ $resumenDelegacion['omitidos_internos'] }}</strong> ·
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

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-1">
                    <div class="rounded-2xl border p-5 shadow-sm space-y-3" style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                        <h3 class="text-sm font-black uppercase tracking-wider" style="color:var(--text-muted);">Datos del torneo</h3>
                        <div><p class="text-xs font-bold uppercase" style="color:var(--text-muted);">Disciplina</p><p class="font-semibold">{{ $horario?->actividad?->nombre_acd ?? '-' }}</p></div>
                        <div><p class="text-xs font-bold uppercase" style="color:var(--text-muted);">Espacio</p><p class="font-semibold">{{ $horario?->espacio?->nombre_epd ?? '-' }}</p></div>
                        <div><p class="text-xs font-bold uppercase" style="color:var(--text-muted);">Cuándo</p><p class="font-semibold">{{ $horario?->descripcionCuando() ?? '-' }}</p></div>
                        <div><p class="text-xs font-bold uppercase" style="color:var(--text-muted);">Lapso académico</p><p class="font-semibold">{{ $actividadTorneo?->lapso?->codigo_laa ?? 'Sin lapso asignado' }}</p></div>
                        <div><p class="text-xs font-bold uppercase" style="color:var(--text-muted);">Sede</p><p class="font-semibold">{{ $actividadTorneo?->sede?->nombre_sed ?? '-' }}</p></div>
                        <div><p class="text-xs font-bold uppercase" style="color:var(--text-muted);">Participantes</p><p class="font-semibold">{{ $participantes }} en {{ $torneo->equipos->count() }} equipos</p></div>
                        <div><p class="text-xs font-bold uppercase" style="color:var(--text-muted);">Coordinador</p><p class="font-semibold">{{ trim(($torneo->coordinador?->persona?->nombres_per ?? '') . ' ' . ($torneo->coordinador?->persona?->apellidos_per ?? '')) ?: '-' }}</p></div>
                        @if ($torneo->descripcion_tde)
                            <div><p class="text-xs font-bold uppercase" style="color:var(--text-muted);">Descripción</p><p class="text-sm">{{ $torneo->descripcion_tde }}</p></div>
                        @endif
                    </div>

                    @if ($vigente)
                        @canRoute('admin.deportes.torneos.update_estado')
                        <form method="POST" action="{{ route('admin.deportes.torneos.update_estado', $torneo->id_tde) }}" class="rounded-2xl border p-5 shadow-sm space-y-3" style="background-color:var(--bg-card);border-color:var(--border-color);"
                            data-confirmar="¿Cambiar el estado del torneo?" data-confirmar-texto="Finalizado y cancelado son estados definitivos." data-confirmar-boton="Sí, cambiar">
                            @csrf
                            @method('PATCH')
                            <h3 class="text-sm font-black uppercase tracking-wider" style="color:var(--text-muted);">Cambiar estado</h3>
                            <select name="estado_tde" class="w-full rounded-xl border px-3 py-2.5 text-sm" style="{{ $estiloCampo }}">
                                @foreach (\App\Models\Deporte\TorneoDeportivo::ESTADOS as $valor => $etiqueta)
                                    <option value="{{ $valor }}" @selected($torneo->estado_tde === $valor)>{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="w-full rounded-xl bg-red-800 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-red-900">Actualizar estado</button>
                        </form>
                        @endcanRoute
                    @endif

                    <div class="rounded-2xl border p-5 shadow-sm space-y-2 text-sm" style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                        <h3 class="text-sm font-black uppercase tracking-wider" style="color:var(--text-muted);">Cómo inscribir un equipo</h3>
                        <ol class="list-decimal space-y-1 pl-5">
                            <li>Escribe el nombre del equipo y, si representa a un PNF, elígelo. Pulsa "Agregar equipo".</li>
                            <li>En el equipo, escribe la cédula de cada integrante y pulsa "Agregar". Puedes pegar varias cédulas separadas por coma o una por línea.</li>
                            <li>Para delegaciones visitantes de otras universidades, usa el formulario de importación por Excel / CSV.</li>
                            <li>Una persona solo puede estar en un equipo del mismo torneo.</li>
                        </ol>
                        @canRoute('admin.deportes.asistencia.index')
                        <a href="{{ route('admin.deportes.asistencia.index', ['q' => $torneo->nombre_tde]) }}" class="mt-2 inline-flex items-center gap-2 text-xs font-bold" style="color:var(--color-primary);">
                            <i class="fas fa-clipboard-check"></i> Tomar asistencia de un día del torneo
                        </a>
                        @endcanRoute
                    </div>
                </div>

                <div class="space-y-6 lg:col-span-2">
                    @if ($vigente && \Illuminate\Support\Facades\Route::has('admin.deportes.torneos.delegaciones.importar'))
                        @canRoute('admin.deportes.torneos.delegaciones.importar')
                        <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);"
                            x-data="{ uniSeleccionada: @js((string) $uniInicial) }">
                            <div class="flex flex-col gap-2 border-b p-4 sm:flex-row sm:items-center sm:justify-between" style="border-color:var(--border-color);">
                                <div>
                                    <h3 class="text-base font-extrabold" style="color:var(--text-main);">
                                        <i class="fas fa-file-excel mr-1 text-emerald-700"></i> Importar delegación de otra universidad (Excel / CSV)
                                    </h3>
                                    <p class="text-xs" style="color:var(--text-muted);">Registra atletas visitantes de otras universidades sin crear cuentas internas ni alterar registros UPTP.</p>
                                </div>
                                @if (\Illuminate\Support\Facades\Route::has('admin.deportes.torneos.delegaciones.plantilla'))
                                    <a href="{{ route('admin.deportes.torneos.delegaciones.plantilla', $torneo->id_tde) }}"
                                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-bold transition-colors hover:opacity-80"
                                        style="border-color:var(--border-color);color:var(--text-main);">
                                        <i class="fas fa-download text-[11px]"></i> Descargar plantilla
                                    </a>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('admin.deportes.torneos.delegaciones.importar', $torneo->id_tde) }}" enctype="multipart/form-data" class="p-4 space-y-4">
                                @csrf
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
                                        <input id="nombre_equipo_delegacion" type="text" name="nombre_equipo_etd" maxlength="150" required value="{{ old('nombre_equipo_etd') }}"
                                            placeholder="Ej. Selección UTEQ Fútbol Sala"
                                            class="w-full rounded-xl border px-3 py-2 text-sm" style="{{ $estiloCampo }}">
                                    </div>
                                    <div>
                                        <label for="archivo_delegacion" class="mb-1 block text-xs font-bold" style="color:var(--text-main);">Archivo Excel / CSV (.xlsx, .xls, .csv) <span class="text-red-600">*</span></label>
                                        <input id="archivo_delegacion" type="file" name="archivo" accept=".xlsx,.xls,.csv" required
                                            class="w-full rounded-xl border px-3 py-1.5 text-sm" style="{{ $estiloCampo }}">
                                    </div>
                                </div>

                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="text-[11px]" style="color:var(--text-muted);">
                                        Columnas esperadas: <code>cedula, nombre, segundo_nombre, apellido, segundo_apellido, genero, fecha_nacimiento, telefono, email, carrera</code>.
                                    </p>
                                    <button type="submit" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-red-800 px-4 py-2 text-sm font-extrabold text-white shadow hover:bg-red-900">
                                        <i class="fas fa-file-import text-xs"></i> Importar delegación
                                    </button>
                                </div>
                            </form>
                        </div>
                        @endcanRoute
                    @endif

                    <div class="rounded-2xl border shadow-sm" style="background-color:var(--bg-card);border-color:var(--border-color);">
                        <div class="border-b p-4" style="border-color:var(--border-color);">
                            <h3 class="text-lg font-extrabold" style="color:var(--text-main);"><i class="fas fa-shield-alt mr-1" style="color:var(--color-primary);"></i> Equipos</h3>
                        </div>

                        @if ($vigente)
                            @canRoute('admin.deportes.torneos.equipos.store')
                            <form method="POST" action="{{ route('admin.deportes.torneos.equipos.store', $torneo->id_tde) }}" class="flex flex-col gap-2 border-b p-4 sm:flex-row" style="border-color:var(--border-color);">
                                @csrf
                                <input type="text" name="nombre_equipo_etd" maxlength="150" required value="{{ old('nombre_equipo_etd') }}" placeholder="Nombre del equipo"
                                    class="flex-1 rounded-xl border px-3 py-2 text-sm" style="{{ $estiloCampo }}">
                                <select name="prg_id" class="rounded-xl border px-3 py-2 text-sm sm:w-64" style="{{ $estiloCampo }}">
                                    <option value="">Sin PNF (equipo libre)</option>
                                    @foreach ($programas as $programa)
                                        <option value="{{ $programa->id_prg }}" @selected((string) old('prg_id') === (string) $programa->id_prg)>{{ $programa->nombre_prg }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 px-4 py-2 text-sm font-extrabold text-white hover:bg-red-900">
                                    <i class="fas fa-plus text-xs"></i> Agregar equipo
                                </button>
                            </form>
                            @endcanRoute
                        @endif

                        <div class="divide-y" style="border-color:var(--border-color);">
                            @forelse ($torneo->equipos as $equipo)
                                <div class="p-4 space-y-3">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="font-bold" style="color:var(--text-main);">{{ $equipo->nombre_equipo_etd }}</p>
                                                @if ($equipo->universidad)
                                                    <span class="rounded-md bg-sky-100 px-2 py-0.5 text-[10px] font-extrabold uppercase text-sky-800 dark:bg-sky-950/50 dark:text-sky-300">
                                                        <i class="fas fa-university mr-1"></i> {{ $equipo->universidad->siglas_uni ?: $equipo->universidad->nombre_uni }}
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-xs" style="color:var(--text-muted);">
                                                {{ $equipo->programa?->nombre_prg ?? ($equipo->universidad ? $equipo->universidad->nombre_uni : 'Sin PNF') }}
                                                · {{ \App\Models\Deporte\EquipoTorneo::ESTADOS[$equipo->estado_etd] ?? $equipo->estado_etd }}
                                                · {{ $equipo->integrantes->count() }} integrantes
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
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-bold text-red-700 hover:bg-red-50">
                                                    <i class="fas fa-trash-alt text-[10px]"></i> Eliminar equipo
                                                </button>
                                            </form>
                                            @endcanRoute
                                        @endif
                                    </div>

                                    <ul class="flex flex-wrap gap-2">
                                        @foreach ($equipo->integrantes as $integrante)
                                            @php $infoExterno = $externosPorPersona->get($integrante->per_id); @endphp
                                            <li class="inline-flex items-center gap-2 rounded-lg border px-2.5 py-1 text-xs" style="border-color:var(--border-color);color:var(--text-main);">
                                                <span class="font-semibold">{{ trim(($integrante->persona?->nombres_per ?? '') . ' ' . ($integrante->persona?->apellidos_per ?? '')) }}</span>
                                                <span style="color:var(--text-muted);">{{ $integrante->persona?->cedula_per }}</span>
                                                @if ($infoExterno?->universidad)
                                                    <span class="rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-bold text-sky-700 dark:bg-sky-950/40 dark:text-sky-300" title="{{ $infoExterno->carrera_externa_pue }}">
                                                        {{ $infoExterno->universidad->siglas_uni ?: 'Ext.' }}
                                                    </span>
                                                @endif
                                                @if ($vigente)
                                                    @canRoute('admin.deportes.torneos.integrantes.destroy')
                                                    <form method="POST" action="{{ route('admin.deportes.torneos.integrantes.destroy', $integrante->id_ied) }}" class="inline"
                                                        data-confirmar="¿Quitar al integrante?" data-confirmar-boton="Sí, quitar">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-600 hover:text-red-800" title="Quitar"><i class="fas fa-times"></i></button>
                                                    </form>
                                                    @endcanRoute
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>

                                    @if ($vigente)
                                        @canRoute('admin.deportes.torneos.integrantes.store')
                                        <form method="POST" action="{{ route('admin.deportes.torneos.integrantes.store', $equipo->id_etd) }}" class="flex flex-col gap-2 sm:flex-row">
                                            @csrf
                                            <input type="text" name="cedula" maxlength="2000" required placeholder="Cédula (o varias separadas por coma)"
                                                class="w-full rounded-xl border px-3 py-1.5 text-sm sm:w-80" style="{{ $estiloCampo }}">
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-xl border px-3 py-1.5 text-xs font-bold" style="border-color:var(--border-color);color:var(--text-main);">
                                                <i class="fas fa-user-plus text-[10px]"></i> Agregar
                                            </button>
                                        </form>
                                        @endcanRoute
                                    @endif
                                </div>
                            @empty
                                <p class="p-6 text-center text-sm" style="color:var(--text-muted);">Todavía no hay equipos. Escribe el nombre del primero arriba y pulsa "Agregar equipo" o importa una delegación visitante.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('admin.deportes.partials.confirmar')
</x-app-layout>
