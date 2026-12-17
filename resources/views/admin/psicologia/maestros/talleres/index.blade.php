<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight flex items-center gap-3" style="color: var(--text-main);">
                        <i class="fas fa-chalkboard-teacher text-red-800 dark:text-red-400"></i>
                        <span>Talleres y Charlas de Psicología</span>
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                        {{ $esGestor ? 'Organiza talleres públicos, segmentados por PNF/sección o internos, y gestiona su asistencia.' : 'Consulta los talleres disponibles y pre-registra tu asistencia.' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($esGestor)
                        <a href="{{ route('admin.psicologia.maestros.talleres.reporte') }}"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-gray-800"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-chart-bar text-indigo-600"></i> Estadísticas de Asistencia
                        </a>
                        <a href="{{ route('admin.psicologia.maestros.talleres.create') }}"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs sm:text-sm font-extrabold shadow-md">
                            <i class="fas fa-plus"></i> Nuevo Taller
                        </a>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('admin.psicologia.maestros.talleres.index') }}"
                style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-4 grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Buscar</label>
                    <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Nombre del taller..."
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Tipo</label>
                    <select name="tab_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-xs">
                        <option value="">Todos</option>
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo->id_tab }}" {{ (string) request('tab_id') === (string) $tipo->id_tab ? 'selected' : '' }}>{{ $tipo->nombre_tab }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($esGestor)
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Modalidad</label>
                        <select name="alcance_acb" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-xs">
                            <option value="">Todas</option>
                            <option value="todos" {{ request('alcance_acb') === 'todos' ? 'selected' : '' }}>Público</option>
                            <option value="programa_seccion" {{ request('alcance_acb') === 'programa_seccion' ? 'selected' : '' }}>Segmentado PNF/Sección</option>
                            <option value="interno" {{ request('alcance_acb') === 'interno' ? 'selected' : '' }}>Interno (sin anuncio)</option>
                        </select>
                    </div>
                @endif
                <div>
                    <label class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Lapso</label>
                    <select name="laa_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-xs">
                        <option value="">Todos</option>
                        @foreach ($lapsos as $lap)
                            <option value="{{ $lap->id_laa }}" {{ (string) request('laa_id') === (string) $lap->id_laa ? 'selected' : '' }}>{{ $lap->codigo_laa }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold w-full">Filtrar</button>
                    <a href="{{ route('admin.psicologia.maestros.talleres.index') }}" class="px-3 py-2 rounded-xl border text-xs font-bold"
                        style="border-color: var(--border-color); color: var(--text-main);">Limpiar</a>
                </div>
            </form>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($talleres as $taller)
                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                        class="rounded-2xl border p-5 shadow-sm flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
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

                            <div>
                                <h3 class="text-base font-extrabold leading-snug" style="color: var(--text-main);">{{ $taller->nombre_acb }}</h3>
                                @if ($taller->descripcion_acb)
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-2">{{ $taller->descripcion_acb }}</p>
                                @endif
                            </div>

                            <div class="space-y-1 text-xs text-gray-600 dark:text-gray-300">
                                <p><i class="fas fa-calendar-day mr-1.5 text-red-700"></i> {{ \Carbon\Carbon::parse($taller->fecha_inicio_acb)->format('d/m/Y') }}</p>
                                @if ($taller->bloque)
                                    <p><i class="fas fa-clock mr-1.5 text-red-700"></i> {{ \Carbon\Carbon::parse($taller->bloque->hora_inicio_bab)->format('g:i A') }} - {{ \Carbon\Carbon::parse($taller->bloque->hora_fin_bab)->format('g:i A') }}</p>
                                @endif
                                @if ($taller->lugar_acb)
                                    <p><i class="fas fa-map-marker-alt mr-1.5 text-red-700"></i> {{ $taller->lugar_acb }} ({{ $taller->nombre_sed ?? 'Sede' }})</p>
                                @endif
                                @if ($esGestor)
                                    <p class="font-bold text-indigo-600"><i class="fas fa-users mr-1.5"></i> {{ $taller->total_preregistrados }} pre-registrado(s)</p>
                                @endif
                            </div>
                        </div>

                        <div class="pt-3 border-t flex flex-wrap items-center justify-between gap-2" style="border-color: var(--border-color);">
                            <a href="{{ route('admin.psicologia.maestros.talleres.show', $taller->id_acb) }}"
                                class="px-3 py-1.5 rounded-xl border text-xs font-bold"
                                style="border-color: var(--border-color); color: var(--text-main);">
                                <i class="fas fa-eye mr-1"></i> Detalles
                            </a>

                            @if ($esGestor)
                                <a href="{{ route('admin.psicologia.maestros.talleres.asistencia', $taller->id_acb) }}"
                                    class="px-3.5 py-1.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                                    <i class="fas fa-clipboard-check mr-1"></i> Tomar Asistencia
                                </a>
                            @elseif (!empty($taller->con_inscripcion_acb) && $taller->alcance_acb !== 'interno')
                                @if ($taller->ya_preregistrado)
                                    <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-bold">
                                        <i class="fas fa-check-circle mr-1"></i> Pre-registrado
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('admin.psicologia.maestros.talleres.preregistrar', $taller->id_acb) }}">
                                        @csrf
                                        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                                            Pre-registrarme
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-span-full rounded-2xl border-2 border-dashed p-12 text-center"
                        style="background-color: var(--bg-card); border-color: var(--border-color);">
                        <i class="fas fa-chalkboard-teacher text-3xl text-gray-400 mb-3"></i>
                        <p class="text-sm font-bold" style="color: var(--text-main);">No hay talleres registrados aún.</p>
                    </div>
                @endforelse
            </div>

            @if (method_exists($talleres, 'links'))
                <div>{{ $talleres->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
