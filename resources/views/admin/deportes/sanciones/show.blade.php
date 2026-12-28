<x-app-layout>

    @php
        $claseInput = 'w-full rounded-xl border px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-red-500';
        $estiloInput = 'background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);';
        $prestamo = $sancion->prestamo;
        $personaNombre = trim(($sancion->persona?->nombres_per ?? '') . ' ' . ($sancion->persona?->apellidos_per ?? '')) ?: '—';
        $sinDevolver = $prestamo && $prestamo->fecha_devolucion_real_prd === null;
        $porReponer = $prestamo
            ? $prestamo->detalles
                ->map(fn ($detalle) => ['nombre' => $detalle->producto?->nombre_pdt ?? 'Producto', 'lote' => $detalle->lote?->codigo_lote_lot, 'cantidad' => $sinDevolver ? (float) $detalle->cantidad_dpd : $detalle->porReponer()])
                ->filter(fn ($linea) => $linea['cantidad'] > 0)
                ->values()
            : collect();
    @endphp

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Sanción #{{ $sancion->id_snd }}
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        {{ $personaNombre }} · C.I. {{ $sancion->persona?->cedula_per ?? '—' }}
                    </p>
                </div>
                @include('admin.deportes.partials.volver', [
                    'fallback' => route('admin.deportes.sanciones.index'),
                    'boton'    => true,
                ])
            </div>

            @include('admin.deportes._errores')

            {{-- Tarjeta principal de detalle (estructura medicamentos/show) --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm mb-6 overflow-hidden">

                <div class="p-6 border-b" style="border-color: var(--border-color);">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2.5">
                            @if ($sancion->estaActiva())
                                <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-black uppercase border border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
                                    Activa
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-black uppercase border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    Levantada
                                </span>
                            @endif

                            @if ($prestamo)
                                <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold border bg-gray-50 dark:bg-black/20"
                                    style="border-color: var(--border-color); color: var(--text-main);">
                                    Préstamo #{{ $prestamo->id_prd }}
                                </span>
                            @endif
                        </div>

                        @if ($prestamo)
                            @canRoute('admin.deportes.prestamos.show')
                                <a href="{{ route('admin.deportes.prestamos.show', $prestamo->id_prd) }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                                    style="border-color: var(--border-color); color: var(--color-primary);">
                                    Ver préstamo
                                </a>
                            @endcanRoute
                        @endif
                    </div>

                    <p class="mt-3 text-sm font-semibold" style="color: var(--text-main);">{{ $sancion->motivo_snd }}</p>
                    @if ($sancion->estaActiva())
                        <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">Mientras esté activa, la persona no puede recibir préstamos ni obtener solvencia.</p>
                    @endif
                </div>

                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <div class="rounded-xl border p-4 bg-gray-50 dark:bg-black/20" style="border-color: var(--border-color);">
                            <p class="text-[11px] font-black uppercase tracking-wider text-gray-500">Fecha de sanción</p>
                            <p class="mt-1 text-sm font-extrabold" style="color: var(--text-main);">{{ $sancion->fecha_sancion_snd?->format('d/m/Y') ?? '—' }}</p>
                            <p class="mt-0.5 text-xs truncate" style="color: var(--text-muted);">{{ $sancion->aplicadaPor?->nombre_completo ?? 'Sistema' }}</p>
                        </div>

                        <div class="rounded-xl border p-4 bg-gray-50 dark:bg-black/20" style="border-color: var(--border-color);">
                            <p class="text-[11px] font-black uppercase tracking-wider text-gray-500">Préstamo</p>
                            <p class="mt-1 text-sm font-extrabold truncate" style="color: var(--text-main);">{{ $prestamo ? $prestamo->resumenProductos() : '—' }}</p>
                            <p class="mt-0.5 text-xs" style="color: var(--text-muted);">{{ $prestamo?->sede?->nombre_sed ?? '—' }}</p>
                        </div>

                        <div class="rounded-xl border p-4 bg-gray-50 dark:bg-black/20" style="border-color: var(--border-color);">
                            <p class="text-[11px] font-black uppercase tracking-wider text-gray-500">Levantamiento</p>
                            <p class="mt-1 text-sm font-extrabold" style="color: var(--text-main);">{{ $sancion->fecha_levantamiento_snd?->format('d/m/Y') ?? 'Pendiente' }}</p>
                            <p class="mt-0.5 text-xs truncate" style="color: var(--text-muted);">{{ $sancion->fecha_levantamiento_snd ? \App\Models\Deporte\SancionDeportiva::etiquetaForma($sancion->forma_levantamiento_snd) : '—' }}</p>
                        </div>

                        <div class="rounded-xl border p-4 bg-gray-50 dark:bg-black/20" style="border-color: var(--border-color);">
                            <p class="text-[11px] font-black uppercase tracking-wider text-gray-500">Lote de reposición</p>
                            <p class="mt-1 text-sm font-extrabold" style="color: var(--text-main);">{{ $sancion->loteReposicion?->codigo_lote_lot ?? '—' }}</p>
                            <p class="mt-0.5 text-xs truncate" style="color: var(--text-muted);">{{ $sancion->levantadaPor?->nombre_completo ?? '—' }}</p>
                        </div>
                    </div>

                    @if ($sancion->descripcion_snd)
                        <div class="rounded-xl border p-4 text-sm" style="border-color: var(--border-color); background-color: rgba(0,0,0,0.02); color: var(--text-main);">
                            <p class="text-[11px] font-black uppercase tracking-wider text-gray-500 mb-1">Descripción</p>
                            <p class="whitespace-pre-line">{{ $sancion->descripcion_snd }}</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Reposición --}}
            @if ($sancion->estaActiva() && $prestamo && in_array($prestamo->estado_prd, ['vencido', 'sancionado'], true))
                @if ($prestamo->estado_prd === 'vencido')
                    <div class="mb-4 rounded-xl border p-4 text-xs font-medium" style="border-color: var(--border-color); color: var(--text-muted);">
                        Si la persona devuelve los implementos originales, registra la devolución desde el préstamo y la sanción se levantará automáticamente. Usa reposición solo si entrega implementos nuevos.
                    </div>
                @endif

                @canRoute('admin.deportes.sanciones.update_reposicion')
                <form action="{{ route('admin.deportes.sanciones.update_reposicion', $sancion->id_snd) }}" method="POST" id="form-reposicion"
                    class="rounded-2xl border p-6 shadow-sm" style="background-color: var(--bg-card); border-color: var(--border-color);">
                    @csrf
                    @method('PUT')

                    <div class="mb-4 border-b pb-4" style="border-color: var(--border-color);">
                        <h2 class="text-base font-extrabold" style="color: var(--text-main);">Registrar reposición</h2>
                        <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                            Los implementos nuevos ingresan al inventario de la sede {{ $prestamo->sede?->nombre_sed }} y levantan la sanción.
                        </p>
                    </div>

                    <ul class="mb-4 flex flex-wrap gap-2">
                        @foreach ($porReponer as $linea)
                            <li class="rounded-lg border px-3 py-1.5 text-xs font-bold" style="border-color: var(--border-color); color: var(--text-main);">
                                {{ \App\Models\Deporte\DetallePrestamoDeportivo::numero($linea['cantidad']) }} × {{ $linea['nombre'] }}
                            </li>
                        @endforeach
                    </ul>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label for="lote" class="mb-1.5 block text-xs font-black uppercase tracking-wider text-gray-500">Lote de entrada</label>
                            <select id="lote" name="lote" class="{{ $claseInput }}" style="{{ $estiloInput }}">
                                <option value="nuevo" @selected(old('lote', 'nuevo') === 'nuevo')>Lote nuevo de reposición</option>
                                <option value="original" @selected(old('lote') === 'original')>Lote original ({{ $porReponer->pluck('lote')->filter()->unique()->implode(', ') }})</option>
                            </select>
                        </div>
                        <div>
                            <label for="codigo_lote" class="mb-1.5 block text-xs font-black uppercase tracking-wider text-gray-500">Código de lote (opcional)</label>
                            <input type="text" id="codigo_lote" name="codigo_lote" maxlength="50" value="{{ old('codigo_lote') }}" class="{{ $claseInput }}" style="{{ $estiloInput }}" placeholder="Automático si se deja vacío">
                        </div>
                        <div>
                            <label for="observaciones" class="mb-1.5 block text-xs font-black uppercase tracking-wider text-gray-500">Observaciones</label>
                            <input type="text" id="observaciones" name="observaciones" maxlength="1000" value="{{ old('observaciones') }}" class="{{ $claseInput }}" style="{{ $estiloInput }}">
                        </div>
                    </div>

                    <div class="mt-5 flex justify-end">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 hover:bg-red-900 px-6 py-2.5 text-sm font-extrabold text-white shadow-md active:scale-95 transition-all">
                            <i class="fas fa-check text-xs"></i> Registrar reposición y levantar sanción
                        </button>
                    </div>
                </form>
                @endcanRoute
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const formulario = document.getElementById('form-reposicion');
            if (!formulario) return;
            formulario.addEventListener('submit', function (evento) {
                if (formulario.dataset.confirmado === '1') return;
                evento.preventDefault();
                const texto = 'Se registrará la entrada de lo repuesto al inventario y se levantará la sanción.';
                const enviar = () => { formulario.dataset.confirmado = '1'; formulario.submit(); };
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ title: '¿Registrar reposición?', text: texto, icon: 'question', showCancelButton: true, confirmButtonColor: 'var(--color-primary)', confirmButtonText: 'Sí, registrar', cancelButtonText: 'Cancelar' })
                        .then((r) => { if (r.isConfirmed) enviar(); });
                } else if (confirm(texto)) {
                    enviar();
                }
            });
        });
    </script>
</x-app-layout>
