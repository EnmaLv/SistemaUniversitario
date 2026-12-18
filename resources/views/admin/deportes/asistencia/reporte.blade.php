@php
    $actividad = $bloque->calendario;
    $torneo = $bloque->torneos->sortByDesc('id_tde')->first();
    $fecha = $sesion->fecha_sad;
    $tituloActividad = $torneo?->nombre_tde ?? $actividad?->nombre_acb;
    $rutaVolver = $torneo
        ? route('admin.deportes.torneos.show', $torneo->id_tde)
        : ($actividad ? route('admin.deportes.calendarios.show', $actividad->id_acb) : route('admin.deportes.asistencia.index'));
    $textoVolver = $torneo
        ? 'Volver al torneo'
        : ($actividad ? 'Volver a la actividad' : 'Volver a la lista de eventos');
    $nombrePersona = fn ($fila) => $fila->persona ? trim($fila->persona->nombres_per . ' ' . $fila->persona->apellidos_per) : 'Persona eliminada';

    $filasUnificadas = collect();
    foreach ($reporte['presentes'] as $f) {
        $filasUnificadas->push([
            'nombre' => $nombrePersona($f),
            'cedula' => $f->persona?->cedula_per ?? '—',
            'tipo'   => 'presente',
            'label'  => 'Presente',
        ]);
    }
    if ($reporte['usa_inscritos']) {
        foreach ($reporte['inasistentes'] as $f) {
            $filasUnificadas->push([
                'nombre' => $nombrePersona($f),
                'cedula' => $f->persona?->cedula_per ?? '—',
                'tipo'   => 'inasistente',
                'label'  => $reporte['cerrada'] ? 'Inasistente' : 'Pendiente',
            ]);
        }
        foreach ($reporte['no_inscritos'] as $f) {
            $filasUnificadas->push([
                'nombre' => $nombrePersona($f),
                'cedula' => $f->persona?->cedula_per ?? '—',
                'tipo'   => 'no_inscrito',
                'label'  => 'Sin inscripción',
            ]);
        }
    }
@endphp
<x-app-layout>

    @include('components.alert')

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]" x-data="{ estadoFiltro: 'todos', buscar: '' }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="flex flex-wrap items-center gap-3 text-xs font-semibold" style="color:var(--text-muted);">
                <a href="{{ $rutaVolver }}" class="inline-flex items-center gap-1.5 transition-opacity hover:opacity-75">
                    <i class="fas fa-arrow-left text-[10px]"></i> {{ $textoVolver }}
                </a>
                @if ($rutaVolver !== route('admin.deportes.asistencia.index'))
                    <span class="opacity-40">·</span>
                    <a href="{{ route('admin.deportes.asistencia.index') }}" class="transition-opacity hover:opacity-75">
                        Lista de eventos
                    </a>
                @endif
            </div>

            <div class="mt-2 mb-6 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">Reporte de asistencia</h1>
                        @if ($reporte['cerrada'])
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">Cerrada</span>
                        @else
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">Abierta</span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm" style="color:var(--text-muted);">
                        {{ $tituloActividad }} · {{ $bloque->actividad?->nombre_acd }} · {{ $bloque->espacio?->nombre_epd }} ·
                        {{ \App\Models\Deporte\DeporteCalendario::DIAS_LEGIBLES[\App\Models\Deporte\DeporteCalendario::diaDeFecha($fecha)] }} {{ $fecha->format('d/m/Y') }} · {{ $bloque->horas() }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @canRoute('admin.deportes.asistencia.show')
                    <a href="{{ route('admin.deportes.asistencia.show', $sesion->id_sad) }}"
                        class="inline-flex items-center gap-2 rounded-xl {{ $reporte['cerrada'] ? 'border' : 'bg-red-800 text-white hover:bg-red-900' }} px-3.5 py-2.5 text-sm font-bold transition-colors"
                        style="{{ $reporte['cerrada'] ? 'background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);' : '' }}">
                        <i class="fas fa-clipboard-check text-xs"></i> {{ $reporte['cerrada'] ? 'Ver pase de lista' : 'Seguir marcando' }}
                    </a>
                    @endcanRoute

                    @if ($actividad?->esRecurrente())
                        @canRoute('admin.deportes.asistencia.historial')
                        <a href="{{ route('admin.deportes.asistencia.historial', $actividad->id_acb) }}"
                            class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors hover:opacity-80"
                            style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                            <i class="fas fa-chart-bar text-xs text-sky-600 dark:text-sky-400"></i> Historial
                        </a>
                        @endcanRoute
                    @endif

                    @canRoute('admin.deportes.asistencia.reporte_pdf')
                    <a href="{{ route('admin.deportes.asistencia.reporte_pdf', $sesion->id_sad) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors hover:opacity-80"
                        style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                        <i class="fas fa-file-pdf text-xs text-rose-600 dark:text-rose-400"></i> Descargar PDF
                    </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Franja compacta de resumen --}}
            <div class="mb-6 rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="grid grid-cols-1 divide-y sm:grid-cols-{{ $reporte['usa_inscritos'] ? '3' : '1' }} sm:divide-y-0 sm:divide-x" style="border-color:var(--border-color);">
                    <div class="p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">
                            {{ $actividad?->esTorneo() ? 'Integrantes presentes' : ($reporte['usa_inscritos'] ? 'Inscritos presentes' : 'Presentes') }}
                        </p>
                        <p class="mt-1 text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ $reporte['presentes']->count() }}</p>
                    </div>
                    @if ($reporte['usa_inscritos'])
                        <div class="p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">
                                {{ $reporte['cerrada'] ? 'Inasistentes' : 'Pendientes sin marcar' }}
                            </p>
                            <p class="mt-1 text-2xl font-black text-rose-600 dark:text-rose-400">{{ $reporte['inasistentes']->count() }}</p>
                        </div>
                        <div class="p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">
                                {{ $actividad?->esTorneo() ? 'Sin equipo asignado' : 'Asistieron sin inscripción' }}
                            </p>
                            <p class="mt-1 text-2xl font-black text-amber-600 dark:text-amber-400">{{ $reporte['no_inscritos']->count() }}</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Tabla unificada con filtro por estado y búsqueda --}}
            <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="flex flex-col gap-3 border-b px-4 py-3 sm:flex-row sm:items-center sm:justify-between" style="border-color:var(--border-color);">
                    <div class="flex flex-wrap items-center gap-1">
                        <button type="button" @click="estadoFiltro = 'todos'"
                            class="rounded-lg px-3 py-1.5 text-xs font-extrabold transition-colors"
                            :class="estadoFiltro === 'todos' ? 'bg-red-800 text-white' : ''"
                            :style="estadoFiltro !== 'todos' ? 'color:var(--text-muted);' : ''">
                            Todos ({{ $filasUnificadas->count() }})
                        </button>
                        <button type="button" @click="estadoFiltro = 'presente'"
                            class="rounded-lg px-3 py-1.5 text-xs font-extrabold transition-colors"
                            :class="estadoFiltro === 'presente' ? 'bg-emerald-700 text-white' : ''"
                            :style="estadoFiltro !== 'presente' ? 'color:var(--text-muted);' : ''">
                            Presentes ({{ $reporte['presentes']->count() }})
                        </button>
                        @if ($reporte['usa_inscritos'])
                            <button type="button" @click="estadoFiltro = 'inasistente'"
                                class="rounded-lg px-3 py-1.5 text-xs font-extrabold transition-colors"
                                :class="estadoFiltro === 'inasistente' ? 'bg-rose-700 text-white' : ''"
                                :style="estadoFiltro !== 'inasistente' ? 'color:var(--text-muted);' : ''">
                                {{ $reporte['cerrada'] ? 'Inasistentes' : 'Pendientes' }} ({{ $reporte['inasistentes']->count() }})
                            </button>
                            <button type="button" @click="estadoFiltro = 'no_inscrito'"
                                class="rounded-lg px-3 py-1.5 text-xs font-extrabold transition-colors"
                                :class="estadoFiltro === 'no_inscrito' ? 'bg-amber-600 text-white' : ''"
                                :style="estadoFiltro !== 'no_inscrito' ? 'color:var(--text-muted);' : ''">
                                Sin inscripción ({{ $reporte['no_inscritos']->count() }})
                            </button>
                        @endif
                    </div>

                    <div class="relative sm:w-64">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <i class="fas fa-search text-xs"></i>
                        </span>
                        <input type="text" x-model="buscar" placeholder="Buscar por nombre o cédula..."
                            class="w-full rounded-xl border py-1.5 pl-8 pr-3 text-xs"
                            style="background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b text-[12px] font-black uppercase tracking-wider" style="border-color:var(--border-color);color:var(--text-muted);">
                                <th class="px-5 py-3 w-36">Cédula</th>
                                <th class="px-5 py-3">Participante</th>
                                <th class="px-5 py-3 text-right">Condición</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y text-sm" style="border-color:var(--border-color);">
                            @forelse ($filasUnificadas as $fila)
                                @php
                                    $badgeClass = match ($fila['tipo']) {
                                        'presente'    => 'border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
                                        'inasistente' => 'border border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300',
                                        default       => 'border border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
                                    };
                                    $textoBusqueda = mb_strtolower($fila['nombre'] . ' ' . $fila['cedula']);
                                @endphp
                                <tr x-show="(estadoFiltro === 'todos' || estadoFiltro === '{{ $fila['tipo'] }}') && (buscar.trim() === '' || @js($textoBusqueda).includes(buscar.trim().toLowerCase()))"
                                    class="transition-colors hover:bg-black/[0.02] dark:hover:bg-white/[0.02]">
                                    <td class="px-5 py-3 whitespace-nowrap font-mono text-xs" style="color:var(--text-muted);">{{ $fila['cedula'] }}</td>
                                    <td class="px-5 py-3 font-semibold" style="color:var(--text-main);">{{ $fila['nombre'] }}</td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        <span class="inline-flex rounded-lg px-2.5 py-0.5 text-[11px] font-bold {{ $badgeClass }}">{{ $fila['label'] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-5 py-10 text-center text-sm" style="color:var(--text-muted);">
                                        No hay registros de asistencia para esta sesión.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
