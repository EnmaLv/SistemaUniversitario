@php
    $vehiculosInfo = $vehiculos->mapWithKeys(fn ($v) => [
        (string) $v->id_vtr => [
            'placa'      => $v->placa_vtr,
            'unidad'     => $v->numero_unidad_vtr,
            'ejes'       => (int) ($v->cantidad_ejes_vtr ?? 2),
            'cauchos'    => (int) ($v->cantidad_cauchos_vtr ?? 6),
            'medida'     => $v->medida_cauchos_vtr ?? '',
            'psi'        => $v->presion_cauchos_psi_vtr,
            'km_actual'  => (float) ($v->km_actual_vtr ?? 0),
            'km_proximo' => $v->km_proximo_mantenimiento_vtr !== null ? (float) $v->km_proximo_mantenimiento_vtr : null,
            'estado'     => $v->estado_operativo_vtr,
        ],
    ]);

    $mantenimientoFormInit = [
        'vehiculos'         => $vehiculosInfo,
        'vehiculoId'        => (string) old('bus_vehiculo_id', $busMantenimiento->vtr_id),
        'categoriaServicio' => (string) old('categoria_servicio', $busMantenimiento->categoria_servicio_mnv ?? 'general'),
        'cambioCauchos'     => (bool) old('cambio_cauchos', $busMantenimiento->cambio_cauchos_mnv),
        'cantidadCauchos'   => (string) old('cantidad_cauchos_cambiados', $busMantenimiento->cantidad_cauchos_cambiados_mnv),
        'medidaCaucho'      => (string) old('medida_caucho_colocado', $busMantenimiento->medida_caucho_colocado_mnv),
        'posicionCauchos'   => (string) old('posicion_cauchos', $busMantenimiento->posicion_cauchos_mnv),
    ];
@endphp

<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Editar Mantenimiento
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        {{ $busMantenimiento->titulo_mnv }} ·
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <a href="{{ route('admin.transporte.maestros.bus_mantenimientos.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border px-5 py-2.5 text-sm font-bold transition-all hover:bg-gray-100 dark:hover:bg-gray-800"
                    style="border-color: var(--border-color); color: var(--text-main);">
                    <i class="fas fa-arrow-left text-xs"></i>
                    <span>Volver</span>
                </a>
            </div>

            <script>
                window.mantenimientoForm = function (inicial) {
                    return {
                        vehiculos: inicial.vehiculos || {},
                        vehiculoId: inicial.vehiculoId || '',
                        categoriaServicio: inicial.categoriaServicio || 'general',
                        cambioCauchos: Boolean(inicial.cambioCauchos),
                        cantidadCauchos: inicial.cantidadCauchos || '',
                        medidaCaucho: inicial.medidaCaucho || '',
                        posicionCauchos: inicial.posicionCauchos || '',
                        get vehiculoActual() {
                            return this.vehiculos[this.vehiculoId] || null;
                        },
                        get mostrarBloqueCauchos() {
                            return this.cambioCauchos || this.categoriaServicio === 'cauchos';
                        },
                        onCategoriaChange() {
                            if (this.categoriaServicio === 'cauchos') {
                                this.cambioCauchos = true;
                                if (!this.medidaCaucho && this.vehiculoActual?.medida) {
                                    this.medidaCaucho = this.vehiculoActual.medida;
                                }
                            }
                        },
                    };
                };
                window.__mantenimientoFormInit = @json($mantenimientoFormInit);
            </script>

            <div x-data="mantenimientoForm(window.__mantenimientoFormInit)"
                style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b" style="border-color: var(--border-color);">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider" style="color: var(--text-main);">
                        Datos del Mantenimiento
                    </h2>
                </div>

                <form action="{{ route('admin.transporte.maestros.bus_mantenimientos.update', $busMantenimiento) }}" method="POST"
                    class="p-6 space-y-6 rd-prevent-double-submit">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Vehículo
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--input-border);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-bus text-sm"></i></span>
                                <select name="bus_vehiculo_id" x-model="vehiculoId"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none">
                                    <option value="">-- Seleccione --</option>
                                    @foreach($vehiculos as $vehiculo)
                                        <option value="{{ $vehiculo->id_vtr }}"
                                            data-km-actual="{{ (float) ($vehiculo->km_actual_vtr ?? 0) }}"
                                            data-km-proximo="{{ $vehiculo->km_proximo_mantenimiento_vtr !== null ? (float) $vehiculo->km_proximo_mantenimiento_vtr : '' }}"
                                            data-estado="{{ $vehiculo->estado_operativo_vtr }}"
                                            {{ old('bus_vehiculo_id', $busMantenimiento->vtr_id) == $vehiculo->id_vtr ? 'selected' : '' }}>
                                            {{ $vehiculo->placa_vtr }}@if($vehiculo->numero_unidad_vtr) ({{ $vehiculo->numero_unidad_vtr }})@endif — {{ $vehiculo->modelo->nombre_mov ?? '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('bus_vehiculo_id')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Tipo
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--input-border);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-wrench text-sm"></i></span>
                                <select name="tipo"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none">
                                    <option value="preventivo" {{ old('tipo', $busMantenimiento->tipo_mnv) == 'preventivo' ? 'selected' : '' }}>Preventivo</option>
                                    <option value="correctivo" {{ old('tipo', $busMantenimiento->tipo_mnv) == 'correctivo' ? 'selected' : '' }}>Correctivo</option>
                                </select>
                            </div>
                            @error('tipo')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Categoría de Servicio
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--input-border);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-tools text-sm"></i></span>
                                <select name="categoria_servicio" x-model="categoriaServicio" @change="onCategoriaChange()"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none">
                                    @foreach(\App\Models\BusMantenimiento::CATEGORIAS_SERVICIO as $clave => $etiqueta)
                                        <option value="{{ $clave }}" {{ old('categoria_servicio', $busMantenimiento->categoria_servicio_mnv ?? 'general') === $clave ? 'selected' : '' }}>
                                            {{ $etiqueta }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('categoria_servicio')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Estado
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--input-border);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-info-circle text-sm"></i></span>
                                <select name="estado"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none">
                                    <option value="pendiente"  {{ old('estado', $busMantenimiento->estado_mnv) == 'pendiente'  ? 'selected' : '' }}>Pendiente</option>
                                    <option value="en_proceso" {{ old('estado', $busMantenimiento->estado_mnv) == 'en_proceso' ? 'selected' : '' }}>En Proceso</option>
                                    <option value="completado" {{ old('estado', $busMantenimiento->estado_mnv) == 'completado' ? 'selected' : '' }}>Completado</option>
                                </select>
                            </div>
                            @error('estado')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Control de Cambio de Cauchos --}}
                    <div class="rounded-2xl border p-4 space-y-4"
                        style="border-color: var(--border-color); background-color: rgba(0,0,0,0.015);">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="cambio_cauchos" value="1"
                                        x-model="cambioCauchos"
                                        class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-300 dark:bg-gray-700 rounded-full peer peer-checked:bg-red-800 transition-colors relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
                                </label>
                                <div>
                                    <p class="text-sm font-extrabold flex items-center gap-2" style="color: var(--text-main);">
                                        <i class="fas fa-compact-disc text-red-700"></i>
                                        <span>Incluye Cambio de Cauchos</span>
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        Registra cantidad, medida y posición de los neumáticos reemplazados.
                                    </p>
                                </div>
                            </div>

                            <template x-if="vehiculoActual">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="px-2.5 py-1 rounded-lg border font-bold"
                                        style="border-color: var(--border-color); color: var(--text-main);">
                                        <i class="fas fa-circle-notch text-red-700 mr-1"></i>
                                        <span x-text="vehiculoActual.cauchos + ' cauchos (' + vehiculoActual.ejes + ' ejes)'"></span>
                                    </span>
                                    <span class="px-2.5 py-1 rounded-lg border font-bold"
                                        style="border-color: var(--border-color); color: var(--text-main);">
                                        Medida: <span x-text="vehiculoActual.medida || 'Sin definir'"></span>
                                    </span>
                                    <span class="px-2.5 py-1 rounded-lg border font-bold"
                                        style="border-color: var(--border-color); color: var(--text-main);"
                                        x-show="vehiculoActual.psi">
                                        Presión: <span x-text="vehiculoActual.psi + ' PSI'"></span>
                                    </span>
                                </div>
                            </template>
                        </div>

                        <div x-show="mostrarBloqueCauchos" x-transition class="pt-3 border-t space-y-4" style="border-color: var(--border-color);">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                <div class="md:col-span-3">
                                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                        Cantidad Cambiada
                                    </label>
                                    <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                                        <span class="px-3.5 text-gray-400"><i class="fas fa-hashtag text-sm"></i></span>
                                        <input type="number" name="cantidad_cauchos_cambiados" min="1" max="24"
                                            x-model="cantidadCauchos" placeholder="Ej: 2"
                                            style="color: var(--text-main);"
                                            class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none">
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap gap-1.5" x-show="vehiculoActual">
                                        <button type="button" @click="cantidadCauchos = '2'"
                                            class="px-2 py-0.5 rounded border text-[10px] font-bold hover:bg-gray-100 dark:hover:bg-white/10"
                                            style="border-color: var(--border-color); color: var(--text-main);">2</button>
                                        <button type="button" @click="cantidadCauchos = '4'"
                                            class="px-2 py-0.5 rounded border text-[10px] font-bold hover:bg-gray-100 dark:hover:bg-white/10"
                                            style="border-color: var(--border-color); color: var(--text-main);">4</button>
                                        <button type="button" @click="cantidadCauchos = String(vehiculoActual.cauchos)"
                                            class="px-2 py-0.5 rounded border text-[10px] font-bold hover:bg-gray-100 dark:hover:bg-white/10"
                                            style="border-color: var(--border-color); color: var(--text-main);"
                                            x-text="'Todos (' + vehiculoActual.cauchos + ')'"></button>
                                    </div>
                                    @error('cantidad_cauchos_cambiados')
                                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="md:col-span-4">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                            Medida Colocada
                                        </label>
                                        <button type="button" x-show="vehiculoActual && vehiculoActual.medida"
                                            @click="medidaCaucho = vehiculoActual.medida"
                                            class="text-[11px] font-bold text-red-700 hover:text-red-800">
                                            Usar medida del vehículo
                                        </button>
                                    </div>
                                    <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                                        <span class="px-3.5 text-gray-400"><i class="fas fa-ruler-combined text-sm"></i></span>
                                        <input type="text" name="medida_caucho_colocado" maxlength="60"
                                            x-model="medidaCaucho" placeholder="Ej: 295/80 R22.5"
                                            style="color: var(--text-main);"
                                            class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none uppercase">
                                    </div>
                                    @error('medida_caucho_colocado')
                                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="md:col-span-5">
                                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                        Posición de los Cauchos
                                    </label>
                                    <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                                        <span class="px-3.5 text-gray-400"><i class="fas fa-map-pin text-sm"></i></span>
                                        <input type="text" name="posicion_cauchos" maxlength="190"
                                            x-model="posicionCauchos" placeholder="Ej: Eje delantero (izq y der)"
                                            style="color: var(--text-main);"
                                            class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none">
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                                        @foreach(['Eje delantero (izq y der)', 'Eje trasero completo', 'Todos los ejes', 'Repuesto'] as $pos)
                                            <button type="button" @click="posicionCauchos = '{{ $pos }}'"
                                                class="px-2 py-0.5 rounded border text-[10px] font-bold hover:bg-gray-100 dark:hover:bg-white/10"
                                                style="border-color: var(--border-color); color: var(--text-main);">{{ $pos }}</button>
                                        @endforeach
                                    </div>
                                    @error('posicion_cauchos')
                                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Título
                        </label>
                        <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="background-color: var(--input-bg); border-color: var(--input-border);">
                            <span class="px-3.5 text-gray-400"><i class="fas fa-heading text-sm"></i></span>
                            <input type="text" name="titulo"
                                style="color: var(--text-main);"
                                class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                value="{{ old('titulo', $busMantenimiento->titulo_mnv) }}"
                                maxlength="150" oninput="this.value=this.value.slice(0,150)">
                        </div>
                        @error('titulo')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Fecha del Servicio
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--input-border);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-calendar-alt text-sm"></i></span>
                                <input type="date" name="fecha"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    value="{{ old('fecha', $busMantenimiento->fecha_mnv->format('Y-m-d')) }}">
                            </div>
                            <p class="mt-1 text-[11px] text-gray-400">Permite fechas futuras para mantenimientos programados.</p>
                            @error('fecha')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Costo <span class="normal-case font-medium text-gray-400">(opcional)</span>
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--input-border);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-dollar-sign text-sm"></i></span>
                                <input type="number" name="costo" step="0.01"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    value="{{ old('costo', $busMantenimiento->costo_mnv) }}"
                                    min="0" max="9999999"
                                    oninput="this.value=this.value.replace(/[^0-9.]/g,'').slice(0,10)">
                            </div>
                            @error('costo')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div data-field-group>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                KM al momento del servicio <span class="normal-case font-medium text-gray-400">(opcional)</span>
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--input-border);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-road text-sm"></i></span>
                                <input type="number" name="km_al_servicio" step="0.01"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    value="{{ old('km_al_servicio', $busMantenimiento->km_al_servicio_mnv) }}"
                                    min="0" max="9999999"
                                    oninput="this.value=this.value.replace(/[^0-9.]/g,'').slice(0,10)">
                            </div>
                            @error('km_al_servicio')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div data-field-group>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                KM al llegar <span class="normal-case font-medium text-gray-400">(opcional)</span>
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--input-border);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-flag-checkered text-sm"></i></span>
                                <input type="number" name="km_al_llegar" step="0.01"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    placeholder="Ej: 50015.00"
                                    value="{{ old('km_al_llegar', $busMantenimiento->km_al_llegar_mnv) }}"
                                    min="0" max="9999999"
                                    oninput="this.value=this.value.replace(/[^0-9.]/g,'').slice(0,10)">
                            </div>
                            <p class="mt-1 text-[11px] text-gray-400">Odómetro al regresar a la universidad.</p>
                            @error('km_al_llegar')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div data-field-group>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Próximo KM de mantenimiento <span class="normal-case font-medium text-gray-400">(opcional)</span>
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--input-border);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-tachometer-alt text-sm"></i></span>
                                <input type="number" name="proximo_km" step="0.01"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    value="{{ old('proximo_km', $busMantenimiento->proximo_km_mnv) }}"
                                    min="0" max="9999999"
                                    oninput="this.value=this.value.replace(/[^0-9.]/g,'').slice(0,10)">
                            </div>
                            <p id="infoKmVehiculo" class="mt-1.5 text-xs font-medium text-amber-600 dark:text-amber-400 hidden"></p>
                            @error('proximo_km')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div data-field-group>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Próxima Fecha de mantenimiento <span class="normal-case font-medium text-gray-400">(opcional)</span>
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--input-border);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-calendar-check text-sm"></i></span>
                                <input type="date" name="proxima_fecha"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    value="{{ old('proxima_fecha', $busMantenimiento->proxima_fecha_mnv?->format('Y-m-d')) }}">
                            </div>
                            @error('proxima_fecha')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Descripción <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <textarea name="descripcion" rows="4"
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main); resize: none;"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-red-500 transition-all"
                            maxlength="2000"
                            oninput="this.value=this.value.slice(0,2000); document.getElementById('contadorDesc').textContent=this.value.length">{{ old('descripcion', $busMantenimiento->getRawOriginal('descripcion_mnv')) }}</textarea>
                        <p class="mt-1 text-xs text-gray-400"><span id="contadorDesc">{{ strlen(old('descripcion', $busMantenimiento->getRawOriginal('descripcion_mnv') ?? '')) }}</span>/2000 caracteres</p>
                        @error('descripcion')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-4 border-t" style="border-color: var(--border-color);">
                        <a href="{{ route('admin.transporte.maestros.bus_mantenimientos.index') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border px-5 py-2.5 text-sm font-bold transition-all hover:bg-gray-100 dark:hover:bg-gray-800"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            Cancelar
                        </a>
                        <button type="submit"
                            class="rd-submit-btn inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 px-5 py-2.5 text-sm font-extrabold text-white shadow-lg transition-all hover:bg-red-900 active:scale-95">
                            <i class="fas fa-save text-xs"></i>
                            <span>Guardar Cambios</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('js')
        <script>
            function mantenimientoForm(inicial) {
                return {
                    vehiculos: inicial.vehiculos || {},
                    vehiculoId: inicial.vehiculoId || '',
                    categoriaServicio: inicial.categoriaServicio || 'general',
                    cambioCauchos: Boolean(inicial.cambioCauchos),
                    cantidadCauchos: inicial.cantidadCauchos || '',
                    medidaCaucho: inicial.medidaCaucho || '',
                    posicionCauchos: inicial.posicionCauchos || '',
                    get vehiculoActual() {
                        return this.vehiculos[this.vehiculoId] || null;
                    },
                    get mostrarBloqueCauchos() {
                        return this.cambioCauchos || this.categoriaServicio === 'cauchos';
                    },
                    onCategoriaChange() {
                        if (this.categoriaServicio === 'cauchos') {
                            this.cambioCauchos = true;
                            if (!this.medidaCaucho && this.vehiculoActual?.medida) {
                                this.medidaCaucho = this.vehiculoActual.medida;
                            }
                        }
                    },
                };
            }

            (function () {
                const selectVehiculo = document.querySelector('[name="bus_vehiculo_id"]');
                const inputFecha = document.querySelector('[name="fecha"]');
                const inputProximaFecha = document.querySelector('[name="proxima_fecha"]');
                const inputKmServicio = document.querySelector('[name="km_al_servicio"]');
                const inputKmLlegar = document.querySelector('[name="km_al_llegar"]');
                const inputProximoKm = document.querySelector('[name="proximo_km"]');
                const infoKm = document.getElementById('infoKmVehiculo');

                function setInlineError(input, msg) {
                    const group = input?.closest('[data-field-group]');
                    if (!group) return;
                    let err = group.querySelector('.error-inline');
                    if (msg) {
                        if (!err) {
                            err = document.createElement('p');
                            err.className = 'mt-1.5 text-xs font-semibold text-rose-500 error-inline';
                            group.appendChild(err);
                        }
                        err.textContent = msg;
                    } else if (err) {
                        err.remove();
                    }
                }

                function actualizarInfoVehiculo() {
                    const opt = selectVehiculo?.selectedOptions?.[0];
                    if (!opt || !opt.value) {
                        infoKm?.classList.add('hidden');
                        return;
                    }
                    const kmActual = parseFloat(opt.dataset.kmActual || '0');
                    const kmProximo = opt.dataset.kmProximo !== '' ? parseFloat(opt.dataset.kmProximo) : null;

                    if (infoKm) {
                        const txtProximo = kmProximo !== null ? `${kmProximo.toFixed(2)} km` : 'Sin definir';
                        infoKm.textContent = `Vehículo → KM actual: ${kmActual.toFixed(2)} km · Próximo mantenimiento registrado: ${txtProximo} (al guardar actualizará el vehículo).`;
                        infoKm.classList.remove('hidden');
                    }

                    validarKilometrajes();
                }

                function validarKilometrajes() {
                    const opt = selectVehiculo?.selectedOptions?.[0];
                    const kmActual = opt && opt.value ? parseFloat(opt.dataset.kmActual || '0') : 0;
                    const kmServicio = inputKmServicio?.value !== '' ? parseFloat(inputKmServicio.value) : null;
                    const kmLlegar = inputKmLlegar?.value !== '' ? parseFloat(inputKmLlegar.value) : null;
                    const proximoKm = inputProximoKm?.value !== '' ? parseFloat(inputProximoKm.value) : null;

                    const vehiculoOriginalId = "{{ $busMantenimiento->vtr_id }}";
                    const kmServicioOriginal = {{ $busMantenimiento->km_al_servicio_mnv !== null ? (float) $busMantenimiento->km_al_servicio_mnv : 'null' }};
                    const kmLlegarOriginal = {{ $busMantenimiento->km_al_llegar_mnv !== null ? (float) $busMantenimiento->km_al_llegar_mnv : 'null' }};
                    const mismoVehiculo = opt && opt.value === vehiculoOriginalId;

                    const minServicio = (mismoVehiculo && kmServicioOriginal !== null) ? Math.min(kmActual, kmServicioOriginal) : kmActual;
                    if (kmServicio !== null && opt && opt.value && kmServicio < minServicio) {
                        setInlineError(inputKmServicio, `El KM al servicio no puede ser menor al kilometraje actual del vehículo (${minServicio.toFixed(2)} km).`);
                    } else {
                        setInlineError(inputKmServicio, '');
                    }

                    let minLlegar = (mismoVehiculo && kmLlegarOriginal !== null) ? Math.min(kmActual, kmLlegarOriginal) : (opt && opt.value ? kmActual : 0);
                    if (kmServicio !== null) minLlegar = Math.max(minLlegar, kmServicio);
                    if (kmLlegar !== null && kmLlegar < minLlegar) {
                        const msg = (kmServicio !== null && kmLlegar < kmServicio)
                            ? `El KM al llegar no puede ser menor al KM al servicio (${kmServicio.toFixed(2)} km).`
                            : `El KM al llegar no puede ser menor al kilometraje actual del vehículo (${minLlegar.toFixed(2)} km).`;
                        setInlineError(inputKmLlegar, msg);
                    } else {
                        setInlineError(inputKmLlegar, '');
                    }

                    const kmRef = Math.max(kmActual, kmServicio ?? 0, kmLlegar ?? 0);
                    if (proximoKm !== null && proximoKm <= kmRef) {
                        setInlineError(inputProximoKm, `El próximo KM debe ser mayor al kilometraje actual (${kmRef.toFixed(2)} km).`);
                    } else {
                        setInlineError(inputProximoKm, '');
                    }
                }

                function validarFechas() {
                    const fecha = inputFecha?.value;
                    const proximaFecha = inputProximaFecha?.value;
                    if (fecha && inputProximaFecha) {
                        const d = new Date(fecha + 'T00:00:00');
                        d.setDate(d.getDate() + 1);
                        inputProximaFecha.min = d.toISOString().split('T')[0];
                    }
                    if (fecha && proximaFecha && proximaFecha <= fecha) {
                        setInlineError(inputProximaFecha, 'La próxima fecha debe ser posterior a la fecha del servicio.');
                    } else {
                        setInlineError(inputProximaFecha, '');
                    }
                }

                selectVehiculo?.addEventListener('change', actualizarInfoVehiculo);
                inputKmServicio?.addEventListener('input', validarKilometrajes);
                inputKmLlegar?.addEventListener('input', validarKilometrajes);
                inputProximoKm?.addEventListener('input', validarKilometrajes);
                inputFecha?.addEventListener('change', validarFechas);
                inputProximaFecha?.addEventListener('change', validarFechas);

                actualizarInfoVehiculo();
                validarFechas();
            })();
        </script>
    @endpush
</x-app-layout>
