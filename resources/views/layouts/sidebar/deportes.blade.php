@php
    $eventosKeys = ['deportes_calendarios', 'deportes_torneos', 'deportes_inscripciones', 'deportes_asistencia'];
    $prestamosKeys = ['deportes_prestamos', 'deportes_sanciones', 'deportes_solvencia', 'implementos_materiales'];
    $configDeportesKeys = ['deportes_espacios', 'deportes_horarios', 'deportes_actividades'];
@endphp

@canMenu(array_merge($eventosKeys, $prestamosKeys, $configDeportesKeys))
    <div class="pt-3 pb-1" :class="sidebarOpen ? 'block' : 'hidden'">
        <span class="px-3 text-[11px] font-bold uppercase tracking-wider text-white/50">
            Deportes
        </span>
    </div>

    {{-- ==========================================
         GRUPO 1: ACTIVIDADES Y TORNEOS
    ========================================== --}}
    @canMenu($eventosKeys)
        <div x-data="{ open: {{ request()->routeIs('admin.deportes.calendarios.*')
                                || request()->routeIs('admin.deportes.torneos.*')
                                || request()->routeIs('admin.deportes.inscripciones.*')
                                || request()->routeIs('admin.deportes.asistencia.*') ? 'true' : 'false' }} }"
            class="w-full space-y-1">
            <button @click="open = !open"
                class="w-full flex items-center justify-between h-10 rounded-lg px-3 text-white/90 hover:bg-[#623739] hover:text-white transition-all min-w-0"
                :class="sidebarOpen ? 'px-3' : 'justify-center px-0'" title="Actividades y Torneos">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i class="fas fa-trophy text-base w-5 text-center flex-shrink-0 text-white"></i>
                    <span class="text-sm font-medium truncate" :class="sidebarOpen ? 'block' : 'hidden'">
                        Actividades y Torneos
                    </span>
                </div>
                <i class="fas fa-chevron-down text-xs text-white/70 transition-transform duration-200"
                    :class="{ 'rotate-180': open, 'hidden': !sidebarOpen }"></i>
            </button>

            <div x-show="open && sidebarOpen" x-collapse class="pl-7 space-y-1">
                @canMenu('deportes_calendarios')
                <a href="{{ route('admin.deportes.calendarios.index') }}"
                    class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.deportes.calendarios.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                    <i class="fas fa-running text-xs w-4 text-center flex-shrink-0"></i>
                    <span class="truncate">Actividades y jornadas</span>
                </a>
                @endcanMenu
                @canMenu('deportes_torneos')
                <a href="{{ route('admin.deportes.torneos.index') }}"
                    class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.deportes.torneos.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                    <i class="fas fa-trophy text-xs w-4 text-center flex-shrink-0"></i>
                    <span class="truncate">Torneos</span>
                </a>
                @endcanMenu
                @canMenu('deportes_asistencia')
                <a href="{{ route('admin.deportes.asistencia.index') }}"
                    class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.deportes.asistencia.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                    <i class="fas fa-clipboard-check text-xs w-4 text-center flex-shrink-0"></i>
                    <span class="truncate">Asistencia</span>
                </a>
                @endcanMenu
            </div>
        </div>
    @endcanMenu

    {{-- ==========================================
         GRUPO 2: PRÉSTAMOS E IMPLEMENTOS
    ========================================== --}}
    @canMenu($prestamosKeys)
        <div x-data="{ open: {{ request()->routeIs('admin.deportes.prestamos.*')
                                || request()->routeIs('admin.deportes.sanciones.*')
                                || request()->routeIs('admin.deportes.solvencia.*')
                                || request()->routeIs('admin.deportes.implementos.*') ? 'true' : 'false' }} }"
            class="w-full space-y-1">
            <button @click="open = !open"
                class="w-full flex items-center justify-between h-10 rounded-lg px-3 text-white/90 hover:bg-[#623739] hover:text-white transition-all min-w-0"
                :class="sidebarOpen ? 'px-3' : 'justify-center px-0'" title="Préstamos e Implementos">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i class="fas fa-basketball-ball text-base w-5 text-center flex-shrink-0 text-white"></i>
                    <span class="text-sm font-medium truncate" :class="sidebarOpen ? 'block' : 'hidden'">
                        Préstamos e Implementos
                    </span>
                </div>
                <i class="fas fa-chevron-down text-xs text-white/70 transition-transform duration-200"
                    :class="{ 'rotate-180': open, 'hidden': !sidebarOpen }"></i>
            </button>

            <div x-show="open && sidebarOpen" x-collapse class="pl-7 space-y-1">
                @canMenu('deportes_prestamos')
                <a href="{{ route('admin.deportes.prestamos.index') }}"
                    class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.deportes.prestamos.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                    <i class="fas fa-basketball-ball text-xs w-4 text-center flex-shrink-0"></i>
                    <span class="truncate">Préstamos</span>
                </a>
                @endcanMenu
                @canMenu('deportes_sanciones')
                <a href="{{ route('admin.deportes.sanciones.index') }}"
                    class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.deportes.sanciones.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                    <i class="fas fa-ban text-xs w-4 text-center flex-shrink-0"></i>
                    <span class="truncate">Sanciones</span>
                </a>
                @endcanMenu
                @canMenu('deportes_solvencia')
                <a href="{{ route('admin.deportes.solvencia.index') }}"
                    class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.deportes.solvencia.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                    <i class="fas fa-file-signature text-xs w-4 text-center flex-shrink-0"></i>
                    <span class="truncate">Solvencia</span>
                </a>
                @endcanMenu
                @canMenu('implementos_materiales')
                <a href="{{ route('admin.deportes.implementos.index') }}"
                    class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.deportes.implementos.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                    <i class="fas fa-futbol text-xs w-4 text-center flex-shrink-0"></i>
                    <span class="truncate">Implementos deportivos</span>
                </a>
                @endcanMenu
            </div>
        </div>
    @endcanMenu

    {{-- ==========================================
         GRUPO 3: ESPACIOS Y DISCIPLINAS
    ========================================== --}}
    @canMenu($configDeportesKeys)
        <div x-data="{ open: {{ request()->routeIs('admin.deportes.espacios.*')
                                || request()->routeIs('admin.deportes.maestros.horarios.*')
                                || request()->routeIs('admin.deportes.actividades.*') ? 'true' : 'false' }} }"
            class="w-full space-y-1">
            <button @click="open = !open"
                class="w-full flex items-center justify-between h-10 rounded-lg px-3 text-white/90 hover:bg-[#623739] hover:text-white transition-all min-w-0"
                :class="sidebarOpen ? 'px-3' : 'justify-center px-0'" title="Espacios y Disciplinas">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i class="fas fa-map-marked-alt text-base w-5 text-center flex-shrink-0 text-white"></i>
                    <span class="text-sm font-medium truncate" :class="sidebarOpen ? 'block' : 'hidden'">
                        Espacios y Disciplinas
                    </span>
                </div>
                <i class="fas fa-chevron-down text-xs text-white/70 transition-transform duration-200"
                    :class="{ 'rotate-180': open, 'hidden': !sidebarOpen }"></i>
            </button>

            <div x-show="open && sidebarOpen" x-collapse class="pl-7 space-y-1">
                @canMenu('deportes_espacios')
                <a href="{{ route('admin.deportes.espacios.index') }}"
                    class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.deportes.espacios.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                    <i class="fas fa-map-marked-alt text-xs w-4 text-center flex-shrink-0"></i>
                    <span class="truncate">Espacios deportivos</span>
                </a>
                @endcanMenu
                @canMenu('deportes_horarios')
                <a href="{{ route('admin.deportes.maestros.horarios.index') }}"
                    class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.deportes.maestros.horarios.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                    <i class="fas fa-calendar-week text-xs w-4 text-center flex-shrink-0"></i>
                    <span class="truncate">Horarios de los espacios</span>
                </a>
                @endcanMenu
                @canMenu('deportes_actividades')
                <a href="{{ route('admin.deportes.actividades.index') }}"
                    class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.deportes.actividades.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                    <i class="fas fa-list text-xs w-4 text-center flex-shrink-0"></i>
                    <span class="truncate">Disciplinas</span>
                </a>
                @endcanMenu
            </div>
        </div>
    @endcanMenu

    @canMenu(['deportes_asistencia', 'deportes_torneos', 'deportes_solvencia'])
        <a href="{{ route('admin.formatos_documentos.modulo', 'deportes') }}"
            class="w-full flex items-center h-10 rounded-lg px-3 gap-2.5 text-white/90 hover:bg-[#623739] hover:text-white transition-all min-w-0 {{ request()->routeIs('admin.formatos_documentos.*') && request()->route('modulo') === 'deportes' ? 'bg-[#623739] text-white font-semibold' : '' }}"
            :class="sidebarOpen ? 'px-3' : 'justify-center px-0'" title="Formatos de Impresión">
            <i class="fas fa-file-lines text-base w-5 text-center flex-shrink-0 text-white"></i>
            <span class="text-sm font-medium truncate" :class="sidebarOpen ? 'block' : 'hidden'">
                Formatos de Impresión
            </span>
        </a>
    @endcanMenu
@endcanMenu
