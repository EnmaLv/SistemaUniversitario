@php
    $datos = $deportesData ?? app(\App\Services\Deporte\DeporteHomeService::class)->datos();
    $nombrePersona = fn ($persona) => $persona ? trim($persona->nombres_per . ' ' . $persona->apellidos_per) : '-';
@endphp

<div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-center" x-data="{ periodo: '{{ $datos['periodo'] }}', abiertoExportar: false }">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">Inicio de Deportes</h1>
        <p class="mt-1 text-xs sm:text-sm font-medium" style="color: var(--text-muted);">
            Reportes de préstamos y sanciones{{ $datos['sedeNombre'] ? ' de la sede ' . $datos['sedeNombre'] : '' }}.
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <form action="{{ url()->current() }}" method="GET" class="flex flex-wrap items-center gap-2">
            <div class="flex items-center rounded-xl border px-3 py-2.5" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <i class="fas fa-calendar-alt mr-2 text-xs text-red-600"></i>
                <select name="periodo" onchange="this.form.submit()" class="border-0 bg-transparent text-sm font-bold outline-none" style="color:var(--text-main);">
                    <option value="hoy" @selected($datos['periodo'] === 'hoy')>Hoy</option>
                    <option value="7dias" @selected($datos['periodo'] === '7dias')>Últimos 7 días</option>
                    <option value="30dias" @selected($datos['periodo'] === '30dias')>Últimos 30 días</option>
                    <option value="este_mes" @selected($datos['periodo'] === 'este_mes')>Este mes</option>
                    <option value="mes_anterior" @selected($datos['periodo'] === 'mes_anterior')>Mes anterior</option>
                    <option value="personalizado" @selected($datos['periodo'] === 'personalizado')>Rango personalizado</option>
                </select>
            </div>
            @if ($datos['periodo'] === 'personalizado')
                <input type="date" name="fecha_inicio" value="{{ $datos['fechaInicio']->format('Y-m-d') }}" class="rounded-xl border px-3 py-2 text-sm" style="background-color:var(--input-bg);border-color:var(--border-color);color:var(--text-main);">
                <input type="date" name="fecha_fin" value="{{ $datos['fechaFin']->format('Y-m-d') }}" class="rounded-xl border px-3 py-2 text-sm" style="background-color:var(--input-bg);border-color:var(--border-color);color:var(--text-main);">
                <button type="submit" class="rounded-xl bg-red-800 px-3 py-2 text-xs font-extrabold text-white">Aplicar fechas</button>
            @endif
        </form>

        <div class="relative" x-data="{ abiertoExportar: false }">
            <button type="button" @click="abiertoExportar = !abiertoExportar" @click.away="abiertoExportar = false"
                class="inline-flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-bold shadow-sm"
                style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                <i class="fas fa-file-export text-xs"></i> Exportar
                <i class="fas fa-chevron-down text-[10px]"></i>
            </button>
            <div x-show="abiertoExportar" x-cloak x-transition
                class="absolute right-0 z-50 mt-2 w-44 rounded-xl border p-2 shadow-xl"
                style="background-color:var(--bg-card);border-color:var(--border-color);">
                <a href="{{ route('admin.deportes.reportes.exportar', array_filter(request()->query() + ['formato' => 'pdf'])) }}" target="_blank" class="flex rounded-lg px-3 py-2 text-xs font-bold hover:bg-red-50 dark:hover:bg-red-950/40" style="color:var(--text-main);"><i class="fas fa-file-pdf mr-2 mt-0.5 text-red-600"></i> Descargar PDF</a>
                <a href="{{ route('admin.deportes.reportes.exportar', array_filter(request()->query() + ['formato' => 'csv'])) }}" class="flex rounded-lg px-3 py-2 text-xs font-bold hover:bg-red-50 dark:hover:bg-red-950/40" style="color:var(--text-main);"><i class="fas fa-file-csv mr-2 mt-0.5 text-emerald-600"></i> Descargar CSV</a>
            </div>
        </div>
    </div>
</div>

<div class="mb-6 flex items-center gap-4 rounded-2xl border p-4 shadow-sm" style="background-color:var(--bg-card);border-color:var(--border-color);">
    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600 dark:bg-red-950/50">
        <i class="fas fa-calendar-day"></i>
    </div>
    <div>
        <p class="text-[10px] font-black uppercase tracking-wider text-red-600">Mostrando datos del período</p>
        <p class="text-sm font-bold" style="color:var(--text-main);">{{ $datos['fechaInicio']->format('d/m/Y') }} – {{ $datos['fechaFin']->format('d/m/Y') }}</p>
    </div>
</div>

<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-8">
    <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4 text-center shadow-sm">
        <p class="mb-1 text-[10px] font-black uppercase tracking-wider" style="color: var(--text-muted);">Préstamos de hoy</p>
        <p class="text-2xl font-black" style="color: var(--text-main);">{{ $datos['prestamosHoy'] }}</p>
    </div>
    <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4 text-center shadow-sm">
        <p class="mb-1 text-[10px] font-black uppercase tracking-wider" style="color: var(--text-muted);">Última semana</p>
        <p class="text-2xl font-black text-sky-600">{{ $datos['prestamosSemana'] }}</p>
    </div>
    <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4 text-center shadow-sm">
        <p class="mb-1 text-[10px] font-black uppercase tracking-wider" style="color: var(--text-muted);">Préstamos vencidos</p>
        <p class="text-2xl font-black {{ $datos['prestamosVencidos']->isNotEmpty() ? 'text-red-600' : '' }}" style="{{ $datos['prestamosVencidos']->isEmpty() ? 'color: var(--text-main);' : '' }}">{{ $datos['prestamosVencidos']->count() }}</p>
    </div>
    <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-4 text-center shadow-sm">
        <p class="mb-1 text-[10px] font-black uppercase tracking-wider" style="color: var(--text-muted);">Total sanciones</p>
        <p class="text-2xl font-black {{ $datos['totalSanciones'] > 0 ? 'text-amber-600' : '' }}" style="{{ $datos['totalSanciones'] === 0 ? 'color: var(--text-main);' : '' }}">{{ $datos['totalSanciones'] }}</p>
    </div>
    <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="col-span-2 md:col-span-1 rounded-2xl border p-4 text-center shadow-sm">
        <p class="mb-1 text-[10px] font-black uppercase tracking-wider" style="color: var(--text-muted);">Estudiantes sancionados</p>
        <p class="text-2xl font-black {{ $datos['estudiantesSancionados'] > 0 ? 'text-amber-600' : '' }}" style="{{ $datos['estudiantesSancionados'] === 0 ? 'color: var(--text-main);' : '' }}">{{ $datos['estudiantesSancionados'] }}</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border shadow-sm overflow-hidden">
        <div class="flex items-center justify-between border-b px-5 py-3" style="border-color: var(--border-color);">
            <h3 class="text-base font-extrabold" style="color: var(--text-main);"><i class="fas fa-clock mr-1 text-red-700"></i> Préstamos vencidos</h3>
            @canRoute('admin.deportes.prestamos.index')
            <a href="{{ route('admin.deportes.prestamos.index', ['estado' => 'vencido']) }}" class="text-xs font-bold text-red-700 hover:underline">Ver todos</a>
            @endcanRoute
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b text-[11px] font-black uppercase tracking-wider" style="border-color: var(--border-color); color: var(--text-muted);">
                        <th class="px-5 py-2">Persona</th>
                        <th class="px-3 py-2">Préstamo</th>
                        <th class="px-3 py-2 text-center">Fecha límite</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($datos['prestamosVencidos']->take(8) as $prestamo)
                        <tr class="border-b" style="border-color: var(--border-color); color: var(--text-main);">
                            <td class="px-5 py-3">
                                <a href="{{ route('admin.deportes.prestamos.show', $prestamo->id_prd) }}" class="font-bold hover:underline">{{ $nombrePersona($prestamo->persona) }}</a>
                                <span class="block text-xs" style="color: var(--text-muted);">C.I. {{ $prestamo->persona?->cedula_per ?? '-' }}</span>
                            </td>
                            <td class="px-3 py-3"><span class="block font-semibold">{{ $prestamo->resumenProductos() }}</span></td>
                            <td class="px-3 py-3 text-center text-xs font-bold text-red-600">{{ $prestamo->fecha_devolucion_esperada_prd?->format('d/m/Y h:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-8 text-center text-sm" style="color: var(--text-muted);">No hay préstamos vencidos pendientes de devolución.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border shadow-sm overflow-hidden">
        <div class="flex items-center justify-between border-b px-5 py-3" style="border-color: var(--border-color);">
            <h3 class="text-base font-extrabold" style="color: var(--text-main);"><i class="fas fa-history mr-1 text-red-700"></i> Préstamos anteriores</h3>
            @canRoute('admin.deportes.prestamos.index')
            <a href="{{ route('admin.deportes.prestamos.index') }}" class="text-xs font-bold text-red-700 hover:underline">Ver todos</a>
            @endcanRoute
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b text-[11px] font-black uppercase tracking-wider" style="border-color: var(--border-color); color: var(--text-muted);">
                        <th class="px-5 py-2">Persona</th>
                        <th class="px-3 py-2">Estado</th>
                        <th class="px-3 py-2 text-center">Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($datos['prestamosAnteriores'] as $prestamo)
                        <tr class="border-b" style="border-color: var(--border-color); color: var(--text-main);">
                            <td class="px-5 py-3">
                                <a href="{{ route('admin.deportes.prestamos.show', $prestamo->id_prd) }}" class="font-bold hover:underline">{{ $nombrePersona($prestamo->persona) }}</a>
                                <span class="block text-xs" style="color: var(--text-muted);">{{ $prestamo->resumenProductos() }}</span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="inline-flex rounded-lg px-2 py-1 text-[10px] font-extrabold uppercase {{ $prestamo->estado_prd === \App\Models\Deporte\PrestamoDeportivo::ESTADO_VENCIDO ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                                    {{ \App\Models\Deporte\PrestamoDeportivo::etiquetaEstado($prestamo->estado_prd) }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-center text-xs" style="color: var(--text-muted);">{{ $prestamo->fecha_prestamo_prd?->format('d/m/Y h:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-8 text-center text-sm" style="color: var(--text-muted);">No hay préstamos registrados anteriormente.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 gap-6">
    <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border shadow-sm overflow-hidden">
        <div class="flex items-center justify-between border-b px-5 py-3" style="border-color: var(--border-color);">
            <h3 class="text-base font-extrabold" style="color: var(--text-main);"><i class="fas fa-ban mr-1 text-red-700"></i> Reporte de sanciones</h3>
            @canRoute('admin.deportes.sanciones.index')
            <a href="{{ route('admin.deportes.sanciones.index') }}" class="text-xs font-bold text-red-700 hover:underline">Ver todas</a>
            @endcanRoute
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b text-[11px] font-black uppercase tracking-wider" style="border-color: var(--border-color); color: var(--text-muted);">
                        <th class="px-5 py-2">Estudiante</th>
                        <th class="px-3 py-2 text-center">Sanciones</th>
                        <th class="px-3 py-2">Motivo</th>
                        <th class="px-3 py-2 text-center">Fecha</th>
                        <th class="px-3 py-2 text-center">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($datos['sanciones'] as $sancion)
                        @php
                            $detalleEstudiante = collect($datos['detallesSanciones'])->first(fn ($detalle) => $detalle->persona?->id_per === $sancion->persona?->id_per);
                        @endphp
                        <tr class="border-b" style="border-color: var(--border-color); color: var(--text-main);">
                            <td class="px-5 py-3">
                                <a href="{{ route('admin.deportes.sanciones.show', $sancion->id_snd) }}" class="font-bold hover:underline">{{ $nombrePersona($sancion->persona) }}</a>
                                <span class="block text-xs" style="color: var(--text-muted);">C.I. {{ $sancion->persona?->cedula_per ?? '-' }}</span>
                            </td>
                            <td class="px-3 py-3 text-center font-black" style="color: var(--text-main);">{{ $detalleEstudiante->total ?? 1 }}</td>
                            <td class="px-3 py-3"><span class="block font-semibold">{{ $sancion->motivo_snd }}</span></td>
                            <td class="px-3 py-3 text-center text-xs" style="color: var(--text-muted);">{{ $sancion->fecha_sancion_snd?->format('d/m/Y') }}</td>
                            <td class="px-3 py-3 text-center">
                                <span class="inline-flex rounded-lg px-2 py-1 text-[10px] font-extrabold uppercase {{ $sancion->estaActiva() ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $sancion->estaActiva() ? 'Activa' : 'Levantada' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-sm" style="color: var(--text-muted);">No hay sanciones registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
