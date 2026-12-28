<x-app-layout>

    @php
        $labelClass = 'block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5';
        $wrapClass = 'flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all';
        $inputClass = 'w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none';
        $inputStyle = 'background-color: rgba(0,0,0,0.02); color: var(--text-main);';
        $sancion = $situacion['sancion_activa'] ?? null;
        $pendientes = $situacion['pendientes'] ?? collect();
        $tipos = ['deportivo' => 'Implemento deportivo'];
        $tiposLibres = array_values(array_filter(array_keys($tipos), fn ($tipo) => ! $pendientes->has($tipo)));
        $elegible = $persona && ! $sancion && $tiposLibres !== [];
        $tipoInicial = 'deportivo';
        $lineasIniciales = collect(old('items', [['pdt_id' => '', 'cantidad' => 1]]))
            ->map(fn ($linea) => ['pdt_id' => (string) ($linea['pdt_id'] ?? ''), 'cantidad' => (int) ($linea['cantidad'] ?? 1) ?: 1])
            ->values()
            ->all();
        $catalogo = $productos->map(fn ($producto) => [
            'id'         => (string) $producto->id_pdt,
            'nombre'     => $producto->nombre_pdt,
            'codigo'     => $producto->codigo_pdt,
            'tipo'       => $producto->tipo,
            'disponible' => (int) $producto->disponible,
        ])->values()->all();
    @endphp

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Nuevo préstamo
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Entrega implementos deportivos del inventario de la sede {{ $sede ?? 'activa' }}.
                    </p>
                </div>
                @include('admin.deportes.partials.volver', [
                    'fallback' => route('admin.deportes.prestamos.index'),
                    'boton'    => true,
                ])
            </div>

            @include('admin.deportes._errores')

            {{-- Paso 1: Persona --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm p-5 sm:p-6 mb-6">
                <p class="text-[11px] font-black uppercase tracking-widest text-gray-400 mb-3">1. Solicitante</p>

                <form action="{{ route('admin.deportes.prestamos.create') }}" method="GET" class="flex flex-col gap-2.5 sm:flex-row">
                    <div class="{{ $wrapClass }} flex-1" style="border-color: var(--border-color);">
                        <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r" style="border-color: var(--border-color);">
                            <i class="fas fa-id-card text-sm"></i>
                        </span>
                        <input type="text" name="cedula" value="{{ $cedula }}" required autofocus
                            style="{{ $inputStyle }}" class="{{ $inputClass }}"
                            placeholder="Ingresa la cédula de la persona registrada...">
                    </div>
                    <button type="submit"
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-red-800 hover:bg-red-900 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition-all">
                        <i class="fas fa-search text-xs"></i> Buscar
                    </button>
                </form>

                @if ($cedula !== '' && ! $persona)
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs font-semibold text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
                        No existe ninguna persona registrada con esa cédula.
                    </div>
                @endif

                @if ($persona)
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border p-3.5 bg-gray-50/60 dark:bg-black/20" style="border-color: var(--border-color);">
                        <div>
                            <p class="text-sm font-extrabold" style="color: var(--text-main);">{{ $persona->nombres_per }} {{ $persona->apellidos_per }}</p>
                            <p class="font-mono text-xs" style="color: var(--text-muted);">C.I. {{ $persona->cedula_per }}</p>
                        </div>
                        @if ($elegible)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">Habilitado</span>
                        @endif
                    </div>

                    @if ($sancion)
                        <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
                            <p class="font-extrabold">Sanción activa: no puede recibir préstamos.</p>
                            <p class="mt-0.5">{{ $sancion->motivo_snd }} ({{ $sancion->fecha_sancion_snd?->format('d/m/Y') }})</p>
                            @canRoute('admin.deportes.sanciones.show')
                                <a href="{{ route('admin.deportes.sanciones.show', $sancion->id_snd) }}" class="mt-1.5 inline-block font-bold underline">Ver sanción</a>
                            @endcanRoute
                        </div>
                    @endif

                    @foreach ($pendientes as $tipoPendiente => $pendiente)
                        <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
                            <p class="font-extrabold">Ya tiene un préstamo de {{ mb_strtolower(\App\Models\Deporte\PrestamoDeportivo::etiquetaTipo($tipoPendiente)) }} sin devolver (#{{ $pendiente->id_prd }}).</p>
                            <p class="mt-0.5">{{ $pendiente->resumenProductos() }} · {{ \App\Models\Deporte\PrestamoDeportivo::etiquetaEstado($pendiente->estado_prd) }}</p>
                            @canRoute('admin.deportes.prestamos.show')
                                <a href="{{ route('admin.deportes.prestamos.show', $pendiente->id_prd) }}" class="mt-1.5 inline-block font-bold underline">Ver préstamo</a>
                            @endcanRoute
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- Paso 2 y 3: Implementos y entrega --}}
            @if ($elegible)
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border shadow-sm p-5 sm:p-6 mb-8">

                    <form action="{{ route('admin.deportes.prestamos.store') }}" method="POST" class="space-y-6 rd-prevent-double-submit"
                        x-data="{
                            tipo: @js($tipoInicial),
                            catalogo: @js($catalogo),
                            items: @js($lineasIniciales),
                            delTipo() { return this.catalogo.filter(p => p.tipo === this.tipo); },
                            disponible(id) { const p = this.catalogo.find(p => p.id === String(id)); return p ? p.disponible : 0; },
                            agregar() { this.items.push({ pdt_id: '', cantidad: 1 }); },
                            quitar(i) { if (this.items.length > 1) this.items.splice(i, 1); }
                        }">
                        @csrf
                        <input type="hidden" name="cedula" value="{{ $persona->cedula_per }}">
                        <input type="hidden" name="tipo" :value="tipo">

                        <div>
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <p class="text-[11px] font-black uppercase tracking-widest text-gray-400">2. Implementos a prestar</p>
                                <button type="button" x-show="delTipo().length > 0" @click="agregar()"
                                    class="inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-1.5 text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                                    style="border-color: var(--border-color); color: var(--text-main);">
                                    <i class="fas fa-plus text-[10px]"></i> Agregar otro
                                </button>
                            </div>

                            <div x-show="delTipo().length === 0" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs font-semibold text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
                                No hay implementos deportivos con existencia en esta sede.
                            </div>

                            <div x-show="delTipo().length > 0" class="space-y-3">
                                <template x-for="(item, indice) in items" :key="indice">
                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 md:items-end">
                                        <div class="md:col-span-8">
                                            <label class="{{ $labelClass }}">Implemento deportivo</label>
                                            <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                                <select :name="`items[${indice}][pdt_id]`" x-model="item.pdt_id" required style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                                    <option value="">Seleccione un implemento...</option>
                                                    <template x-for="producto in delTipo()" :key="producto.id">
                                                        <option :value="producto.id" :selected="producto.id === String(item.pdt_id)" x-text="`${producto.nombre} (disponibles: ${producto.disponible})`"></option>
                                                    </template>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="md:col-span-3">
                                            <label class="{{ $labelClass }}">Cantidad</label>
                                            <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                                <input type="number" min="1" step="1" :max="disponible(item.pdt_id) || null"
                                                    :name="`items[${indice}][cantidad]`" x-model="item.cantidad" required
                                                    style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                            </div>
                                        </div>
                                        <div class="md:col-span-1">
                                            <button type="button" @click="quitar(indice)"
                                                class="w-full h-[42px] flex items-center justify-center rounded-xl border text-gray-400 hover:text-rose-600 hover:border-rose-300 transition-colors"
                                                style="border-color: var(--border-color);" title="Quitar">
                                                <i class="fas fa-trash-alt text-xs"></i>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div x-show="delTipo().length > 0" class="border-t pt-6" style="border-color: var(--border-color);">
                            <p class="text-[11px] font-black uppercase tracking-widest text-gray-400 mb-4">3. Destino y fechas</p>

                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                <div class="md:col-span-6">
                                    <label for="motivo" class="{{ $labelClass }}">Motivo / Uso <span class="text-rose-600">*</span></label>
                                    <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                        <input type="text" id="motivo" name="motivo" maxlength="255" value="{{ old('motivo') }}" required
                                            placeholder="Ej: Práctica libre de voleibol"
                                            style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                    </div>
                                </div>

                                <div class="md:col-span-3">
                                    <label for="epd_id" class="{{ $labelClass }}">Espacio deportivo</label>
                                    <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                        <select id="epd_id" name="epd_id" style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                            <option value="">Otro lugar</option>
                                            @foreach ($espacios as $espacio)
                                                <option value="{{ $espacio->id_epd }}" @selected((int) old('epd_id') === (int) $espacio->id_epd)>{{ $espacio->nombre_epd }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="md:col-span-3">
                                    <label for="lugar" class="{{ $labelClass }}">Otro lugar</label>
                                    <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                        <input type="text" id="lugar" name="lugar" maxlength="255" value="{{ old('lugar') }}"
                                            placeholder="Ej: Patio central"
                                            style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                    </div>
                                </div>

                                <div class="md:col-span-4">
                                    <label for="fecha_prestamo" class="{{ $labelClass }}">Desde</label>
                                    <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                        <input type="datetime-local" id="fecha_prestamo" name="fecha_prestamo"
                                            value="{{ old('fecha_prestamo', now()->format('Y-m-d\TH:i')) }}"
                                            max="{{ now()->addMinutes(5)->format('Y-m-d\TH:i') }}"
                                            style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                    </div>
                                </div>

                                <div class="md:col-span-4">
                                    <label for="fecha_devolucion_esperada" class="{{ $labelClass }}">Fecha de devolución <span class="text-rose-600">*</span></label>
                                    <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                        <input type="datetime-local" id="fecha_devolucion_esperada" name="fecha_devolucion_esperada"
                                            value="{{ old('fecha_devolucion_esperada', now()->addHours(2)->format('Y-m-d\TH:i')) }}"
                                            min="{{ now()->format('Y-m-d\TH:i') }}" required
                                            style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                    </div>
                                </div>

                                <div class="md:col-span-4">
                                    <label for="observaciones" class="{{ $labelClass }}">Observaciones</label>
                                    <div class="{{ $wrapClass }}" style="border-color: var(--border-color);">
                                        <input type="text" id="observaciones" name="observaciones" maxlength="1000" value="{{ old('observaciones') }}"
                                            placeholder="Ej: Balón en buen estado"
                                            style="{{ $inputStyle }}" class="{{ $inputClass }}">
                                    </div>
                                </div>
                            </div>

                            <div class="mt-6 flex flex-col-reverse gap-3 border-t pt-5 sm:flex-row sm:items-center sm:justify-between" style="border-color: var(--border-color);">
                                <p class="text-xs" style="color: var(--text-muted);">Entrega: <strong style="color: var(--text-main);">{{ $entregadoPor ?: 'usuario actual' }}</strong></p>
                                <div class="flex items-center justify-end gap-2.5">
                                    <a href="{{ route('admin.deportes.prestamos.index') }}"
                                        class="inline-flex items-center justify-center rounded-xl border px-4 py-2.5 text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                                        style="border-color: var(--border-color); color: var(--text-main);">
                                        Cancelar
                                    </a>
                                    @canRoute('admin.deportes.prestamos.store')
                                        <button type="submit"
                                            class="rd-submit-btn inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 hover:bg-red-900 px-6 py-2.5 text-sm font-extrabold text-white shadow-md active:scale-95 transition-all">
                                            <i class="fas fa-check text-xs"></i> Registrar préstamo
                                        </button>
                                    @endcanRoute
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
