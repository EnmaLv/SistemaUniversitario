@php
    $etiquetaFecha = fn ($fecha) => \App\Models\Deporte\DeporteCalendario::DIAS_LEGIBLES[\App\Models\Deporte\DeporteCalendario::diaDeFecha($fecha)] . ' ' . \Carbon\Carbon::parse($fecha)->format('d/m/Y');
    $bloquesActivos = $bloques->where('estado_bab', '!=', \App\Models\Deporte\DeporteHorario::ESTADO_CANCELADO);
    $totalInscritos = $bloques->sum('inscritos_count');
    $coordinadorNombre = trim(($actividad->coordinador?->persona?->nombres_per ?? '') . ' ' . ($actividad->coordinador?->persona?->apellidos_per ?? '')) ?: '—';
@endphp
<x-app-layout>

    @include('components.alert')

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]" x-data="{ tab: 'bloques' }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <a href="{{ route('admin.deportes.calendarios.index') }}"
                class="inline-flex items-center gap-2 text-xs font-semibold transition-opacity hover:opacity-75"
                style="color:var(--text-muted);">
                <i class="fas fa-arrow-left text-[10px]"></i> Volver a actividades
            </a>

            <div class="mt-2 mb-6 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">
                            {{ $actividad->nombre_acb }}
                        </h1>
                        @if (! $actividad->estaActiva())
                            <span class="rounded-full bg-gray-200 px-2.5 py-0.5 text-[11px] font-bold text-gray-600 dark:bg-gray-800 dark:text-gray-400">Cancelada</span>
                        @endif
                        @if ($actividad->publicar_homepage_acb)
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> En Homepage
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm" style="color:var(--text-muted);">
                        {{ $actividad->tipoLegible() }}
                        @if ($actividad->tipoActividad)
                            · {{ $actividad->tipoActividad->nombre_tab }}
                        @endif
                        · {{ $actividad->con_inscripcion_acb ? 'Con inscripción' : 'Abierta, sin inscripción' }}
                        @if ($actividad->seccionLegible())
                            · Sección {{ $actividad->seccionLegible() }}
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @canRoute('admin.deportes.calendarios.cartel_pdf')
                    <a href="{{ route('admin.deportes.calendarios.cartel_pdf', $actividad->id_acb) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors hover:opacity-80"
                        style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                        <i class="fas fa-file-pdf text-xs text-rose-600 dark:text-rose-400"></i> Cartel PDF
                    </a>
                    @endcanRoute

                    @if ($actividad->esRecurrente())
                        @canRoute('admin.deportes.asistencia.historial')
                        <a href="{{ route('admin.deportes.asistencia.historial', $actividad->id_acb) }}"
                            class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors hover:opacity-80"
                            style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                            <i class="fas fa-chart-bar text-xs text-sky-600 dark:text-sky-400"></i> Historial
                        </a>
                        @endcanRoute
                    @endif

                    @if ($actividad->estaActiva())
                        @canRoute('admin.deportes.calendarios.edit')
                        <a href="{{ route('admin.deportes.calendarios.edit', $actividad->id_acb) }}"
                            class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors hover:opacity-80"
                            style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                            <i class="fas fa-edit text-xs text-amber-600 dark:text-amber-400"></i> Editar
                        </a>
                        @endcanRoute

                        @canRoute('admin.deportes.calendarios.destroy')
                        <form method="POST" action="{{ route('admin.deportes.calendarios.destroy', $actividad->id_acb) }}"
                            data-confirmar="¿Cancelar esta actividad?" data-confirmar-texto="Los espacios quedarán libres. El historial de asistencia se conserva." data-confirmar-boton="Sí, cancelar">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl border border-rose-200 px-3.5 py-2.5 text-sm font-bold text-rose-700 transition-colors hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                style="background-color:var(--bg-card);">
                                <i class="fas fa-ban text-xs"></i> Cancelar
                            </button>
                        </form>
                        @endcanRoute
                    @else
                        @canRoute('admin.deportes.calendarios.activar')
                        <form method="POST" action="{{ route('admin.deportes.calendarios.activar', $actividad->id_acb) }}">
                            @csrf
                            @method('PUT')
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 px-3.5 py-2.5 text-sm font-bold text-emerald-700 transition-colors hover:bg-emerald-50 dark:border-emerald-900/50 dark:text-emerald-400 dark:hover:bg-emerald-950/40"
                                style="background-color:var(--bg-card);">
                                <i class="fas fa-undo text-xs"></i> Reactivar
                            </button>
                        </form>
                        @endcanRoute
                    @endif
                </div>
            </div>

            @include('admin.deportes.partials.errores')

            {{-- Franja compacta de resumen --}}
            <div class="mb-6 rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="grid grid-cols-1 divide-y sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x" style="border-color:var(--border-color);">
                    <div class="p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Cuándo</p>
                        <p class="mt-1 text-sm font-bold" style="color:var(--text-main);">{{ $actividad->descripcionCuando() }}</p>
                        <p class="mt-0.5 text-xs" style="color:var(--text-muted);">{{ $totalFechas }} {{ $totalFechas === 1 ? 'evento programado' : 'eventos programados' }}</p>
                    </div>

                    <div class="p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Sede y lapso</p>
                        <p class="mt-1 text-sm font-bold" style="color:var(--text-main);">{{ $actividad->sede?->nombre_sed ?? '—' }}</p>
                        <p class="mt-0.5 text-xs" style="color:var(--text-muted);">{{ $actividad->lapso?->codigo_laa ?? 'Sin lapso asignado' }}</p>
                    </div>

                    <div class="p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Alcance</p>
                        <p class="mt-1 text-sm font-bold" style="color:var(--text-main);">{{ $actividad->alcanceLegible() }}</p>
                        <p class="mt-0.5 text-xs" style="color:var(--text-muted);">{{ $actividad->publicar_homepage_acb ? 'Visible en página principal' : 'Solo uso interno' }}</p>
                    </div>

                    <div class="p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Participación</p>
                        <p class="mt-1 text-sm font-bold" style="color:var(--text-main);">
                            {{ $bloques->count() }} {{ $bloques->count() === 1 ? 'bloque' : 'bloques' }}
                            @if ($actividad->con_inscripcion_acb)
                                · {{ $totalInscritos }} inscritos
                            @endif
                        </p>
                        <p class="mt-0.5 text-xs" style="color:var(--text-muted);">Coord.: {{ $coordinadorNombre }}</p>
                    </div>
                </div>

                @if ($actividad->descripcion_acb)
                    <div class="border-t px-4 py-2.5 text-xs" style="border-color:var(--border-color);color:var(--text-muted);">
                        {{ $actividad->descripcion_acb }}
                    </div>
                @endif
            </div>

            {{-- Pestañas de gestión --}}
            <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="flex items-center gap-1 border-b px-4 pt-3" style="border-color:var(--border-color);">
                    <button type="button" @click="tab = 'bloques'"
                        class="relative px-4 py-2.5 text-sm font-bold transition-colors border-b-2 -mb-px"
                        :class="tab === 'bloques' ? 'border-red-800 text-red-800 dark:border-red-400 dark:text-red-400' : 'border-transparent hover:opacity-80'"
                        :style="tab !== 'bloques' ? 'color:var(--text-muted);' : ''">
                        Bloques{{ $actividad->con_inscripcion_acb ? ' e inscripciones' : '' }}
                        <span class="ml-1.5 rounded-full px-2 py-0.5 text-[11px] font-bold" style="background-color:var(--input-bg);color:var(--text-muted);">{{ $bloques->count() }}</span>
                    </button>

                    <button type="button" @click="tab = 'asistencia'"
                        class="relative px-4 py-2.5 text-sm font-bold transition-colors border-b-2 -mb-px"
                        :class="tab === 'asistencia' ? 'border-red-800 text-red-800 dark:border-red-400 dark:text-red-400' : 'border-transparent hover:opacity-80'"
                        :style="tab !== 'asistencia' ? 'color:var(--text-muted);' : ''">
                        Sesiones y asistencia
                        <span class="ml-1.5 rounded-full px-2 py-0.5 text-[11px] font-bold" style="background-color:var(--input-bg);color:var(--text-muted);">{{ count($pasadas) }}</span>
                    </button>
                </div>

                {{-- Tab 1: Bloques --}}
                <div x-show="tab === 'bloques'" class="divide-y" style="border-color:var(--border-color);">
                    @forelse ($bloques as $bloque)
                        <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-bold" style="color:var(--text-main);">
                                        {{ $bloque->actividad?->nombre_acd ?? 'Disciplina' }} · {{ $bloque->espacio?->nombre_epd ?? 'Espacio' }}
                                    </p>
                                    @if ($bloque->estado_bab === \App\Models\Deporte\DeporteHorario::ESTADO_CANCELADO)
                                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950/50 dark:text-rose-300">Cancelado</span>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs" style="color:var(--text-muted);">
                                    {{ $bloque->horas() }}
                                    @if ($actividad->con_inscripcion_acb)
                                        · <strong style="color:var(--text-main);">{{ $bloque->inscritos_count }}</strong>
                                        {{ $bloque->cupo_maximo_bab !== null ? 'de ' . $bloque->cupo_maximo_bab . ' cupos' : 'inscritos (sin límite)' }}
                                    @endif
                                </p>
                            </div>

                            @if ($actividad->con_inscripcion_acb && $bloque->estaActivo())
                                @canRoute('admin.deportes.inscripciones.index')
                                <a href="{{ route('admin.deportes.inscripciones.index', ['hde_id' => $bloque->id_bab]) }}"
                                    class="inline-flex shrink-0 items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold transition-colors hover:opacity-80"
                                    style="border-color:var(--border-color);color:var(--text-main);">
                                    <i class="fas fa-users text-[11px] text-sky-600 dark:text-sky-400"></i> Gestionar inscritos
                                </a>
                                @endcanRoute
                            @endif
                        </div>
                    @empty
                        <div class="p-8 text-center">
                            <p class="text-sm font-semibold" style="color:var(--text-main);">Esta actividad no tiene bloques asignados</p>
                            <p class="mt-1 text-xs" style="color:var(--text-muted);">Edita la actividad para configurar al menos una disciplina, espacio y horario.</p>
                        </div>
                    @endforelse
                </div>

                {{-- Tab 2: Sesiones y asistencia --}}
                <div x-show="tab === 'asistencia'" x-cloak>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm" style="color:var(--text-main);">
                            @if (count($pasadas) > 0)
                                <thead>
                                    <tr class="border-b text-[11px] font-bold uppercase tracking-wider" style="border-color:var(--border-color);color:var(--text-muted);background-color:var(--input-bg);">
                                        <th class="px-4 py-2.5">Fecha</th>
                                        <th class="px-4 py-2.5">Bloque</th>
                                        <th class="px-4 py-2.5">Estado</th>
                                        <th class="px-4 py-2.5 text-right">Acción</th>
                                    </tr>
                                </thead>
                            @endif
                            <tbody class="divide-y" style="border-color:var(--border-color);">
                                @forelse ($pasadas as $fecha)
                                    @foreach ($bloquesActivos as $bloque)
                                        @php $sesion = $sesiones[$bloque->id_bab . '|' . $fecha] ?? null; @endphp
                                        <tr class="transition-colors hover:bg-black/[0.02] dark:hover:bg-white/[0.02]">
                                            <td class="px-4 py-3 whitespace-nowrap font-semibold">{{ $etiquetaFecha($fecha) }}</td>
                                            <td class="px-4 py-3 text-xs" style="color:var(--text-muted);">
                                                <span class="font-semibold" style="color:var(--text-main);">{{ $bloque->actividad?->nombre_acd }}</span>
                                                · {{ $bloque->horas() }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                @if (! $sesion)
                                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold" style="background-color:var(--input-bg);color:var(--text-muted);">Sin tomar</span>
                                                @elseif ($sesion->cerrada_sab)
                                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">Cerrada · {{ $sesion->presentes_count }} presentes</span>
                                                @else
                                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">Abierta · {{ $sesion->presentes_count }} presentes</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                @if ($sesion)
                                                    @canRoute('admin.deportes.asistencia.show')
                                                    <a href="{{ route($sesion->cerrada_sab ? 'admin.deportes.asistencia.reporte' : 'admin.deportes.asistencia.show', $sesion->id_sab) }}"
                                                        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-bold transition-colors hover:opacity-80"
                                                        style="border-color:var(--border-color);color:var(--color-primary);">
                                                        {{ $sesion->cerrada_sab ? 'Ver reporte' : 'Continuar' }}
                                                    </a>
                                                    @endcanRoute
                                                @elseif ($actividad->estaActiva())
                                                    @canRoute('admin.deportes.asistencia.store')
                                                    <form method="POST" action="{{ route('admin.deportes.asistencia.store') }}" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="hde_id" value="{{ $bloque->id_bab }}">
                                                        <input type="hidden" name="fecha" value="{{ $fecha }}">
                                                        <button type="submit"
                                                            class="inline-flex items-center gap-1.5 rounded-lg bg-red-800 px-2.5 py-1 text-xs font-bold text-white transition-colors hover:bg-red-900">
                                                            Tomar asistencia
                                                        </button>
                                                    </form>
                                                    @endcanRoute
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                @empty
                                    <tr>
                                        <td class="px-4 py-8 text-center">
                                            <p class="text-sm font-semibold" style="color:var(--text-main);">Sin sesiones realizadas todavía</p>
                                            <p class="mt-1 text-xs" style="color:var(--text-muted);">El día del evento aparecerá aquí para registrar la asistencia.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($proximas !== [])
                        <div class="border-t p-4" style="border-color:var(--border-color);">
                            <p class="mb-2 text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Próximas fechas</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($proximas as $proxima)
                                    <span class="rounded-lg border px-2.5 py-1 text-xs font-medium" style="border-color:var(--border-color);color:var(--text-main);">
                                        {{ $etiquetaFecha($proxima) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @include('admin.deportes.partials.confirmar')
</x-app-layout>
