@php
    $estiloCampo = 'background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);';
    $anterior = $lunes->copy()->subWeek()->format('Y-m-d');
    $siguiente = $lunes->copy()->addWeek()->format('Y-m-d');
    $filtros = array_filter(['epd_id' => $espacioId]);
    $esSemanaActual = $lunes->isSameDay(\Carbon\Carbon::now()->startOfWeek(\Carbon\Carbon::MONDAY));
    $rangoLegible = $lunes->month === $domingo->month
        ? $lunes->format('d') . ' – ' . $domingo->translatedFormat('d M Y')
        : $lunes->translatedFormat('d M') . ' – ' . $domingo->translatedFormat('d M Y');
    $espaciosPorSede = $espacios->groupBy(fn ($e) => $e->sede?->nombre_sed ?: 'Sin sede');
    $soloOcupadosInicial = $eventos->isNotEmpty() && $filas->count() > 4 && ! $espacioId;
    $diasConEventos = collect($dias)->filter(fn ($d) => ($eventosPorDia[$d['clave']] ?? collect())->isNotEmpty())->values();
    $diaHoy = collect($dias)->firstWhere('hoy', true);
    $diaInicialMovil = $diaHoy ? $diaHoy['clave'] : 'todos';
    $conteoEventosPorDia = collect($dias)->mapWithKeys(fn ($d) => [$d['clave'] => ($eventosPorDia[$d['clave']] ?? collect())->count()]);
@endphp
<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]"
        x-data="{
            vista: localStorage.getItem('deportes_horarios_vista') || 'agenda',
            soloOcupados: {{ $soloOcupadosInicial ? 'true' : 'false' }},
            diaFiltro: @js($diaInicialMovil),
            esEscritorio: window.innerWidth >= 1024,
            conteosDia: @js($conteoEventosPorDia),
            setVista(v) {
                this.vista = v;
                localStorage.setItem('deportes_horarios_vista', v);
            },
            hayEventosEnDiaFiltro() {
                if (this.diaFiltro === 'todos') return {{ $diasConEventos->isNotEmpty() ? 'true' : 'false' }};
                return Number(this.conteosDia[this.diaFiltro] || 0) > 0;
            }
        }"
        @resize.window="esEscritorio = window.innerWidth >= 1024">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Horarios de los espacios
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Disponibilidad y ocupación semanal de canchas e instalaciones deportivas.
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:flex w-full sm:w-auto items-center gap-2 sm:gap-3">
                    @canRoute('admin.deportes.maestros.horarios.exportarPdf')
                        <a href="{{ route('admin.deportes.maestros.horarios.exportarPdf', array_merge(['semana' => $lunes->format('Y-m-d')], $filtros)) }}" target="_blank"
                            class="min-h-[42px] inline-flex items-center justify-center gap-2 px-3 sm:px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-xs sm:text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-file-pdf text-red-600"></i>
                            <span class="truncate">Exportar PDF</span>
                        </a>
                    @endcanRoute

                    @canRoute('admin.deportes.calendarios.create')
                        <a href="{{ route('admin.deportes.calendarios.create') }}"
                            class="min-h-[42px] inline-flex items-center justify-center gap-2 px-3 sm:px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-xs sm:text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span class="truncate">Crear actividad</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col xl:flex-row xl:items-center justify-between gap-3">

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center rounded-xl border p-0.5" style="border-color: var(--border-color);">
                        <a href="{{ route('admin.deportes.maestros.horarios.index', array_merge(['semana' => $anterior], $filtros)) }}"
                            class="w-9 h-9 inline-flex items-center justify-center rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors"
                            title="Semana anterior">
                            <i class="fas fa-chevron-left text-xs"></i>
                        </a>
                        <span class="px-3 text-sm font-extrabold capitalize whitespace-nowrap" style="color: var(--text-main);">
                            {{ $rangoLegible }}
                        </span>
                        <a href="{{ route('admin.deportes.maestros.horarios.index', array_merge(['semana' => $siguiente], $filtros)) }}"
                            class="w-9 h-9 inline-flex items-center justify-center rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors"
                            title="Semana siguiente">
                            <i class="fas fa-chevron-right text-xs"></i>
                        </a>
                    </div>

                    @if (! $esSemanaActual)
                        <a href="{{ route('admin.deportes.maestros.horarios.index', $filtros) }}"
                            class="px-3 py-2 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-colors"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            Hoy
                        </a>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <form method="GET" action="{{ route('admin.deportes.maestros.horarios.index') }}" class="flex-1 sm:flex-none">
                        <input type="hidden" name="semana" value="{{ $lunes->format('Y-m-d') }}">
                        <select name="epd_id" onchange="this.form.submit()"
                            class="w-full sm:w-56 min-h-[40px] rounded-xl border px-3 py-2 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all"
                            style="{{ $estiloCampo }}">
                            <option value="">Todos los espacios</option>
                            @if ($variasSedes)
                                @foreach ($espaciosPorSede as $nombreSede => $grupoEspacios)
                                    <optgroup label="{{ $nombreSede }}">
                                        @foreach ($grupoEspacios as $espacio)
                                            <option value="{{ $espacio->id_epd }}" @selected((int) $espacioId === (int) $espacio->id_epd)>
                                                {{ $espacio->nombre_epd }} ({{ $nombreSede }})
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            @else
                                @foreach ($espacios as $espacio)
                                    <option value="{{ $espacio->id_epd }}" @selected((int) $espacioId === (int) $espacio->id_epd)>
                                        {{ $espacio->nombre_epd }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <noscript><button type="submit" class="rounded-xl bg-red-700 px-4 py-2 text-sm font-bold text-white">Ver</button></noscript>
                    </form>

                    @if (! $espacioId && $filas->count() > 1)
                        <div x-show="vista === 'cuadricula'" x-cloak
                            class="flex items-center gap-2 px-3 py-2 rounded-xl border"
                            style="border-color: var(--border-color);">
                            <span class="text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Solo ocupados
                            </span>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" x-model="soloOcupados" class="sr-only peer">
                                <div class="w-9 h-5 bg-gray-300 dark:bg-gray-700 rounded-full peer peer-checked:bg-red-700 transition-colors relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-4"></div>
                            </label>
                        </div>
                    @endif

                    <div class="inline-flex w-full sm:w-auto items-center rounded-xl border p-0.5" style="border-color: var(--border-color);">
                        <button type="button" @click="setVista('agenda')"
                            :class="vista === 'agenda'
                                ? 'bg-red-800 text-white shadow-sm'
                                : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200'"
                            class="flex-1 sm:flex-none min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-bold transition-all">
                            Agenda
                        </button>
                        <button type="button" @click="setVista('cuadricula')"
                            :class="vista === 'cuadricula'
                                ? 'bg-red-800 text-white shadow-sm'
                                : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200'"
                            class="flex-1 sm:flex-none min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-bold transition-all">
                            Cuadrícula
                        </button>
                    </div>
                </div>
            </div>

            <div class="mb-3 px-1 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                <span class="font-semibold">
                    {{ $eventos->count() }} {{ $eventos->count() === 1 ? 'bloque programado' : 'bloques programados' }} esta semana
                </span>
                <div class="flex flex-wrap items-center gap-4">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-red-700"></span> Una sola vez</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span> Recurrente</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Torneo</span>
                </div>
            </div>

            @if ($filas->isEmpty())
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-12 text-center shadow-sm text-gray-400 dark:text-gray-500">
                    <i class="fas fa-map-marked-alt text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                    <p class="text-xs font-bold uppercase tracking-wider" style="color: var(--text-main);">No hay espacios deportivos registrados</p>
                    <p class="mt-1 text-xs font-medium">Registra primero las canchas o espacios en "Espacios deportivos".</p>
                </div>
            @else
                {{-- Vista Agenda (limpia por día, por defecto y en móvil) --}}
                <div x-show="vista === 'agenda'" class="space-y-3">
                    {{-- Filtro rápido de día por píldoras horizontales deslizables en móvil/tablet (< 1024px) --}}
                    <div class="lg:hidden -mx-4 px-4 overflow-x-auto pb-1">
                        <div class="inline-flex items-center gap-1.5 min-w-max">
                            <button type="button" @click="diaFiltro = 'todos'"
                                :class="diaFiltro === 'todos'
                                    ? 'bg-red-800 text-white border-red-800 shadow-sm'
                                    : 'text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5'"
                                :style="diaFiltro === 'todos' ? '' : 'background-color: var(--bg-card); border-color: var(--border-color);'"
                                class="min-h-[38px] px-3.5 py-1.5 rounded-full border text-xs font-extrabold transition-all whitespace-nowrap inline-flex items-center gap-1.5">
                                <span>Todos</span>
                                <span class="px-1.5 py-0.5 rounded-full text-[10px]"
                                    :class="diaFiltro === 'todos' ? 'bg-white/20 text-white' : 'bg-gray-100 dark:bg-white/10 text-gray-500 dark:text-gray-400'">
                                    {{ $eventos->count() }}
                                </span>
                            </button>

                            @foreach ($dias as $dia)
                                @php $totalDia = ($eventosPorDia[$dia['clave']] ?? collect())->count(); @endphp
                                <button type="button" @click="diaFiltro = '{{ $dia['clave'] }}'"
                                    :class="diaFiltro === '{{ $dia['clave'] }}'
                                        ? 'bg-red-800 text-white border-red-800 shadow-sm'
                                        : 'text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5'"
                                    :style="diaFiltro === '{{ $dia['clave'] }}' ? '' : 'background-color: var(--bg-card); border-color: var(--border-color);'"
                                    class="min-h-[38px] px-3 py-1.5 rounded-full border text-xs font-bold transition-all whitespace-nowrap inline-flex items-center gap-1.5">
                                    <span>{{ mb_substr($dia['nombre'], 0, 3) }}</span>
                                    <span class="text-[10px] opacity-80">{{ $dia['fecha']->format('d') }}</span>
                                    @if ($totalDia > 0)
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold"
                                            :class="diaFiltro === '{{ $dia['clave'] }}' ? 'bg-white/20 text-white' : 'bg-red-50 dark:bg-red-950/50 text-red-700 dark:text-red-300'">
                                            {{ $totalDia }}
                                        </span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @if ($diasConEventos->isEmpty())
                        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                            class="rounded-2xl border p-8 sm:p-12 text-center shadow-sm text-gray-400 dark:text-gray-500">
                            <i class="fas fa-calendar-check text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                            <p class="text-xs font-bold uppercase tracking-wider" style="color: var(--text-main);">
                                Todos los espacios están libres esta semana
                            </p>
                            <p class="mt-1 text-xs font-medium">
                                Cambia de semana o crea una actividad para asignar un bloque horario.
                            </p>
                        </div>
                    @else
                        <div x-show="!esEscritorio && !hayEventosEnDiaFiltro()" x-cloak
                            style="background-color: var(--bg-card); border-color: var(--border-color);"
                            class="rounded-2xl border p-8 text-center shadow-sm text-gray-400 dark:text-gray-500">
                            <i class="fas fa-calendar-day text-2xl mb-2 block text-gray-300 dark:text-gray-700"></i>
                            <p class="text-xs font-bold uppercase tracking-wider" style="color: var(--text-main);">
                                Sin actividades programadas para este día
                            </p>
                            <button type="button" @click="diaFiltro = 'todos'"
                                class="mt-3 min-h-[38px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-bold transition-all">
                                Ver toda la semana
                            </button>
                        </div>

                        @foreach ($diasConEventos as $dia)
                            @php $delDia = $eventosPorDia[$dia['clave']] ?? collect(); @endphp
                            <div x-show="esEscritorio || diaFiltro === 'todos' || diaFiltro === '{{ $dia['clave'] }}'"
                                style="background-color: var(--bg-card); border-color: var(--border-color);"
                                class="rounded-2xl border shadow-sm overflow-hidden">
                                <div class="px-4 sm:px-5 py-3 border-b flex items-center justify-between {{ $dia['hoy'] ? 'bg-red-50/60 dark:bg-red-950/20' : 'bg-gray-50/50 dark:bg-black/20' }}"
                                    style="border-color: var(--border-color);">
                                    <div class="flex items-center gap-2.5">
                                        <span class="text-sm font-extrabold" style="color: var(--text-main);">
                                            {{ $dia['nombre'] }} {{ $dia['fecha']->format('d/m') }}
                                        </span>
                                        @if ($dia['hoy'])
                                            <span class="px-2 py-0.5 rounded-md bg-red-100 dark:bg-red-950/50 text-red-700 dark:text-red-300 text-[10px] font-black uppercase">
                                                Hoy
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] font-bold text-gray-400">
                                        {{ $delDia->count() }} {{ $delDia->count() === 1 ? 'evento' : 'eventos' }}
                                    </span>
                                </div>

                                <div class="divide-y divide-gray-100 dark:divide-gray-800/60">
                                    @foreach ($delDia as $evento)
                                        @php
                                            $urlEvento = $evento->torneo
                                                ? route('admin.deportes.torneos.show', $evento->torneo->id_tde)
                                                : route('admin.deportes.calendarios.show', $evento->actividad->id_cld);
                                            $puntoColor = $evento->torneo
                                                ? 'bg-amber-500'
                                                : ($evento->actividad->esRecurrente() ? 'bg-emerald-600' : 'bg-red-700');
                                            $badgeTipo = $evento->torneo
                                                ? ['Torneo', 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-900']
                                                : ($evento->actividad->esRecurrente()
                                                    ? ['Recurrente', 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-900']
                                                    : ['Una sola vez', 'bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300 border-red-200 dark:border-red-900']);
                                            $espacioObj = $evento->bloque->detalleDeporte?->espacioDeportivo ?? $evento->bloque->espacio;
                                            $sedeEspacio = $espacioObj?->sede?->nombre_sed;
                                        @endphp
                                        <a href="{{ $urlEvento }}"
                                            class="px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-3 hover:bg-gray-50/70 dark:hover:bg-white/[0.02] transition-colors group">
                                            <div class="flex items-center gap-2.5 sm:w-44 shrink-0">
                                                <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $puntoColor }}"></span>
                                                <span class="text-xs font-extrabold whitespace-nowrap" style="color: var(--text-main);">
                                                    {{ $evento->bloque->horaInicio('g:i A') }} – {{ $evento->bloque->horaFin('g:i A') }}
                                                </span>
                                            </div>

                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-bold truncate group-hover:text-red-700 dark:group-hover:text-red-400 transition-colors" style="color: var(--text-main);">
                                                    {{ $evento->nombre }}
                                                </p>
                                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate mt-0.5">
                                                    {{ $evento->disciplina }} · {{ $evento->espacio }}@if ($variasSedes && $sedeEspacio) ({{ $sedeEspacio }})@endif
                                                </p>
                                            </div>

                                            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg border text-[10px] font-black uppercase {{ $badgeTipo[1] }}">
                                                    {{ $badgeTipo[0] }}
                                                </span>
                                                <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-gray-600 group-hover:text-red-600 transition-colors"></i>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>

                {{-- Vista Cuadrícula Semanal (despejada, sin texto "Libre" repetido) --}}
                <div x-show="vista === 'cuadricula'" x-cloak
                    style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border shadow-sm overflow-hidden">
                    <div class="lg:hidden px-4 py-2 border-b bg-red-50/60 dark:bg-red-950/20 text-[11px] font-bold text-red-800 dark:text-red-300 flex items-center gap-2"
                        style="border-color: var(--border-color);">
                        <i class="fas fa-arrows-left-right"></i>
                        <span>Desliza horizontalmente para ver los 7 días de la semana</span>
                    </div>
                    <div class="overflow-x-auto" id="printArea">
                        <table class="no-mobile-cards w-full min-w-[780px] table-fixed border-collapse text-left">
                            <thead>
                                <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[12px] font-black uppercase tracking-wider">
                                    <th class="w-48 px-5 py-3.5 text-left">Espacio</th>
                                    @foreach ($dias as $dia)
                                        <th class="px-2 py-3.5 text-center {{ $dia['hoy'] ? 'bg-red-50/70 dark:bg-red-950/30 text-red-700 dark:text-red-300' : '' }}">
                                            {{ mb_substr($dia['nombre'], 0, 3) }}
                                            <span class="block text-[11px] font-semibold normal-case text-gray-400">{{ $dia['fecha']->format('d/m') }}</span>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                                @foreach ($filas as $espacio)
                                    @php $tieneActividad = in_array((int) $espacio->id_epd, $espaciosConActividadIds, true); @endphp
                                    <tr x-show="!soloOcupados || {{ $tieneActividad ? 'true' : 'false' }}"
                                        class="align-top hover:bg-gray-50/40 dark:hover:bg-white/[0.015] transition-colors">
                                        <td class="px-5 py-3.5 border-r border-gray-100 dark:border-gray-800/60">
                                            <p class="text-xs font-bold leading-snug" style="color: var(--text-main);">
                                                {{ $espacio->nombre_epd }}
                                            </p>
                                            @if ($variasSedes && $espacio->sede?->nombre_sed)
                                                <p class="text-[11px] text-gray-400 mt-0.5">{{ $espacio->sede->nombre_sed }}</p>
                                            @elseif ($espacio->ubicacion_epd)
                                                <p class="text-[11px] text-gray-400 mt-0.5 truncate">{{ $espacio->ubicacion_epd }}</p>
                                            @endif
                                        </td>
                                        @foreach ($dias as $dia)
                                            @php $listaCelda = $celdas[$espacio->id_epd . '|' . $dia['clave']] ?? collect(); @endphp
                                            <td class="p-1.5 border-r last:border-r-0 border-gray-100/70 dark:border-gray-800/40 {{ $dia['hoy'] ? 'bg-red-50/35 dark:bg-red-950/15' : '' }}">
                                                @foreach ($listaCelda as $evento)
                                                    @php
                                                        $urlEvento = $evento->torneo
                                                            ? route('admin.deportes.torneos.show', $evento->torneo->id_tde)
                                                            : route('admin.deportes.calendarios.show', $evento->actividad->id_cld);
                                                        $estiloPill = $evento->torneo
                                                            ? 'border-amber-500 bg-amber-50/80 dark:bg-amber-950/30 hover:bg-amber-100/80'
                                                            : ($evento->actividad->esRecurrente()
                                                                ? 'border-emerald-600 bg-emerald-50/80 dark:bg-emerald-950/30 hover:bg-emerald-100/80'
                                                                : 'border-red-700 bg-red-50/80 dark:bg-red-950/30 hover:bg-red-100/80');
                                                        $horaCorta = $evento->bloque->horaInicio('g:i') . '–' . $evento->bloque->horaFin('g:i A');
                                                        $tooltip = $evento->bloque->horaInicio('g:i A') . ' - ' . $evento->bloque->horaFin('g:i A') . ' · ' . $evento->disciplina . ' · ' . $evento->nombre;
                                                    @endphp
                                                    <a href="{{ $urlEvento }}" title="{{ $tooltip }}"
                                                        class="mb-1 last:mb-0 block rounded-lg border-l-[3px] px-2 py-1.5 transition-colors {{ $estiloPill }}">
                                                        <span class="block text-[10px] font-extrabold leading-tight truncate" style="color: var(--text-main);">
                                                            {{ $horaCorta }}
                                                        </span>
                                                        <span class="block text-[11px] font-semibold leading-tight truncate text-gray-600 dark:text-gray-300 mt-0.5">
                                                            {{ $evento->disciplina }} · {{ $evento->nombre }}
                                                        </span>
                                                    </a>
                                                @endforeach
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
