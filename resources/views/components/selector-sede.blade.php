@php
    $usuarioSede = auth()->user();
    $puedeElegirSede = \App\Support\Sedes\SedeActiva::puedeElegir($usuarioSede);
    $sedeActualId = $usuarioSede ? \App\Support\Sedes\SedeActiva::id() : null;

    if (! app()->bound('ui.sedes_activas')) {
        app()->instance(
            'ui.sedes_activas',
            \Illuminate\Support\Facades\Cache::remember('ui.sedes_activas', 600, function () {
                return \Illuminate\Support\Facades\DB::table('sede')
                    ->where('status_id', 1)
                    ->whereNull('deleted_at')
                    ->orderBy('nombre_sed')
                    ->get(['id_sed', 'nombre_sed']);
            })
        );
    }

    $todasSedesActivas = app('ui.sedes_activas');
    $sedesDisponibles = $puedeElegirSede ? $todasSedesActivas : collect();
    $nombreSedeActual = $sedeActualId
        ? ($todasSedesActivas->firstWhere('id_sed', (int) $sedeActualId)->nombre_sed ?? 'Sede')
        : 'Todas las sedes';
@endphp

@if ($usuarioSede)
    @if ($puedeElegirSede)
        <div class="relative w-full md:w-auto" x-data="{ abierto: false }" @click.away="abierto = false">
            <button type="button" @click="abierto = !abierto"
                class="flex w-full md:w-auto items-center justify-between md:justify-start gap-2 rounded-xl md:rounded-full bg-white/10 px-3.5 md:px-3 py-2.5 md:py-1.5 min-h-[42px] md:min-h-0 text-xs font-bold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/40"
                title="Sede activa">
                <span class="flex items-center gap-2 min-w-0">
                    <i class="fas fa-building flex-shrink-0"></i>
                    <span class="truncate md:max-w-[140px]">{{ $nombreSedeActual }}</span>
                </span>
                <i class="fas fa-chevron-down text-[10px] flex-shrink-0"></i>
            </button>
            <div x-show="abierto" x-transition style="display: none; background-color: var(--bg-card); border-color: var(--border-color);"
                class="absolute left-0 right-0 md:left-auto md:right-0 z-50 mt-2 w-full md:w-60 overflow-hidden rounded-xl border shadow-xl">
                <p class="px-4 pt-3 pb-1 text-[10px] font-black uppercase tracking-wider" style="color: var(--text-muted);">Sede activa</p>
                <form method="POST" action="{{ route('sede.activa.cambiar') }}" class="pb-2">
                    @csrf
                    <button type="submit" name="sed_id" value=""
                        class="flex w-full items-center gap-2 px-4 py-2.5 md:py-2 min-h-[40px] md:min-h-0 text-left text-sm font-semibold hover:bg-red-800 hover:text-white {{ $sedeActualId === null ? 'text-red-800' : '' }}"
                        style="{{ $sedeActualId === null ? '' : 'color: var(--text-main);' }}">
                        <i class="fas fa-globe-americas w-4"></i> Todas las sedes
                    </button>
                    @foreach ($sedesDisponibles as $sedeOpcion)
                        <button type="submit" name="sed_id" value="{{ $sedeOpcion->id_sed }}"
                            class="flex w-full items-center gap-2 px-4 py-2.5 md:py-2 min-h-[40px] md:min-h-0 text-left text-sm font-semibold hover:bg-red-800 hover:text-white {{ $sedeActualId === (int) $sedeOpcion->id_sed ? 'text-red-800' : '' }}"
                            style="{{ $sedeActualId === (int) $sedeOpcion->id_sed ? '' : 'color: var(--text-main);' }}">
                            <i class="fas fa-building w-4"></i> {{ $sedeOpcion->nombre_sed }}
                        </button>
                    @endforeach
                </form>
            </div>
        </div>
    @else
        <span class="flex w-full md:w-auto items-center gap-2 rounded-xl md:rounded-full bg-white/10 px-3.5 md:px-3 py-2.5 md:py-1.5 min-h-[42px] md:min-h-0 text-xs font-bold text-white" title="Tu sede">
            <i class="fas fa-building flex-shrink-0"></i>
            <span class="truncate md:max-w-[140px]">{{ $nombreSedeActual }}</span>
        </span>
    @endif
@endif
