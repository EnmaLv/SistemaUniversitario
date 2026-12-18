<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Talleres y Charlas de Psicología
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        {{ $esGestor ? 'Organiza talleres públicos, segmentados por PNF/sección o internos, y gestiona su asistencia.' : 'Consulta los talleres disponibles y pre-registra tu asistencia.' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if ($esGestor)
                        <a href="{{ route('admin.psicologia.maestros.talleres.reporte') }}"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-chart-bar text-indigo-600 dark:text-indigo-400"></i>
                            <span>Estadísticas de Asistencia</span>
                        </a>
                        <a href="{{ route('admin.psicologia.maestros.talleres.create') }}"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nuevo Taller</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Card de Buscador + Filtros --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">

                <form method="GET" action="{{ route('admin.psicologia.maestros.talleres.index') }}"
                    class="relative w-full">
                    <input type="hidden" name="tab_id" value="{{ request('tab_id') }}">
                    <input type="hidden" name="alcance_acb" value="{{ request('alcance_acb') }}">
                    <input type="hidden" name="laa_id" value="{{ request('laa_id') }}">

                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ request('buscar') }}"
                        placeholder="Buscar taller por nombre..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    <button type="button" id="filtersToggle"
                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:text-indigo-600 hover:border-indigo-300 dark:hover:border-indigo-800 shadow-sm active:scale-95 transition-all"
                        title="Filtros">
                        <i class="fas fa-filter text-sm"></i>
                    </button>
                </div>
            </div>

            {{-- Filtros colapsables --}}
            <div id="filters" style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="{{ request('tab_id') || request('alcance_acb') || request('laa_id') ? '' : 'hidden' }} p-3 rounded-2xl border shadow-sm mb-3">
                <form method="GET" action="{{ route('admin.psicologia.maestros.talleres.index') }}"
                    class="flex flex-col sm:flex-row sm:items-end gap-4">
                    <input type="hidden" name="buscar" value="{{ request('buscar') }}">

                    <div class="flex-1">
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Tipo
                        </label>
                        <select name="tab_id"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                            <option value="">Todos</option>
                            @foreach ($tipos as $tipo)
                                <option value="{{ $tipo->id_tab }}" {{ (string) request('tab_id') === (string) $tipo->id_tab ? 'selected' : '' }}>{{ $tipo->nombre_tab }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($esGestor)
                        <div class="flex-1">
                            <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                                Modalidad
                            </label>
                            <select name="alcance_acb"
                                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                                <option value="">Todas</option>
                                <option value="todos" {{ request('alcance_acb') === 'todos' ? 'selected' : '' }}>Público</option>
                                <option value="programa_seccion" {{ request('alcance_acb') === 'programa_seccion' ? 'selected' : '' }}>Segmentado PNF/Sección</option>
                                <option value="interno" {{ request('alcance_acb') === 'interno' ? 'selected' : '' }}>Interno (sin anuncio)</option>
                            </select>
                        </div>
                    @endif

                    <div class="flex-1">
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Lapso
                        </label>
                        <select name="laa_id"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                            <option value="">Todos</option>
                            @foreach ($lapsos as $lap)
                                <option value="{{ $lap->id_laa }}" {{ (string) request('laa_id') === (string) $lap->id_laa ? 'selected' : '' }}>{{ $lap->codigo_laa }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex gap-2 mb-0.5">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white font-extrabold text-xs shadow-md active:scale-95 transition-all">
                            <i class="fas fa-check text-[10px]"></i> Aplicar
                        </button>
                        <a href="{{ route('admin.psicologia.maestros.talleres.index') }}"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-times text-[10px]"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">Taller</th>
                                <th class="px-6 py-4 text-center">Tipo / Modalidad</th>
                                <th class="px-6 py-4 text-center">Fecha y Hora</th>
                                <th class="px-6 py-4 text-center">Lugar / Sede</th>
                                <th class="px-6 py-4 text-center">Asistencia / Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($talleres as $taller)
                                <x-table-row :id="$taller->id_acb">
                                    <td class="px-6 py-4 text-center">
                                        <p class="font-bold text-sm" style="color: var(--text-main);">{{ $taller->nombre_acb }}</p>
                                        @if ($taller->descripcion_acb)
                                            <p class="text-[11px] text-gray-500 dark:text-gray-400 line-clamp-1 max-w-xs mx-auto">{{ $taller->descripcion_acb }}</p>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="flex flex-col items-center gap-1">
                                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase bg-indigo-50 text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                                {{ $taller->nombre_tab ?? 'Taller' }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase
                                                {{ $taller->alcance_acb === 'interno' ? 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300' : ($taller->alcance_acb === 'programa_seccion' ? 'bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300') }}">
                                                @if ($taller->alcance_acb === 'todos')
                                                    Público
                                                @elseif ($taller->alcance_acb === 'programa_seccion')
                                                    {{ $taller->nombre_prg ?? 'PNF' }} {{ $taller->seccion_acb ? '· Sec. ' . $taller->seccion_acb : '' }}
                                                @else
                                                    Interno
                                                @endif
                                            </span>
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <p class="font-bold" style="color: var(--text-main);">
                                            {{ \Carbon\Carbon::parse($taller->fecha_inicio_acb)->format('d/m/Y') }}
                                        </p>
                                        @if ($taller->bloque)
                                            <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                                {{ \Carbon\Carbon::parse($taller->bloque->hora_inicio_bab)->format('g:i A') }} - {{ \Carbon\Carbon::parse($taller->bloque->hora_fin_bab)->format('g:i A') }}
                                            </p>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        @if ($taller->lugar_acb)
                                            {{ $taller->lugar_acb }} ({{ $taller->nombre_sed ?? 'Sede' }})
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($esGestor)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                                <i class="fas fa-users"></i> {{ $taller->total_preregistrados }} pre-registrado(s)
                                            </span>
                                        @elseif (!empty($taller->con_inscripcion_acb) && $taller->alcance_acb !== 'interno')
                                            @if ($taller->ya_preregistrado)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                    <i class="fas fa-check-circle"></i> Pre-registrado
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                                    Disponible
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>

                                    <x-table-actions :id="$taller->id_acb">
                                        <a href="{{ route('admin.psicologia.maestros.talleres.show', $taller->id_acb) }}"
                                            onclick="event.stopPropagation()"
                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-sky-500 hover:bg-sky-100 dark:hover:bg-sky-950/50 transition-colors"
                                            title="Detalles">
                                            <i class="fas fa-eye text-xs"></i>
                                        </a>

                                        @if ($esGestor)
                                            <a href="{{ route('admin.psicologia.maestros.talleres.asistencia', $taller->id_acb) }}"
                                                onclick="event.stopPropagation()"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors"
                                                title="Tomar Asistencia">
                                                <i class="fas fa-clipboard-check text-xs"></i>
                                            </a>
                                        @elseif (!empty($taller->con_inscripcion_acb) && $taller->alcance_acb !== 'interno' && !$taller->ya_preregistrado)
                                            <form method="POST" action="{{ route('admin.psicologia.maestros.talleres.preregistrar', $taller->id_acb) }}" class="inline">
                                                @csrf
                                                <button type="submit" onclick="event.stopPropagation()"
                                                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors"
                                                    title="Pre-registrarme">
                                                    <i class="fas fa-check text-xs"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </x-table-actions>
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="6"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-chalkboard-teacher text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay talleres registrados aún.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if (method_exists($talleres, 'hasPages') && $talleres->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $talleres->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.getElementById('filtersToggle')?.addEventListener('click', function() {
            document.getElementById('filters')?.classList.toggle('hidden');
        });
    </script>
</x-app-layout>
