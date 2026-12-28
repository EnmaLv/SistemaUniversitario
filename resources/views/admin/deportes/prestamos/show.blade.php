<x-app-layout>

    @php
        $claseInput = 'w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500';
        $estiloInput = 'background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);';
        $numero = fn ($valor) => \App\Models\Deporte\DetallePrestamoDeportivo::numero((float) $valor);
        $oficina = $prestamo->esDeOficina();
        $cerrado = $prestamo->fecha_devolucion_real_prd !== null;
        $personaNombre = trim(($prestamo->persona?->nombres_per ?? '') . ' ' . ($prestamo->persona?->apellidos_per ?? '')) ?: '—';
        $lineasDevolucion = $prestamo->detalles->map(fn ($detalle) => [
            'id'        => $detalle->id_dpd,
            'nombre'    => $detalle->producto?->nombre_pdt ?? 'Producto',
            'prestada'  => (int) round($detalle->cantidad_dpd),
            'devuelta'  => (int) old('lineas.' . $detalle->id_dpd . '.devuelta', (int) round($detalle->cantidad_dpd)),
            'danada'    => (int) old('lineas.' . $detalle->id_dpd . '.danada', 0),
            'consumida' => (int) old('lineas.' . $detalle->id_dpd . '.consumida', 0),
        ])->values()->all();
    @endphp

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Préstamo #{{ $prestamo->id_prd }}
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        {{ $personaNombre }} · C.I. {{ $prestamo->persona?->cedula_per ?? '—' }}
                    </p>
                </div>
                @include('admin.deportes.partials.volver', [
                    'fallback' => route('admin.deportes.prestamos.index'),
                    'boton'    => true,
                ])
            </div>

            @include('admin.deportes._errores')

            {{-- Tarjeta principal de detalle (estructura medicamentos/show) --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm mb-6 overflow-hidden">

                <div class="p-6 border-b" style="border-color: var(--border-color);">
                    <div class="flex flex-wrap items-center gap-2.5">
                        @include('admin.deportes.prestamos._estado', ['estado' => $prestamo->estado_prd])
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold border bg-gray-50 dark:bg-black/20"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            {{ \App\Models\Deporte\PrestamoDeportivo::etiquetaTipo($prestamo->tipo_prd) }}
                        </span>
                        @if ($prestamo->sede)
                            <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold border bg-gray-50 dark:bg-black/20"
                                style="border-color: var(--border-color); color: var(--text-main);">
                                {{ $prestamo->sede->nombre_sed }}
                            </span>
                        @endif
                    </div>
                    <p class="mt-3 text-sm font-semibold" style="color: var(--text-main);">
                        {{ $prestamo->motivo_prd }}
                        @if ($prestamo->lugarDescriptivo())
                            <span class="font-normal" style="color: var(--text-muted);"> · {{ $prestamo->lugarDescriptivo() }}</span>
                        @endif
                    </p>
                </div>

                <div class="p-6 space-y-6">
                    {{-- Cuadrícula de fechas y responsables --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <div class="rounded-xl border p-4 bg-gray-50 dark:bg-black/20" style="border-color: var(--border-color);">
                            <p class="text-[11px] font-black uppercase tracking-wider text-gray-500">Entregado</p>
                            <p class="mt-1 text-sm font-extrabold" style="color: var(--text-main);">{{ $prestamo->fecha_prestamo_prd?->format('d/m/Y h:i A') ?? '—' }}</p>
                            <p class="mt-0.5 text-xs truncate" style="color: var(--text-muted);">{{ $prestamo->registradoPor?->nombre_completo ?? '—' }}</p>
                        </div>

                        <div class="rounded-xl border p-4 bg-gray-50 dark:bg-black/20" style="border-color: var(--border-color);">
                            <p class="text-[11px] font-black uppercase tracking-wider text-gray-500">Devolución esperada</p>
                            <p class="mt-1 text-sm font-extrabold" style="color: var(--text-main);">{{ $prestamo->fecha_devolucion_esperada_prd?->format('d/m/Y h:i A') ?? '—' }}</p>
                        </div>

                        <div class="rounded-xl border p-4 bg-gray-50 dark:bg-black/20" style="border-color: var(--border-color);">
                            <p class="text-[11px] font-black uppercase tracking-wider text-gray-500">Devuelto el</p>
                            <p class="mt-1 text-sm font-extrabold" style="color: var(--text-main);">{{ $prestamo->fecha_devolucion_real_prd?->format('d/m/Y h:i A') ?? 'Pendiente' }}</p>
                            <p class="mt-0.5 text-xs truncate" style="color: var(--text-muted);">{{ $prestamo->recibidoPor?->nombre_completo ?? '—' }}</p>
                        </div>

                        <div class="rounded-xl border p-4 bg-gray-50 dark:bg-black/20" style="border-color: var(--border-color);">
                            <p class="text-[11px] font-black uppercase tracking-wider text-gray-500">Estado al devolver</p>
                            <p class="mt-1 text-sm font-extrabold" style="color: var(--text-main);">{{ $prestamo->estado_devolucion_prd ? ucfirst($prestamo->estado_devolucion_prd) : '—' }}</p>
                        </div>
                    </div>

                    @if ($prestamo->observaciones_prd)
                        <div class="rounded-xl border p-4 text-sm" style="border-color: var(--border-color); background-color: rgba(0,0,0,0.02); color: var(--text-main);">
                            <p class="text-[11px] font-black uppercase tracking-wider text-gray-500 mb-1">Observaciones</p>
                            <p class="whitespace-pre-line">{{ $prestamo->observaciones_prd }}</p>
                        </div>
                    @endif

                    {{-- Tabla de implementos --}}
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-wider text-gray-500 mb-3">Implementos prestados</h3>
                        <div class="rounded-xl border overflow-hidden" style="border-color: var(--border-color);">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-gray-50/50 dark:bg-black/20 border-b text-[12px] font-black uppercase tracking-wider" style="border-color: var(--border-color); color: var(--text-muted);">
                                            <th class="px-5 py-3">Producto</th>
                                            <th class="px-3 py-3 text-center">Prestado</th>
                                            <th class="px-3 py-3 text-center">Volvió bien</th>
                                            <th class="px-3 py-3 text-center">Dañado</th>
                                            @if ($oficina)
                                                <th class="px-3 py-3 text-center">Consumido</th>
                                            @endif
                                            <th class="px-3 py-3 text-center">Perdido</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y text-sm" style="border-color: var(--border-color); color: var(--text-main);">
                                        @foreach ($prestamo->detalles as $detalle)
                                            <tr>
                                                <td class="px-5 py-3">
                                                    <p class="font-semibold">{{ $detalle->producto?->nombre_pdt }}</p>
                                                    <p class="text-xs" style="color: var(--text-muted);">Lote {{ $detalle->lote?->codigo_lote_lot }}</p>
                                                </td>
                                                <td class="px-3 py-3 text-center font-bold">{{ $numero($detalle->cantidad_dpd) }}</td>
                                                <td class="px-3 py-3 text-center">{{ $cerrado ? $numero($detalle->cantidad_devuelta_dpd) : '—' }}</td>
                                                <td class="px-3 py-3 text-center {{ $detalle->cantidad_danada_dpd > 0 ? 'font-bold text-amber-600' : '' }}">{{ $cerrado ? $numero($detalle->cantidad_danada_dpd) : '—' }}</td>
                                                @if ($oficina)
                                                    <td class="px-3 py-3 text-center">{{ $cerrado ? $numero($detalle->cantidad_consumida_dpd) : '—' }}</td>
                                                @endif
                                                <td class="px-3 py-3 text-center {{ $detalle->cantidad_perdida_dpd > 0 ? 'font-bold text-rose-600' : '' }}">{{ $cerrado ? $numero($detalle->cantidad_perdida_dpd) : '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Formulario de devolución --}}
            @if ($prestamo->puedeDevolverse())
                @canRoute('admin.deportes.prestamos.update_devolucion')
                <form action="{{ route('admin.deportes.prestamos.update_devolucion', $prestamo->id_prd) }}" method="POST" id="form-devolucion"
                    class="rounded-2xl border p-6 shadow-sm mb-6" style="background-color: var(--bg-card); border-color: var(--border-color);"
                    x-data="{
                        oficina: @js($oficina),
                        lineas: @js($lineasDevolucion),
                        n(valor) { const numero = parseInt(valor, 10); return isNaN(numero) || numero < 0 ? 0 : numero; },
                        perdida(l) { return l.prestada - this.n(l.devuelta) - this.n(l.danada) - (this.oficina ? this.n(l.consumida) : 0); },
                        total(campo) { return this.lineas.reduce((suma, l) => suma + (campo === 'perdida' ? Math.max(0, this.perdida(l)) : this.n(l[campo])), 0); },
                        excedida() { return this.lineas.some(l => this.perdida(l) < 0); },
                        aviso() {
                            const sancion = this.total('danada') + this.total('perdida');
                            return sancion > 0
                                ? 'Hay ' + sancion + ' unidad(es) dañada(s) o perdida(s): la persona quedará sancionada hasta que las reponga.'
                                : 'Lo que volvió bien regresa al inventario' + (this.oficina ? ' y lo gastado queda como consumo, sin sanción.' : '.');
                        }
                    }" :data-aviso="aviso()">
                    @csrf
                    @method('PUT')
                    <h2 class="text-base font-extrabold" style="color: var(--text-main);">Registrar devolución</h2>
                    <p class="mt-0.5 mb-4 text-xs" style="color: var(--text-muted);">Indica cuántas unidades regresan en buen estado o dañadas. Lo faltante se registra como perdido y genera sanción.</p>

                    <div class="space-y-3">
                        <template x-for="linea in lineas" :key="linea.id">
                            <div class="rounded-xl border p-4" style="border-color: var(--border-color); background-color: rgba(0,0,0,0.015);">
                                <p class="mb-3 text-sm font-extrabold" style="color: var(--text-main);"><span x-text="linea.nombre"></span> · prestado: <span x-text="linea.prestada"></span></p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" :class="oficina ? 'lg:grid-cols-4' : 'lg:grid-cols-3'">
                                    <label class="text-xs font-bold uppercase tracking-wider text-gray-500">Volvió bien
                                        <input type="number" min="0" step="1" :max="linea.prestada" :name="`lineas[${linea.id}][devuelta]`" x-model="linea.devuelta" class="mt-1 {{ $claseInput }}" style="{{ $estiloInput }}">
                                    </label>
                                    <label class="text-xs font-bold uppercase tracking-wider text-gray-500">Dañado
                                        <input type="number" min="0" step="1" :max="linea.prestada" :name="`lineas[${linea.id}][danada]`" x-model="linea.danada" class="mt-1 {{ $claseInput }}" style="{{ $estiloInput }}">
                                    </label>
                                    <template x-if="oficina">
                                        <label class="text-xs font-bold uppercase tracking-wider text-gray-500">Consumido
                                            <input type="number" min="0" step="1" :max="linea.prestada" :name="`lineas[${linea.id}][consumida]`" x-model="linea.consumida" class="mt-1 {{ $claseInput }}" style="{{ $estiloInput }}">
                                        </label>
                                    </template>
                                    <div class="text-xs font-bold uppercase tracking-wider text-gray-500">Perdido
                                        <p class="mt-1 rounded-xl px-3 py-2 text-sm font-extrabold"
                                            :class="perdida(linea) > 0 ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300' : (perdida(linea) < 0 ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300')"
                                            x-text="perdida(linea) < 0 ? 'Sobran ' + (-perdida(linea)) : perdida(linea)"></p>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="mt-4 rounded-xl border p-3 text-xs font-medium" style="border-color: var(--border-color); color: var(--text-main);">
                        <p x-text="aviso()"></p>
                        <p x-show="excedida()" class="mt-1 font-bold text-amber-700">La suma de una línea supera lo prestado.</p>
                    </div>

                    <div class="mt-4">
                        <label for="observaciones" class="mb-1.5 block text-xs font-black uppercase tracking-wider text-gray-500">Observaciones (opcional)</label>
                        <input type="text" id="observaciones" name="observaciones" maxlength="1000" value="{{ old('observaciones') }}" class="{{ $claseInput }}" style="{{ $estiloInput }}" placeholder="Ej: El balón volvió desinflado">
                    </div>

                    <div class="mt-5 flex justify-end">
                        <button type="submit" :disabled="excedida()"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 hover:bg-red-900 px-6 py-2.5 text-sm font-extrabold text-white shadow-md active:scale-95 transition-all disabled:opacity-50">
                            <i class="fas fa-check text-xs"></i> Registrar devolución
                        </button>
                    </div>
                </form>
                @endcanRoute
            @endif

            {{-- Sanciones asociadas --}}
            @if ($prestamo->sanciones->isNotEmpty())
                <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color: var(--bg-card); border-color: var(--border-color);">
                    <div class="px-6 py-4 border-b" style="border-color: var(--border-color);">
                        <h3 class="text-sm font-black uppercase tracking-wider text-gray-500">Sanciones del préstamo</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/50 dark:bg-black/20 border-b text-[12px] font-black uppercase tracking-wider" style="border-color: var(--border-color); color: var(--text-muted);">
                                    <th class="px-6 py-3">Motivo</th>
                                    <th class="px-6 py-3">Fecha</th>
                                    <th class="px-6 py-3">Estado</th>
                                    <th class="px-6 py-3">Levantamiento</th>
                                    <th class="px-6 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y text-sm" style="border-color: var(--border-color);">
                                @foreach ($prestamo->sanciones as $sancion)
                                    <tr>
                                        <td class="px-6 py-3" style="color: var(--text-main);">{{ $sancion->motivo_snd }}</td>
                                        <td class="px-6 py-3" style="color: var(--text-main);">{{ $sancion->fecha_sancion_snd?->format('d/m/Y') }}</td>
                                        <td class="px-6 py-3 font-bold {{ $sancion->estaActiva() ? 'text-rose-600' : 'text-emerald-600' }}">{{ ucfirst($sancion->estado_snd) }}</td>
                                        <td class="px-6 py-3 text-xs" style="color: var(--text-muted);">
                                            {{ $sancion->fecha_levantamiento_snd?->format('d/m/Y') ?? '—' }} · {{ \App\Models\Deporte\SancionDeportiva::etiquetaForma($sancion->forma_levantamiento_snd) }}
                                        </td>
                                        <td class="px-6 py-3 text-right">
                                            @canRoute('admin.deportes.sanciones.show')
                                                <a href="{{ route('admin.deportes.sanciones.show', $sancion->id_snd) }}" class="text-xs font-bold" style="color: var(--color-primary);">Ver</a>
                                            @endcanRoute
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const formulario = document.getElementById('form-devolucion');
            if (!formulario) return;
            formulario.addEventListener('submit', function (evento) {
                if (formulario.dataset.confirmado === '1') return;
                evento.preventDefault();
                const texto = (formulario.dataset.aviso || '') + ' Esta acción no se puede deshacer.';
                const enviar = () => { formulario.dataset.confirmado = '1'; formulario.submit(); };
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ title: '¿Registrar devolución?', text: texto, icon: 'question', showCancelButton: true, confirmButtonColor: 'var(--color-primary)', confirmButtonText: 'Sí, registrar', cancelButtonText: 'Cancelar' })
                        .then((r) => { if (r.isConfirmed) enviar(); });
                } else if (confirm(texto)) {
                    enviar();
                }
            });
        });
    </script>
</x-app-layout>
