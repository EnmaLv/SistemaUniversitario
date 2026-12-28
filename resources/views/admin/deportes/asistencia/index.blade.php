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
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]" x-data="{ estadoFiltro: 'todos' }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Tomar asistencia
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium" style="color: var(--text-muted);">
                        Selecciona un evento para pasar lista o consultar el reporte de asistencia.
                    </p>
                </div>

                <div class="flex flex-wrap sm:inline-flex w-full sm:w-auto gap-1 rounded-xl border p-1 shadow-sm" style="background-color: var(--bg-card); border-color: var(--border-color);">
                    @foreach (['todos' => 'Todos', 'pendiente' => 'Sin tomar', 'abierta' => 'En curso', 'cerrada' => 'Cerradas'] as $valor => $etiqueta)
                        <button type="button" @click="estadoFiltro = '{{ $valor }}'"
                            :class="estadoFiltro === '{{ $valor }}' ? 'bg-red-800 text-white shadow' : ''"
                            class="flex-1 sm:flex-initial min-h-[38px] rounded-lg px-2.5 sm:px-3 py-1.5 text-xs font-extrabold transition-all whitespace-nowrap"
                            :style="estadoFiltro === '{{ $valor }}' ? '' : 'color: var(--text-main);'">
                            {{ $etiqueta }}
                        </button>
                    @endforeach
                </div>
            </div>

            @include('admin.deportes.partials.errores')

            {{-- Buscador y filtro por fecha --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-3 rounded-2xl border shadow-sm mb-5">
                <form method="GET" action="{{ route('admin.deportes.asistencia.index') }}"
                    class="flex flex-col lg:flex-row lg:items-center gap-2.5">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-xs"></i>
                        </div>
                        <input id="q" type="text" name="q" value="{{ $buscar }}"
                            style="{{ $estiloCampo }}"
                            class="w-full pl-9 pr-4 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500 transition-all"
                            placeholder="Buscar actividad, deporte, cancha o sección...">
                    </div>
                    <input id="fecha" type="date" name="fecha" max="{{ $hoy->format('Y-m-d') }}" value="{{ $fecha?->format('Y-m-d') }}"
                        aria-label="Filtrar por fecha"
                        class="w-full sm:w-44 rounded-xl border px-3 py-2 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500 transition-all"
                        style="{{ $estiloCampo }}">
                    <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto">
                        <button type="submit"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 min-h-[40px] px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-sm transition-all">
                            Buscar
                        </button>
                        @if ($buscar !== '' || $fecha)
                            <a href="{{ route('admin.deportes.asistencia.index') }}"
                                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3.5 py-2 rounded-xl border font-bold text-sm transition-all hover:opacity-80"
                                style="border-color:var(--border-color);color:var(--text-main);">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <p class="mb-3 text-xs font-bold uppercase tracking-wider" style="color: var(--text-muted);">
                {{ $fecha ? 'Eventos del ' . $fecha->format('d/m/Y') : 'Hoy y últimos ' . $dias . ' días' }}
            </p>

            @forelse ($porDia as $dia => $lista)
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="mb-4 rounded-2xl border shadow-sm overflow-hidden">
                    <div class="bg-gray-50/50 dark:bg-black/20 border-b px-5 py-2.5 text-xs font-black uppercase tracking-wider"
                        style="border-color: var(--border-color); color: var(--text-muted);">
                        {{ $nombreDia($dia) }}
                    </div>
                    <div class="divide-y" style="border-color: var(--border-color);">
                        @foreach ($lista as $evento)
                            @php
                                $estadoEvento = \App\Support\Deportes\ServicioEventos::estadoDe($evento);
                                $estadoKey = in_array($estadoEvento, ['cerrada', 'abierta'], true) ? $estadoEvento : 'pendiente';
                            @endphp
                            <div x-show="estadoFiltro === 'todos' || estadoFiltro === '{{ $estadoKey }}'"
                                class="flex flex-col gap-3 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-colors">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-bold" style="color: var(--text-main);">{{ $evento->nombre }}</p>
                                        @if ($evento->torneo)
                                            <span class="rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-900 px-2 py-0.5 text-[10px] font-bold uppercase">Torneo</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                        {{ $evento->disciplina }} · {{ $evento->espacio }} · {{ $evento->horas }}
                                        @if ($evento->seccion)
                                            · Sección {{ $evento->seccion }}
                                        @endif
                                    </p>
                                </div>

                                <div class="flex flex-wrap sm:shrink-0 items-center gap-2">
                                    @if ($estadoEvento === 'cerrada')
                                        <span class="rounded-full bg-emerald-100 dark:bg-emerald-950/50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                                            Cerrada · {{ $evento->sesion->presentes_count }} presentes
                                        </span>
                                        @canRoute('admin.deportes.asistencia.reporte')
                                        <a href="{{ route('admin.deportes.asistencia.reporte', $evento->sesion->id_sad) }}"
                                            class="inline-flex items-center justify-center gap-1.5 min-h-[40px] rounded-xl border px-3.5 py-2 text-xs font-bold transition-colors hover:opacity-80"
                                            style="border-color:var(--border-color);color:var(--text-main);">
                                            Ver reporte
                                        </a>
                                        @endcanRoute
                                    @elseif ($estadoEvento === 'abierta')
                                        <span class="rounded-full bg-amber-100 dark:bg-amber-950/50 px-2.5 py-1 text-[11px] font-bold text-amber-700 dark:text-amber-300">
                                            En curso · {{ $evento->sesion->presentes_count }} presentes
                                        </span>
                                        @canRoute('admin.deportes.asistencia.show')
                                        <a href="{{ route('admin.deportes.asistencia.show', $evento->sesion->id_sad) }}"
                                            class="inline-flex items-center justify-center gap-1.5 min-h-[40px] rounded-xl bg-red-800 px-3.5 py-2 text-xs font-bold text-white transition-colors hover:bg-red-900">
                                            Continuar
                                        </a>
                                        @endcanRoute
                                    @else
                                        <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" style="background-color:var(--input-bg);color:var(--text-muted);">
                                            Sin tomar
                                        </span>
                                        @canRoute('admin.deportes.asistencia.store')
                                        <form method="POST" action="{{ route('admin.deportes.asistencia.store') }}">
                                            @csrf
                                            <input type="hidden" name="hde_id" value="{{ $evento->bloque->id_hde }}">
                                            <input type="hidden" name="fecha" value="{{ $evento->fecha->format('Y-m-d') }}">
                                            <button type="submit"
                                                class="inline-flex items-center justify-center gap-1.5 min-h-[40px] rounded-xl bg-red-800 px-3.5 py-2 text-xs font-bold text-white transition-colors hover:bg-red-900">
                                                Tomar asistencia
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
                    class="rounded-2xl border shadow-sm p-10 text-center">
                    <p class="text-sm font-semibold" style="color: var(--text-main);">No hay eventos {{ $fecha ? 'el ' . $fecha->format('d/m/Y') : 'en estos días' }}{{ $buscar !== '' ? ' para «' . $buscar . '»' : '' }}</p>
                    <p class="mt-1 text-xs" style="color: var(--text-muted);">Si el evento ocurrió antes, selecciona su fecha en el filtro superior.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
