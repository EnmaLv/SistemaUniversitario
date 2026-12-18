@php
    $farmaciaKeys = ['envases_primarios', 'categorias_medicamentos', 'medicamentos'];
    $atencionKeys = ['consultas', 'horarios', 'consultorios', 'enfermedades'];
    $saludKeys = array_merge($farmaciaKeys, $atencionKeys, ['agenda_psicologica', 'persona', 'persona_salud']);
@endphp

@canMenu($saludKeys)
    <div class="pt-3 pb-1" :class="sidebarOpen ? 'block' : 'hidden'">
        <span class="px-3 text-[11px] font-bold uppercase tracking-wider text-white/50">
            Salud y Farmacia
        </span>
    </div>

    {{-- ==========================================
         GRUPO 1: FARMACIA
    ========================================== --}}
    @canMenu($farmaciaKeys)
        <div x-data="{ open: {{ request()->is('admin/salud/maestros/envases_primarios*')
                                || request()->is('admin/salud/maestros/categorias*')
                                || request()->is('admin/salud/maestros/medicamentos*') ? 'true' : 'false' }} }"
            class="w-full space-y-1">
            <button @click="open = !open"
                class="w-full flex items-center justify-between h-10 rounded-lg px-3 text-white/90 hover:bg-[#623739] hover:text-white transition-all min-w-0"
                :class="sidebarOpen ? 'px-3' : 'justify-center px-0'" title="Farmacia">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i class="fas fa-pills text-base w-5 text-center flex-shrink-0 text-white"></i>
                    <span class="text-sm font-medium truncate" :class="sidebarOpen ? 'block' : 'hidden'">
                        Farmacia
                    </span>
                </div>
                <i class="fas fa-chevron-down text-xs text-white/70 transition-transform duration-200"
                    :class="{ 'rotate-180': open, 'hidden': !sidebarOpen }"></i>
            </button>

            <div x-show="open && sidebarOpen" x-collapse class="pl-7 space-y-1">
                @if (auth()->user()->tieneRol('administrador-de-salud') || auth()->user()->tieneRol('doctor(a)'))
                    @canMenu('envases_primarios')
                        <a href="{{ url('admin/salud/maestros/envases_primarios') }}"
                            class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->is('admin/salud/maestros/envases_primarios*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                            <i class="fas fa-box text-xs w-4 text-center flex-shrink-0"></i>
                            <span class="truncate">Envases Primarios</span>
                        </a>
                    @endcanMenu
                @endif

                @canMenu('categorias_medicamentos')
                    <a href="{{ url('admin/salud/maestros/categorias') }}"
                        class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->is('admin/salud/maestros/categorias*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                        <i class="fas fa-tags text-xs w-4 text-center flex-shrink-0"></i>
                        <span class="truncate">Categorías</span>
                    </a>
                @endcanMenu

                @canMenu('medicamentos')
                    <a href="{{ url('admin/salud/maestros/medicamentos') }}"
                        class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->is('admin/salud/maestros/medicamentos*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                        <i class="fas fa-pills text-xs w-4 text-center flex-shrink-0"></i>
                        <span class="truncate">Medicamentos</span>
                    </a>
                @endcanMenu
            </div>
        </div>
    @endcanMenu

    {{-- ==========================================
         GRUPO 2: ATENCIÓN MÉDICA
    ========================================== --}}
    @canMenu($atencionKeys)
        <div x-data="{ open: {{ request()->routeIs('admin.salud.movimientos.consultas.*')
                                || request()->routeIs('admin.salud.movimientos.horarios.*')
                                || request()->routeIs('admin.salud.maestros.consultorios.*')
                                || request()->routeIs('admin.enfermedades.*') ? 'true' : 'false' }} }"
            class="w-full space-y-1">
            <button @click="open = !open"
                class="w-full flex items-center justify-between h-10 rounded-lg px-3 text-white/90 hover:bg-[#623739] hover:text-white transition-all min-w-0"
                :class="sidebarOpen ? 'px-3' : 'justify-center px-0'" title="Atención Médica">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i class="fas fa-stethoscope text-base w-5 text-center flex-shrink-0 text-white"></i>
                    <span class="text-sm font-medium truncate" :class="sidebarOpen ? 'block' : 'hidden'">
                        Atención Médica
                    </span>
                </div>
                <i class="fas fa-chevron-down text-xs text-white/70 transition-transform duration-200"
                    :class="{ 'rotate-180': open, 'hidden': !sidebarOpen }"></i>
            </button>

            <div x-show="open && sidebarOpen" x-collapse class="pl-7 space-y-1">
                @canMenu('consultas')
                    <a href="{{ route('admin.salud.movimientos.consultas.index') }}"
                        class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.salud.movimientos.consultas.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                        <i class="fas fa-stethoscope text-xs w-4 text-center flex-shrink-0"></i>
                        <span class="truncate">Consultas</span>
                    </a>
                @endcanMenu

                @canMenu('horarios')
                    <a href="{{ route('admin.salud.movimientos.horarios.index') }}"
                        class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.salud.movimientos.horarios.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                        <i class="fas fa-clock text-xs w-4 text-center flex-shrink-0"></i>
                        <span class="truncate">Horarios</span>
                    </a>
                @endcanMenu

                @canMenu('consultorios')
                    <a href="{{ route('admin.salud.maestros.consultorios.index') }}"
                        class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.salud.maestros.consultorios.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                        <i class="fas fa-clinic-medical text-xs w-4 text-center flex-shrink-0"></i>
                        <span class="truncate">Consultorios</span>
                    </a>
                @endcanMenu

                @canMenu('enfermedades')
                    <a href="{{ route('admin.enfermedades.index', ['tipo' => 'fisica']) }}"
                        class="flex items-center gap-2.5 h-8 rounded-lg px-3 text-xs font-medium transition-all {{ request()->routeIs('admin.enfermedades.*') ? 'bg-[#623739] text-white font-semibold' : 'text-white/80 hover:bg-[#623739]/60 hover:text-white' }}">
                        <i class="fa-solid fa-disease text-xs w-4 text-center flex-shrink-0"></i>
                        <span class="truncate">Enfermedades</span>
                    </a>
                @endcanMenu
            </div>
        </div>
    @endcanMenu

    @canMenu(['persona', 'persona_salud'])
        <a href="{{ route('admin.configuracion.persona.index') }}"
            class="w-full flex items-center h-10 rounded-lg px-3 gap-2.5 text-white/90 hover:bg-[#623739] hover:text-white transition-all min-w-0 {{ request()->routeIs('admin.configuracion.persona.*') ? 'bg-[#623739] text-white font-semibold' : '' }}"
            :class="sidebarOpen ? 'px-3' : 'justify-center px-0'"
            title="Persona">
            <i class="fas fa-users text-base w-5 text-center flex-shrink-0 text-white"></i>
            <span class="text-sm font-medium truncate" :class="sidebarOpen ? 'block' : 'hidden'">
                Persona
            </span>
        </a>
    @endcanMenu

    @canMenu(['consultas', 'horarios'])
        <a href="{{ route('admin.formatos_documentos.modulo', 'salud') }}"
            class="w-full flex items-center h-10 rounded-lg px-3 gap-2.5 text-white/90 hover:bg-[#623739] hover:text-white transition-all min-w-0 {{ request()->routeIs('admin.formatos_documentos.*') && request()->route('modulo') === 'salud' ? 'bg-[#623739] text-white font-semibold' : '' }}"
            :class="sidebarOpen ? 'px-3' : 'justify-center px-0'"
            title="Formatos de Impresión">
            <i class="fas fa-file-lines text-base w-5 text-center flex-shrink-0 text-white"></i>
            <span class="text-sm font-medium truncate" :class="sidebarOpen ? 'block' : 'hidden'">
                Formatos de Impresión
            </span>
        </a>
    @endcanMenu
@endcanMenu
