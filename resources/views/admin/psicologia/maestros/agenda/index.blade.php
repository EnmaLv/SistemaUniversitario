<x-app-layout>
    <style>
        .invisible-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .invisible-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        @media (max-width: 1023px) {
            .week-day-col:not(.mobile-day-active) {
                display: none !important;
            }
        }
    </style>

    <div class="py-2">
        <div class="max-w-7xl mx-auto px-2 sm:px-6 lg:px-8">
            <div
                class="w-full rounded-xl font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-red-500' }} transition-all">
                <div class="p-2 sm:p-6 lg:p-8 text-gray-900 dark:text-gray-100">

                    <x-psicologo-selector :psicologos="$psicologos" :psicologoId="$psicologoId" />

                    @include('components.alert')

                    @if (!empty($posposicionesPendientes) && $posposicionesPendientes->isNotEmpty())
                        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                            class="mb-5 sm:mb-6 rounded-2xl border border-amber-300 dark:border-amber-800 p-3.5 sm:p-5 shadow-sm">
                            <div class="flex items-center gap-2 mb-3">
                                <i class="fas fa-clock text-amber-600"></i>
                                <h4 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-amber-800 dark:text-amber-300">
                                    Solicitudes de Posponer Citas ({{ $posposicionesPendientes->count() }})
                                </h4>
                            </div>
                            <div class="space-y-3">
                                @foreach ($posposicionesPendientes as $posp)
                                    <div class="rounded-xl border p-3.5 sm:p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3 sm:gap-4 bg-amber-50/40 dark:bg-amber-950/20"
                                        style="border-color: var(--border-color);">
                                        <div class="space-y-1 text-xs min-w-0">
                                            <p class="font-extrabold text-sm break-words" style="color: var(--text-main);">
                                                {{ $posp->paciente_nombre }}
                                                @if (($posp->tipo_cita_cps ?? 'regular') === 'cambio_pnf')
                                                    <span class="ml-1.5 px-2 py-0.5 rounded-md text-[10px] font-bold bg-red-100 text-red-800 inline-block">Cambio de PNF</span>
                                                @endif
                                            </p>
                                            <p class="text-gray-600 dark:text-gray-300 break-words">
                                                <strong>Actual:</strong> {{ $posp->fecha_cps ? \Carbon\Carbon::parse($posp->fecha_cps)->format('d/m/Y') : '-' }} ({{ $posp->hora_cps ? \Carbon\Carbon::parse($posp->hora_cps)->format('g:i A') : '' }})
                                                ·
                                                <strong class="text-amber-700 dark:text-amber-300">Propuesta paciente:</strong>
                                                {{ $posp->fecha_propuesta_paciente_cps ? \Carbon\Carbon::parse($posp->fecha_propuesta_paciente_cps)->format('d/m/Y') : '-' }}
                                                ({{ $posp->propuesta_bloque_seleccionado_cps ?: ($posp->hora_propuesta_paciente_cps ? \Carbon\Carbon::parse($posp->hora_propuesta_paciente_cps)->format('g:i A') : '') }})
                                            </p>
                                            @if (!empty($posp->motivo_posponer_cps))
                                                <p class="italic text-gray-500 dark:text-gray-400 break-words">Motivo: "{{ $posp->motivo_posponer_cps }}"</p>
                                            @endif
                                        </div>
                                        <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2 shrink-0">
                                            <form method="POST" action="{{ route('admin.psicologia.maestros.citas.resolver_posponer', $posp->id_cps) }}" class="w-full sm:w-auto">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="accion" value="aceptar">
                                                <button type="submit"
                                                    class="w-full sm:w-auto min-h-[40px] px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all flex items-center justify-center">
                                                    <i class="fas fa-check mr-1.5"></i> Aceptar cambio
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.psicologia.maestros.citas.resolver_posponer', $posp->id_cps) }}" class="w-full sm:w-auto">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="accion" value="rechazar">
                                                <button type="submit"
                                                    class="w-full sm:w-auto min-h-[40px] px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all flex items-center justify-center">
                                                    <i class="fas fa-times mr-1.5"></i> Rechazar
                                                </button>
                                            </form>
                                            <button type="button"
                                                onclick="openReasignarPosponerModal({{ $posp->id_cps }}, '{{ route('admin.psicologia.maestros.citas.resolver_posponer', $posp->id_cps) }}')"
                                                class="w-full sm:w-auto min-h-[40px] px-3.5 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-bold transition-all flex items-center justify-center">
                                                <i class="fas fa-calendar-edit mr-1.5"></i> Reasignar fecha
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if (session('error'))
                        <div
                            class="p-4 mb-6 text-sm text-rose-800 dark:text-rose-300 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-center gap-3">
                            <i class="fas fa-exclamation-circle text-rose-600 dark:text-rose-400 text-lg"></i>
                            <span>
                                <strong
                                    class="font-extrabold uppercase tracking-wider text-[10px] block mb-0.5">Error</strong>
                                {{ session('error') }}
                            </span>
                        </div>
                    @endif

                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 sm:gap-4 mb-5 sm:mb-6 mt-1 sm:mt-2 w-full">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                                    Mi Agenda
                                </h1>
                                @if (!empty($lapsoActivo))
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-950/40 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Lapso {{ $lapsoActivo->codigo_laa }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                                <span class="hidden lg:inline">{{ ucfirst(\Carbon\Carbon::now()->locale('es')->isoFormat('dddd DD [de] MMMM, YYYY')) }} · Arrastra un paciente a una hora libre o haz clic en un bloque.</span>
                                <span class="lg:hidden">{{ ucfirst(\Carbon\Carbon::now()->locale('es')->isoFormat('dddd DD [de] MMMM, YYYY')) }} · Toca un bloque o busca un paciente para agendar.</span>
                            </p>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2 shrink-0 w-full lg:w-auto">
                            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                                class="grid grid-cols-3 sm:inline-flex items-center rounded-xl border p-1 shadow-xs w-full sm:w-auto order-1 sm:order-2">
                                <a href="{{ route('admin.psicologia.maestros.agenda.index', ['view' => 'week', 'date' => $currentDate->toDateString(), 'psicologo_id' => $psicologoId]) }}"
                                    class="min-h-[38px] sm:min-h-0 flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-bold transition-all {{ $view === 'week' ? 'bg-red-800 text-white shadow-xs' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200' }}">
                                    Semana
                                </a>
                                <a href="{{ route('admin.psicologia.maestros.agenda.index', ['view' => 'month', 'date' => $currentDate->toDateString(), 'psicologo_id' => $psicologoId]) }}"
                                    class="min-h-[38px] sm:min-h-0 flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-bold transition-all {{ $view === 'month' ? 'bg-red-800 text-white shadow-xs' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200' }}">
                                    Mes
                                </a>
                                <a href="{{ route('admin.psicologia.maestros.agenda.index', ['view' => 'list', 'date' => $currentDate->toDateString(), 'psicologo_id' => $psicologoId]) }}"
                                    class="min-h-[38px] sm:min-h-0 flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-bold transition-all {{ $view === 'list' ? 'bg-red-800 text-white shadow-xs' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200' }}">
                                    Historial
                                </a>
                            </div>

                            @if ($view !== 'list')
                                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                                    class="flex sm:inline-flex items-center justify-between sm:justify-start gap-1 rounded-xl border p-1 shadow-xs w-full sm:w-auto order-2 sm:order-1">
                                    <a href="{{ route('admin.psicologia.maestros.agenda.index', ['view' => $view, 'date' => ($view === 'month' ? $currentDate->copy()->subMonth() : $currentDate->copy()->subWeek())->toDateString(), 'psicologo_id' => $psicologoId]) }}"
                                        class="w-10 h-10 sm:w-8 sm:h-8 flex items-center justify-center rounded-lg hover:bg-gray-100 dark:hover:bg-white/5 text-gray-500 dark:text-gray-400 transition-colors shrink-0"
                                        title="Anterior">
                                        <i class="fas fa-chevron-left text-xs"></i>
                                    </a>
                                    <span class="px-2 text-xs font-extrabold uppercase tracking-wide whitespace-nowrap truncate" style="color: var(--text-main);">
                                        @if ($view === 'month')
                                            {{ $currentDate->translatedFormat('F Y') }}
                                        @else
                                            Sem. {{ ceil($currentDate->day / 7) }} · {{ $currentDate->translatedFormat('M Y') }}
                                        @endif
                                    </span>
                                    <div class="flex items-center gap-0.5 shrink-0">
                                        <a href="{{ route('admin.psicologia.maestros.agenda.index', ['view' => $view, 'date' => ($view === 'month' ? $currentDate->copy()->addMonth() : $currentDate->copy()->addWeek())->toDateString(), 'psicologo_id' => $psicologoId]) }}"
                                            class="w-10 h-10 sm:w-8 sm:h-8 flex items-center justify-center rounded-lg hover:bg-gray-100 dark:hover:bg-white/5 text-gray-500 dark:text-gray-400 transition-colors"
                                            title="Siguiente">
                                            <i class="fas fa-chevron-right text-xs"></i>
                                        </a>
                                        <a href="{{ route('admin.psicologia.maestros.agenda.index', ['view' => $view, 'date' => now()->toDateString(), 'psicologo_id' => $psicologoId]) }}"
                                            class="min-h-[36px] sm:min-h-0 flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold hover:bg-gray-100 dark:hover:bg-white/5 transition-colors"
                                            style="color: var(--color-primary);">
                                            Hoy
                                        </a>
                                    </div>
                                </div>
                            @endif

                            <div class="flex items-center gap-2 w-full sm:w-auto order-3">
                                @if ($view === 'list')
                                    <button type="button"
                                        onclick="document.getElementById('filterModal').classList.remove('hidden'); document.getElementById('filterModal').classList.add('flex');"
                                        class="flex-1 sm:flex-none min-h-[40px] inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 hover:bg-red-900 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition-all">
                                        <i class="fas fa-filter text-[11px]"></i> Filtrar
                                    </button>
                                @endif

                                <a href="{{ route('admin.psicologia.maestros.agenda.estadisticas', ['format' => 'html', 'psicologo_id' => $psicologoId]) }}"
                                    class="flex-1 sm:flex-none min-h-[40px] inline-flex items-center justify-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-bold hover:opacity-80 transition-all"
                                    style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
                                    title="Panel Estadístico">
                                    <i class="fas fa-chart-bar text-[11px]"></i>
                                    <span>Estadísticas</span>
                                </a>

                                @canRoute('admin.psicologia.maestros.agenda.exportarPdf')
                                <a href="{{ route('admin.psicologia.maestros.agenda.exportarPdf', ['view' => $view, 'date' => $currentDate->toDateString(), 'psicologo_id' => $psicologoId]) }}"
                                    target="_blank"
                                    class="flex-1 sm:flex-none min-h-[40px] inline-flex items-center justify-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-bold hover:opacity-80 transition-all"
                                    style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
                                    title="Imprimir Agenda en PDF">
                                    <i class="fas fa-file-pdf text-[11px] text-rose-600 dark:text-rose-400"></i>
                                    <span>PDF</span>
                                </a>
                                @endcanRoute
                            </div>
                        </div>
                    </div>

                    @if ($view === 'week')
                        <div class="xl:hidden mb-3 flex flex-col gap-2">
                            <button type="button" id="mobilePendingToggleBtn" onclick="toggleMobilePendingPanel()"
                                style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
                                class="w-full min-h-[44px] px-4 py-2.5 rounded-2xl border shadow-xs flex items-center justify-between gap-2 text-xs font-extrabold transition-all active:scale-[0.99]">
                                <span class="flex items-center gap-2">
                                    <span class="w-7 h-7 rounded-xl bg-red-800 text-white flex items-center justify-center shrink-0">
                                        <i class="fas fa-user-plus text-[11px]"></i>
                                    </span>
                                    <span>Buscar paciente / Agendar</span>
                                    @if (isset($citasPendientes) && $citasPendientes->total() > 0)
                                        <span class="px-2 py-0.5 rounded-full bg-red-100 dark:bg-red-950/60 text-red-700 dark:text-red-300 text-[10px] font-black">
                                            {{ $citasPendientes->total() }} pend.
                                        </span>
                                    @endif
                                </span>
                                <i id="mobilePendingChevron" class="fas fa-chevron-down text-xs text-gray-400 transition-transform duration-200"></i>
                            </button>

                            <div id="mobileSelectedPatientBanner"
                                class="hidden rounded-2xl border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 px-3.5 py-2.5 flex items-center justify-between gap-2 shadow-xs">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-black uppercase tracking-wider text-red-700 dark:text-red-400">Toca un bloque libre para agendar</p>
                                    <p id="mobileSelectedPatientName" class="text-xs font-extrabold text-red-900 dark:text-red-200 truncate"></p>
                                </div>
                                <button type="button" onclick="clearSelectedPendingForSlot()"
                                    class="shrink-0 min-h-[36px] px-3 py-1 rounded-xl bg-white dark:bg-gray-800 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-[11px] font-bold">
                                    Cancelar
                                </button>
                            </div>
                        </div>
                    @endif

                    <div
                        class="grid grid-cols-1 {{ $view === 'week' ? 'xl:grid-cols-4' : '' }} gap-4 xl:gap-8">
                        @if ($view === 'week')
                            <aside id="pendingRequestsPanel"
                                style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
                                class="hidden xl:flex xl:col-span-1 bg-white dark:bg-gray-800 rounded-2xl sm:rounded-3xl border border-gray-200 dark:border-gray-700/60 p-4 sm:p-6 shadow-sm order-1 flex-col max-h-[65vh] xl:max-h-[calc(100vh-250px)] overflow-hidden">
                                <div class="flex items-center justify-between gap-3 mb-4 sm:mb-6">
                                    <h3
                                        class="text-base sm:text-lg font-black text-gray-900 dark:text-white tracking-tight uppercase tracking-wider">
                                        Pendientes</h3>
                                    <button type="button" onclick="toggleMobilePendingPanel(false)"
                                        class="xl:hidden w-9 h-9 rounded-xl bg-gray-100 dark:bg-gray-700/60 text-gray-500 dark:text-gray-300 flex items-center justify-center"
                                        title="Ocultar panel">
                                        <i class="fas fa-times text-xs"></i>
                                    </button>
                                </div>

                                <div class="space-y-3 sm:space-y-4 mb-4 sm:mb-6">
                                    <div class="relative">
                                        <label
                                            class="block mb-1.5 text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-wider"
                                            for="pendingFilter">Paciente</label>
                                        <input id="pendingFilter" type="text"
                                            class="w-full min-h-[42px] rounded-2xl border border-gray-200 dark:border-gray-700/60 bg-gray-50 dark:bg-gray-900/50 px-4 py-2 text-base sm:text-sm focus:border-red-600 focus:ring-2 focus:ring-red-600/20 transition-all placeholder-gray-400 dark:placeholder-gray-500 font-medium text-gray-900 dark:text-white pr-10"
                                            placeholder="Buscar por nombre o cédula..." />
                                        <div id="searchSpinner" class="absolute right-3 top-[34px] hidden">
                                            <svg class="animate-spin h-4 w-4 text-red-600"
                                                xmlns="http://www.w3.org/2000/svg" fill="none"
                                                viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                                    stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor"
                                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                                </path>
                                            </svg>
                                        </div>
                                    </div>
                                    <div>
                                        <label
                                            class="block mb-1.5 text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-wider"
                                            for="priorityFilter">Prioridad</label>
                                        <select id="priorityFilter"
                                            class="w-full min-h-[42px] rounded-2xl border border-gray-200 dark:border-gray-700/60 bg-gray-50 dark:bg-gray-900/50 px-4 py-2 text-base sm:text-sm focus:border-red-600 focus:ring-2 focus:ring-red-600/20 transition-all font-medium text-gray-900 dark:text-white">
                                            <option value="">Todas</option>
                                            @foreach ($prioridadesDisponibles as $prioridad)
                                                <option value="{{ $prioridad->nombre_pat }}">
                                                    {{ ucfirst($prioridad->nombre_pat) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                @include('admin.psicologia.maestros.agenda.components.pending-list')
                            </aside>
                        @endif

                        <section
                            class="{{ $view === 'week' ? 'xl:col-span-3' : 'w-full' }} relative order-2">
                            <div id="agendaMainView" class="transition-all duration-300 w-full rounded-3xl">
                                @if ($view === 'month')
                                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                                        class="bg-white dark:bg-gray-800 rounded-2xl border shadow-sm overflow-x-auto overflow-y-auto max-h-[calc(100vh-220px)] sm:max-h-[calc(100vh-250px)] invisible-scrollbar relative">
                                        <div class="w-full sm:min-w-[640px]">
                                            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                                                class="grid grid-cols-7 border-b sticky top-0 z-10">
                                                @foreach ([['D', 'DOM'], ['L', 'LUN'], ['M', 'MAR'], ['X', 'MIÉ'], ['J', 'JUE'], ['V', 'VIE'], ['S', 'SÁB']] as $diaPair)
                                                    <div
                                                        class="py-2.5 sm:py-3 text-center text-[10px] sm:text-[11px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                                        <span class="sm:hidden">{{ $diaPair[0] }}</span>
                                                        <span class="hidden sm:inline">{{ $diaPair[1] }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                                                class="grid grid-cols-7">
                                                @foreach ($calendarioData as $data)
                                                    @php
                                                        $citasActivasDia = $data['citas']->where('estado_cita_cps', '!=', 'cancelada');
                                                        $totalCitasDia = $citasActivasDia->count();
                                                    @endphp
                                                    <div onclick="openDailyAgenda(this, '{{ $data['date'] }}')"
                                                        class="min-h-[68px] sm:min-h-[115px] p-1 sm:p-2.5 border-b border-r border-dashed border-gray-200 dark:border-gray-800 relative group cursor-pointer hover:bg-red-50/30 dark:hover:bg-white/[0.03] active:bg-red-50/50 transition-colors flex flex-col {{ !$data['isCurrentMonth'] ? 'opacity-45' : '' }} {{ $data['isToday'] ? 'bg-red-50/40 dark:bg-red-950/15' : '' }}"
                                                        data-date="{{ $data['date'] }}">
                                                        <div class="flex justify-center sm:justify-between items-start mb-1 sm:mb-2">
                                                            <span
                                                                class="text-[11px] sm:text-xs font-extrabold {{ $data['isToday'] ? 'w-6 h-6 sm:w-7 sm:h-7 bg-red-800 text-white rounded-lg flex items-center justify-center shadow-xs' : ($data['isCurrentMonth'] ? 'text-gray-800 dark:text-gray-200' : 'text-gray-400 dark:text-gray-600') }}">
                                                                {{ $data['day'] }}
                                                            </span>
                                                        </div>
                                                        @if ($totalCitasDia > 0)
                                                            <div class="sm:hidden mt-auto flex justify-center pointer-events-none">
                                                                <span class="inline-flex items-center justify-center gap-1 px-1.5 py-0.5 rounded-full bg-red-800 text-white text-[9px] font-black leading-none shadow-2xs">
                                                                    {{ $totalCitasDia }}
                                                                </span>
                                                            </div>
                                                        @endif
                                                        <div
                                                            class="hidden sm:block space-y-1 overflow-y-auto max-h-[78px] custom-scrollbar pointer-events-none">
                                                            @foreach ($citasActivasDia as $cita)
                                                                <div
                                                                    class="px-2 py-1 rounded-lg text-[10px] font-bold truncate border
                                                                    {{ $cita->estado_cita_cps === 'confirmada'
                                                                        ? 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-800 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800/60'
                                                                        : ($cita->estado_cita_cps === 'realizada'
                                                                            ? 'bg-red-50 dark:bg-red-950/30 text-red-800 dark:text-red-300 border-red-200 dark:border-red-800/60'
                                                                            : ($cita->estado_cita_cps === 'no_asistio'
                                                                                ? 'bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800/60'
                                                                                : 'bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border-gray-200 dark:border-gray-700')) }}">
                                                                    {{ $cita->hora_cps ? \Carbon\Carbon::parse($cita->hora_cps)->format('g:i A') : 'S/H' }}
                                                                    · {{ $cita->paciente->persona->nombres_per }}
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @elseif ($view === 'list')
                                    <div style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
                                        class="rounded-2xl border shadow-sm overflow-hidden p-3.5 sm:p-6 lg:p-8">
                                        <div
                                            class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
                                            <h3 class="text-xl sm:text-2xl font-extrabold tracking-tight"
                                                style="color: var(--text-main);">
                                                Historial de Citas
                                            </h3>
                                            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-xs font-bold border border-gray-200 dark:border-gray-700/60 text-gray-500 dark:text-gray-400"
                                                style="background-color: rgba(0,0,0,0.02);">
                                                <i class="fas fa-list-check text-xs"></i>
                                                <span>Total: {{ $citasCalendario->total() }} registros</span>
                                            </div>
                                        </div>

                                        <div
                                            class="overflow-x-auto overflow-y-auto max-h-[calc(100vh-250px)] rounded-xl relative">
                                            <table class="min-w-[600px] w-full text-left border-collapse">
                                                <thead class="sticky top-0 z-10 shadow-sm"
                                                    style="background-color: var(--bg-card);">
                                                    <tr class="border-b border-gray-100 dark:border-gray-800">
                                                        <th
                                                            class="pb-3 text-[10px] font-black uppercase tracking-wider text-gray-400">
                                                            Paciente</th>
                                                        <th
                                                            class="pb-3 text-[10px] font-black uppercase tracking-wider text-gray-400">
                                                            Solicitada</th>
                                                        <th
                                                            class="pb-3 text-[10px] font-black uppercase tracking-wider text-gray-400">
                                                            Fecha y Hora</th>
                                                        <th
                                                            class="pb-3 text-[10px] font-black uppercase tracking-wider text-gray-400">
                                                            Estado</th>
                                                        <th class="pb-3"></th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60">
                                                    @forelse($citasCalendario as $cita)
                                                        <tr
                                                            class="group hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-colors">
                                                            <td class="py-4">
                                                                <div class="flex items-center gap-3">
                                                                    <div class="w-9 h-9 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-800/40 rounded-xl flex items-center justify-center text-xs font-black uppercase"
                                                                        style="background-color: rgba(0,0,0,0.02);">
                                                                        {{ substr($cita->paciente->persona->nombres_per, 0, 1) }}
                                                                    </div>
                                                                    <span class="text-sm font-bold"
                                                                        style="color: var(--text-main);">
                                                                        {{ $cita->paciente->persona->nombres_per }}
                                                                    </span>
                                                                </div>
                                                            </td>
                                                            <td class="py-4">
                                                                <div class="flex flex-col">
                                                                    <span class="text-xs font-bold"
                                                                        style="color: var(--text-main);">
                                                                        {{ $cita->created_at ? \Carbon\Carbon::parse($cita->created_at)->translatedFormat('d M, Y') : 'N/A' }}
                                                                    </span>
                                                                    <span
                                                                        class="text-[10px] font-bold text-gray-400 tracking-wider">
                                                                        {{ $cita->created_at ? \Carbon\Carbon::parse($cita->created_at)->format('g:i A') : '' }}
                                                                    </span>
                                                                </div>
                                                            </td>
                                                            <td class="py-4">
                                                                <div class="flex flex-col">
                                                                    @if (!$cita->hora_cps)
                                                                        <span
                                                                            class="text-xs font-bold text-gray-400 italic">Sin
                                                                            horario asignado</span>
                                                                    @else
                                                                        <span class="text-xs font-bold"
                                                                            style="color: var(--text-main);">
                                                                            {{ $cita->fecha_cps ? $cita->fecha_cps->translatedFormat('d M, Y') : 'Sin fecha' }}
                                                                        </span>
                                                                        <span
                                                                            class="text-[10px] font-bold text-gray-400 tracking-wider">
                                                                            {{ \Carbon\Carbon::parse($cita->hora_cps)->format('g:i A') }}
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                            </td>
                                                            <td class="py-4">
                                                                <span
                                                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-[10px] font-bold border uppercase tracking-wider
                                                                    {{ $cita->estado_cita_cps === 'realizada'
                                                                        ? 'border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400'
                                                                        : ($cita->estado_cita_cps === 'cancelada'
                                                                            ? 'border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400'
                                                                            : ($cita->estado_cita_cps === 'rechazada'
                                                                                ? 'border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400'
                                                                                : ($cita->estado_cita_cps === 'confirmada'
                                                                                    ? 'border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400'
                                                                                    : ($cita->estado_cita_cps === 'no_asistio'
                                                                                        ? 'border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400'
                                                                                        : 'border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400')))) }}">
                                                                    <i class="fas fa-circle text-[6px]"></i>
                                                                    {{ str_replace('_', ' ', $cita->estado_cita_cps) }}
                                                                </span>
                                                            </td>
                                                            <td class="py-4 text-right">
                                                                <button type="button"
                                                                    onclick="abrirDetalleCita({{ json_encode([
                                                                        'id' => $cita->id_cps,
                                                                        'paciente' => $cita->paciente->persona->nombres_per,
                                                                        'estado' => $cita->estado_cita_cps,
                                                                        'motivo' => $cita->motivo_cps ?? 'No especificado',
                                                                        'prioridad' => $cita->prioridad_texto_cps ?? 'Normal',
                                                                        'fecha_solicitud' => $cita->created_at
                                                                            ? \Carbon\Carbon::parse($cita->created_at)->translatedFormat('d M, Y - g:i A')
                                                                            : 'N/A',
                                                                        'fecha_programada' =>
                                                                            $cita->fecha_cps && $cita->hora_cps
                                                                                ? $cita->fecha_cps->translatedFormat('d M, Y') . ' - ' . \Carbon\Carbon::parse($cita->hora_cps)->format('g:i A')
                                                                                : 'Sin horario asignado',
                                                                        'fecha_programada_iso' => $cita->fecha_cps ? $cita->fecha_cps->format('Y-m-d') : null,
                                                                        'hora_programada_iso' => $cita->hora_cps ? \Carbon\Carbon::parse($cita->hora_cps)->format('H:i') : null,
                                                                        'cancelado_por' => $cita->cancelado_por_cps ?? null,
                                                                        'motivo_rechazo' => $cita->motivo_rechazo_propuesta_cps ?? null,
                                                                        'solo_lectura' => true,
                                                                    ]) }})"
                                                                    class="w-9 h-9 rounded-xl border border-gray-200 dark:border-gray-700/60 text-gray-400 hover:text-red-700 hover:border-red-300 inline-flex items-center justify-center transition-all active:scale-95">
                                                                    <i class="fas fa-eye text-xs"></i>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="5"
                                                                class="py-12 text-center text-gray-400 font-bold text-xs uppercase tracking-wider">
                                                                <i
                                                                    class="fas fa-inbox text-2xl block mb-2 opacity-50"></i>
                                                                Historial de citas vacío
                                                            </td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>

                                        @if ($citasCalendario->lastPage() > 1)
                                            <div class="mt-8 flex justify-center">
                                                {{ $citasCalendario->appends(request()->query())->links('admin.psicologia.maestros.agenda.partials.pagination') }}
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    @if (isset($grupoActivo) && $horarios->isNotEmpty())
                                        @php
                                            $currentDate =
                                                $currentDate->dayOfWeek === \Carbon\Carbon::SUNDAY
                                                    ? $currentDate->copy()->next(\Carbon\Carbon::MONDAY)
                                                    : $currentDate->copy()->startOfWeek(\Carbon\Carbon::MONDAY);

                                            $normalizeBlock = function ($text) {
                                                $value = trim($text ?? '');
                                                $value = preg_replace_callback(
                                                    '/(\d{1,2}):(\d{2})\s*(am|pm)\b/i',
                                                    function ($matches) {
                                                        $hours = (int) $matches[1];
                                                        $ampm = strtolower($matches[3]);
                                                        if ($ampm === 'pm' && $hours < 12) {
                                                            $hours += 12;
                                                        }
                                                        if ($ampm === 'am' && $hours === 12) {
                                                            $hours = 0;
                                                        }
                                                        return sprintf('%02d:%s', $hours, $matches[2]);
                                                    },
                                                    $value,
                                                );
                                                $value = preg_replace(
                                                    ['/\s*[-–—]\s*/u', '/(\d{1,2}:\d{2}):\d{2}/', '/\s+/'],
                                                    ['-', '$1', ' '],
                                                    $value,
                                                );
                                                $value = preg_replace('/(^|\s|-)(\d):/', '${1}0$2:', $value);
                                                return strtolower($value);
                                            };

                                            $dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes'];
                                            $diasCortos = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie'];
                                            $defaultMobileDayIndex = 0;
                                            foreach ($dias as $idxDiaCheck => $diaCheck) {
                                                if ($currentDate->copy()->addDays($idxDiaCheck)->isToday()) {
                                                    $defaultMobileDayIndex = $idxDiaCheck;
                                                    break;
                                                }
                                            }

                                            // === BLOQUES UNIFICADOS (idénticos a los del formulario de horarios) ===
                                            $intervalos = collect(\App\Models\salud\HorarioConsultorio::BLOQUES)
                                                ->flatMap(function ($bloques, $jornada) {
                                                    return collect($bloques)->map(function ($b) use ($jornada) {
                                                        return [
                                                            'inicio' => $b['inicio'],
                                                            'fin' => $b['fin'],
                                                            'seccion' => $jornada,
                                                        ];
                                                    });
                                                })
                                                ->sortBy(fn($i) => \Carbon\Carbon::parse($i['inicio'])->timestamp)
                                                ->values()
                                                ->all();
                                        @endphp

                                        <div class="lg:hidden mb-3 flex items-center gap-1.5 overflow-x-auto invisible-scrollbar pb-0.5"
                                            id="mobileWeekDayTabs">
                                            @foreach ($dias as $diaTabIndex => $diaTabNombre)
                                                @php
                                                    $fechaTab = $currentDate->copy()->addDays($diaTabIndex);
                                                    $esTabActivo = $diaTabIndex === $defaultMobileDayIndex;
                                                @endphp
                                                <button type="button"
                                                    onclick="selectMobileWeekDay({{ $diaTabIndex }})"
                                                    data-mobile-day-tab="{{ $diaTabIndex }}"
                                                    class="mobile-day-tab flex-1 min-w-[60px] min-h-[46px] px-2 py-1.5 rounded-xl border text-center transition-all flex flex-col items-center justify-center leading-tight {{ $esTabActivo ? 'bg-red-800 text-white border-red-800 shadow-sm' : 'text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700/70 hover:border-red-300' }}"
                                                    @if (!$esTabActivo) style="background-color: var(--bg-card);" @endif>
                                                    <span class="text-[10px] font-black uppercase tracking-wider {{ $esTabActivo ? 'text-red-100' : 'text-gray-400 dark:text-gray-500' }}">
                                                        {{ $diasCortos[$diaTabIndex] }}
                                                    </span>
                                                    <span class="text-sm font-black mt-0.5">
                                                        {{ $fechaTab->format('d') }}
                                                    </span>
                                                </button>
                                            @endforeach
                                        </div>

                                        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                                            class="overflow-x-auto overflow-y-auto max-h-[calc(100vh-230px)] lg:max-h-[calc(100vh-250px)] rounded-2xl border bg-white dark:bg-gray-800 shadow-sm invisible-scrollbar relative">
                                            <table
                                                class="no-mobile-cards w-full lg:min-w-[800px] divide-y divide-gray-100 dark:divide-gray-800 text-sm"
                                                style="background-color: var(--bg-card);">
                                                <thead
                                                    class="text-[10px] font-black uppercase tracking-wider text-center border-b border-gray-200 dark:border-gray-800"
                                                    style="background-color: var(--bg-card);">
                                                    <tr>
                                                        <th
                                                            class="w-20 sm:w-24 lg:w-auto px-2 sm:px-4 py-3.5 text-center text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-wider border-r border-dashed border-gray-200 dark:border-gray-800">
                                                            Hora</th>
                                                        @foreach ($dias as $diaHeaderIndex => $dia)
                                                            @php
                                                                $fechaColumna = $currentDate
                                                                    ->copy()
                                                                    ->addDays($diaHeaderIndex);
                                                                $esHoy = $fechaColumna->isToday();
                                                            @endphp
                                                            <th data-day-col="{{ $diaHeaderIndex }}"
                                                                class="week-day-col {{ $diaHeaderIndex === $defaultMobileDayIndex ? 'mobile-day-active' : '' }} px-3 py-3 text-center uppercase tracking-wider {{ $esHoy ? 'bg-red-50/50 dark:bg-red-950/20' : '' }}">
                                                                <div class="flex flex-col items-center gap-1">
                                                                    <span
                                                                        class="text-[10px] font-black {{ $esHoy ? 'text-red-700 dark:text-red-400' : 'text-gray-500 dark:text-gray-400' }} tracking-wider">{{ $dia }}</span>
                                                                    <span
                                                                        class="{{ $esHoy ? 'w-7 h-7 bg-red-800 text-white rounded-lg flex items-center justify-center text-[11px] font-black shadow-xs' : 'text-[13px] font-extrabold text-gray-800 dark:text-gray-200' }}">
                                                                        {{ $fechaColumna->day }}
                                                                    </span>
                                                                </div>
                                                            </th>
                                                        @endforeach
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-dashed divide-gray-200 dark:divide-gray-800">
                                                    @php $sectionActual = null; @endphp
                                                    @foreach ($intervalos as $intervalo)
                                                        @php
                                                            $seccion = $intervalo['seccion'];
                                                        @endphp

                                                        @if ($sectionActual !== $seccion)
                                                            <tr>
                                                                <td colspan="6"
                                                                    class="px-4 py-2 text-[10px] border-b border-gray-200 dark:border-gray-800 font-black uppercase tracking-widest text-gray-400 dark:text-gray-500 text-left">
                                                                    {{ $seccion }}</td>
                                                            </tr>
                                                            @php $sectionActual = $seccion; @endphp
                                                        @endif

                                                        <tr class="disease-row">
                                                            <td
                                                                class="px-3 py-3 text-center text-[11px] font-bold text-gray-500 dark:text-gray-400 border-r border-dashed border-gray-200 dark:border-gray-800 whitespace-nowrap">
                                                                {{ \Carbon\Carbon::parse($intervalo['inicio'])->format('g:i') }}
                                                                -
                                                                {{ \Carbon\Carbon::parse($intervalo['fin'])->format('g:i') }}
                                                            </td>

                                                            @foreach ($dias as $diaIndex => $dia)
                                                                @php
                                                                    $horaInicio = $intervalo['inicio'];
                                                                    $horaFin = $intervalo['fin'];

                                                                    $horarioBloque = $horarios
                                                                        ->where('dia_hpr', $dia)
                                                                        ->first(function ($h) use (
                                                                            $horaInicio,
                                                                            $horaFin,
                                                                        ) {
                                                                            $hInicio = \Carbon\Carbon::parse(
                                                                                $h->hora_inicio_hpr,
                                                                            );
                                                                            $hFin = \Carbon\Carbon::parse($h->hora_fin_hpr);
                                                                            $iInicio = \Carbon\Carbon::parse(
                                                                                $horaInicio,
                                                                            );
                                                                            $iFin = \Carbon\Carbon::parse($horaFin);
                                                                            // El bloque se superpone con el intervalo (sin contar bordes exactos)
                                                                            return $hInicio->lt($iFin) &&
                                                                                $hFin->gt($iInicio);
                                                                        });

                                                                    $bloqueLabel = $horarioBloque
                                                                        ? $dia .
                                                                            ' ' .
                                                                            \Carbon\Carbon::parse(
                                                                                $horarioBloque->hora_inicio_hpr,
                                                                            )->format('H:i') .
                                                                            ' - ' .
                                                                            \Carbon\Carbon::parse(
                                                                                $horarioBloque->hora_fin_hpr,
                                                                            )->format('H:i')
                                                                        : "$dia $horaInicio - $horaFin";
                                                                    $normalizedSlotText = $normalizeBlock($bloqueLabel);
                                                                    $fechaDelDia = $currentDate
                                                                        ->copy()
                                                                        ->addDays($diaIndex)
                                                                        ->toDateString();

                                                                    $citasConfirmadasEnSlot = $citasCalendario->filter(
                                                                        fn($cita) => in_array($cita->estado_cita_cps, [
                                                                            'confirmada',
                                                                            'realizada',
                                                                            'no_asistio',
                                                                        ]) &&
                                                                            $cita->fecha_cps &&
                                                                            $cita->fecha_cps->isSameDay($fechaDelDia) &&
                                                                            (($cita->bloque_propuesto_cps &&
                                                                                str_contains(
                                                                                    $normalizeBlock(
                                                                                        $cita->bloque_propuesto_cps,
                                                                                    ),
                                                                                    $normalizedSlotText,
                                                                                )) ||
                                                                                ($cita->hora_cps &&
                                                                                    \Carbon\Carbon::parse(
                                                                                        $cita->hora_cps,
                                                                                    )->format('H:i') === $horaInicio)),
                                                                    );
                                                                    $assignedCita = $citasConfirmadasEnSlot->first();

                                                                    $canceladaCita = $citasCalendario
                                                                        ->filter(
                                                                            fn($cita) => $cita->estado_cita_cps ===
                                                                                'cancelada' &&
                                                                                $cita->fecha_cps &&
                                                                                $cita->fecha_cps->isSameDay($fechaDelDia) &&
                                                                                $cita->bloque_propuesto_cps &&
                                                                                str_contains(
                                                                                    $normalizeBlock(
                                                                                        $cita->bloque_propuesto_cps,
                                                                                    ),
                                                                                    $normalizedSlotText,
                                                                                ),
                                                                        )
                                                                        ->sortByDesc('updated_at')
                                                                        ->first();

                                                                    $citasEnSlot = $citasPendientes->filter(function (
                                                                        $cita,
                                                                    ) use (
                                                                        $normalizedSlotText,
                                                                        $normalizeBlock,
                                                                        $dia,
                                                                        $horaInicio,
                                                                        $horaFin,
                                                                        $fechaDelDia,
                                                                    ) {
                                                                        if (
                                                                            $cita->fecha_cps &&
                                                                            \Carbon\Carbon::parse(
                                                                                $cita->fecha_cps,
                                                                            )->isSameDay($fechaDelDia)
                                                                        ) {
                                                                            if (
                                                                                $cita->hora_cps &&
                                                                                \Carbon\Carbon::parse(
                                                                                    $cita->hora_cps,
                                                                                )->format('H:i') === $horaInicio
                                                                            ) {
                                                                                return true;
                                                                            }
                                                                            if (
                                                                                $cita->bloque_propuesto_cps &&
                                                                                str_contains(
                                                                                    $normalizeBlock(
                                                                                        $cita->bloque_propuesto_cps,
                                                                                    ),
                                                                                    $normalizedSlotText,
                                                                                )
                                                                            ) {
                                                                                return true;
                                                                            }
                                                                        }
                                                                        if (
                                                                            !$cita->bloques_sugeridos_cps ||
                                                                            $cita->bloques_sugeridos_cps === 'x'
                                                                        ) {
                                                                            return false;
                                                                        }

                                                                        $raw = $cita->bloques_sugeridos_cps;
                                                                        $excepcionesStr = '';
                                                                        $horariosStr = $raw;
                                                                        if (str_contains($raw, '|')) {
                                                                            $parts = explode('|', $raw);
                                                                            $leftPart = trim($parts[0]);
                                                                            $rightPart = trim($parts[1]);
                                                                            if (
                                                                                str_contains($leftPart, 'exceptuados')
                                                                            ) {
                                                                                $excepcionesStr = trim(
                                                                                    str_replace(
                                                                                        'Días exceptuados:',
                                                                                        '',
                                                                                        $leftPart,
                                                                                    ),
                                                                                );
                                                                            }
                                                                            $horariosStr = preg_replace(
                                                                                '/^\s*Horarios\s*(propuestos)?\s*:\s*/i',
                                                                                '',
                                                                                $rightPart,
                                                                            );
                                                                        }
                                                                        if ($excepcionesStr !== '') {
                                                                            $excepcionesArray = array_map(
                                                                                'trim',
                                                                                explode(',', $excepcionesStr),
                                                                            );
                                                                            if (
                                                                                in_array(
                                                                                    $fechaDelDia,
                                                                                    $excepcionesArray,
                                                                                )
                                                                            ) {
                                                                                return false;
                                                                            }
                                                                        }
                                                                        $bloques = array_filter(
                                                                            array_map(
                                                                                'trim',
                                                                                explode(
                                                                                    ';',
                                                                                    str_replace(',', ';', $horariosStr),
                                                                                ),
                                                                            ),
                                                                        );
                                                                        foreach ($bloques as $bloque) {
                                                                            if (
                                                                                str_contains($bloque, $fechaDelDia) ||
                                                                                str_contains(
                                                                                    $normalizeBlock($bloque),
                                                                                    strtolower($dia),
                                                                                )
                                                                            ) {
                                                                                if (
                                                                                    preg_match(
                                                                                        '/(\d{1,2}:\d{2}(?:\s*[aApP][mM])?)\s*[-\x96\x97]\s*(\d{1,2}:\d{2}(?:\s*[aApP][mM])?)/i',
                                                                                        $bloque,
                                                                                        $m,
                                                                                    )
                                                                                ) {
                                                                                    $sI = \Carbon\Carbon::parse($m[1]);
                                                                                    $sF = \Carbon\Carbon::parse($m[2]);
                                                                                    if (
                                                                                        \Carbon\Carbon::parse(
                                                                                            $horaInicio,
                                                                                        )->lt($sF) &&
                                                                                        \Carbon\Carbon::parse(
                                                                                            $horaFin,
                                                                                        )->gt($sI)
                                                                                    ) {
                                                                                        return true;
                                                                                    }
                                                                                }
                                                                            }
                                                                        }
                                                                        return false;
                                                                    });
                                                                @endphp

                                                                <td data-day-col="{{ $diaIndex }}"
                                                                    class="week-day-col {{ $diaIndex === $defaultMobileDayIndex ? 'mobile-day-active' : '' }} px-2 py-2.5 sm:py-3">
                                                                    @if ($horarioBloque)
                                                                        <button type="button"
                                                                            class="block-slot-button w-full p-3 text-center transition-all drop-zone group bg-gray-100/10 dark:bg-gray-900/10
                                                                                        {{ $assignedCita
                                                                                            ? 'bg-red-50 dark:bg-red-950/40 border-red-200 dark:border-red-800/60 text-red-600 dark:text-red-400 shadow-sm'
                                                                                            : ((int) $horarioBloque->status_id === \App\Models\salud\Horario::STATUS_ACTIVE
                                                                                                ? 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700/60 text-gray-900 dark:text-gray-300 hover:border-red-300 dark:hover:border-red-700 hover:shadow-sm'
                                                                                                : 'bg-amber-50/50 dark:bg-amber-950/30 border-amber-200/80 dark:border-amber-800/50 text-amber-700 dark:text-amber-400 hover:border-amber-300 dark:hover:border-amber-700') }}"
                                                                            data-block-label="{{ $bloqueLabel }}"
                                                                            data-block-date="{{ $fechaDelDia }}"
                                                                            data-block-time="{{ $horarioBloque->hora_inicio_hpr }}"
                                                                            data-block-start="{{ \Carbon\Carbon::parse($horarioBloque->hora_inicio_hpr)->format('H:i') }}"
                                                                            data-block-end="{{ \Carbon\Carbon::parse($horarioBloque->hora_fin_hpr)->format('H:i') }}"
                                                                            data-block-active="{{ (int) $horarioBloque->status_id === \App\Models\salud\Horario::STATUS_ACTIVE ? 'true' : 'false' }}"
                                                                            data-pending-requests="{{ json_encode($citasEnSlot->map(fn($c) => ['id' => $c->id_cps, 'paciente' => $c->paciente->persona->nombres_per ?? ($c->paciente->persona->nombres_per ?? 'Paciente'), 'motivo' => $c->motivo_cps ?? 'Solicitud pendiente', 'estado' => $c->estado_cita_cps ?? 'pendiente'])->values()) }}"
                                                                            @if ($assignedCita) data-assigned-cita-id="{{ $assignedCita->id_cps }}"
                                                                                        data-assigned-paciente="{{ $assignedCita->paciente->persona->nombres_per }} {{ $assignedCita->paciente->persona->apellidos_per }}"
                                                                                        data-assigned-estado="{{ $assignedCita->estado_cita_cps }}"
                                                                                        data-assigned-block="true" @endif>

                                                                            <div
                                                                                class="flex items-center justify-center mb-1">
                                                                                <span
                                                                                    class="text-[10px] font-black uppercase tracking-wider opacity-55 group-hover:opacity-100 transition-opacity text-gray-900 dark:text-gray-400">
                                                                                    {{ \Carbon\Carbon::parse($horarioBloque->hora_inicio_hpr)->format('g:i') }}
                                                                                    -
                                                                                    {{ \Carbon\Carbon::parse($horarioBloque->hora_fin_hpr)->format('g:i') }}
                                                                                </span>
                                                                            </div>

                                                                            <div
                                                                                class="block-slot-status flex flex-col items-center gap-0.5">
                                                                                @if ($assignedCita)
                                                                                    <div
                                                                                        class="flex items-center gap-1">
                                                                                        @if ($assignedCita->estado_cita_cps === 'realizada')
                                                                                            <span
                                                                                                class="w-1.5 h-1.5 rounded-full bg-red-700"></span>
                                                                                            @elseif ($assignedCita->estado_cita_cps === 'no_asistio')
                                                                                            <span
                                                                                                class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                                                        @else
                                                                                            <span
                                                                                                class="w-1.5 h-1.5 rounded-full bg-red-800"></span>
                                                                                        @endif
                                                                                        <p
                                                                                            class="text-[10px] font-black leading-tight truncate text-red-600 dark:text-red-400">
                                                                                            {{ $assignedCita->paciente->persona->nombres_per }}
                                                                                            {{ $assignedCita->paciente->persona->apellidos_per }}
                                                                                        </p>
                                                                                    </div>
                                                                                @else
                                                                                    @if ($citasEnSlot->isNotEmpty())
                                                                                        <div
                                                                                            class="flex items-center gap-1">
                                                                                            <span
                                                                                                class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                                                            <p
                                                                                                class="text-[10px] font-black text-amber-600 dark:text-amber-400">
                                                                                                {{ $citasEnSlot->count() }}
                                                                                                Solic.</p>
                                                                                        </div>
                                                                                    @else
                                                                                        <p
                                                                                            class="text-[9px] font-extrabold text-gray-300 dark:text-gray-600 group-hover:text-gray-400 dark:group-hover:text-gray-500 uppercase tracking-wider">
                                                                                            Libre</p>
                                                                                    @endif

                                                                                    @if ($canceladaCita)
                                                                                        <div class="flex items-center justify-center gap-1 w-full mt-0.5"
                                                                                            onclick="event.stopPropagation()">
                                                                                            <span
                                                                                                class="w-1.5 h-1.5 rounded-full bg-gray-400 flex-shrink-0"
                                                                                                title="{{ $canceladaCita->cancelado_por_cps === 'paciente' ? 'Cancelado por el paciente' : 'Cancelada por el psicólogo' }}"></span>
                                                                                            <p
                                                                                                class="text-[10px] font-extrabold leading-tight truncate text-gray-400 dark:text-gray-500 line-through">
                                                                                                {{ $canceladaCita->paciente->persona->nombres_per }}
                                                                                            </p>
                                                                                            @canRoute('admin.psicologia.maestros.citas.dismiss_cancel')
                                                                                            <div onclick="dismissCancelMessage(event, {{ $canceladaCita->id_cps }})"
                                                                                                class="ml-1 text-[10px] font-black text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors flex-shrink-0 cursor-pointer"
                                                                                                title="Ocultar">✕</div>
                                                                                            @endcanRoute
                                                                                        </div>
                                                                                    @endif
                                                                                @endif
                                                                            </div>
                                                                        </button>
                                                                    @else
                                                                        <div
                                                                            class="h-10 flex items-center justify-center">
                                                                            <div
                                                                                class="w-1 h-1 bg-gray-200 dark:bg-gray-700 rounded-full">
                                                                            </div>
                                                                        </div>
                                                                    @endif
                                                                </td>
                                                            @endforeach
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <div
                                            class="mt-6 min-h-[400px] bg-white dark:bg-gray-800 rounded-3xl border-2 border-dashed border-gray-200 dark:border-gray-700/60 p-12 flex flex-col items-center justify-center text-center">
                                            <div
                                                class="w-20 h-20 bg-gray-50 dark:bg-gray-900/50 text-gray-400 dark:text-gray-500 rounded-3xl border border-gray-200/60 dark:border-gray-700/60 flex items-center justify-center mb-6">
                                                <svg class="w-10 h-10" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                </svg>
                                            </div>
                                            <h3 class="text-xl font-black text-gray-900 dark:text-white mb-2">Sin
                                                Horarios Activos</h3>
                                            <p
                                                class="text-gray-500 dark:text-gray-400 text-sm max-w-xs mx-auto font-medium">
                                                Gestiona tus grupos de horarios para comenzar a agendar citas en esta
                                                semana.</p>
                                        </div>
                                    @endif
                                @endif
                            </div>

                            <div id="agendaBlockManagerView"
                                style="background-color: var(--bg-card); border-color: var(--border-color);"
                                class="hidden opacity-0 transition-all duration-300 w-full bg-white dark:bg-gray-800 rounded-2xl sm:rounded-3xl border border-gray-200 dark:border-gray-700/60 shadow-sm overflow-hidden p-4 sm:p-6 md:p-8">
                                <div class="flex flex-col h-full min-h-[360px] sm:min-h-[400px]">
                                    <div
                                        class="flex items-start sm:items-center justify-between gap-2 border-b border-gray-200 dark:border-gray-700/60 pb-4 mb-5 sm:mb-6">
                                        <div class="min-w-0">
                                            <button type="button" onclick="closeBlockManager()"
                                                class="min-h-[36px] flex items-center gap-2 text-red-700 hover:text-red-800 dark:text-red-400 font-extrabold text-xs sm:text-sm uppercase tracking-wider mb-1.5">
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                                                </svg>
                                                Volver a la Agenda
                                            </button>
                                            <h3 class="text-lg sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight break-words"
                                                id="blockManagerTitle"></h3>
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button type="button" id="blockManagerPrevBtn"
                                                onclick="navigateBlock(-1)"
                                                class="w-10 h-10 flex items-center justify-center rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-all flex-shrink-0">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2.5" d="M15 19l-7-7 7-7" />
                                                </svg>
                                            </button>
                                            <button type="button" id="blockManagerNextBtn"
                                                onclick="navigateBlock(1)"
                                                class="w-10 h-10 flex items-center justify-center rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-all flex-shrink-0">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2.5" d="M9 5l7 7-7 7" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 flex-1" id="blockManagerGrid">
                                        <div class="flex flex-col h-full transition-all duration-300"
                                            id="colCandidatos">
                                            <div class="flex justify-between items-center px-2 mb-4">
                                                <h4
                                                    class="text-[10px] font-black text-gray-400 dark:text-gray-400 uppercase tracking-wider">
                                                    Candidatos Disponibles</h4>
                                                <span
                                                    class="text-[9px] font-black px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 uppercase tracking-wider">Lista
                                                    de Espera</span>
                                            </div>
                                            <div
                                                class="w-full h-[320px] rounded-2xl border border-gray-200 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/40 p-4 transition-all flex flex-col">
                                                <ul id="blockRequestsList"
                                                    class="space-y-3 custom-scrollbar overflow-y-auto flex-1 pr-1">
                                                </ul>
                                            </div>
                                        </div>

                                        <div class="flex flex-col h-full transition-all duration-300" id="colEstado">
                                            <div class="flex justify-between items-center px-2 mb-4">
                                                <h4
                                                    class="text-[10px] font-black text-gray-400 dark:text-gray-400 uppercase tracking-wider">
                                                    Estado de Cita</h4>
                                                <span id="blockConfirmationBadge"
                                                    class="text-[9px] font-black px-2 py-0.5 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-800/60 uppercase tracking-wider hidden">Confirmado</span>
                                            </div>
                                            <div id="blockConfirmedContainer"
                                                class="w-full h-[320px] rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/40 flex flex-col items-center justify-center p-8 text-center transition-all">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
        $permisosAgenda = collect([
            'accept' => 'admin.psicologia.maestros.citas.accept',
            'reject' => 'admin.psicologia.maestros.citas.reject',
            'remove_proposal' => 'admin.psicologia.maestros.citas.quitar_propuesta',
            'propose' => 'admin.psicologia.maestros.citas.proponer',
            'realizar' => 'admin.psicologia.maestros.citas.realizar',
            'no_asistio' => 'admin.psicologia.maestros.citas.no_asistio',
            'posponer' => 'admin.psicologia.maestros.citas.posponer',
            'cancelar' => 'admin.psicologia.maestros.citas.cancel.psicologo',
        ])->map(fn ($ruta) => auth()->user()->puedeRuta($ruta))->all();
    @endphp
    <script>
        const PERMISOS_AGENDA = @json($permisosAgenda);
        document.addEventListener('DOMContentLoaded', function() {
            const CONFIG = {
                endpoints: {
                    json: (id) => `{{ url('admin/psicologia/maestros/citas') }}/${id}/json`,
                    prioridad: (id) => `{{ url('admin/psicologia/maestros/citas') }}/${id}/prioridad`,
                    rechazar: (id) => `{{ url('admin/psicologia/maestros/citas') }}/${id}/rechazar`,
                    aceptar: (id) => `{{ url('admin/psicologia/maestros/citas') }}/${id}/aceptar`,
                    proponer: (id) => `{{ url('admin/psicologia/maestros/citas') }}/${id}/proponer`,
                    quitarPropuesta: (id) =>
                        `{{ url('admin/psicologia/maestros/citas') }}/${id}/quitar-propuesta`,
                    enviarPropuesta: (id) =>
                        `{{ url('admin/psicologia/maestros/citas') }}/${id}/enviar-propuesta`,
                    realizar: (id) => `{{ url('admin/psicologia/maestros/citas') }}/${id}/realizar`,
                    noAsistio: (id) => `{{ url('admin/psicologia/maestros/citas') }}/${id}/no-asistio`,
                    posponer: (id) => `{{ url('admin/psicologia/maestros/citas') }}/${id}/posponer`,
                    cancelar: (id) => `{{ url('admin/psicologia/maestros/citas') }}/${id}/cancelar-psicologo`,
                    pendingList: '{{ route('admin.psicologia.maestros.agenda.pending.list') }}',
                    dailyCitas: '{{ route('admin.psicologia.maestros.agenda.daily_citas') }}'
                },
                lapsoMaxDate: '{{ $ventanaAgenda['max_date'] ?? now()->addDays(30)->toDateString() }}',
                csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            };

            const HORARIOS_PSICOLOGO = {!! json_encode($horarios->map(function ($h) {
                return [
                    'dia'    => $h->dia_hpr,
                    'inicio' => \Carbon\Carbon::parse($h->hora_inicio_hpr)->format('H:i'),
                    'fin'    => \Carbon\Carbon::parse($h->hora_fin_hpr)->format('H:i'),
                ];
            })->values()) !!};

            let state = {
                currentCitaId: null,
                currentCitaIndex: -1,
                pendingCitaIds: [],
                currentBlockLabel: null,
                currentBlockDate: null,
                selectedPendingForSlot: null,
                pendingSlotTarget: null
            };

            window.selectMobileWeekDay = function(dayIndex) {
                document.querySelectorAll('.week-day-col').forEach(el => {
                    el.classList.toggle('mobile-day-active', String(el.dataset.dayCol) === String(dayIndex));
                });
                document.querySelectorAll('.mobile-day-tab').forEach(tab => {
                    const isActive = String(tab.dataset.mobileDayTab) === String(dayIndex);
                    const subSpan = tab.querySelector('span:first-child');
                    if (isActive) {
                        tab.classList.remove('text-gray-600', 'dark:text-gray-300', 'border-gray-200', 'dark:border-gray-700/70', 'hover:border-red-300');
                        tab.classList.add('bg-red-800', 'text-white', 'border-red-800', 'shadow-sm');
                        tab.style.backgroundColor = '';
                        if (subSpan) {
                            subSpan.classList.remove('text-gray-400', 'dark:text-gray-500');
                            subSpan.classList.add('text-red-100');
                        }
                    } else {
                        tab.classList.remove('bg-red-800', 'text-white', 'border-red-800', 'shadow-sm');
                        tab.classList.add('text-gray-600', 'dark:text-gray-300', 'border-gray-200', 'dark:border-gray-700/70', 'hover:border-red-300');
                        tab.style.backgroundColor = 'var(--bg-card)';
                        if (subSpan) {
                            subSpan.classList.remove('text-red-100');
                            subSpan.classList.add('text-gray-400', 'dark:text-gray-500');
                        }
                    }
                });
            };

            window.toggleMobilePendingPanel = function(forceOpen = null) {
                const panel = document.getElementById('pendingRequestsPanel');
                const chevron = document.getElementById('mobilePendingChevron');
                if (!panel) return;
                const isCurrentlyHidden = panel.classList.contains('hidden');
                const shouldOpen = forceOpen !== null ? Boolean(forceOpen) : isCurrentlyHidden;
                if (shouldOpen) {
                    panel.classList.remove('hidden');
                    panel.classList.add('flex');
                    if (chevron) chevron.classList.add('rotate-180');
                } else {
                    panel.classList.add('hidden');
                    panel.classList.remove('flex');
                    if (chevron) chevron.classList.remove('rotate-180');
                }
            };

            window.clearSelectedPendingForSlot = function() {
                state.selectedPendingForSlot = null;
                state.pendingSlotTarget = null;
                document.getElementById('mobileSelectedPatientBanner')?.classList.add('hidden');
            };

            function triggerSchedulePendingOnZone(citaId, zone) {
                if (!citaId || !zone) return;
                if (zone.dataset.assignedBlock === 'true') {
                    AppModal.alert('Horario ocupado', 'Este bloque ya tiene una cita asignada. Elige una hora libre.');
                    return;
                }

                state.currentBlockLabel = zone.dataset.blockLabel;
                if (zone.dataset.blockDate) state.currentBlockDate = zone.dataset.blockDate;

                const finHoraStr = zone.dataset?.blockEnd
                    || state.currentBlockLabel?.match(/-\s*(\d{1,2}:\d{2})/)?.[1]
                    || state.currentBlockLabel?.match(/(\d{1,2}:\d{2})/)?.[1]
                    || '23:59';
                const dropEndDT = state.currentBlockDate ? new Date(state.currentBlockDate + 'T' + finHoraStr + ':00') : new Date();
                const pendingEl = document.querySelector(`li[data-cita-id="${citaId}"]`);
                const isManual = pendingEl?.dataset.isManual === '1';

                if (dropEndDT < new Date() && !isManual) {
                    AppModal.alert('Error', 'No puedes agendar citas en fechas u horas que ya finalizaron.');
                    return;
                }

                const accionSoltar = (isManual || (pendingEl && !pendingEl.dataset.bloquesSugeridos)) ? 'accept' : 'propose';
                if (!PERMISOS_AGENDA[accionSoltar]) {
                    AppModal.alert('Acción no permitida', 'No tienes permiso para agendar citas.');
                    return;
                }

                window.clearSelectedPendingForSlot();

                if (isManual) {
                    window.showConfirmManualCita(() => handleAction('accept', citaId));
                } else if (pendingEl && !pendingEl.dataset.bloquesSugeridos) {
                    const nombrePaciente = pendingEl.dataset.patientName || 'el paciente';
                    Utils.confirm('¿Confirmar cita?',
                        `Se asignará a ${nombrePaciente} en el bloque ${state.currentBlockLabel} (${state.currentBlockDate}).`, {
                            btnColor: 'bg-red-800 hover:bg-red-900 shadow-sm'
                        }).then(confirmed => {
                        if (confirmed) handleAction('accept', citaId);
                    });
                } else {
                    handleAction('propose', citaId);
                }
            }

            window.openPatientPickerForCurrentBlock = function() {
                const cell = document.querySelector(
                    `.block-slot-button[data-block-label="${state.currentBlockLabel}"][data-block-date="${state.currentBlockDate}"]`
                );
                if (!cell) return;
                if (cell.dataset.assignedBlock === 'true') return;

                const fechaDrop = cell.dataset.blockDate || new Date().toLocaleDateString('en-CA');
                const horaInicioDrop = cell.dataset.blockStart || '';
                const horaFinDrop = cell.dataset.blockEnd || '';

                if (fechaDrop && horaFinDrop) {
                    const finDropDT = new Date(fechaDrop + 'T' + horaFinDrop + ':00');
                    if (finDropDT < new Date()) {
                        AppModal.alert('Horario pasado', 'No puedes agendar citas en bloques horarios que ya finalizaron.');
                        return;
                    }
                }

                state.pendingSlotTarget = {
                    cell,
                    date: fechaDrop,
                    start: horaInicioDrop,
                    end: horaFinDrop,
                    label: cell.dataset.blockLabel || ''
                };

                window.closeBlockManager();
                window.toggleMobilePendingPanel(true);

                const banner = document.getElementById('mobileSelectedPatientBanner');
                const bannerTitle = banner?.querySelector('p:first-child');
                const bannerName = document.getElementById('mobileSelectedPatientName');
                if (banner && bannerName) {
                    if (bannerTitle) bannerTitle.textContent = 'Bloque elegido — Toca "Agendar" en un paciente';
                    bannerName.textContent = `${fechaDrop} · ${Utils.formatAmPm(horaInicioDrop + ' - ' + horaFinDrop)}`;
                    banner.classList.remove('hidden');
                }

                setTimeout(() => {
                    const filterInput = document.getElementById('pendingFilter');
                    if (filterInput) {
                        filterInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        filterInput.focus();
                    }
                }, 320);
            };

            const Utils = {
                escapeHtml: (str) => {
                    const div = document.createElement('div');
                    div.textContent = str || '';
                    return div.innerHTML;
                },
                formatAmPm: (label) => {
                    if (!label) return 'En espera';
                    return label.replace(/(\d{1,2}):(\d{2})/g, (m, h, min) => {
                        let hh = parseInt(h);
                        return `${hh % 12 || 12}:${min} ${hh >= 12 ? 'PM' : 'AM'}`;
                    });
                },
                normalize: (l) => {
                    let s = (l || '').trim().toLowerCase()
                        .replace(/(\d{1,2}):(\d{2})\s*(am|pm)\b/g, (m, h, min, ampm) => {
                            let hh = parseInt(h);
                            if (ampm === 'pm' && hh < 12) hh += 12;
                            if (ampm === 'am' && hh === 12) hh = 0;
                            return `${hh < 10 ? '0' : ''}${hh}:${min}`;
                        });
                    return s.replace(/(\d{1,2}:\d{2}):\d{2}/g, '$1')
                        .replace(/\s*[-–—]\s*/g, '-')
                        .replace(/\s+/g, ' ')
                        .replace(/(^|\s|-)(\d):/g, '$10$2:');
                },
                api: (url, method = 'GET', body = null) => {
                    const options = {
                        method,
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CONFIG.csrfToken
                        }
                    };
                    if (body) options.body = JSON.stringify(body);
                    return fetch(url, options).then(res => res.ok ? res.json() : Promise.reject(res));
                },
                confirm: (title, text, options = {}) => {
                    return new Promise((resolve) => {
                        const m = document.getElementById('confirmModal');
                        const t = document.getElementById('confirmTitle');
                        const p = document.getElementById('confirmText');
                        const y = document.getElementById('confirmYesBtn');
                        const n = document.getElementById('confirmNoBtn');
                        const iconBox = document.getElementById('confirmIconBox');
                        const iconSvg = document.getElementById('confirmIconSvg');
                        const inputArea = document.getElementById('confirmInputArea');
                        const inputField = document.getElementById('confirmInputField');

                        if (title) t.innerText = title;
                        if (text) p.innerText = text;

                        const btnColor = options.btnColor ||
                            'bg-red-800 hover:bg-red-900 shadow-sm';
                        y.className =
                            `flex-1 py-3.5 px-6 ${btnColor} text-white rounded-2xl font-black text-xs uppercase tracking-wider transition-all`;

                        const iconColor = options.iconColor ||
                            'bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 border border-red-100 dark:border-red-900/30';
                        iconBox.className =
                            `w-16 h-16 ${iconColor} rounded-2xl flex items-center justify-center mb-6 mx-auto`;
                        if (iconSvg && options.icon) iconSvg.innerHTML = options.icon;

                        if (options.inputLabel) {
                            document.getElementById('confirmInputLabel').textContent = options
                                .inputLabel;
                            inputField.value = options.inputDefault || '';
                            inputArea.classList.remove('hidden');
                        } else {
                            inputArea.classList.add('hidden');
                            inputField.value = '';
                        }

                        m.classList.remove('hidden');
                        m.classList.add('flex');

                        const cleanup = (val) => {
                            m.classList.add('hidden');
                            m.classList.remove('flex');
                            y.onclick = null;
                            n.onclick = null;
                            inputField.classList.remove('border-rose-500', 'ring-rose-500/20');
                            resolve(val);
                        };

                        y.onclick = () => {
                            if (options.inputLabel && options.requireInput && !inputField.value
                                .trim()) {
                                inputField.classList.add('border-rose-500', 'ring-rose-500/20');
                                inputField.focus();
                                return;
                            }
                            cleanup(options.inputLabel ? inputField.value.trim() : true);
                        };
                        n.onclick = () => cleanup(false);
                    });
                }
            };

            function openCitaModal(id) {
                state.pendingCitaIds = Array.from(document.querySelectorAll('.pending-item')).map(i => i.dataset
                    .citaId);
                state.currentCitaId = id;
                state.currentCitaIndex = state.pendingCitaIds.indexOf(String(id));
                updateCitaNavButtons();
                Utils.api(CONFIG.endpoints.json(id)).then(renderCitaDetails).catch(err => {
                    console.error(err);
                    AppModal.alert('Error', 'Error al cargar la cita.');
                });
            }

            function renderCitaDetails(cita) {
                const set = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = val || '-';
                };

                set('citaPacienteName', cita.paciente);
                set('citaPsicologoName', 'Psicólogo: ' + (cita.psicologo || '-'));
                set('citaFechaSolicitud', cita.fecha_solicitud_iso ? new Date(cita.fecha_solicitud_iso)
                    .toLocaleTimeString([], {
                        hour: 'numeric',
                        minute: '2-digit',
                        hour12: true
                    }) : cita.fecha_solicitud);
                set('citaFechaConfirmada', cita.fecha_confirmada || 'Pendiente');
                set('citaBloqueConfirmado', Utils.formatAmPm(cita.bloque_confirmado));
                set('citaEstado', cita.estado);
                set('citaMotivo', cita.motivo);
                set('citaBloqueTag', (cita.estado || '').toUpperCase());

                const pMap = {
                    baja: 'bg-emerald-500',
                    media: 'bg-red-800',
                    alta: 'bg-amber-500',
                    crítica: 'bg-rose-500'
                };
                const dot = document.getElementById('citaPrioridadDot');
                if (dot) dot.className = `h-2 w-2 rounded-full ${pMap[cita.prioridad] || 'bg-red-800'}`;
                set('citaPrioridadTexto', (cita.prioridad || 'Media').charAt(0).toUpperCase() + (cita.prioridad ||
                    'media').slice(1));

                document.querySelectorAll('.prioridad-radio').forEach(r => r.checked = r.value === cita.prioridad);
                document.getElementById('prioridadMensaje')?.classList.add('hidden');

                const avatarContainer = document.getElementById('citaAvatarContainer');
                const avatarImg = document.getElementById('citaAvatarImg');
                const avatarText = document.getElementById('citaAvatarText');
                if (avatarContainer && avatarImg && avatarText) {
                    if (cita.paciente_foto && cita.paciente_foto !== '') {
                        avatarImg.src = cita.paciente_foto;
                        avatarImg.classList.remove('hidden');
                        avatarText.classList.add('hidden');
                    } else {
                        avatarImg.classList.add('hidden');
                        avatarText.classList.remove('hidden');
                        avatarText.textContent = (cita.paciente || 'P').split(' ').map(n => n[0]).join('')
                            .toUpperCase().slice(0, 2);
                    }
                }

                const cont = document.getElementById('citaBloquesSugeridos');
                if (cont) {
                    cont.innerHTML = '';
                    const raw = cita.bloques_sugeridos_cps || '';
                    let horariosStr = raw;
                    if (raw.includes('|')) {
                        const parts = raw.split('|');
                        horariosStr = parts[1].replace('Horarios:', '').trim();
                    }
                    const list = horariosStr.split(';').map(s => s.trim()).filter(Boolean);
                    if (!list.length) {
                        const empty = document.createElement('span');
                        empty.className = 'text-[10px] font-bold text-gray-400 dark:text-gray-500 italic';
                        empty.textContent = 'No hay horarios sugeridos';
                        cont.appendChild(empty);
                    } else {
                        list.forEach(txt => {
                            const chip = document.createElement('span');
                            chip.className =
                                'px-3 py-1 bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 border border-red-100 dark:border-red-900/30 rounded-2xl text-xs font-extrabold uppercase tracking-wider';
                            chip.textContent = txt;
                            cont.appendChild(chip);
                        });
                    }
                }

                const propInfo = document.getElementById('citaPropuestaInfo');
                const propAcciones = document.getElementById('citaPropuestaAcciones');
                const enviarBtn = document.getElementById('enviarPropuestaBtn');

                if (propInfo && propAcciones) {
                    propInfo.className = 'p-4 rounded-2xl border text-xs font-medium shadow-sm transition-all ';
                    propInfo.classList.add('hidden');
                    propAcciones.classList.add('hidden');

                    const propList = (cita.bloques_propuestos_cps || '').split(/[;,]/).map(s => s.trim()).filter(
                        Boolean);

                    if (cita.propuesta_estado_cps === 'pospuesta_por_paciente') {
                        propInfo.classList.remove('hidden');
                        propInfo.classList.add('bg-amber-50', 'dark:bg-amber-950/40', 'border-amber-200',
                            'dark:border-amber-800/60', 'text-amber-700', 'dark:text-amber-400');
                        propInfo.innerHTML =
                            `El paciente solicitó posponer la cita para el <strong>${cita.fecha_propuesta_paciente_cps || ''}</strong> (${cita.hora_propuesta_paciente_cps || ''}).<br><strong>Motivo:</strong> ${Utils.escapeHtml(cita.motivo_posponer_cps || '')}`;
                    } else if (cita.propuesta_estado_cps === 'posposicion_aceptada' || cita.propuesta_estado_cps === 'reasignada_por_psicologo') {
                        propInfo.classList.remove('hidden');
                        propInfo.classList.add('bg-emerald-50', 'dark:bg-emerald-950/40', 'border-emerald-200',
                            'dark:border-emerald-800/60', 'text-emerald-700', 'dark:text-emerald-400');
                        propInfo.innerHTML = `Horario actualizado y confirmado directamente para el paciente.`;
                    } else if (cita.propuesta_estado_cps === 'posposicion_rechazada') {
                        propInfo.classList.remove('hidden');
                        propInfo.classList.add('bg-rose-50', 'dark:bg-rose-950/40', 'border-rose-200',
                            'dark:border-rose-800/60', 'text-rose-700', 'dark:text-rose-400');
                        propInfo.innerHTML = `Se rechazó la posposición y se mantiene el horario original.`;
                    }
                }

                const m = document.getElementById('citaDetailsModal');
                if (m) {
                    m.classList.remove('hidden');
                    m.classList.add('flex');
                }
            }

            function updateCitaNavButtons() {
                const p = document.getElementById('prevCitaBtn'),
                    n = document.getElementById('nextCitaBtn');
                if (p && n) {
                    p.disabled = state.currentCitaIndex <= 0;
                    n.disabled = state.currentCitaIndex < 0 || state.currentCitaIndex >= state.pendingCitaIds
                        .length - 1;
                }
            }

            function openBlockManager(cell) {
                if (!cell) return;
                state.currentBlockLabel = cell.dataset.blockLabel;
                state.currentBlockDate = cell.dataset.blockDate;

                const title = document.getElementById('blockManagerTitle');
                if (title) {
                    const parsedDate = new Date(state.currentBlockDate + 'T12:00:00');
                    const dateStr = isNaN(parsedDate.getTime()) ? '' : parsedDate.toLocaleDateString('es-ES', {
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long'
                    });
                    const timeOnly = (state.currentBlockLabel || '').replace(/^[a-záéíóúñü]+\s+/i, '');
                    title.textContent = dateStr.charAt(0).toUpperCase() + dateStr.slice(1) + ' · ' + Utils
                        .formatAmPm(timeOnly);
                }

                renderBlockRequests(cell);

                const mainView = document.getElementById('agendaMainView');
                const blockView = document.getElementById('agendaBlockManagerView');
                if (mainView && blockView && blockView.classList.contains('hidden')) {
                    mainView.classList.add('opacity-0');
                    setTimeout(() => {
                        mainView.classList.add('hidden');
                        blockView.classList.remove('hidden');
                        void blockView.offsetWidth;
                        blockView.classList.remove('opacity-0');
                    }, 300);
                }
            }

            window.closeBlockManager = function() {
                const mainView = document.getElementById('agendaMainView');
                const blockView = document.getElementById('agendaBlockManagerView');
                if (mainView && blockView) {
                    blockView.classList.add('opacity-0');
                    setTimeout(() => {
                        blockView.classList.add('hidden');
                        mainView.classList.remove('hidden');
                        void mainView.offsetWidth;
                        mainView.classList.remove('opacity-0');
                    }, 300);
                }
            };

            window.navigateBlock = function(dir) {
                const allButtons = Array.from(document.querySelectorAll('.block-slot-button'));
                if (!allButtons.length) return;

                const uniqueBlocksMap = new Map();
                allButtons.forEach(b => {
                    const key = b.dataset.blockDate + '|' + b.dataset.blockLabel;
                    if (!uniqueBlocksMap.has(key)) uniqueBlocksMap.set(key, b);
                });
                const buttons = Array.from(uniqueBlocksMap.values()).sort((a, b) => {
                    return new Date(a.dataset.blockDate + 'T' + (a.dataset.blockTime || '00:00:00'))
                        .getTime() -
                        new Date(b.dataset.blockDate + 'T' + (b.dataset.blockTime || '00:00:00'))
                        .getTime();
                });

                let currentIndex = buttons.findIndex(b => b.dataset.blockLabel === state.currentBlockLabel && b
                    .dataset.blockDate === state.currentBlockDate);
                if (currentIndex === -1) currentIndex = 0;

                let nextIndex = currentIndex + dir;
                if (nextIndex < 0) nextIndex = buttons.length - 1;
                if (nextIndex >= buttons.length) nextIndex = 0;

                if (buttons[nextIndex]) openBlockManager(buttons[nextIndex]);
            };

            function renderBlockRequests(cell) {
                const list = document.getElementById('blockRequestsList');
                const assignedList = document.getElementById('blockConfirmedContainer');
                const badge = document.getElementById('blockConfirmationBadge');
                const colCandidatos = document.getElementById('colCandidatos');
                const colEstado = document.getElementById('colEstado');

                list.innerHTML = '';
                assignedList.innerHTML = '';

                const assignedPac = cell.dataset.assignedPaciente;
                const assignedId = cell.dataset.assignedCitaId;
                const assignedEstado = cell.dataset.assignedEstado;

                if (assignedPac) {
                    colCandidatos?.classList.add('hidden');
                    colCandidatos?.classList.remove('lg:col-span-2');
                    colEstado?.classList.remove('hidden');
                    colEstado?.classList.add('lg:col-span-2');

                    if (badge) {
                        badge.classList.remove('hidden');
                        badge.textContent = assignedEstado === 'realizada' ? 'Realizada' : (assignedEstado ===
                            'no_asistio' ? 'Ausente' : 'Confirmado');
                        badge.className =
                            `px-3 py-1 rounded-full ${assignedEstado === 'realizada' ? 'bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-800/60' : (assignedEstado === 'no_asistio' ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800/60' : 'bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-800/60')} text-[9px] font-black uppercase tracking-wider shadow-sm`;
                    }

                    let actionButtons = '';
                    if (assignedEstado === 'confirmada') {
                        const botonesAsignado = [
                            PERMISOS_AGENDA.realizar ? `<button type="button" id="btn-realizar-${assignedId}" class="px-5 py-2.5 bg-red-800 hover:bg-red-900 text-white rounded-2xl font-black text-xs shadow-sm transition-all uppercase tracking-wider active:scale-95">Realizada</button>` : '',
                            PERMISOS_AGENDA.no_asistio ? `<button type="button" id="btn-no-asistio-${assignedId}" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-2xl font-black text-xs shadow-sm transition-all uppercase tracking-wider active:scale-95">Ausente</button>` : '',
                            PERMISOS_AGENDA.posponer ? `<button type="button" id="btn-posponer-${assignedId}" class="px-5 py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded-2xl font-black text-xs shadow-sm transition-all uppercase tracking-wider active:scale-95">Reagendar</button>` : '',
                            PERMISOS_AGENDA.cancelar ? `<button type="button" id="btn-cancelar-${assignedId}" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-600 dark:text-gray-300 rounded-2xl font-black text-xs transition-all uppercase tracking-wider active:scale-95">Cancelar</button>` : '',
                        ].join('');
                        if (botonesAsignado) {
                            actionButtons = `
                            <div class="flex flex-wrap justify-center gap-3 mt-6">
                                ${botonesAsignado}
                            </div>`;
                        }
                    }

                    assignedList.innerHTML = `
                        <div class="w-16 h-16 rounded-2xl bg-red-800 text-white flex items-center justify-center shadow-md mb-4 ring-4 ring-gray-100 dark:ring-gray-700/60">
                            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        </div>
                        <span class="text-[10px] font-black text-red-600 dark:text-red-400 uppercase tracking-wider mb-1">Paciente Asignado</span>
                        <h3 class="text-xl font-black text-gray-900 dark:text-white tracking-tight">${Utils.escapeHtml(assignedPac)}</h3>
                        ${actionButtons}`;

                    if (assignedEstado === 'confirmada') {
                        document.getElementById(`btn-realizar-${assignedId}`)?.addEventListener('click', () =>
                            handleAction('realizar', assignedId));
                        document.getElementById(`btn-no-asistio-${assignedId}`)?.addEventListener('click', () =>
                            handleAction('no_asistio', assignedId));
                        document.getElementById(`btn-posponer-${assignedId}`)?.addEventListener('click', () =>
                            handleAction('posponer', assignedId));
                        document.getElementById(`btn-cancelar-${assignedId}`)?.addEventListener('click', () =>
                            handleAction('cancelar', assignedId));
                    }
                } else {
                    colEstado?.classList.add('hidden');
                    colEstado?.classList.remove('lg:col-span-2');
                    colCandidatos?.classList.remove('hidden');
                    colCandidatos?.classList.add('lg:col-span-2');
                    badge?.classList.add('hidden');

                    assignedList.innerHTML =
                        `
                        <div class="w-16 h-16 bg-gray-50 dark:bg-gray-900/50 text-gray-400 dark:text-gray-500 rounded-2xl border border-gray-200 dark:border-gray-700/60 flex items-center justify-center mb-4">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <p class="text-xs font-black text-gray-400 dark:text-gray-400 uppercase tracking-wider">No hay paciente confirmado aún.</p>`;

                    const candidates = getCandidatesForBlock(state.currentBlockLabel, state.currentBlockDate);
                    if (!candidates.length) {
                        list.innerHTML = `
                            <div class="flex-1 flex flex-col items-center justify-center h-full text-center py-8 px-4">
                                <div class="w-14 h-14 bg-gray-50 dark:bg-gray-900/50 text-gray-400 dark:text-gray-500 rounded-2xl border border-gray-200 dark:border-gray-700/60 flex items-center justify-center mb-3">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                </div>
                                <p class="text-xs font-black text-gray-400 dark:text-gray-400 uppercase tracking-wider mb-4">Sin pacientes interesados</p>
                                <button type="button" onclick="openPatientPickerForCurrentBlock()"
                                    class="min-h-[42px] px-4 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold shadow-sm transition-all active:scale-95 flex items-center gap-2">
                                    <i class="fas fa-user-plus text-xs"></i>
                                    <span>Buscar paciente para agendar aquí</span>
                                </button>
                            </div>`;
                    } else {
                        const addQuickLi = document.createElement('li');
                        addQuickLi.className = 'mb-1';
                        addQuickLi.innerHTML = `
                            <button type="button" onclick="openPatientPickerForCurrentBlock()"
                                class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-dashed border-red-300 dark:border-red-800 text-red-700 dark:text-red-300 hover:bg-red-50/50 dark:hover:bg-red-950/30 text-xs font-bold flex items-center justify-center gap-2 transition-all">
                                <i class="fas fa-user-plus text-[11px]"></i>
                                <span>Agendar otro paciente en este bloque</span>
                            </button>`;
                        list.appendChild(addQuickLi);
                        candidates.forEach(can => {
                            const li = document.createElement('li');
                            li.className =
                                `group rounded-2xl border border-emerald-200 dark:border-emerald-800/60 p-4 transition-all`;
                            li.innerHTML = `
                                <div class="flex justify-between items-center gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-10 rounded-xl bg-gray-100 dark:bg-gray-700/60 flex items-center justify-center">
                                            <svg class="h-5 w-5 text-gray-400 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        </div>
                                        <div class="flex flex-col">
                                            ${can.status === 'proposed'
                                                ? (can.propuestaEstado === 'pendiente'
                                                    ? '<span class="text-[9px] font-black text-amber-600 dark:text-amber-400 uppercase tracking-wider">Contrapropuesta enviada, en espera</span>'
                                                    : '<span class="text-[9px] font-black text-red-600 dark:text-red-400 uppercase tracking-wider">Agregado al bloque</span>')
                                                : '<span class="text-[9px] font-black text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Solicitado por el paciente</span>'}
                                            <span class="text-sm font-black text-gray-900 dark:text-white">${Utils.escapeHtml(can.paciente)}</span>
                                        </div>
                                    </div>
                                    <div class="flex gap-2">
                                        ${PERMISOS_AGENDA.accept ? `<button title="Aceptar" class="block-request-action-btn h-9 w-9 flex items-center justify-center rounded-xl border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-600 hover:text-white dark:hover:bg-emerald-600 dark:hover:text-white transition-colors" data-action="accept" data-cita-id="${can.citaId}">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                        </button>` : ''}
                                        ${PERMISOS_AGENDA.reject ? `<button title="Rechazar" class="block-request-action-btn h-9 w-9 flex items-center justify-center rounded-xl border border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white dark:hover:bg-rose-600 dark:hover:text-white transition-colors" data-action="reject" data-cita-id="${can.citaId}">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>` : ''}
                                        ${PERMISOS_AGENDA.remove_proposal ? `<button title="Quitar sugerencia" class="block-request-action-btn h-9 w-9 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-700/60 text-gray-500 dark:text-gray-400 hover:bg-gray-600 hover:text-white dark:hover:bg-gray-600 dark:hover:text-white transition-colors" data-action="remove_proposal" data-cita-id="${can.citaId}">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        </button>` : ''}
                                    </div>
                                </div>`;
                            list.appendChild(li);
                        });
                    }
                }
            }

            function isBlockSuggested(sug, label, blockDate) {
                if (!sug) return false;
                const normLabel = Utils.normalize(label);
                const labelDayMatch = normLabel.match(/^([a-záéíóúñ]+)/);
                const labelDay = labelDayMatch ? labelDayMatch[1] : '';
                const timesMatch = normLabel.match(/(\d{2}:\d{2})-(\d{2}:\d{2})/);
                const labelTimes = timesMatch ? [timesMatch[1], timesMatch[2]] : [];

                let parts = sug.split('|');
                let excepcionesStr = '';
                let horariosStr = sug;
                if (parts.length > 1) {
                    const leftPart = parts[0].trim();
                    const rightPart = parts[1].trim();
                    if (leftPart.toLowerCase().includes('exceptuados')) {
                        excepcionesStr = leftPart.replace(/D[íi]as exceptuados:/i, '').trim();
                    }
                    horariosStr = rightPart.replace(/^\s*Horarios\s*(propuestos)?\s*:\s*/i, '').trim();
                } else {
                    horariosStr = sug.replace(/^\s*Horarios\s*(propuestos)?\s*:\s*/i, '').trim();
                }

                if (blockDate && excepcionesStr) {
                    const excArray = excepcionesStr.split(',').map(s => s.trim());
                    if (excArray.includes(blockDate)) return false;
                }
                if (blockDate) {
                    const bd = new Date(blockDate + 'T00:00:00');
                    const today = new Date();
                    today.setHours(0, 0, 0, 0);
                    const maxD = new Date(CONFIG.lapsoMaxDate + 'T23:59:59');
                    if (bd < today || bd > maxD) return false;
                }

                return horariosStr.split(';').map(s => s.trim()).filter(Boolean).some(b => {
                    if (blockDate && b.includes(blockDate)) {
                        const mTimes = b.match(
                            /(\d{1,2}:\d{2}(?:\s*[aApP][mM])?)\s*[-–—]\s*(\d{1,2}:\d{2}(?:\s*[aApP][mM])?)/i
                        );
                        if (mTimes && labelTimes.length === 2) {
                            const toMin = (t) => {
                                const m = t.trim().match(/(\d{1,2}):(\d{2})\s*([aApP][mM])?/);
                                if (!m) return 0;
                                let h = parseInt(m[1]),
                                    min = parseInt(m[2]);
                                const ap = (m[3] || '').toLowerCase();
                                if (ap === 'pm' && h !== 12) h += 12;
                                if (ap === 'am' && h === 12) h = 0;
                                return h * 60 + min;
                            };
                            const bStart = toMin(mTimes[1]);
                            const bEnd = toMin(mTimes[2]);
                            const [lh1, lm1] = labelTimes[0].split(':').map(Number);
                            const [lh2, lm2] = labelTimes[1].split(':').map(Number);
                            return (lh1 * 60 + lm1) < bEnd && (lh2 * 60 + lm2) > bStart;
                        }
                        return true;
                    }
                    const normB = Utils.normalize(b);
                    if (!normB.includes(labelDay)) return false;
                    const m = normB.match(/(\d{2}:\d{2})-(\d{2}:\d{2})/);
                    if (m && labelTimes.length > 0) return labelTimes[0] < m[2] && labelTimes[1] > m[1];
                    return false;
                });
            }

            function getCandidatesForBlock(label, blockDate) {
                const normLabel = Utils.normalize(label);
                return Array.from(document.querySelectorAll('.pending-item')).filter(i => {
                    const sug = i.dataset.bloquesSugeridos || '';
                    const pro = i.dataset.bloquesPropuestos || '';
                    const propEstado = i.dataset.propuestaEstado || '';
                    const matchesSug = isBlockSuggested(sug, label, blockDate);
                    let matchesPro = false;
                    if (pro) {
                        matchesPro = pro.split(';').map(p => p.trim()).some(b => {
                            const parts = b.split('|');
                            return (parts.length === 2 && parts[0] === blockDate && Utils.normalize(
                                    parts[1]) === normLabel) ||
                                (Utils.normalize(b) === normLabel);
                        }) && propEstado !== 'rechazada';
                    }
                    return matchesSug || matchesPro;
                }).map(i => {
                    const pro = i.dataset.bloquesPropuestos || '';
                    const propEstado = i.dataset.propuestaEstado || '';
                    let status = 'interested';
                    if (pro && propEstado !== 'rechazada') {
                        pro.split(';').forEach(b => {
                            const parts = b.split('|');
                            if ((parts.length === 2 && parts[0] === blockDate && Utils.normalize(
                                    parts[1]) === normLabel) || Utils.normalize(b) === normLabel)
                                status = 'proposed';
                        });
                    }
                    return {
                        citaId: i.dataset.citaId,
                        paciente: i.dataset.patientName || 'Paciente',
                        status,
                        propuestaEstado: propEstado
                    };
                });
            }

            function handleAction(action, id, targetBtn = null) {
                const normalizedAction = action === 'complete' ? 'realizar' : (action === 'cancel_confirmada' ?
                    'cancelar' : action);

                if (targetBtn) {
                    targetBtn.disabled = true;
                    targetBtn.classList.add('opacity-50', 'cursor-wait');
                    if (!targetBtn.innerHTML.includes('svg')) targetBtn.innerText = '...';
                }

                const enableBtn = () => {
                    if (targetBtn) {
                        targetBtn.disabled = false;
                        targetBtn.classList.remove('opacity-50', 'cursor-wait');
                    }
                };

                switch (normalizedAction) {
                    case 'reject':
                        Utils.confirm('Rechazar solicitud', 'Por favor, indica el motivo del rechazo.', {
                            iconColor: 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800/60',
                            icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>',
                            btnColor: 'bg-rose-600 hover:bg-rose-700 shadow-sm',
                            inputLabel: 'Motivo',
                            inputDefault: 'Lo siento, no puedo atenderte en este momento.'
                        }).then(reason => {
                            if (!reason) {
                                enableBtn();
                                return;
                            }
                            Utils.api(CONFIG.endpoints.rechazar(id), 'PATCH', {
                                    motivo_rechazo: reason === true ?
                                        'Lo siento, no puedo atenderte en este momento.' : reason
                                })
                                .then(res => {
                                    if (typeof showToast === 'function') showToast(res.message ||
                                        'Solicitud rechazada.', 'success');
                                    refreshAll();
                                })
                                .catch(err => {
                                    console.error(err);
                                    enableBtn();
                                    AppModal.alert('Error', 'Error al rechazar la solicitud.');
                                });
                        });
                        return;

                    case 'accept':
                        const timeMatch = state.currentBlockLabel ? state.currentBlockLabel.match(
                            /(\d{1,2}:\d{2})/) : null;
                        const timeStr = timeMatch ? timeMatch[1] : '00:00';
                        const selectedDT = state.currentBlockDate ? new Date(state.currentBlockDate + 'T' +
                            timeStr + ':00') : new Date();
                        const citaElAccept = document.querySelector(`li[data-cita-id="${id}"]`);
                        const isManualAccept = citaElAccept && citaElAccept.dataset.isManual === '1';

                        const finHoraAccept = state.currentBlockLabel?.match(/-\s*(\d{1,2}:\d{2})/)?.[1]
                            || state.currentBlockLabel?.match(/(\d{1,2}:\d{2})/)?.[1]
                            || '23:59';
                        const selectedEndDT = state.currentBlockDate ? new Date(state.currentBlockDate + 'T' + finHoraAccept + ':00') : selectedDT;

                        if (selectedEndDT < new Date() && !isManualAccept) {
                            AppModal.alert('Error', 'No puedes agendar citas en fechas u horas que ya finalizaron.');
                            enableBtn();
                            return;
                        }
                        const existingCands = getCandidatesForBlock(state.currentBlockLabel, state
                            .currentBlockDate);
                        if (existingCands.some(c => c.propuestaEstado === 'pendiente' && c.citaId !== id
                                .toString())) {
                            AppModal.alert('Acción no permitida',
                                'Hay una contrapropuesta pendiente de respuesta en este bloque.');
                            enableBtn();
                            return;
                        }

                        Utils.api(CONFIG.endpoints.json(id)).then(cita => {
                            const caminoA = isBlockSuggested(cita.bloques_sugeridos_cps, state
                                    .currentBlockLabel, state.currentBlockDate) || ['cualquier_dia',
                                    'aceptada'
                                ].includes(cita.propuesta_estado_cps) ||
                                !cita.bloques_sugeridos_cps;

                            if (caminoA) {
                                Utils.api(CONFIG.endpoints.aceptar(id), 'PATCH', {
                                    fecha: state.currentBlockDate || new Date().toISOString().split(
                                        'T')[0],
                                    hora: state.currentBlockLabel?.match(/(\d{1,2}:\d{2})/)?.[1],
                                    bloque: state.currentBlockLabel
                                }).then(res => {
                                    if (res.status === 'error') {
                                        enableBtn();
                                        AppModal.alert('Error', res.message ||
                                            'Error al confirmar la cita');
                                        return;
                                    }
                                    document.querySelectorAll(
                                        `.block-slot-button[data-block-label="${state.currentBlockLabel}"][data-block-date="${state.currentBlockDate}"]`
                                    ).forEach(cell => {
                                        cell.dataset.assignedBlock = 'true';
                                        cell.dataset.assignedPaciente = res.paciente ||
                                            'Paciente';
                                        cell.dataset.assignedCitaId = res.cita_id || id;
                                        cell.dataset.assignedEstado = 'confirmada';
                                        const blockView = document.getElementById(
                                            'agendaBlockManagerView');
                                        if (blockView && !blockView.classList.contains(
                                                'hidden')) renderBlockRequests(cell);
                                    });
                                    updateCalendarStatuses();
                                    if (typeof showToast === 'function') {
                                        showToast(res.message || 'Cita confirmada exitosamente.', 'success');
                                    }
                                    refreshAll();
                                    setTimeout(() => window.location.reload(), 450);
                                }).catch(err => {
                                    console.error(err);
                                    enableBtn();
                                    err instanceof Response ? err.json().then(d => AppModal.alert(
                                        'Error', d.message || 'Error.')).catch(() => AppModal
                                        .alert('Error', 'Error.')) : AppModal.alert('Error',
                                        'Error.');
                                });
                            } else {
                                Utils.confirm('Confirmar en nueva fecha exacta',
                                    'El paciente eligió otro horario inicialmente. Al asignar este bloque, la cita quedará confirmada directamente para esa fecha y hora exacta.', {
                                        iconColor: 'bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-800/60',
                                        icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
                                        btnColor: 'bg-red-800 hover:bg-red-900 shadow-sm'
                                    }).then(confirmed => {
                                    if (!confirmed) {
                                        enableBtn();
                                        return;
                                    }
                                    Utils.api(CONFIG.endpoints.proponer(id), 'PATCH', {
                                            fecha: state.currentBlockDate,
                                            bloque: state.currentBlockLabel
                                        })
                                        .then(res => {
                                            if (res.status === 'error') throw new Error(res.message);
                                            if (typeof showToast === 'function') {
                                                showToast(res.message || 'Cita confirmada en el bloque asignado.', 'success');
                                            }
                                            refreshAll();
                                            setTimeout(() => window.location.reload(), 450);
                                        })
                                        .catch(err => {
                                            console.error(err);
                                            enableBtn();
                                            err instanceof Error ? AppModal.alert('Error', err.message) : err instanceof Response ? err
                                                .json().then(d => AppModal.alert('Error', d.message || 'Error.')).catch(() => AppModal.alert('Error', 'Error.')) : AppModal.alert('Error', 'Error al confirmar la cita.');
                                        });
                                });
                            }
                        }).catch(err => {
                            console.error(err);
                            enableBtn();
                            AppModal.alert('Error', 'Error al validar el estado de la cita.');
                        });
                        return;

                    case 'propose':
                        const proposeDT = state.currentBlockDate ? new Date(state.currentBlockDate + 'T' + (state
                            .currentBlockLabel?.match(/(\d{1,2}:\d{2})/)?.[1] || '00:00') + ':00') : new Date();
                        if (proposeDT < new Date()) {
                            AppModal.alert('Error', 'No puedes sugerir bloques en fechas u horas pasadas.');
                            enableBtn();
                            return;
                        }
                        const currentCell = document.querySelector(
                            `.block-slot-button[data-block-label="${state.currentBlockLabel}"][data-block-date="${state.currentBlockDate}"]`
                        );
                        if (currentCell?.dataset.assignedBlock === 'true') {
                            AppModal.alert('Bloque ocupado', 'Este bloque ya tiene una cita confirmada.');
                            enableBtn();
                            return;
                        }
                        const existingCandsPropose = getCandidatesForBlock(state.currentBlockLabel, state
                            .currentBlockDate);
                        if (existingCandsPropose.some(c => c.citaId == id)) {
                            AppModal.alert('Acción no permitida',
                                'Este paciente ya está propuesto en este bloque.');
                            enableBtn();
                            return;
                        }
                        if (existingCandsPropose.length >= 10) {
                            AppModal.alert('Límite alcanzado', 'Este bloque ya tiene 10 solicitudes.');
                            enableBtn();
                            return;
                        }
                        if (existingCandsPropose.some(c => c.status === 'proposed' && c.propuestaEstado ===
                                'pendiente')) {
                            AppModal.alert('Acción no permitida',
                                'Ya hay una propuesta pendiente de respuesta para este bloque.');
                            enableBtn();
                            return;
                        }
                        Utils.api(CONFIG.endpoints.proponer(id), 'PATCH', {
                                fecha: state.currentBlockDate,
                                bloque: state.currentBlockLabel
                            })
                            .then(res => {
                                if (res.status === 'error') {
                                    enableBtn();
                                    AppModal.alert('Error', res.message || 'Error al confirmar la cita.');
                                    return;
                                }
                                if (res.message && typeof showToast === 'function') showToast(res.message, 'success');
                                refreshAll();
                            })
                            .catch(err => {
                                console.error(err);
                                enableBtn();
                                err instanceof Response ? err.json().then(d => AppModal.alert('Error', d.message || 'Error.')).catch(() => AppModal.alert('Error', 'Error.')) : AppModal.alert('Error', 'Error al procesar la acción.');
                            });
                        return;

                    case 'remove_proposal':
                        Utils.api(CONFIG.endpoints.quitarPropuesta(id), 'PATCH', {
                                fecha: state.currentBlockDate,
                                bloque: state.currentBlockLabel
                            })
                            .then(res => {
                                if (res.message && typeof showToast === 'function') showToast(res.message,
                                    'success');
                                refreshAll();
                            })
                            .catch(err => {
                                console.error(err);
                                enableBtn();
                                AppModal.alert('Error', 'Error al quitar la propuesta.');
                            });
                        return;

                    case 'realizar':
                        Utils.confirm('¿Registrar evolución de la cita?',
                            'Serás redirigido a la nota de evolución clínica.', {
                                iconColor: 'bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-800/60',
                                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                                btnColor: 'bg-red-800 hover:bg-red-900 shadow-sm'
                            }).then(confirmed => {
                            if (!confirmed) {
                                enableBtn();
                                return;
                            }
                            Utils.api(CONFIG.endpoints.realizar(id), 'PATCH', {})
                                .then(res => {
                                    clearCellAssignment(id);
                                    window.location.href = res.redirect_url ||
                                        `{{ url('admin/psicologia/maestros/citas') }}/${id}/editar-nota`;
                                })
                                .catch(err => {
                                    console.error(err);
                                    enableBtn();
                                    err?.json ? err.json().then(d => {
                                        d.redirect_template ? AppModal.show('Atención', d
                                            .message, {
                                                type: 'alert',
                                                btnText: 'IR ALLÁ'
                                            }).then(() => window.location.href =
                                            '{{ route('admin.psicologia.maestros.plantillas_globales.index') }}'
                                        ) : d.is_warning ? AppModal.show('Atención', d
                                            .message, {
                                                type: 'alert',
                                                intent: 'warning'
                                            }) : AppModal.alert('Error', d.message ||
                                            'Error al procesar la cita.');
                                    }).catch(() => AppModal.alert('Error',
                                        'Error al procesar la cita.')) : AppModal.alert('Error',
                                        'Error al procesar la cita.');
                                });
                        });
                        return;

                    case 'no_asistio':
                        Utils.confirm('¿Marcar al paciente como ausente?',
                            'Se registrará la inasistencia y se procesarán las penalizaciones.', {
                                iconColor: 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-800/60',
                                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>',
                                btnColor: 'bg-amber-500 hover:bg-amber-600 shadow-sm'
                            }).then(confirmed => {
                            if (!confirmed) {
                                enableBtn();
                                return;
                            }
                            closeModals();
                            Utils.api(CONFIG.endpoints.noAsistio(id), 'PATCH', {})
                                .then(res => {
                                    if (res.status === 'error') throw new Error(res.message);
                                    clearCellAssignment(id);
                                    if (typeof showToast === 'function') showToast(res.message ||
                                        'Paciente marcado como ausente.', 'success');
                                    refreshAll();
                                    setTimeout(() => window.location.reload(), 500);
                                })
                                .catch(err => {
                                    console.error(err);
                                    enableBtn();
                                    err instanceof Error ? AppModal.alert('Error', err.message) : err
                                        ?.json ? err.json().then(d => d.is_warning ? AppModal.show(
                                            'Atención', d.message, {
                                                type: 'alert',
                                                intent: 'warning'
                                            }) : AppModal.alert('Error', d.message || 'Error.')).catch(
                                            () => AppModal.alert('Error', 'Error.')) : AppModal.alert(
                                            'Error', 'Error al registrar la inasistencia.');
                                });
                        });
                        return;

                    case 'posponer':
                        const hoyLocalStr = new Date().toLocaleDateString('en-CA');
                        if (state.currentBlockDate && state.currentBlockDate < hoyLocalStr) {
                            AppModal.show('Acción no permitida',
                                'No puedes reagendar una cita de una fecha anterior a hoy. Registra su estado actual.', {
                                    type: 'alert',
                                    intent: 'warning'
                                });
                            enableBtn();
                            return;
                        }
                        Utils.confirm('¿Desea reagendar esta cita?',
                                'La cita pasará a pendientes y esta hora quedará libre para atender a otra persona.', {
                                    btnColor: 'bg-amber-500 hover:bg-amber-600 shadow-sm'
                                })
                            .then(result => {
                                if (result === false) {
                                    enableBtn();
                                    return;
                                }
                                closeModals();
                                Utils.api(CONFIG.endpoints.posponer(id), 'PATCH', {})
                                    .then(res => {
                                        if (res.status === 'error') throw new Error(res.message);
                                        clearCellAssignment(id);
                                        updateCalendarStatuses();
                                        if (typeof showToast === 'function') showToast(res.message ||
                                            'Cita devuelta a pendientes. El horario quedó libre.', 'success');
                                        refreshAll();
                                        setTimeout(() => window.location.reload(), 500);
                                    })
                                    .catch(err => {
                                        console.error(err);
                                        enableBtn();
                                        AppModal.alert('Error', err.message ||
                                            'Error al reagendar la cita.');
                                    });
                            });
                        return;

                    case 'cancelar':
                        Utils.confirm('¿Cancelar esta cita?', 'Indica el motivo para notificar al paciente.', {
                            iconColor: 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800/60',
                            icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                            btnColor: 'bg-rose-600 hover:bg-rose-700 shadow-sm',
                            inputLabel: 'Motivo de cancelación (Obligatorio)',
                            inputDefault: 'Lo siento, surgió un inconveniente a última hora.',
                            requireInput: true
                        }).then(result => {
                            if (result === false) {
                                enableBtn();
                                return;
                            }
                            const motivo = typeof result === 'string' ? result :
                                'Cancelado por el psicólogo.';
                            closeModals();
                            Utils.api(CONFIG.endpoints.cancelar(id), 'PATCH', {
                                    motivo_cancelacion: motivo
                                })
                                .then(res => {
                                    clearCellAssignment(id);
                                    if (typeof showToast === 'function') showToast(res.message ||
                                        'Cita cancelada.', 'success');
                                    refreshAll();
                                })
                                .catch(err => {
                                    console.error(err);
                                    enableBtn();
                                    AppModal.alert('Error', 'Error al cancelar la cita.');
                                });
                        });
                        return;

                    default:
                        console.error('Acción no reconocida:', action);
                        return;
                }
            }

            function clearCellAssignment(citaId) {
                document.querySelectorAll(`.block-slot-button[data-assigned-cita-id="${citaId}"]`)
                    .forEach(cell => {
                        delete cell.dataset.assignedBlock;
                        delete cell.dataset.assignedPaciente;
                        delete cell.dataset.assignedCitaId;
                        delete cell.dataset.assignedEstado;
                        const blockView = document.getElementById('agendaBlockManagerView');
                        if (blockView && !blockView.classList.contains('hidden')) renderBlockRequests(cell);
                    });
            }

            let pendingSearchTimeout = null;
            let pendingListAbortController = null;
            let pendingSearchSequence = 0;

            function refreshAll(targetUrl = null) {
                let url = targetUrl;
                if (!url) {
                    const params = new URLSearchParams(window.location.search);
                    const q = document.getElementById('pendingFilter')?.value?.trim();
                    const p = document.getElementById('priorityFilter')?.value;
                    if (q) params.set('q', q);
                    else params.delete('q');
                    if (p) params.set('prioridad', p);
                    else params.delete('prioridad');
                    url = `${CONFIG.endpoints.pendingList}?${params.toString()}`;
                }

                const requestSequence = ++pendingSearchSequence;
                pendingListAbortController?.abort();
                pendingListAbortController = new AbortController();
                const spinner = document.getElementById('searchSpinner');
                if (spinner) spinner.classList.remove('hidden');

                fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        signal: pendingListAbortController.signal
                    })
                    .then(res => {
                        if (!res.ok) throw new Error('Error al recargar');
                        return res.text();
                    })
                    .then(html => {
                        if (requestSequence !== pendingSearchSequence) return;
                        if (spinner) spinner.classList.add('hidden');
                        const wrapper = document.getElementById('pendingListWrapper');
                        if (wrapper) wrapper.outerHTML = html;
                        applyFilters();
                        updateCalendarStatuses();
                        const blockView = document.getElementById('agendaBlockManagerView');
                        if (blockView && !blockView.classList.contains('hidden')) {
                            const cell = document.querySelector(
                                `.block-slot-button[data-block-label="${state.currentBlockLabel}"][data-block-date="${state.currentBlockDate}"]`
                            );
                            if (cell) renderBlockRequests(cell);
                            else closeBlockManager();
                        }
                    })
                    .catch(err => {
                        if (requestSequence !== pendingSearchSequence) return;
                        if (spinner) spinner.classList.add('hidden');
                        if (err.name !== 'AbortError') console.error('Refresh error:', err);
                    });
            }

            function updateCalendarStatuses() {
                document.querySelectorAll('.block-slot-button').forEach(btn => {
                    const status = btn.querySelector('.block-slot-status');
                    if (!status) return;

                    if (btn.dataset.assignedBlock === 'true') {
                        const assignedEstado = btn.dataset.assignedEstado || 'confirmada';
                        const cardStyle = assignedEstado === 'realizada'
                            ? 'border-l-4 border-l-red-800 border-red-200 dark:border-red-800/60 bg-red-50/50 dark:bg-red-950/30 text-red-900 dark:text-red-300'
                            : (assignedEstado === 'no_asistio'
                                ? 'border-l-4 border-l-rose-500 border-rose-200 dark:border-rose-800/60 bg-rose-50/50 dark:bg-rose-950/30 text-rose-800 dark:text-rose-300'
                                : 'border-l-4 border-l-emerald-500 border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/50 dark:bg-emerald-950/25 text-emerald-900 dark:text-emerald-300');
                        const dotColor = assignedEstado === 'realizada'
                            ? 'bg-red-800'
                            : (assignedEstado === 'no_asistio' ? 'bg-rose-500' : 'bg-emerald-500');
                        btn.className = `block-slot-button w-full min-h-[54px] rounded-xl border p-2.5 text-center transition-all drop-zone group shadow-xs hover:shadow ${cardStyle}`;
                        status.innerHTML =
                            `<div class="flex items-center justify-center gap-1.5 max-w-full"><span class="w-1.5 h-1.5 rounded-full shrink-0 ${dotColor}"></span><p class="text-[11px] font-bold leading-tight truncate">${Utils.escapeHtml(btn.dataset.assignedPaciente)}</p></div>`;
                    } else {
                        const isActive = btn.dataset.blockActive === 'true';
                        const cands = getCandidatesForBlock(btn.dataset.blockLabel, btn.dataset.blockDate);
                        const baseStyle = !isActive
                            ? 'border-amber-200 dark:border-amber-800/60 bg-amber-50/50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-400'
                            : (cands.length
                                ? 'border-l-4 border-l-amber-500 border-amber-200 dark:border-amber-800/60 bg-amber-50/40 dark:bg-amber-950/20 text-amber-800 dark:text-amber-300 hover:shadow-xs'
                                : 'border-dashed border-gray-200 dark:border-gray-700/70 bg-white dark:bg-gray-800/60 text-gray-700 dark:text-gray-300 hover:border-red-400 dark:hover:border-red-600 hover:bg-red-50/30 dark:hover:bg-red-950/20');
                        btn.className = `block-slot-button w-full min-h-[54px] rounded-xl border p-2.5 text-center transition-all drop-zone group ${baseStyle}`;
                        const canceledHtml = status.querySelector('.mt-0\\.5')?.outerHTML || '';
                        const statusHtml = cands.length
                            ? `<div class="flex items-center justify-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span><p class="text-[10px] font-bold text-amber-700 dark:text-amber-400">${cands.length} solic.</p></div>`
                            : '<p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 group-hover:text-red-700 dark:group-hover:text-red-400 transition-colors">Libre</p>';
                        status.innerHTML = statusHtml + canceledHtml;
                    }
                });
            }

            function applyFilters() {
                const q = document.getElementById('pendingFilter')?.value?.toLowerCase() || '';
                const p = document.getElementById('priorityFilter')?.value || '';
                let count = 0;
                document.querySelectorAll('.pending-item').forEach(i => {
                    const match = (!q || (i.dataset.patientName || '').toLowerCase().includes(q) || (i
                            .dataset.patientCedula || '').toLowerCase().startsWith(q)) &&
                        (!p || i.dataset.prioridad === p);
                    i.style.display = match ? '' : 'none';
                    if (match) count++;
                });
                document.getElementById('pendingNoResultsMessage')?.classList.toggle('hidden', count > 0);
            }

            function closeModals() {
                ['citaDetailsModal', 'dailyAgendaModal', 'detalleCitaModal'].forEach(id => {
                    const m = document.getElementById(id);
                    if (m) {
                        m.classList.add('hidden');
                        m.classList.remove('flex');
                    }
                });
            }

            document.addEventListener('click', (e) => {
                const pendingPaginationLink = e.target.closest('#pendingListWrapper nav a');
                if (pendingPaginationLink) {
                    e.preventDefault();
                    refreshAll(pendingPaginationLink.href);
                    return;
                }

                const btn = e.target.closest('button, a');
                if (!btn) return;

                if (btn.classList.contains('detail-btn')) openCitaModal(btn.dataset.citaId);
                else if (btn.classList.contains('select-pending-for-slot-btn')) {
                    const citaId = btn.dataset.citaId;
                    const pName = btn.dataset.patientName || 'Paciente';
                    if (state.pendingSlotTarget?.cell) {
                        const targetCell = state.pendingSlotTarget.cell;
                        window.toggleMobilePendingPanel(false);
                        triggerSchedulePendingOnZone(citaId, targetCell);
                        return;
                    }
                    state.selectedPendingForSlot = { citaId, name: pName };
                    window.toggleMobilePendingPanel(false);
                    const banner = document.getElementById('mobileSelectedPatientBanner');
                    const bannerTitle = banner?.querySelector('p:first-child');
                    const bannerName = document.getElementById('mobileSelectedPatientName');
                    if (banner && bannerName) {
                        if (bannerTitle) bannerTitle.textContent = 'Toca un bloque libre para agendar';
                        bannerName.textContent = pName;
                        banner.classList.remove('hidden');
                    }
                    document.getElementById('agendaMainView')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                } else if (btn.classList.contains('block-slot-button')) {
                    if (state.selectedPendingForSlot?.citaId) {
                        triggerSchedulePendingOnZone(state.selectedPendingForSlot.citaId, btn);
                    } else {
                        openBlockManager(btn);
                    }
                } else if (btn.classList.contains('block-request-action-btn')) handleAction(btn.dataset
                    .action, btn.dataset.citaId, btn);
                else if (['closeCitaModal', 'closeDailyAgendaModal'].includes(btn.id)) closeModals();
                else if (btn.id === 'prevCitaBtn') openCitaModal(state.pendingCitaIds[state
                    .currentCitaIndex - 1]);
                else if (btn.id === 'nextCitaBtn') openCitaModal(state.pendingCitaIds[state
                    .currentCitaIndex + 1]);
                else if (btn.id === 'guardarPrioridadBtn') {
                    const sel = document.querySelector('.prioridad-radio:checked')?.value;
                    if (!sel) return;
                    Utils.api(CONFIG.endpoints.prioridad(state.currentCitaId), 'PATCH', {
                            prioridad: sel
                        })
                        .then(() => {
                            document.getElementById('prioridadMensaje').textContent = 'Actualizado.';
                            document.getElementById('prioridadMensaje').classList.remove('hidden');
                            refreshAll();
                        });
                } else if (btn.classList.contains('agregar-manual-btn')) {
                    openManualCitaModal(btn);
                }


            });

            document.getElementById('pendingFilter')?.addEventListener('input', () => {
                applyFilters();
                clearTimeout(pendingSearchTimeout);
                pendingSearchTimeout = setTimeout(() => refreshAll(), 400);
            });
            document.getElementById('priorityFilter')?.addEventListener('change', () => applyFilters());

            [document.getElementById('citaDetailsModal'), document.getElementById('dailyAgendaModal')].forEach(
                m => {
                    m?.addEventListener('click', (e) => {
                        if (e.target === m) closeModals();
                    });
                });

            let draggedId = null;
            let draggedManualPatient = null;

            document.addEventListener('dragstart', (e) => {
                const manualEl = e.target.closest?.('.draggable-manual-patient');
                if (manualEl) {
                    draggedManualPatient = {
                        id: (manualEl.dataset.pacienteId || '').trim(),
                        name: (manualEl.dataset.pacienteName || manualEl.dataset.patientName || 'Paciente').trim(),
                    };
                    draggedId = null;
                    manualEl.classList.add('opacity-50');
                    return;
                }
                const el = e.target.closest?.('.draggable-patient');
                if (el) {
                    draggedId = el.dataset.citaId;
                    draggedManualPatient = null;
                    el.classList.add('opacity-50');
                }
            });
            document.addEventListener('dragend', (e) => {
                const el = e.target.closest?.('.draggable-patient, .draggable-manual-patient');
                if (el) el.classList.remove('opacity-50');
                draggedId = null;
                draggedManualPatient = null;
            });
            document.addEventListener('dragover', (e) => {
                const zone = e.target.closest('.drop-zone, #blockRequestsList, #blockConfirmedContainer');
                if (zone) {
                    e.preventDefault();
                    if (zone.classList.contains('drop-zone')) zone.classList.add('ring-2', 'ring-red-600',
                        'ring-offset-2', 'dark:ring-offset-gray-800');
                }
            });
            document.addEventListener('dragleave', (e) => {
                e.target.closest('.drop-zone')?.classList.remove('ring-2', 'ring-red-400', 'ring-red-600',
                    'ring-offset-2', 'dark:ring-offset-gray-800');
            });
            document.addEventListener('drop', (e) => {
                e.preventDefault();
                document.querySelectorAll('.drop-zone').forEach(z => z.classList.remove('ring-2',
                    'ring-red-400', 'ring-red-600', 'ring-offset-2', 'dark:ring-offset-gray-800'));

                const zone = e.target.closest('.drop-zone') || e.target.closest('#blockRequestsList') || e
                    .target.closest('#blockConfirmedContainer');

                // Caso 1: Arrastre directo de persona sin cita previa -> abre modal prellenada con fecha y hora
                if (draggedManualPatient) {
                    const paciente = draggedManualPatient;
                    draggedManualPatient = null;

                    if (!zone || !zone.classList.contains('drop-zone')) return;

                    if (zone.dataset.assignedBlock === 'true') {
                        AppModal.alert('Horario ocupado', 'Este bloque ya tiene una cita asignada. Suelta al paciente en una hora libre.');
                        return;
                    }

                    const fechaDrop = zone.dataset.blockDate || new Date().toLocaleDateString('en-CA');
                    const horaInicioDrop = zone.dataset.blockStart || '';
                    const horaFinDrop = zone.dataset.blockEnd || '';

                    if (fechaDrop && horaFinDrop) {
                        const finDropDT = new Date(fechaDrop + 'T' + horaFinDrop + ':00');
                        if (finDropDT < new Date()) {
                            AppModal.alert('Horario pasado', 'No puedes agendar citas en bloques horarios que ya finalizaron.');
                            return;
                        }
                    }

                    openManualCitaModalForDrop(paciente, fechaDrop, horaInicioDrop, horaFinDrop);
                    return;
                }

                if (!draggedId) return;

                if (!zone) {
                    draggedId = null;
                    return;
                }

                if (zone.classList.contains('drop-zone')) {
                    state.currentBlockLabel = zone.dataset.blockLabel;
                    if (zone.dataset.blockDate) state.currentBlockDate = zone.dataset.blockDate;
                }

                const finHoraStr = zone.dataset?.blockEnd
                    || state.currentBlockLabel?.match(/-\s*(\d{1,2}:\d{2})/)?.[1]
                    || state.currentBlockLabel?.match(/(\d{1,2}:\d{2})/)?.[1]
                    || '23:59';
                const dropEndDT = state.currentBlockDate ? new Date(state.currentBlockDate + 'T' + finHoraStr + ':00') : new Date();
                const draggedEl = document.querySelector(`li[data-cita-id="${draggedId}"]`);
                const isManual = draggedEl?.dataset.isManual === '1';
                const currentDraggedId = draggedId;
                draggedId = null;

                if (dropEndDT < new Date() && !isManual) {
                    AppModal.alert('Error', 'No puedes agendar citas en fechas u horas que ya finalizaron.');
                    return;
                }

                const accionSoltar = (isManual || (draggedEl && !draggedEl.dataset.bloquesSugeridos)) ? 'accept' : 'propose';
                if (!PERMISOS_AGENDA[accionSoltar]) {
                    AppModal.alert('Acción no permitida', 'No tienes permiso para agendar citas.');
                    return;
                }

                if (isManual) {
                    window.showConfirmManualCita(() => handleAction('accept', currentDraggedId));
                } else if (draggedEl && !draggedEl.dataset.bloquesSugeridos) {
                    const nombrePaciente = draggedEl.dataset.patientName || 'el paciente';
                    Utils.confirm('¿Confirmar cita?',
                        `Se asignará a ${nombrePaciente} en el bloque ${state.currentBlockLabel} (${state.currentBlockDate}).`, {
                            btnColor: 'bg-red-800 hover:bg-red-900 shadow-sm'
                        }).then(confirmed => {
                        if (confirmed) handleAction('accept', currentDraggedId);
                    });
                } else {
                    handleAction('propose', currentDraggedId);
                }
            });

            function addSwipe(modal, onPrev, onNext) {
                if (!modal) return;
                let startX = 0,
                    startY = 0;
                modal.addEventListener('touchstart', (e) => {
                    startX = e.touches[0].clientX;
                    startY = e.touches[0].clientY;
                }, {
                    passive: true
                });
                modal.addEventListener('touchend', (e) => {
                    const dx = e.changedTouches[0].clientX - startX;
                    const dy = e.changedTouches[0].clientY - startY;
                    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) {
                        if (dx > 0) onPrev();
                        else onNext();
                    }
                }, {
                    passive: true
                });
            }
            addSwipe(document.getElementById('citaDetailsModal'), () => openCitaModal(state.pendingCitaIds[state
                .currentCitaIndex - 1]), () => openCitaModal(state.pendingCitaIds[state.currentCitaIndex +
                1]));
            addSwipe(document.getElementById('agendaBlockManagerView'), () => navigateBlock(-1), () =>
                navigateBlock(1));

            document.addEventListener('keydown', (e) => {
                const citaModal = document.getElementById('citaDetailsModal');
                const blockView = document.getElementById('agendaBlockManagerView');
                if (e.key === 'ArrowLeft' || e.key === 'Left') {
                    if (!citaModal?.classList.contains('hidden')) {
                        e.preventDefault();
                        openCitaModal(state.pendingCitaIds[state.currentCitaIndex - 1]);
                    } else if (!blockView?.classList.contains('hidden')) {
                        e.preventDefault();
                        navigateBlock(-1);
                    }
                } else if (e.key === 'ArrowRight' || e.key === 'Right') {
                    if (!citaModal?.classList.contains('hidden')) {
                        e.preventDefault();
                        openCitaModal(state.pendingCitaIds[state.currentCitaIndex + 1]);
                    } else if (!blockView?.classList.contains('hidden')) {
                        e.preventDefault();
                        navigateBlock(1);
                    }
                }
            });

            const initialParams = new URLSearchParams(window.location.search);
            if (initialParams.has('q')) document.getElementById('pendingFilter').value = initialParams.get('q');
            if (initialParams.has('prioridad')) document.getElementById('priorityFilter').value = initialParams.get(
                'prioridad');
            applyFilters();
            updateCalendarStatuses();

            window.handleAction = handleAction;
            window.refreshAll = refreshAll;
            window.clearCellAssignment = clearCellAssignment;
            window.updateCalendarStatuses = updateCalendarStatuses;
            window.applyFilters = applyFilters;
            window.closeModals = closeModals;
            window.navigateBlock = navigateBlock;
            window.openBlockManager = openBlockManager;
            window.openCitaModal = openCitaModal;

            setInterval(() => {
                if (!document.hidden) refreshAll();
            }, 10 * 60 * 1000);

            window.showConfirmManualCita = function(onConfirm) {
                window.AppModal.show('Confirmar Cita Manual',
                    'Esta cita fue creada manualmente por ti. No requiere contrapropuesta. ¿Confirmas el agendamiento para esta fecha y horario?', {
                        type: 'confirm',
                        btnText: 'SÍ, AGENDAR',
                        intent: 'info'
                    }).then(result => {
                    if (result) onConfirm();
                });
            };

            function openManualCitaModal(btn) {
                const pacienteId   = (btn.dataset.pacienteId || '').trim();
                const pacienteName = (btn.dataset.pacienteName || 'Paciente').trim();

                if (!pacienteId) {
                    AppModal.alert('Error', 'El botón no tiene un ID de paciente válido.');
                    return;
                }

                if (state.pendingSlotTarget) {
                    const target = state.pendingSlotTarget;
                    window.clearSelectedPendingForSlot();
                    window.toggleMobilePendingPanel(false);
                    openManualCitaModalForDrop({ id: pacienteId, name: pacienteName }, target.date, target.start, target.end);
                    return;
                }

                const hoy = new Date().toLocaleDateString('en-CA');
                openManualCitaModalForDrop({ id: pacienteId, name: pacienteName }, hoy, '', '');
            }

            function openManualCitaModalForDrop(paciente, fecha, bloqueInicio, bloqueFin) {
                if (!paciente?.id) {
                    AppModal.alert('Error', 'No se pudo identificar al paciente.');
                    return;
                }

                document.getElementById('manualPacienteId').value   = paciente.id;
                document.getElementById('manualPacienteName').value = paciente.name || 'Paciente';

                const hoy = new Date().toLocaleDateString('en-CA');
                const fechaInput = document.getElementById('manualFecha');
                fechaInput.min   = hoy;
                fechaInput.value = fecha && fecha >= hoy ? fecha : hoy;

                populateManualBlocks();

                if (bloqueInicio && bloqueFin) {
                    const select = document.getElementById('manualBloque');
                    const targetVal = `${bloqueInicio}|${bloqueFin}`;
                    if (Array.from(select.options).some(o => o.value === targetVal)) {
                        select.value = targetVal;
                    } else {
                        const opt = document.createElement('option');
                        opt.value = targetVal;
                        opt.textContent = `${bloqueInicio} - ${bloqueFin}`;
                        select.appendChild(opt);
                        select.disabled = false;
                        select.value = targetVal;
                    }
                }

                const modal = document.getElementById('manualCitaModal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => document.getElementById('manualPrioridad')?.focus(), 50);
            }

            window.closeManualCitaModal = function () {
                const modal = document.getElementById('manualCitaModal');
                if (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            };

            function populateManualBlocks() {
                const fecha = document.getElementById('manualFecha').value;
                const select = document.getElementById('manualBloque');

                if (!fecha) {
                    select.innerHTML = '<option value="">Selecciona primero una fecha</option>';
                    return;
                }

                // Mapeo JS de día (0=Domingo ... 6=Sábado) a los nombres usados en el modelo
                const DIAS_JS = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
                const diaSemana = DIAS_JS[new Date(fecha + 'T12:00:00').getDay()];

                const bloquesDia = HORARIOS_PSICOLOGO.filter(h => h.dia === diaSemana);

                if (!bloquesDia.length) {
                    select.innerHTML = '<option value="">No hay horario configurado para este día</option>';
                    select.disabled = true;
                    return;
                }

                select.disabled = false;
                select.innerHTML = '<option value="">Selecciona un bloque</option>';
                bloquesDia.forEach(b => {
                    const opt = document.createElement('option');
                    opt.value = `${b.inicio}|${b.fin}`;
                    opt.textContent = `${b.inicio} - ${b.fin}`;
                    select.appendChild(opt);
                });
            }

            // Listener de cambio de fecha (una sola vez)
            document.getElementById('manualFecha')?.addEventListener('change', populateManualBlocks);

            // Submit del modal
            document.getElementById('manualCitaForm')?.addEventListener('submit', async function (e) {
                e.preventDefault();

                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.textContent;

                const pacienteId = document.getElementById('manualPacienteId').value;
                const fecha      = document.getElementById('manualFecha').value;
                const bloqueVal  = document.getElementById('manualBloque').value;
                const prioridad  = document.getElementById('manualPrioridad').value;

                if (!pacienteId || !fecha || !bloqueVal) {
                    AppModal.alert('Error', 'Completa todos los campos para agendar.');
                    return;
                }

                const [bloqueInicio, bloqueFin] = bloqueVal.split('|');

                submitBtn.disabled = true;
                submitBtn.textContent = 'Agendando...';

                try {
                    const response = await fetch('{{ route('admin.psicologia.maestros.agenda.crear_cita_manual') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept':       'application/json',
                            'X-CSRF-TOKEN': CONFIG.csrfToken
                        },
                        body: JSON.stringify({
                            paciente_id:   pacienteId,
                            fecha:         fecha,
                            hora:          bloqueInicio,
                            bloque_inicio: bloqueInicio,
                            bloque_fin:    bloqueFin,
                            prioridad:     prioridad
                        })
                    });

                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Error al agendar la cita.');
                    }

                    window.closeManualCitaModal();

                    if (typeof showToast === 'function') {
                        showToast(data.message || 'Cita agendada correctamente.', 'success');
                    }

                    // Refrescar pendientes + recargar la vista semanal para ver el bloque ocupado
                    if (typeof refreshAll === 'function') refreshAll();
                    setTimeout(() => window.location.reload(), 600);

                } catch (err) {
                    console.error('❌ Error creando cita manual:', err);
                    AppModal.alert('Error', err.message || 'No se pudo crear la cita.');
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            });
        });

        function openDailyAgenda(cell, date) {
            if (!cell) return;
            const subtitle = document.getElementById('dailyAgendaSubtitle');
            const content = document.getElementById('dailyAgendaContent');
            if (!content) return;

            const parsedDate = new Date(date + 'T12:00:00');
            const dateFormatted = isNaN(parsedDate.getTime()) ? date : parsedDate.toLocaleDateString('es-ES', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
            if (subtitle) subtitle.textContent = dateFormatted;

            content.innerHTML = `<div class="flex flex-col items-center justify-center py-12 text-center">
                <div class="w-12 h-12 border-4 border-gray-200 dark:border-gray-700 border-t-red-600 dark:border-t-red-500 rounded-full animate-spin mb-4"></div>
                <p class="text-xs font-black text-gray-400 dark:text-gray-500 uppercase tracking-wider">Cargando agenda...</p>
            </div>`;

            const m = document.getElementById('dailyAgendaModal');
            if (m) {
                m.classList.remove('hidden');
                m.classList.add('flex');
            }

            const psicologoId = new URLSearchParams(window.location.search).get('psicologo_id') || '{{ $psicologoId }}';
            const dailyCitasUrl = '{{ route('admin.psicologia.maestros.agenda.daily_citas') }}';

            fetch(`${dailyCitasUrl}?fecha=${date}&psicologo_id=${psicologoId}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.ok ? res.json() : Promise.reject(res))
                .then(raw => {
                    const citas = Array.isArray(raw) ? raw : Object.values(raw || {});
                    const esc = (str) => String(str ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
                    content.innerHTML = '';
                    if (!citas.length) {
                        content.innerHTML = `<div class="flex flex-col items-center justify-center py-12 text-center">
                            <div class="w-16 h-16 rounded-2xl flex items-center justify-center mb-4 border border-dashed border-gray-200 dark:border-gray-700">
                                <svg class="w-8 h-8 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                            <p class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Sin citas para este día</p>
                        </div>`;
                    } else {
                        citas.forEach(cita => {
                            const div = document.createElement('div');
                            div.className =
                                'flex items-center justify-between p-4 rounded-2xl border border-gray-200 dark:border-gray-700/60 transition-all shadow-xs';
                            const badgeMap = {
                                confirmada: 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800/60',
                                realizada: 'bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300 border-red-200 dark:border-red-800/60',
                                no_asistio: 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border-rose-200 dark:border-rose-800/60'
                            };
                            const badgeClass = badgeMap[cita.estado] ||
                                'bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border-gray-200 dark:border-gray-700/60';
                            const horaTexto = cita.hora || 'S/H';
                            div.innerHTML = `
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="px-3 py-2 rounded-xl border border-red-200 dark:border-red-800/60 bg-red-50/50 dark:bg-red-950/30 text-red-800 dark:text-red-300 text-xs font-extrabold whitespace-nowrap">
                                        ${esc(horaTexto)}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-900 dark:text-white truncate">${esc(cita.paciente)}</p>
                                    </div>
                                </div>
                                <span class="shrink-0 ml-2 px-3 py-1 rounded-xl border text-[10px] font-extrabold uppercase tracking-wider ${badgeClass}">
                                    ${esc(cita.estado === 'no_asistio' ? 'Ausente' : cita.estado)}
                                </span>`;
                            content.appendChild(div);
                        });
                    }
                })
                .catch(err => {
                    console.error(err);
                    content.innerHTML =
                        `<p class="text-center text-rose-600 dark:text-rose-400 text-xs font-black uppercase tracking-wider py-8">Error al cargar citas.</p>`;
                });
        }

        function abrirDetalleCita(data) {
            const currentCitaId = data.id || data.cita_id;
            if (!currentCitaId) {
                console.error('ID de cita no encontrado:', data);
                return;
            }

            document.getElementById('modalCitaPaciente').textContent = data.paciente || '—';
            document.getElementById('modalCitaInitial').textContent = data.paciente ? data.paciente.charAt(0)
                .toUpperCase() : '—';
            document.getElementById('modalCitaSolicitud').textContent = data.fecha_solicitud || '—';
            document.getElementById('modalCitaProgramada').textContent = data.fecha_programada || '—';

            let estadoLabel = data.estado ? data.estado.replace(/_/g, ' ') : '—';
            if (data.estado === 'cancelada' && data.cancelado_por) {
                estadoLabel = data.cancelado_por === 'paciente' ? 'Cancelada por el paciente' :
                    'Cancelada por el psicólogo';
            }
            document.getElementById('modalCitaEstado').textContent = estadoLabel;
            document.getElementById('modalCitaPrioridad').textContent = data.prioridad || 'Normal';
            document.getElementById('modalCitaMotivo').textContent = data.motivo || 'No especificado';

            const cancelInfo = document.getElementById('modalCitaCancelInfo');
            if (data.cancelado_por || data.motivo_rechazo) {
                cancelInfo.classList.remove('hidden');
                if (data.motivo_rechazo) {
                    document.getElementById('modalCitaCancelLabel').textContent = 'Motivo de Rechazo';
                    document.getElementById('modalCitaCancelValue').textContent = data.motivo_rechazo;
                } else {
                    document.getElementById('modalCitaCancelLabel').textContent = 'Cancelado por';
                    document.getElementById('modalCitaCancelValue').textContent = data.cancelado_por === 'paciente' ?
                        'El paciente' : 'El psicólogo';
                }
            } else {
                cancelInfo.classList.add('hidden');
            }

            const actionsContainer = document.getElementById('detalleCitaActions');
            if (actionsContainer) {
                actionsContainer.querySelectorAll('.dynamic-action-btn').forEach(b => b.remove());
                if (!data.solo_lectura && (data.estado === 'confirmada' || data.estado === 'confirmada_reprogramada')) {
                    const id = currentCitaId;
                    const setBlock = () => {
                        if (data.fecha_programada_iso) window.state ? window.state.currentBlockDate = data
                            .fecha_programada_iso : null;
                        if (data.hora_programada_iso) window.state ? window.state.currentBlockLabel = data
                            .hora_programada_iso : null;
                    };

                    const actions = [{
                            label: 'Realizada',
                            cls: 'bg-red-800 hover:bg-red-900 text-white shadow-sm',
                            action: 'realizar'
                        },
                        {
                            label: 'Ausente',
                            cls: 'bg-rose-600 hover:bg-rose-700 text-white shadow-sm',
                            action: 'no_asistio'
                        },
                        {
                            label: 'Reagendar',
                            cls: 'bg-amber-500 hover:bg-amber-600 text-white shadow-sm',
                            action: 'posponer'
                        },
                        {
                            label: 'Cancelar',
                            cls: 'bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-gray-700/60 shadow-sm',
                            action: 'cancelar'
                        },
                    ];
                    actions.filter(({ action }) => PERMISOS_AGENDA[action]).forEach(({
                        label,
                        cls,
                        action
                    }) => {
                        const b = document.createElement('button');
                        b.className =
                            `dynamic-action-btn px-5 py-2.5 ${cls} rounded-2xl font-black text-xs transition-all uppercase tracking-wider active:scale-95 w-full sm:w-auto`;
                        b.textContent = label;
                        b.onclick = () => {
                            cerrarDetalleCita();
                            setBlock();
                            if (typeof handleAction === 'function') handleAction(action, id);
                        };
                        actionsContainer.insertBefore(b, actionsContainer.firstChild);
                    });
                }
            }

            const modal = document.getElementById('detalleCitaModal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        function cerrarDetalleCita() {
            const modal = document.getElementById('detalleCitaModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        function dismissCancelMessage(event, citaId) {
            event.stopPropagation();
            fetch(`{{ url('admin/psicologia/maestros/citas') }}/${citaId}/dismiss-cancel`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                }).then(r => r.json()).then(data => {
                    if (data.success) window.location.reload();
                    else alert(data.message || 'Error al ocultar el mensaje.');
                })
                .catch(err => {
                    console.error('Error:', err);
                    alert('Ocurrió un error.');
                });
        }

        window.enviarPropuesta = function(citaId) {
            const btn = document.getElementById('enviarPropuestaBtn');
            if (btn) {
                btn.disabled = true;
                btn.classList.add('opacity-50', 'cursor-wait');
                btn.innerText = 'Enviando...';
            }
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch(`{{ url('admin/psicologia/maestros/citas') }}/${citaId}/enviar-propuesta`, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                }).then(r => r.ok ? r.json() : Promise.reject(r))
                .then(res => {
                    if (res.status === 'error') throw new Error(res.message);
                    if (typeof showToast === 'function') showToast(res.message || 'Propuesta enviada al paciente.',
                        'success');
                    if (typeof closeModals === 'function') closeModals();
                    if (typeof refreshAll === 'function') refreshAll();
                })
                .catch(err => {
                    console.error(err);
                    if (btn) {
                        btn.disabled = false;
                        btn.classList.remove('opacity-50', 'cursor-wait');
                        btn.innerHTML = 'ENVIAR PROPUESTA AL PACIENTE';
                    }
                    err instanceof Error ? AppModal.alert('Error', err.message) : err?.json ? err.json().then(d =>
                        AppModal.alert('Error', d.message || 'Error al enviar.')).catch(() => AppModal.alert(
                        'Error', 'Error al enviar.')) : AppModal.alert('Error',
                        'Error al enviar la contrapropuesta.');
                });
        };
    </script>
    <div id="reasignarPosponerModal"
        class="hidden fixed inset-0 z-[150] items-center justify-center bg-gray-900/50 backdrop-blur-sm p-3 sm:p-4">
        <div style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
            class="w-full max-w-lg mx-3 max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-2xl p-5 sm:p-6 space-y-4">
            <div class="flex justify-between items-center border-b pb-3" style="border-color: var(--border-color);">
                <h4 class="text-base font-extrabold uppercase">Reasignar Cita Directamente</h4>
                <button type="button" onclick="closeReasignarPosponerModal()" class="w-9 h-9 rounded-xl flex items-center justify-center text-gray-400 hover:text-rose-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="reasignarPosponerForm" method="POST" action="" class="space-y-4">
                @csrf
                @method('PATCH')
                <input type="hidden" name="accion" value="reasignar">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nueva Fecha Exacta</label>
                    <input type="date" name="fecha" required
                        min="{{ $ventanaAgenda['min_date'] ?? now()->toDateString() }}"
                        max="{{ $ventanaAgenda['max_date'] ?? now()->addDays(30)->toDateString() }}"
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full min-h-[42px] rounded-xl border px-3 py-2 text-base sm:text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nuevo Bloque Disponible</label>
                    <select name="bloque" required
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full min-h-[42px] rounded-xl border px-3 py-2 text-base sm:text-sm">
                        @foreach ($horarios->map(fn ($h) => \Carbon\Carbon::parse($h->hora_inicio_hpr)->format('g:i A') . ' - ' . \Carbon\Carbon::parse($h->hora_fin_hpr)->format('g:i A'))->unique() as $blk)
                            <option value="{{ $blk }}">{{ $blk }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Observación (opcional)</label>
                    <input type="text" name="motivo" maxlength="300"
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full min-h-[42px] rounded-xl border px-3 py-2 text-base sm:text-sm" placeholder="Motivo o nota para el paciente...">
                </div>
                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-3 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="closeReasignarPosponerModal()"
                        class="w-full sm:w-auto min-h-[42px] px-4 py-2 text-xs font-bold rounded-xl border" style="border-color: var(--border-color);">Cancelar</button>
                    <button type="submit"
                        class="w-full sm:w-auto min-h-[42px] px-5 py-2 text-xs font-extrabold rounded-xl bg-red-800 hover:bg-red-900 text-white">Confirmar Cita</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openReasignarPosponerModal(citaId, actionUrl) {
            const modal = document.getElementById('reasignarPosponerModal');
            const form = document.getElementById('reasignarPosponerForm');
            if (form) form.action = actionUrl;
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }
        function closeReasignarPosponerModal() {
            const modal = document.getElementById('reasignarPosponerModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }
    </script>

    <div id="dailyAgendaModal"
        class="fixed inset-0 z-[140] hidden items-center justify-center bg-gray-900/40 backdrop-blur-sm p-3 sm:p-4 transition-all">
        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="bg-white dark:bg-gray-800 w-full max-w-lg mx-3 rounded-2xl sm:rounded-3xl shadow-2xl flex flex-col max-h-[90dvh] overflow-hidden border border-gray-200 dark:border-gray-700/60">
            <div
                class="p-4 sm:p-6 border-b border-gray-200 dark:border-gray-700/60 flex justify-between items-center bg-gray-200/40 dark:bg-black/20 shrink-0">
                <div class="min-w-0">
                    <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white tracking-tight uppercase">Agenda del
                        Día</h3>
                    <p id="dailyAgendaSubtitle"
                        class="text-xs font-extrabold text-gray-400 dark:text-gray-500 mt-0.5 tracking-wider capitalize truncate"></p>
                </div>
                <button id="closeDailyAgendaModal" type="button"
                    class="w-10 h-10 shrink-0 flex items-center justify-center rounded-2xl text-gray-400 dark:text-gray-400 hover:bg-white dark:hover:bg-gray-700 transition-all shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div id="dailyAgendaContent" class="p-4 sm:p-6 overflow-y-auto space-y-3 sm:space-y-4 custom-scrollbar flex-1"
                style="background-color: var(--bg-card);"></div>

        </div>
    </div>

    <div id="detalleCitaModal"
        class="hidden fixed inset-0 bg-gray-900/40 backdrop-blur-sm items-center justify-center p-3 sm:p-4 z-[100]"
        onclick="if(event.target===this){cerrarDetalleCita()}">
        <div style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
            class="rounded-2xl border shadow-2xl w-full max-w-lg mx-3 max-h-[90dvh] overflow-y-auto custom-scrollbar p-5 sm:p-8">

            <div class="flex items-center justify-between mb-5 sm:mb-6">
                <h4 class="text-lg sm:text-2xl font-extrabold tracking-tight" style="color: var(--text-main);">
                    Detalle de la Cita
                </h4>
                <button onclick="cerrarDetalleCita()"
                    class="w-10 h-10 rounded-xl border border-gray-200 dark:border-gray-700/60 text-gray-400 hover:text-red-700 hover:border-red-300 inline-flex items-center justify-center transition-all active:scale-95"
                    style="background-color: rgba(0,0,0,0.02);">
                    <i class="fas fa-xmark text-sm"></i>
                </button>
            </div>

            <div class="space-y-4 sm:space-y-6">
                <div class="flex items-center gap-3 p-4 rounded-xl border border-red-200 dark:border-red-800/40"
                    style="background-color: rgba(0,0,0,0.02);">
                    <div id="modalCitaInitial"
                        class="w-10 h-10 shrink-0 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-800/40 rounded-xl flex items-center justify-center text-sm font-black uppercase"
                        style="background-color: rgba(0,0,0,0.02);">—</div>
                    <div class="min-w-0">
                        <span class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-0.5">
                            Paciente
                        </span>
                        <p id="modalCitaPaciente" class="text-sm font-bold truncate" style="color: var(--text-main);">—</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-800"
                        style="background-color: rgba(0,0,0,0.02);">
                        <span class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-1">
                            Fecha Solicitada
                        </span>
                        <p id="modalCitaSolicitud" class="text-xs font-bold" style="color: var(--text-main);">—</p>
                    </div>

                    <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-800"
                        style="background-color: rgba(0,0,0,0.02);">
                        <span class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-1">
                            Fecha Programada
                        </span>
                        <p id="modalCitaProgramada" class="text-xs font-bold" style="color: var(--text-main);">—</p>
                    </div>

                    <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-800"
                        style="background-color: rgba(0,0,0,0.02);">
                        <span class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-1">
                            Estado
                        </span>
                        <p id="modalCitaEstado" class="text-xs font-bold capitalize"
                            style="color: var(--text-main);">—</p>
                    </div>

                    <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-800"
                        style="background-color: rgba(0,0,0,0.02);">
                        <span class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-1">
                            Prioridad
                        </span>
                        <p id="modalCitaPrioridad" class="text-xs font-bold capitalize"
                            style="color: var(--text-main);">—</p>
                    </div>
                </div>

                <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-800"
                    style="background-color: rgba(0,0,0,0.02);">
                    <span class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-1">
                        Motivo de Consulta
                    </span>
                    <p id="modalCitaMotivo" class="text-xs font-medium text-gray-600 dark:text-gray-300">—</p>
                </div>

                <div id="modalCitaCancelInfo"
                    class="hidden p-4 rounded-xl border border-rose-200 dark:border-rose-800/40 bg-rose-50/50 dark:bg-rose-950/20">
                    <span id="modalCitaCancelLabel"
                        class="block text-[10px] font-black uppercase tracking-wider text-rose-600 dark:text-rose-400 mb-1">
                        Cancelado por
                    </span>
                    <p id="modalCitaCancelValue" class="text-xs font-bold text-rose-700 dark:text-rose-300">—</p>
                </div>
            </div>

            <div class="mt-6 sm:mt-8 pt-5 sm:pt-6 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center justify-end gap-2.5 sm:gap-3"
                id="detalleCitaActions">
                <button onclick="cerrarDetalleCita()"
                    class="w-full sm:w-auto min-h-[42px] px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800 text-xs font-bold text-gray-600 dark:text-gray-300 transition-all active:scale-95">
                    Cerrar
                </button>
            </div>
        </div>
    </div>

    <div id="filterModal"
        class="fixed inset-0 z-[150] hidden items-center justify-center bg-gray-900/40 backdrop-blur-sm p-3 sm:p-4 transition-all">
        <div style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
            class="w-full max-w-lg mx-3 rounded-2xl shadow-sm border flex flex-col max-h-[90dvh] overflow-hidden">
            <div class="p-4 sm:p-6 flex justify-between items-center border-b border-gray-100 dark:border-gray-800 shrink-0">
                <h3 class="text-lg sm:text-2xl font-extrabold tracking-tight" style="color: var(--text-main);">Filtrar
                    Historial</h3>
                <button type="button"
                    onclick="document.getElementById('filterModal').classList.add('hidden'); document.getElementById('filterModal').classList.remove('flex');"
                    class="w-10 h-10 flex items-center justify-center rounded-xl text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form method="GET" action="{{ route('admin.psicologia.maestros.agenda.index') }}"
                class="p-4 sm:p-6 overflow-y-auto space-y-5 sm:space-y-6 custom-scrollbar flex-1">
                <input type="hidden" name="view" value="list">
                <input type="hidden" name="psicologo_id" value="{{ $psicologoId }}">
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-2">Fecha
                        Desde</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full h-11 px-4 border rounded-xl focus:outline-none focus:ring-2 {{ $focusRingClass }} text-base sm:text-sm font-medium transition-all">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-2">Fecha
                        Hasta</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full h-11 px-4 border rounded-xl focus:outline-none focus:ring-2 {{ $focusRingClass }} text-base sm:text-sm font-medium transition-all">
                </div>
                <div>
                    <label
                        class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-2">Estado</label>
                    <select name="estado"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full h-11 px-4 border rounded-xl focus:outline-none focus:ring-2 {{ $focusRingClass }} text-base sm:text-sm font-medium transition-all">
                        <option value="">Todos los estados</option>
                        <option value="confirmada" {{ request('estado') === 'confirmada' ? 'selected' : '' }}>
                            Confirmada</option>
                        <option value="realizada" {{ request('estado') === 'realizada' ? 'selected' : '' }}>
                            Realizada</option>
                        <option value="no_asistio" {{ request('estado') === 'no_asistio' ? 'selected' : '' }}>No
                            Asistió</option>
                        <option value="cancelada" {{ request('estado') === 'cancelada' ? 'selected' : '' }}>
                            Cancelada</option>
                    </select>
                </div>
                <div
                    class="mt-6 pt-5 border-t border-gray-100 dark:border-gray-800 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5 sm:gap-3">
                    <button type="button"
                        onclick="document.getElementById('filterModal').classList.add('hidden'); document.getElementById('filterModal').classList.remove('flex');"
                        class="w-full sm:w-auto min-h-[42px] px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800 text-xs font-bold text-gray-600 dark:text-gray-300 transition-all">Cancelar</button>
                    <button type="submit"
                        class="w-full sm:w-auto min-h-[42px] inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-bold shadow-md active:scale-95 transition-all">Aplicar
                        Filtros</button>
                </div>
            </form>
        </div>
    </div>

    <div id="confirmModal"
        class="fixed inset-0 z-[150] hidden items-center justify-center bg-gray-900/40 backdrop-blur-sm p-3 sm:p-4">
        <div style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
            class="rounded-2xl p-5 sm:p-8 max-w-lg sm:max-w-sm w-full mx-3 max-h-[90dvh] overflow-y-auto shadow-sm border">
            <div id="confirmIconBox"
                class="w-16 h-16 bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 border border-red-100 dark:border-red-900/30 rounded-2xl flex items-center justify-center mb-5 sm:mb-6 mx-auto">
                <svg id="confirmIconSvg" class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 id="confirmTitle" class="text-lg sm:text-xl font-extrabold text-center mb-2 tracking-tight"
                style="color: var(--text-main);"></h3>
            <p id="confirmText"
                class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400 text-center mb-5 sm:mb-6 leading-relaxed">
            </p>
            <div id="confirmInputArea" class="hidden mb-5 sm:mb-6">
                <label id="confirmInputLabel"
                    class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-2">Motivo</label>
                <textarea id="confirmInputField" rows="3"
                    style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                    class="w-full px-4 py-3 border rounded-xl focus:outline-none focus:ring-2 {{ $focusRingClass }} text-base sm:text-sm font-medium transition-all resize-none"></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <button id="confirmNoBtn"
                    class="flex-1 min-h-[42px] px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800 text-xs font-bold text-gray-600 dark:text-gray-300 transition-all">Cancelar</button>
                <button id="confirmYesBtn"
                    class="flex-1 min-h-[42px] px-6 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-bold shadow-md active:scale-95 transition-all">Aceptar</button>
            </div>
        </div>
    </div>

    {{-- MODAL: Agendar cita manual --}}
    <div id="manualCitaModal"
        class="fixed inset-0 z-[160] hidden items-center justify-center bg-gray-900/40 backdrop-blur-sm p-3 sm:p-4">
        <div style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
            class="w-full max-w-lg mx-3 max-h-[90dvh] flex flex-col rounded-2xl shadow-2xl border overflow-hidden">

            <div class="p-4 sm:p-5 flex justify-between items-center border-b border-gray-100 dark:border-gray-800 shrink-0">
                <div>
                    <h3 class="text-base sm:text-lg font-black tracking-tight" style="color: var(--text-main);">
                        Agendar Cita Manual
                    </h3>
                    <p class="text-[10px] font-black uppercase tracking-wider text-gray-400 mt-0.5">
                        Asignación directa al calendario
                    </p>
                </div>
                <button type="button" onclick="closeManualCitaModal()"
                    class="w-10 h-10 rounded-xl border border-gray-200 dark:border-gray-700/60 text-gray-400 hover:text-rose-500 hover:border-rose-300 inline-flex items-center justify-center transition-all active:scale-95"
                    style="background-color: rgba(0,0,0,0.02);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="manualCitaForm" class="p-4 sm:p-5 space-y-4 overflow-y-auto custom-scrollbar flex-1">

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-1.5">
                        Paciente
                    </label>
                    <input type="hidden" id="manualPacienteId">
                    <input type="text" id="manualPacienteName" readonly
                        class="w-full h-11 px-4 border rounded-xl text-base sm:text-sm font-bold focus:outline-none cursor-not-allowed"
                        style="background-color: rgba(0,0,0,0.04); border-color: var(--border-color); color: var(--text-main);">
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-1.5">
                        Fecha <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" id="manualFecha" required
                        class="w-full h-11 px-4 border rounded-xl focus:outline-none focus:ring-2 focus:ring-red-500/20 focus:border-red-500 text-base sm:text-sm font-medium transition-all"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);">
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-1.5">
                        Bloque horario <span class="text-rose-500">*</span>
                    </label>
                    <select id="manualBloque" required
                        class="w-full h-11 px-4 border rounded-xl focus:outline-none focus:ring-2 focus:ring-red-500/20 focus:border-red-500 text-base sm:text-sm font-medium transition-all"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);">
                        <option value="">Selecciona un bloque</option>
                    </select>
                    <p class="mt-1.5 text-[10px] font-medium text-gray-400 leading-tight">
                        Solo se muestran los bloques de tu horario activo para el día seleccionado.
                    </p>
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-1.5">
                        Prioridad
                    </label>
                    <select id="manualPrioridad"
                        class="w-full h-11 px-4 border rounded-xl focus:outline-none focus:ring-2 focus:ring-red-500/20 focus:border-red-500 text-base sm:text-sm font-medium transition-all"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);">
                        <option value="baja">Baja</option>
                        <option value="media" selected>Media</option>
                        <option value="alta">Alta</option>
                        <option value="crítica">Crítica</option>
                    </select>
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-4 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" onclick="closeManualCitaModal()"
                        class="w-full sm:w-auto min-h-[42px] px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800 text-xs font-bold text-gray-600 dark:text-gray-300 transition-all">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="w-full sm:w-auto min-h-[42px] inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-bold shadow-md active:scale-95 transition-all">
                        <i class="fas fa-calendar-check text-xs"></i>
                        <span>Agendar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @include('components.cita-details-modal')
    @include('components.aviso-atencion-modal')
    @include('admin.psicologia.maestros.agenda.components.patient-modal')
</x-app-layout>
