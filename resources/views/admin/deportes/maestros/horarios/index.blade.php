@php
    $estiloCampo = 'background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);';
    $anterior = $lunes->copy()->subWeek()->format('Y-m-d');
    $siguiente = $lunes->copy()->addWeek()->format('Y-m-d');
    $filtros = array_filter(['epd_id' => $espacioId]);
@endphp
<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Horarios de los espacios
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Muestra qué espacio está ocupado cada día de la semana. Para ocupar un espacio, crea una actividad o un torneo.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @canRoute('admin.deportes.maestros.horarios.exportarPdf')
                        <a href="{{ route('admin.deportes.maestros.horarios.exportarPdf', array_merge(['semana' => $lunes->format('Y-m-d')], $filtros)) }}" target="_blank"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-file-pdf text-red-600"></i>
                            <span>Imprimir semana</span>
                        </a>
                    @endcanRoute

                    @canRoute('admin.deportes.calendarios.create')
                        <a href="{{ route('admin.deportes.calendarios.create') }}"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Crear actividad</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Barra de navegación semanal y filtro de espacio --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.deportes.maestros.horarios.index', array_merge(['semana' => $anterior], $filtros)) }}"
                        class="w-10 h-10 inline-flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-950/50 hover:text-red-600 shadow-sm active:scale-95 transition-all"
                        title="Semana anterior">
                        <i class="fas fa-chevron-left text-xs"></i>
                    </a>
                    <div class="text-sm font-extrabold px-1" style="color: var(--text-main);">
                        Semana del {{ $lunes->format('d/m/Y') }} al {{ $domingo->format('d/m/Y') }}
                    </div>
                    <a href="{{ route('admin.deportes.maestros.horarios.index', array_merge(['semana' => $siguiente], $filtros)) }}"
                        class="w-10 h-10 inline-flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-950/50 hover:text-red-600 shadow-sm active:scale-95 transition-all"
                        title="Semana siguiente">
                        <i class="fas fa-chevron-right text-xs"></i>
                    </a>
                    <a href="{{ route('admin.deportes.maestros.horarios.index', $filtros) }}"
                        class="ml-1 text-xs font-bold hover:underline" style="color: var(--color-primary);">
                        Ir a esta semana
                    </a>
                </div>
                <form method="GET" action="{{ route('admin.deportes.maestros.horarios.index') }}" class="flex flex-col gap-2 sm:flex-row">
                    <input type="hidden" name="semana" value="{{ $lunes->format('Y-m-d') }}">
                    <select name="epd_id" onchange="this.form.submit()"
                        class="rounded-xl border px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-sky-500 transition-all"
                        style="{{ $estiloCampo }}">
                        <option value="">Todos los espacios</option>
                        @foreach ($espacios as $espacio)
                            <option value="{{ $espacio->id_epd }}" @selected((int) $espacioId === (int) $espacio->id_epd)>{{ $espacio->nombre_epd }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="rounded-xl bg-red-700 px-4 py-2 text-sm font-bold text-white">Ver</button></noscript>
                </form>
            </div>

            @if ($filas->isEmpty())
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-12 text-center shadow-sm text-gray-400 dark:text-gray-500">
                    <i class="fas fa-map-marked-alt text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                    <p class="text-xs font-bold uppercase tracking-wider" style="color: var(--text-main);">No hay espacios deportivos registrados.</p>
                    <p class="mt-1 text-xs font-medium">Registra primero las canchas o espacios en "Espacios deportivos".</p>
                </div>
            @else
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="hidden lg:block rounded-2xl border shadow-sm overflow-hidden">
                    <div class="overflow-x-auto" id="printArea">
                        <table class="w-full table-fixed border-collapse text-left">
                            <thead>
                                <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                    <th class="w-44 px-6 py-4 text-center">Espacio</th>
                                    @foreach ($dias as $dia)
                                        <th class="px-3 py-4 text-center {{ $dia['hoy'] ? 'bg-red-50/70 dark:bg-red-950/30' : '' }}">
                                            {{ $dia['nombre'] }}<br><span class="text-[11px] font-semibold normal-case text-gray-500 dark:text-gray-400">{{ $dia['fecha']->format('d/m') }}</span>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                                @foreach ($filas as $espacio)
                                    <tr class="align-top hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
                                        <td class="px-6 py-4">
                                            <p class="text-sm font-bold" style="color: var(--text-main);">{{ $espacio->nombre_epd }}</p>
                                            @if ($espacio->ubicacion_epd)
                                                <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $espacio->ubicacion_epd }}</p>
                                            @endif
                                        </td>
                                        @foreach ($dias as $dia)
                                            <td class="px-1.5 py-2 {{ $dia['hoy'] ? 'bg-red-50/60 dark:bg-red-950/20' : '' }}">
                                                @forelse ($celdas[$espacio->id_epd . '|' . $dia['clave']] ?? [] as $evento)
                                                    <a href="{{ $evento->torneo ? route('admin.deportes.torneos.show', $evento->torneo->id_tde) : route('admin.deportes.calendarios.show', $evento->actividad->id_cld) }}"
                                                        class="mb-1.5 block rounded-lg border-l-4 px-2 py-1.5 text-[11px] leading-tight hover:opacity-80 {{ $evento->torneo ? 'border-amber-500 bg-amber-50 dark:bg-amber-950/30' : ($evento->actividad->esRecurrente() ? 'border-sky-500 bg-sky-50 dark:bg-sky-950/30' : 'border-red-700 bg-red-50 dark:bg-red-950/30') }}">
                                                        <span class="block font-extrabold" style="color: var(--text-main);">{{ $evento->bloque->horaInicio('g:i A') }} - {{ $evento->bloque->horaFin('g:i A') }}</span>
                                                        <span class="block font-semibold" style="color: var(--text-main);">{{ $evento->disciplina }}</span>
                                                        <span class="block text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::limit($evento->nombre, 40) }}</span>
                                                    </a>
                                                @empty
                                                    <span class="block py-2 text-center text-[11px] text-gray-400">Libre</span>
                                                @endforelse
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-4 lg:hidden">
                    @foreach ($dias as $dia)
                        @php $delDia = $eventos->filter(fn ($evento) => $evento->fecha->toDateString() === $dia['clave'])->sortBy('inicio'); @endphp
                        <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color: var(--bg-card); border-color: var(--border-color);">
                            <div class="flex items-center justify-between bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 px-4 py-2.5">
                                <p class="text-sm font-extrabold" style="color: var(--text-main);">{{ $dia['nombre'] }} {{ $dia['fecha']->format('d/m') }}</p>
                                @if ($dia['hoy'])
                                    <span class="rounded-md bg-red-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-red-700">Hoy</span>
                                @endif
                            </div>
                            @forelse ($delDia as $evento)
                                <a href="{{ $evento->torneo ? route('admin.deportes.torneos.show', $evento->torneo->id_tde) : route('admin.deportes.calendarios.show', $evento->actividad->id_cld) }}" class="block border-b border-gray-100 dark:border-gray-800 px-4 py-2.5 last:border-b-0">
                                    <p class="text-sm font-bold" style="color: var(--text-main);">{{ $evento->horas }} · {{ $evento->espacio }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $evento->disciplina }} · {{ $evento->nombre }}</p>
                                </a>
                            @empty
                                <p class="px-4 py-3 text-xs text-gray-400">Todos los espacios libres.</p>
                            @endforelse
                        </div>
                    @endforeach
                </div>

                <div class="mt-3 flex flex-wrap gap-4 text-xs text-gray-500 dark:text-gray-400">
                    <span><span class="mr-1 inline-block h-3 w-3 rounded-sm bg-red-700 align-middle"></span> Una sola vez</span>
                    <span><span class="mr-1 inline-block h-3 w-3 rounded-sm bg-sky-500 align-middle"></span> Se repite cada semana</span>
                    <span><span class="mr-1 inline-block h-3 w-3 rounded-sm bg-amber-500 align-middle"></span> Torneo</span>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
