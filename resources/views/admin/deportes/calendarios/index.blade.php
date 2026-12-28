@php
    $estiloCampo = 'background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);';
@endphp
<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Actividades y jornadas
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Eventos de un día o entrenamientos que se repiten cada semana. Los torneos están en su propia pantalla.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @canRoute('admin.deportes.inscripciones.index')
                        <a href="{{ route('admin.deportes.inscripciones.index', ['tab' => 'preinscripciones']) }}"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 min-h-[40px] px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 font-bold text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-user-clock text-xs text-amber-600 dark:text-amber-400"></i>
                            <span>Preinscripciones</span>
                        </a>
                    @endcanRoute
                    @canRoute('admin.deportes.calendarios.create')
                        <a href="{{ route('admin.deportes.calendarios.create') }}"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 min-h-[40px] px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Crear actividad</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            @include('admin.deportes.partials.errores')

            @php
                $filtrosActivos = $tipo !== '' || $estado !== '1';
            @endphp

            <div x-data="{ filtrosAbiertos: {{ $filtrosActivos ? 'true' : 'false' }} }">
                {{-- Card de Buscador + Filtros --}}
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-2.5 rounded-2xl border shadow-sm mb-3 flex items-center gap-2">
                    <form action="{{ route('admin.deportes.calendarios.index') }}" method="GET" class="relative flex-1 min-w-0">
                        <input type="hidden" name="tipo" value="{{ $tipo }}">
                        <input type="hidden" name="estado" value="{{ $estado }}">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" name="q" value="{{ $buscar }}"
                            placeholder="Buscar por nombre o sección..."
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                    </form>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="filtrosAbiertos = !filtrosAbiertos"
                            class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-950/50 hover:text-red-600 hover:border-red-300 dark:hover:border-red-800 shadow-sm active:scale-95 transition-all"
                            title="Filtros">
                            <i class="fas fa-filter text-sm"></i>
                        </button>
                    </div>
                </div>

                {{-- Filtros colapsables --}}
                <div x-show="filtrosAbiertos" x-transition
                    style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-3 rounded-2xl border shadow-sm mb-3">
                    <form action="{{ route('admin.deportes.calendarios.index') }}" method="GET"
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:items-end">
                        <input type="hidden" name="q" value="{{ $buscar }}">

                        <div>
                            <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                                Tipo
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                                style="border-color: var(--border-color);">
                                <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-calendar-days text-xs"></i>
                                </span>
                                <select name="tipo"
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full min-h-[40px] px-3 py-2 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                    <option value="" @selected($tipo === '')>Todos los tipos</option>
                                    <option value="esporadica" @selected($tipo === 'esporadica')>Una sola vez</option>
                                    <option value="recurrente" @selected($tipo === 'recurrente')>Se repite cada semana</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                                Estado
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                                style="border-color: var(--border-color);">
                                <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-circle-half-stroke text-xs"></i>
                                </span>
                                <select name="estado"
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full min-h-[40px] px-3 py-2 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                    <option value="1" @selected($estado === '1')>Vigentes</option>
                                    <option value="2" @selected($estado === '2')>Canceladas</option>
                                    <option value="todas" @selected($estado === 'todas')>Todas</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex gap-2 sm:col-span-2 lg:col-span-2 lg:justify-end">
                            <button type="submit"
                                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white font-extrabold text-xs shadow-md shadow-red-600/20 active:scale-95 transition-all">
                                <i class="fas fa-check text-[10px]"></i> Aplicar
                            </button>
                            <a href="{{ route('admin.deportes.calendarios.index') }}"
                                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                                <i class="fas fa-times text-[10px]"></i> Limpiar
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">

                <div class="overflow-x-auto" id="printArea">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">#</th>
                                <th class="px-6 py-4 text-center">Actividad</th>
                                <th class="px-6 py-4 text-center">Cuándo</th>
                                <th class="px-6 py-4 text-center">Bloques</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($actividades as $actividad)
                                <x-table-row :id="$actividad->id_acb">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($actividades->currentPage() - 1) * $actividades->perPage() + $loop->iteration }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="font-bold" style="color: var(--text-main);">{{ $actividad->nombre_acb }}</div>
                                        <div class="mt-1 flex flex-wrap justify-center gap-1">
                                            <span class="rounded-md px-1.5 py-0.5 text-[10px] font-bold uppercase {{ $actividad->esRecurrente() ? 'bg-red-50 text-red-800 dark:bg-red-950/40 dark:text-red-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300' }}">
                                                {{ $actividad->tipoLegible() }}
                                            </span>
                                            @if ($actividad->lapso)
                                                <span class="rounded-md border px-1.5 py-0.5 text-[10px] font-bold uppercase" style="border-color: var(--border-color); color: var(--text-muted);">{{ $actividad->lapso->codigo_laa }}</span>
                                            @endif
                                            @if ($actividad->publicar_homepage_acb)
                                                <span class="rounded-md bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                                                    <i class="fas fa-globe text-[9px] mr-0.5"></i> En Homepage
                                                </span>
                                            @endif
                                            @if ($actividad->seccionLegible())
                                                <span class="rounded-md border px-1.5 py-0.5 text-[10px] font-bold uppercase" style="border-color: var(--border-color); color: var(--text-muted);">Sección {{ $actividad->seccionLegible() }}</span>
                                            @endif
                                            @if (! $actividad->con_inscripcion_acb)
                                                <span class="rounded-md border px-1.5 py-0.5 text-[10px] font-bold uppercase" style="border-color: var(--border-color); color: var(--text-muted);">Sin inscripción</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">{{ $actividad->descripcionCuando() }}</td>
                                    <td x-data="{ modalBloquesAbierta: false }"
                                        @keydown.escape.window="modalBloquesAbierta = false"
                                        class="px-6 py-4 text-center whitespace-nowrap">
                                        @php
                                            $bloquesActividad = $actividad->horarios->sortBy('hora_inicio_bab')->values();
                                            $totalBloques = $bloquesActividad->count();
                                        @endphp

                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <span class="inline-flex min-w-[72px] items-center justify-center rounded-lg border px-2.5 py-1 text-[11px] font-black whitespace-nowrap"
                                                style="border-color: var(--border-color); color: var(--text-main);">
                                                {{ $totalBloques }} {{ $totalBloques === 1 ? 'bloque' : 'bloques' }}
                                            </span>
                                            <button type="button" @click.stop="modalBloquesAbierta = true"
                                                class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 dark:border-gray-700 px-2.5 py-1.5 text-[11px] font-extrabold transition-colors hover:bg-red-50 dark:hover:bg-red-950/30"
                                                style="color: var(--color-primary);"
                                                title="Ver bloques">
                                                <i class="fas fa-list-ul text-[10px]"></i>
                                                Ver bloques
                                            </button>
                                        </div>

                                        <div x-show="modalBloquesAbierta" x-cloak
                                            class="fixed inset-0 z-[100] overflow-y-auto p-4 text-left whitespace-normal"
                                            role="dialog" aria-modal="true"
                                            aria-label="Bloques de {{ $actividad->nombre_acb }}">
                                            <div class="flex min-h-full items-center justify-center">
                                                <div x-show="modalBloquesAbierta"
                                                    x-transition:enter="ease-out duration-200"
                                                    x-transition:enter-start="opacity-0"
                                                    x-transition:enter-end="opacity-100"
                                                    x-transition:leave="ease-in duration-150"
                                                    x-transition:leave-start="opacity-100"
                                                    x-transition:leave-end="opacity-0"
                                                    class="fixed inset-0 bg-black/60 backdrop-blur-sm"
                                                    @click="modalBloquesAbierta = false"></div>

                                                <div x-show="modalBloquesAbierta"
                                                    x-transition:enter="ease-out duration-200"
                                                    x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                                    x-transition:leave="ease-in duration-150"
                                                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                                    x-transition:leave-end="opacity-0 translate-y-3 scale-95"
                                                    class="relative z-10 flex max-h-[85vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border shadow-2xl"
                                                    style="background-color: var(--bg-card); border-color: var(--border-color);">
                                                    <div class="flex items-start justify-between border-b px-5 py-4"
                                                        style="border-color: var(--border-color);">
                                                        <div class="pr-4">
                                                            <h2 class="text-lg font-extrabold" style="color: var(--text-main);">
                                                                Bloques de {{ $actividad->nombre_acb }}
                                                            </h2>
                                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                                {{ $totalBloques }} {{ $totalBloques === 1 ? 'bloque asignado' : 'bloques asignados' }}
                                                            </p>
                                                        </div>
                                                        <button type="button" @click="modalBloquesAbierta = false"
                                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border text-gray-500 transition-colors hover:border-red-300 hover:bg-red-50 hover:text-red-600"
                                                            style="border-color: var(--border-color);"
                                                            title="Cerrar">
                                                            <i class="fas fa-times text-sm"></i>
                                                        </button>
                                                    </div>

                                                    <div class="overflow-y-auto p-4 sm:p-5">
                                                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                                            @forelse ($bloquesActividad as $indice => $bloque)
                                                                @php
                                                                    if ($actividad->esRecurrente()) {
                                                                        $diaBloque = $actividad->diasLegibles() ?: 'Sin días específicos';
                                                                    } else {
                                                                        $diaBloque = $bloque->fecha_especifica_bab?->format('d/m/Y')
                                                                            ?? $actividad->fecha_inicio_acb?->format('d/m/Y')
                                                                            ?? 'Sin fecha';
                                                                    }
                                                                @endphp
                                                                <article class="rounded-xl border p-4"
                                                                    style="border-color: var(--border-color); background-color: var(--input-bg);">
                                                                    <div class="mb-3 flex items-center justify-between gap-3">
                                                                        <p class="text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                                                            Bloque {{ $indice + 1 }}
                                                                        </p>
                                                                        @if (! $bloque->estaActivo())
                                                                            <span class="rounded-md bg-gray-200 px-2 py-0.5 text-[10px] font-black uppercase text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                                                                Cancelado
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                                        <div>
                                                                            <p class="text-[10px] font-black uppercase tracking-wide text-gray-500 dark:text-gray-400">Disciplina</p>
                                                                            <p class="mt-1 text-sm font-bold" style="color: var(--text-main);">
                                                                                {{ $bloque->actividad?->nombre_acd ?? 'Sin disciplina' }}
                                                                            </p>
                                                                        </div>
                                                                        <div>
                                                                            <p class="text-[10px] font-black uppercase tracking-wide text-gray-500 dark:text-gray-400">Espacio deportivo</p>
                                                                            <p class="mt-1 text-sm font-bold" style="color: var(--text-main);">
                                                                                {{ $bloque->espacio?->nombre_epd ?? 'Sin espacio' }}
                                                                            </p>
                                                                        </div>
                                                                        <div>
                                                                            <p class="text-[10px] font-black uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                                                                {{ $actividad->esRecurrente() ? 'Días' : 'Fecha' }}
                                                                            </p>
                                                                            <p class="mt-1 text-sm font-semibold" style="color: var(--text-main);">{{ $diaBloque }}</p>
                                                                        </div>
                                                                        <div>
                                                                            <p class="text-[10px] font-black uppercase tracking-wide text-gray-500 dark:text-gray-400">Horario</p>
                                                                            <p class="mt-1 text-sm font-semibold" style="color: var(--text-main);">{{ $bloque->horas() }}</p>
                                                                        </div>
                                                                    </div>
                                                                </article>
                                                            @empty
                                                                <p class="col-span-full rounded-xl border border-dashed p-8 text-center text-sm font-semibold text-gray-400"
                                                                    style="border-color: var(--border-color);">
                                                                    Esta actividad no tiene bloques asignados.
                                                                </p>
                                                            @endforelse
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($actividad->estaActiva())
                                            <span class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-[10px] font-black uppercase text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                Vigente
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-gray-100 px-3 py-1 text-[10px] font-black uppercase text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                                Cancelada
                                            </span>
                                        @endif
                                    </td>
                                    <x-table-actions :id="$actividad->id_acb" baseUrl="admin/deportes/calendarios" :status="$actividad->estaActiva()" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="6"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-running text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        <p>No hay actividades con estos filtros.</p>
                                        <p class="mt-1 normal-case font-medium">Para registrar una jornada o entrenamiento usa el botón "Crear actividad".</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($actividades->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $actividades->appends(request()->query())->links('components.pagination') }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</x-app-layout>

<style>
    [x-cloak] {
        display: none !important;
    }
</style>
