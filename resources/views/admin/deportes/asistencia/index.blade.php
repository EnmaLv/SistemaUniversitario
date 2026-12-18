@php
    $estiloCampo = 'background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);';
    $porDia = $eventos->groupBy(fn ($evento) => $evento->fecha->toDateString());
    $nombreDia = function ($fecha) use ($hoy) {
        $fecha = \Carbon\Carbon::parse($fecha);
        $texto = \App\Models\Deporte\DeporteCalendario::DIAS_LEGIBLES[\App\Models\Deporte\DeporteCalendario::diaDeFecha($fecha)] . ' ' . $fecha->format('d/m/Y');

        if ($fecha->equalTo($hoy)) {
            return 'Hoy, ' . $texto;
        }

        return $fecha->equalTo($hoy->copy()->subDay()) ? 'Ayer, ' . $texto : $texto;
    };
@endphp
<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Tomar asistencia
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Elige el evento de la lista y marca a los presentes por cédula. Puedes registrarla el mismo día o días después.
                    </p>
                </div>
            </div>

            @include('admin.deportes.partials.errores')

            {{-- Card de Buscador y Filtro por fecha --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-4">
                <form method="GET" action="{{ route('admin.deportes.asistencia.index') }}"
                    class="flex flex-col lg:flex-row lg:items-end gap-3">
                    <div class="flex-1">
                        <label for="q" class="block text-[11px] font-black uppercase tracking-wider mb-1.5 ml-1 text-gray-500 dark:text-gray-400">Buscar</label>
                        <div class="relative w-full">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                <i class="fas fa-search text-sm"></i>
                            </div>
                            <input id="q" type="text" name="q" value="{{ $buscar }}"
                                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-sky-500 transition-all"
                                placeholder="Nombre de la actividad, deporte, cancha o sección">
                        </div>
                    </div>
                    <div>
                        <label for="fecha" class="block text-[11px] font-black uppercase tracking-wider mb-1.5 ml-1 text-gray-500 dark:text-gray-400">¿Fue en otra fecha?</label>
                        <input id="fecha" type="date" name="fecha" max="{{ $hoy->format('Y-m-d') }}" value="{{ $fecha?->format('Y-m-d') }}"
                            class="w-full sm:w-48 rounded-xl border px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-sky-500 transition-all"
                            style="{{ $estiloCampo }}">
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-search text-xs"></i>
                            <span>Buscar</span>
                        </button>
                        @if ($buscar !== '' || $fecha)
                            <a href="{{ route('admin.deportes.asistencia.index') }}"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                                <i class="fas fa-times text-xs"></i>
                                <span>Limpiar</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <p class="mb-3 text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                {{ $fecha ? 'Eventos del ' . $fecha->format('d/m/Y') : 'Eventos de hoy y de los últimos ' . $dias . ' días' }}
            </p>

            @forelse ($porDia as $dia => $lista)
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="mb-5 rounded-2xl border shadow-sm overflow-hidden">
                    <div class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 px-6 py-3.5 text-[13px] font-black uppercase tracking-wider"
                        style="color: var(--text-main);">
                        {{ $nombreDia($dia) }}
                    </div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-800/60">
                        @foreach ($lista as $evento)
                            @php $estadoEvento = \App\Support\Deportes\ServicioEventos::estadoDe($evento); @endphp
                            <div class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold" style="color: var(--text-main);">
                                        {{ $evento->nombre }}
                                        @if ($evento->torneo)
                                            <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-900 text-[10px] font-black uppercase">Torneo</span>
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">
                                        <i class="fas fa-futbol text-[11px]"></i> {{ $evento->disciplina }}
                                        · <i class="fas fa-map-marker-alt text-[11px]"></i> {{ $evento->espacio }}
                                        · <i class="far fa-clock text-[11px]"></i> {{ $evento->horas }}
                                        @if ($evento->seccion)
                                            · Sección {{ $evento->seccion }}
                                        @endif
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-3">
                                    @if ($estadoEvento === 'cerrada')
                                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-[10px] font-black uppercase tracking-wide text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                            <i class="fas fa-lock text-[9px]"></i> Cerrada · {{ $evento->sesion->presentes_count }} presentes
                                        </span>
                                        @canRoute('admin.deportes.asistencia.reporte')
                                        <a href="{{ route('admin.deportes.asistencia.reporte', $evento->sesion->id_sad) }}"
                                            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-xs shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                                            <i class="fas fa-list text-[10px]"></i> Ver reporte
                                        </a>
                                        @endcanRoute
                                    @elseif ($estadoEvento === 'abierta')
                                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-1 text-[10px] font-black uppercase tracking-wide text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                            <i class="fas fa-pen text-[9px]"></i> En curso · {{ $evento->sesion->presentes_count }} presentes
                                        </span>
                                        @canRoute('admin.deportes.asistencia.show')
                                        <a href="{{ route('admin.deportes.asistencia.show', $evento->sesion->id_sad) }}"
                                            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-xs shadow-md active:scale-95 transition-all">
                                            <i class="fas fa-pen text-[10px]"></i> Continuar
                                        </a>
                                        @endcanRoute
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-gray-100 px-3 py-1 text-[10px] font-black uppercase tracking-wide text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                            <i class="fas fa-circle text-[8px]"></i> Sin tomar
                                        </span>
                                        @canRoute('admin.deportes.asistencia.store')
                                        <form method="POST" action="{{ route('admin.deportes.asistencia.store') }}">
                                            @csrf
                                            <input type="hidden" name="hde_id" value="{{ $evento->bloque->id_hde }}">
                                            <input type="hidden" name="fecha" value="{{ $evento->fecha->format('Y-m-d') }}">
                                            <button type="submit"
                                                class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-xs shadow-md active:scale-95 transition-all">
                                                <i class="fas fa-clipboard-check text-[10px]"></i> Tomar asistencia
                                            </button>
                                        </form>
                                        @endcanRoute
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border shadow-sm p-12 text-center text-gray-400 dark:text-gray-500">
                    <i class="fas fa-calendar-times text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                    <p class="text-xs font-bold uppercase tracking-wider">No hay eventos {{ $fecha ? 'el ' . $fecha->format('d/m/Y') : 'en estos días' }}{{ $buscar !== '' ? ' que coincidan con "' . $buscar . '"' : '' }}.</p>
                    <p class="mt-1 text-xs font-medium">Si el evento fue antes, elige su fecha en "¿Fue en otra fecha?". Si no existe, primero créalo en "Actividades y jornadas" o en "Torneos".</p>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
