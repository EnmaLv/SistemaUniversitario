<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" x-data="{ openModal: false }">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Historial Clínico
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Gestiona la evolución y expedientes de tus pacientes atendidos.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @if (auth()->user()->puedeRuta('admin.psicologia.maestros.historias.exportar.pdf') || auth()->user()->puedeRuta('admin.psicologia.maestros.historias.exportar.excel'))
                        <div x-data="{ open: false }" class="relative">
                            <button @click="open = !open" @click.away="open = false" type="button"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                                <i class="fas fa-file-export text-indigo-600 dark:text-indigo-400"></i>
                                <span>Reportes</span>
                            </button>

                            <div x-show="open" x-transition x-cloak
                                style="background-color: var(--bg-card); border-color: var(--border-color);"
                                class="absolute right-0 mt-2 w-48 rounded-2xl shadow-xl border overflow-hidden z-20">
                                @canRoute('admin.psicologia.maestros.historias.exportar.pdf')
                                    <a href="{{ route('admin.psicologia.maestros.historias.exportar.pdf', ['search' => request('search'), 'pnf' => request('pnf'), 'edad' => request('edad'), 'fecha_desde' => request('fecha_desde'), 'fecha_hasta' => request('fecha_hasta'), 'enfermedad_id' => request('enfermedad_id'), 'prioridad' => request('prioridad'), 'avance_id' => request('avance_id'), 'esa_id' => request('esa_id')]) }}"
                                        target="_blank"
                                        class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                        <div class="w-8 h-8 rounded-lg bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center text-rose-500">
                                            <i class="fas fa-file-pdf text-sm"></i>
                                        </div>
                                        <span class="text-sm font-bold" style="color: var(--text-main);">PDF</span>
                                    </a>
                                @endcanRoute
                                @canRoute('admin.psicologia.maestros.historias.exportar.excel')
                                    <a href="{{ route('admin.psicologia.maestros.historias.exportar.excel', ['search' => request('search'), 'pnf' => request('pnf'), 'edad' => request('edad'), 'fecha_desde' => request('fecha_desde'), 'fecha_hasta' => request('fecha_hasta'), 'enfermedad_id' => request('enfermedad_id'), 'prioridad' => request('prioridad'), 'avance_id' => request('avance_id'), 'esa_id' => request('esa_id')]) }}"
                                        class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                        <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center text-emerald-600">
                                            <i class="fas fa-file-excel text-sm"></i>
                                        </div>
                                        <span class="text-sm font-bold" style="color: var(--text-main);">Excel</span>
                                    </a>
                                @endcanRoute
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <form action="{{ route('admin.psicologia.maestros.historias.index') }}" method="GET" id="search-form">
                {{-- Card de Buscador + Filtros --}}
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">

                    <div class="relative w-full">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input id="search-input" type="text" name="search" value="{{ request('search') }}"
                            placeholder="Buscar paciente..."
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <button type="button" @click="openModal = true"
                            class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:text-indigo-600 hover:border-indigo-300 dark:hover:border-indigo-800 shadow-sm active:scale-95 transition-all"
                            title="Filtros Avanzados">
                            <i class="fas fa-filter text-sm"></i>
                        </button>
                    </div>
                </div>

                {{-- Modal Filtros Avanzados --}}
                <div x-show="openModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
                    <div class="flex items-center justify-center min-h-screen px-4 py-8">
                        <div x-show="openModal"
                            x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                            x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                            class="fixed inset-0 transition-opacity bg-slate-900/60 dark:bg-black/70 backdrop-blur-sm"
                            @click="openModal = false"></div>

                        <div x-show="openModal"
                            x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 scale-100" x-transition:leave-end="opacity-0 translate-y-4 scale-95"
                            style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
                            class="relative rounded-2xl shadow-2xl border w-full max-w-md p-6 sm:p-8 z-10 overflow-hidden">

                            <div class="flex items-center justify-between mb-8">
                                <h3 class="text-xl font-extrabold tracking-tight" style="color: var(--text-main);">Filtros Avanzados</h3>
                                <button type="button" @click="openModal = false"
                                    class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-xl transition-all">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>

                            <div class="space-y-6">
                                <div>
                                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-2">PNF/Carrera</label>
                                    <select name="pnf"
                                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                        class="w-full h-11 px-4 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-sm font-medium transition-all appearance-none">
                                        <option value="" style="background-color: var(--bg-card);">Todas las carreras</option>
                                        @foreach ($pnfs as $key => $label)
                                            <option value="{{ $key }}" {{ request('pnf') == $key ? 'selected' : '' }} style="background-color: var(--bg-card);">
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-2">Edad</label>
                                    <input type="number" name="edad" value="{{ request('edad') }}"
                                        placeholder="Ej. 25" min="1"
                                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                        class="w-full h-11 px-4 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-sm font-medium transition-all">
                                </div>

                                <div x-data="{ tipoFiltro: '{{ request('tipo_filtro_fecha', 'rango') }}' }">
                                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-2">Filtrar fechas por</label>
                                    <select name="tipo_filtro_fecha" x-model="tipoFiltro"
                                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                        class="w-full h-11 px-4 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-sm font-medium transition-all mb-5 appearance-none">
                                        <option value="rango" style="background-color: var(--bg-card);">Rango de fechas (cualquier cita)</option>
                                        <option value="primera_cita" style="background-color: var(--bg-card);">Fecha de primera cita realizada</option>
                                        <option value="ultima_cita" style="background-color: var(--bg-card);">Fecha de última cita realizada</option>
                                    </select>

                                    <div class="grid grid-cols-2 gap-4" x-show="tipoFiltro !== ''" x-transition>
                                        <div>
                                            <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-2">Fecha desde</label>
                                            <input type="date" name="fecha_desde"
                                                value="{{ request('fecha_desde') }}"
                                                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                                class="w-full h-11 px-4 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-sm font-medium transition-all">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-2">Fecha hasta</label>
                                            <input type="date" name="fecha_hasta"
                                                value="{{ request('fecha_hasta') }}"
                                                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                                class="w-full h-11 px-4 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-sm font-medium transition-all">
                                        </div>
                                    </div>

                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-3 font-medium flex items-center gap-1.5" x-show="tipoFiltro === 'primera_cita'">
                                        <i class="fas fa-info-circle text-indigo-500"></i>
                                        Mostrará pacientes cuya primera sesión realizada esté en este rango.
                                    </p>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-3 font-medium flex items-center gap-1.5" x-show="tipoFiltro === 'ultima_cita'">
                                        <i class="fas fa-info-circle text-indigo-500"></i>
                                        Mostrará pacientes cuya última sesión realizada esté en este rango.
                                    </p>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-3 font-medium flex items-center gap-1.5" x-show="tipoFiltro === 'rango'">
                                        <i class="fas fa-info-circle text-indigo-500"></i>
                                        Mostrará pacientes que tengan cualquier cita dentro de este rango.
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 dark:text-gray-400 mb-1">Enfermedad (Buscar)</label>
                                    <div x-data="{
                                        query: '{{ $enfermedadSeleccionada ? $enfermedadSeleccionada->nombre_efm : '' }}',
                                        enfermedad_id: '{{ request('enfermedad_id') }}',
                                        results: [],
                                        loading: false,
                                        isOpen: false,
                                        search() {
                                            if (this.query.length < 2) return this.results = [];
                                            this.loading = true;
                                            fetch(`{{ route('admin.enfermedades.api.search') }}?q=${encodeURIComponent(this.query)}`)
                                                .then(r => r.json()).then(d => { this.results = d; this.loading = false; this.isOpen = true; });
                                        },
                                        select(item) {
                                            this.query = item.nombre_efm;
                                            this.enfermedad_id = item.id_efm;
                                            this.isOpen = false;
                                        },
                                        clear() {
                                            this.query = '';
                                            this.enfermedad_id = '';
                                            this.results = [];
                                            this.isOpen = false;
                                        }
                                    }" @click.away="isOpen = false" class="relative">
                                        <input type="hidden" name="enfermedad_id" x-model="enfermedad_id">
                                        <div class="relative">
                                            <input type="text" x-model="query"
                                                @input.debounce.300ms="search()"
                                                @focus="if(query.length >= 2) isOpen = true"
                                                placeholder="Ej. Depresión..."
                                                class="w-full py-2.5 px-4 bg-slate-50 dark:bg-gray-700/50 border border-slate-200 dark:border-gray-600 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-gray-900 dark:text-white">
                                            <button type="button" x-show="query.length > 0" @click="clear()"
                                                class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-gray-300">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                        <div x-show="isOpen && query.length >= 2" x-cloak
                                            class="absolute mt-1 w-full bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-slate-100 dark:border-gray-700 p-2 z-50">
                                            <div class="max-h-48 overflow-y-auto custom-scrollbar">
                                                <template x-if="loading">
                                                    <div class="p-2 text-xs text-slate-400 text-center">Buscando...</div>
                                                </template>
                                                <template x-for="item in results" :key="item.id_efm">
                                                    <button type="button" @click="select(item)"
                                                        class="w-full text-left p-2 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 rounded-lg transition-colors group flex items-center gap-2">
                                                        <div class="w-1.5 h-1.5 rounded-full bg-indigo-400"></div>
                                                        <div class="text-xs font-bold text-slate-700 dark:text-gray-300 group-hover:text-indigo-600" x-text="item.nombre_efm"></div>
                                                    </button>
                                                </template>
                                                <template x-if="results.length === 0 && !loading">
                                                    <div class="p-2 text-xs text-slate-400 text-center italic">No hay resultados</div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 dark:text-gray-400 mb-1">Prioridad de Atención</label>
                                    <select name="prioridad"
                                        class="w-full py-2.5 px-4 bg-slate-50 dark:bg-gray-700/50 border border-slate-200 dark:border-gray-600 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-gray-900 dark:text-white">
                                        <option value="">Todas</option>
                                        @foreach ($prioridades as $prioridad)
                                            <option value="{{ $prioridad->nombre_pat }}" {{ request('prioridad') == $prioridad->nombre_pat ? 'selected' : '' }}>
                                                {{ $prioridad->nombre_pat }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 dark:text-gray-400 mb-1">Avance de Sesión</label>
                                    <select name="avance_id"
                                        class="w-full py-2.5 px-4 bg-slate-50 dark:bg-gray-700/50 border border-slate-200 dark:border-gray-600 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-gray-900 dark:text-white">
                                        <option value="">Todos</option>
                                        @foreach ($avances as $avance)
                                            <option value="{{ $avance->id_avs }}" {{ request('avance_id') == $avance->id_avs ? 'selected' : '' }}>
                                                {{ $avance->nombre_avs }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 dark:text-gray-400 mb-1">Estado de Ánimo</label>
                                    <select name="esa_id"
                                        class="w-full py-2.5 px-4 bg-slate-50 dark:bg-gray-700/50 border border-slate-200 dark:border-gray-600 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-gray-900 dark:text-white">
                                        <option value="">Todos</option>
                                        @foreach ($estadosAnimo as $estado)
                                            <option value="{{ $estado->id_esa }}" {{ request('esa_id') == $estado->id_esa ? 'selected' : '' }}>
                                                {{ $estado->nombre_esa }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="mt-6 flex justify-end gap-3">
                                <a href="{{ route('admin.psicologia.maestros.historias.index') }}"
                                    class="px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800 text-xs font-bold text-gray-600 dark:text-gray-300 transition-all">Limpiar</a>
                                <button type="submit"
                                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white text-xs font-bold shadow-md active:scale-95 transition-all">Aplicar</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            @php
                $historias = $historias ?? collect();
            @endphp

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">Paciente</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Sesiones</th>
                                <th class="px-6 py-4 text-center">Última Sesión</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($historias as $historia)
                                @php
                                    $paciente = $historia['paciente'];
                                    $photoPath = $paciente->profile_photo_path ?? null;
                                    $hasPhoto = !empty($photoPath);
                                    $nombreCompleto = $paciente->name ?? '';
                                    $partes = explode(' ', trim($nombreCompleto));
                                    $primerNombre = $partes[0] ?? '';
                                    $primerApellido = $partes[1] ?? '';
                                    $iniciales = strtoupper(substr($primerNombre, 0, 1) . substr($primerApellido, 0, 1));
                                @endphp

                                <x-table-row :id="$historia['id']" class="paciente-card"
                                    data-nombre="{{ strtolower($paciente->name) }}">
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <div class="inline-flex items-center justify-center gap-3">
                                            <div class="w-9 h-9 rounded-xl overflow-hidden flex items-center justify-center text-white font-bold text-xs flex-shrink-0 bg-indigo-600">
                                                @if ($hasPhoto)
                                                    <img src="{{ route('media.profile_photos', basename($photoPath)) }}" alt="{{ $paciente->name }}" class="w-full h-full object-cover">
                                                @else
                                                    {{ $iniciales }}
                                                @endif
                                            </div>
                                            <span class="font-bold text-sm" style="color: var(--text-main);">
                                                {{ $paciente->name }}
                                            </span>
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[10px] font-bold border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">
                                            <i class="fas fa-circle text-[6px]"></i>
                                            Activo
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span class="inline-flex items-center px-3 py-1 text-[11px] font-black rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-200 dark:border-sky-900">
                                            {{ $historia['citas_realizadas'] }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-center text-gray-500 dark:text-gray-400 font-bold">
                                        {{ $historia['ultima_sesion'] instanceof \Carbon\Carbon ? $historia['ultima_sesion']->locale('es')->translatedFormat('d F') : \Carbon\Carbon::parse($historia['ultima_sesion'])->locale('es')->translatedFormat('d F') }}
                                    </td>

                                    <x-table-actions :id="$historia['id']">
                                        <a href="{{ route('admin.psicologia.maestros.historias.show', $historia['id']) }}"
                                            onclick="event.stopPropagation()"
                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-sky-500 hover:bg-sky-100 dark:hover:bg-sky-950/50 transition-colors"
                                            title="Abrir Expediente">
                                            <i class="fas fa-eye text-xs"></i>
                                        </a>
                                    </x-table-actions>
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="5"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-folder-open text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        Sin expedientes activos
                                    </td>
                                </tr>
                            @endforelse

                            <tr id="no-results-msg" class="hidden">
                                <td colspan="5"
                                    class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                    <i class="fas fa-magnifying-glass text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                    No se encontraron pacientes que coincidan con tu búsqueda.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @if (method_exists($historias, 'hasPages') && $historias->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $historias->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
