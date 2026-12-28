@php
    $vehiculo    = $vehiculo    ?? null;
    $modelos     = $modelos     ?? collect();
    $marcas      = $marcas      ?? collect();
    $tipos       = $tipos       ?? collect();
    $sedes       = $sedes       ?? collect();
    $rutaVolver  = $rutaVolver  ?? url()->previous();
    $metodo      = $metodo      ?? 'POST';
    $action      = $action      ?? '#';

    $esEdicion = !is_null($vehiculo);

    $v = fn(string $campo, $default = null) =>
        old($campo, optional($vehiculo)->{\App\Models\BusVehiculo::COLUMNAS_FORMULARIO[$campo] ?? $campo} ?? $default);

    $puedeElegirSede = \App\Support\Sedes\SedeActiva::puedeElegir(auth()->user()) && $sedes->isNotEmpty();

    $vehiculoFormInit = [
        'esEdicion'         => $esEdicion,
        'tipoVehiculo'      => (string) $v('tipo_vehiculo', 'autobus'),
        'cantidadEjes'      => (string) $v('cantidad_ejes', 2),
        'cantidadCauchos'   => (string) $v('cantidad_cauchos', 6),
        'medidaCauchos'     => (string) ($v('medida_cauchos') ?? ($esEdicion ? '' : '295/80 R22.5')),
        'presionPsi'        => (string) ($v('presion_cauchos_psi') ?? ($esEdicion ? '' : '110')),
        'cantidadPasajeros' => (string) ($v('cantidad_pasajeros') ?? ''),
        'peso'              => (string) ($v('peso') ?? ''),
        'tieneAA'           => (bool) $v('tiene_aire_acondicionado', false),
        'recargoAA'         => (string) ($v('recargo_consumo_aa_pct') ?? '0'),
        'capacidadTanque'   => (string) ($v('capacidad_tanque_litros') ?? ''),
        'nivelCombustible'  => (string) ($v('nivel_combustible_actual', 0) ?? '0'),
    ];
@endphp

<script>
    window.vehiculoForm = function (inicial) {
        const sugeridosPorTipo = {
            autobus:   { ejes: '2', cauchos: '6', medida: '295/80 R22.5', psi: '110', pasajeros: '45', peso: '9500' },
            minibus:   { ejes: '2', cauchos: '6', medida: '215/75 R17.5', psi: '90',  pasajeros: '28', peso: '5500' },
            van:       { ejes: '2', cauchos: '4', medida: '225/70 R15C',  psi: '65',  pasajeros: '15', peso: '2800' },
            camioneta: { ejes: '2', cauchos: '4', medida: '265/70 R17',   psi: '38',  pasajeros: '5',  peso: '2200' },
            sedan:     { ejes: '2', cauchos: '4', medida: '205/55 R16',   psi: '33',  pasajeros: '5',  peso: '1450' },
        };

        return {
            esEdicion: Boolean(inicial.esEdicion),
            tipoVehiculo: inicial.tipoVehiculo || 'autobus',
            cantidadEjes: inicial.cantidadEjes || '2',
            cantidadCauchos: inicial.cantidadCauchos || '6',
            medidaCauchos: inicial.medidaCauchos || '',
            presionPsi: inicial.presionPsi || '',
            cantidadPasajeros: inicial.cantidadPasajeros || '',
            peso: inicial.peso || '',
            tieneAA: Boolean(inicial.tieneAA),
            recargoAA: inicial.recargoAA || '0',
            capacidadTanque: inicial.capacidadTanque || '',
            nivelCombustible: inicial.nivelCombustible || '0',
            touched: {
                ejes: Boolean(inicial.esEdicion),
                cauchos: Boolean(inicial.esEdicion),
                medida: Boolean(inicial.esEdicion && inicial.medidaCauchos),
                psi: Boolean(inicial.esEdicion && inicial.presionPsi),
                pasajeros: Boolean(inicial.esEdicion && inicial.cantidadPasajeros),
                peso: Boolean(inicial.esEdicion && inicial.peso),
            },
            get porcentajeCombustible() {
                const cap = parseFloat(this.capacidadTanque) || 0;
                const niv = parseFloat(this.nivelCombustible) || 0;
                if (cap <= 0) return 0;
                return Math.min(100, Math.max(0, (niv / cap) * 100));
            },
            get colorBarraCombustible() {
                const pct = this.porcentajeCombustible;
                if (pct < 20) return 'bg-rose-500';
                if (pct < 50) return 'bg-amber-500';
                return 'bg-emerald-500';
            },
            aplicarSugeridosPorTipo(forzar = false) {
                const preset = sugeridosPorTipo[this.tipoVehiculo];
                if (!preset) return;

                if (forzar || (!this.esEdicion && !this.touched.ejes) || this.cantidadEjes === '') {
                    this.cantidadEjes = preset.ejes;
                }
                if (forzar || (!this.esEdicion && !this.touched.cauchos) || this.cantidadCauchos === '') {
                    this.cantidadCauchos = preset.cauchos;
                }
                if (forzar || (!this.esEdicion && !this.touched.medida) || this.medidaCauchos === '') {
                    this.medidaCauchos = preset.medida;
                }
                if (forzar || (!this.esEdicion && !this.touched.psi) || this.presionPsi === '') {
                    this.presionPsi = preset.psi;
                }
                if (forzar || (!this.esEdicion && !this.touched.pasajeros) || this.cantidadPasajeros === '') {
                    this.cantidadPasajeros = preset.pasajeros;
                }
                if (forzar || (!this.esEdicion && !this.touched.peso) || this.peso === '') {
                    this.peso = preset.peso;
                }
            },
        };
    };
    window.__vehiculoFormInit = @json($vehiculoFormInit);
</script>

<div x-data="vehiculoForm(window.__vehiculoFormInit)"
    style="background-color: var(--bg-card); border-color: var(--border-color);"
    class="rounded-2xl border shadow-sm p-4 sm:p-6 mb-8">

    <form action="{{ $action }}" method="POST" class="rd-prevent-double-submit space-y-8">
        @csrf
        @if ($metodo !== 'POST')
            @method($metodo)
        @endif

        {{-- Sección 1: Identificación y Carrocería --}}
        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b" style="border-color: var(--border-color);">
                <h2 class="text-sm font-black uppercase tracking-wider flex items-center gap-2" style="color: var(--text-main);">
                    <i class="fas fa-id-card text-red-700"></i>
                    <span>Identificación y Carrocería</span>
                </h2>
                <button type="button" @click="aplicarSugeridosPorTipo(true)"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border text-[11px] font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                    style="border-color: var(--border-color); color: var(--text-main);">
                    <i class="fas fa-magic text-red-700"></i>
                    <span>Aplicar valores sugeridos al tipo</span>
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Tipo de Vehículo
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-bus text-sm"></i>
                        </span>
                        <select name="tipo_vehiculo" x-model="tipoVehiculo" @change="aplicarSugeridosPorTipo(false)"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                            @foreach (\App\Models\BusVehiculo::TIPOS_VEHICULO as $clave => $etiqueta)
                                <option value="{{ $clave }}" {{ $v('tipo_vehiculo', 'autobus') === $clave ? 'selected' : '' }}>
                                    {{ $etiqueta }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('tipo_vehiculo')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Número de Unidad <span class="normal-case font-medium text-gray-400">(opcional)</span>
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-hashtag text-sm"></i>
                        </span>
                        <input type="text" name="numero_unidad" placeholder="Ej: UNID-01" maxlength="30"
                            value="{{ $v('numero_unidad') }}"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none uppercase">
                    </div>
                    @error('numero_unidad')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Placa
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-id-badge text-sm"></i>
                        </span>
                        <input type="text" name="placa" placeholder="Ej: ABC-123" maxlength="20"
                            value="{{ $v('placa') }}"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none uppercase">
                    </div>
                    @error('placa')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Año
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-calendar text-sm"></i>
                        </span>
                        <select name="anio"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                            <option value="">Selecciona el año</option>
                            @for ($year = 1990; $year <= date('Y'); $year++)
                                <option value="{{ $year }}" {{ $v('anio') == $year ? 'selected' : '' }}>
                                    {{ $year }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    @error('anio')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-4">
                    <div class="flex justify-between items-end mb-1.5">
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            Modelo
                        </label>
                        @canRoute('admin.transporte.maestros.bus_modelos.store')
                        <button type="button" data-toggle="modal" data-target="#modalAddModelo"
                            class="text-[11px] font-bold text-red-700 hover:text-red-800 transition-colors flex items-center gap-1">
                            <i class="fas fa-plus-circle"></i> Añadir
                        </button>
                        @endcanRoute
                    </div>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-car text-sm"></i>
                        </span>
                        <select id="selectModelo" name="modelo_id"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                            <option value="" selected disabled>-- Seleccione --</option>
                            @foreach ($modelos as $modelo)
                                <option value="{{ $modelo->id_mov }}"
                                    {{ $v('modelo_id') == $modelo->id_mov ? 'selected' : '' }}>
                                    {{ $modelo->busMarca->nombre_mav ?? '' }} - {{ $modelo->nombre_mov }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('modelo_id')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Color
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-palette text-sm"></i>
                        </span>
                        <input type="text" name="color" placeholder="Ej: Blanco" maxlength="50"
                            inputmode="text" pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ\s\-]+"
                            value="{{ $v('color') }}"
                            oninput="this.value = this.value.replace(/[0-9]/g, '').replace(/\s{2,}/g, ' ')"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                    </div>
                    @error('color')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Serial de Carrocería (VIN) <span class="normal-case font-medium text-gray-400">(opcional)</span>
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-barcode text-sm"></i>
                        </span>
                        <input type="text" name="serial_carroceria" placeholder="Ej: 8X9CHASSIS001234" maxlength="60"
                            value="{{ $v('serial_carroceria') }}"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none uppercase">
                    </div>
                    @error('serial_carroceria')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Serial de Motor <span class="normal-case font-medium text-gray-400">(opcional)</span>
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-cogs text-sm"></i>
                        </span>
                        <input type="text" name="serial_motor" placeholder="Ej: MTR-998877" maxlength="60"
                            value="{{ $v('serial_motor') }}"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none uppercase">
                    </div>
                    @error('serial_motor')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-4">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Peso del Vehículo (Kg)
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-weight-hanging text-sm"></i>
                        </span>
                        <input type="number" step="0.01" min="500" max="50000" name="peso" placeholder="Ej: 9500"
                            x-model="peso" @input="touched.peso = true"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                        <span class="px-3 text-xs font-bold border-l flex items-center"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            Kg
                        </span>
                    </div>
                    @error('peso')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-4">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Capacidad de Pasajeros
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-users text-sm"></i>
                        </span>
                        <input type="number" name="cantidad_pasajeros" placeholder="Ej: 45" min="1" max="150"
                            x-model="cantidadPasajeros" @input="touched.pasajeros = true"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                    </div>
                    @error('cantidad_pasajeros')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-4">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Peso Promedio Pasajero (Kg)
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-user-check text-sm"></i>
                        </span>
                        <input type="number" step="0.5" min="30" max="150" name="peso_promedio_pasajero_kg"
                            placeholder="70.00"
                            value="{{ $v('peso_promedio_pasajero_kg', '70.00') }}"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                        <span class="px-3 text-xs font-bold border-l flex items-center"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            Kg/pas
                        </span>
                    </div>
                    @error('peso_promedio_pasajero_kg')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        {{-- Sección 2: Motor, Transmisión y Combustible --}}
        <section class="space-y-4">
            <div class="pb-2 border-b" style="border-color: var(--border-color);">
                <h2 class="text-sm font-black uppercase tracking-wider flex items-center gap-2" style="color: var(--text-main);">
                    <i class="fas fa-gas-pump text-red-700"></i>
                    <span>Motor, Transmisión y Combustible</span>
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-3">
                    <div class="flex justify-between items-end mb-1.5">
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            Tipo de Combustible
                        </label>
                        @canRoute('admin.transporte.maestros.bus_tipo_combustibles.store')
                        <button type="button" data-toggle="modal" data-target="#modalAddCombustible"
                            class="text-[11px] font-bold text-red-700 hover:text-red-800 transition-colors flex items-center gap-1">
                            <i class="fas fa-plus-circle"></i> Añadir
                        </button>
                        @endcanRoute
                    </div>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-gas-pump text-sm"></i>
                        </span>
                        <select id="selectCombustible" name="tipo_combustible_id"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                            <option value="" selected disabled>-- Seleccione --</option>
                            @foreach ($tipos as $tipo)
                                <option value="{{ $tipo->id_tcb }}"
                                    {{ $v('tipo_combustible_id') == $tipo->id_tcb ? 'selected' : '' }}>
                                    {{ $tipo->nombre_tcb }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('tipo_combustible_id')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Transmisión
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-sliders-h text-sm"></i>
                        </span>
                        <select name="transmision"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                            @foreach (\App\Models\BusVehiculo::TRANSMISIONES as $clave => $etiqueta)
                                <option value="{{ $clave }}" {{ $v('transmision', 'manual') === $clave ? 'selected' : '' }}>
                                    {{ $etiqueta }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('transmision')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Cantidad de Cilindros
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-plug text-sm"></i>
                        </span>
                        <input type="number" name="cantidad_cilindros" placeholder="Ej: 6" min="1" max="16"
                            value="{{ $v('cantidad_cilindros', 4) }}"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                    </div>
                    @error('cantidad_cilindros')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Cilindrada (Litros) <span class="normal-case font-medium text-gray-400">(opcional)</span>
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-tachometer-alt text-sm"></i>
                        </span>
                        <input type="number" step="0.1" min="0.5" max="25" name="cilindrada_litros"
                            placeholder="Ej: 5.9"
                            value="{{ $v('cilindrada_litros') }}"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                        <span class="px-3 text-xs font-bold border-l flex items-center"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            L
                        </span>
                    </div>
                    @error('cilindrada_litros')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Capacidad Tanque (L)
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-fill-drip text-sm"></i>
                        </span>
                        <input type="number" step="0.01" min="1" max="1000" id="capacidad_tanque" name="capacidad_tanque_litros"
                            placeholder="Ej: 200"
                            x-model="capacidadTanque"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                    </div>
                    @error('capacidad_tanque_litros')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Nivel Actual (L)
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-battery-half text-sm"></i>
                        </span>
                        <input type="number" step="0.01" min="0" max="1000" id="nivel_combustible" name="nivel_combustible_actual"
                            placeholder="Ej: 80.00"
                            x-model="nivelCombustible"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                    </div>
                    <div class="mt-2 flex items-center gap-2">
                        <div class="flex-1 h-1.5 rounded-full bg-gray-200 dark:bg-gray-800 overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-300"
                                :class="colorBarraCombustible"
                                :style="'width: ' + porcentajeCombustible + '%'"></div>
                        </div>
                        <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400 min-w-[38px] text-right"
                            x-text="Math.round(porcentajeCombustible) + '%'"></span>
                    </div>
                    @error('nivel_combustible_actual')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Urbano (L/km)
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-city text-sm"></i>
                        </span>
                        <input type="number" step="0.001" min="0.001" max="5" name="consumo_urbano"
                            placeholder="Ej: 0.350" value="{{ $v('consumo_urbano') }}"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                    </div>
                    @error('consumo_urbano')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Carretera (L/km)
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-route text-sm"></i>
                        </span>
                        <input type="number" step="0.001" min="0.001" max="5" name="consumo_carretera"
                            placeholder="Ej: 0.280" value="{{ $v('consumo_carretera') }}"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                    </div>
                    @error('consumo_carretera')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Ralentí (L/h)
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-clock text-sm"></i>
                        </span>
                        <input type="number" step="0.001" min="0.001" max="50" name="consumo_relenti"
                            placeholder="Ej: 1.500" value="{{ $v('consumo_relenti') }}"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                    </div>
                    @error('consumo_relenti')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="rounded-xl border p-4 grid grid-cols-1 md:grid-cols-12 gap-4 items-center"
                style="border-color: var(--border-color); background-color: rgba(0,0,0,0.015);">
                <div class="md:col-span-7 flex items-center gap-3">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="tiene_aire_acondicionado" value="1"
                            x-model="tieneAA"
                            @change="if (tieneAA && (!recargoAA || parseFloat(recargoAA) === 0)) { recargoAA = '8.00'; }"
                            class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-300 dark:bg-gray-700 rounded-full peer peer-checked:bg-red-800 transition-colors relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
                    </label>
                    <div>
                        <p class="text-sm font-bold flex items-center gap-1.5" style="color: var(--text-main);">
                            <i class="fas fa-snowflake text-red-700 dark:text-red-400"></i>
                            <span>Posee Aire Acondicionado (A/A)</span>
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Se aplicará un recargo porcentual al cálculo de combustible estimado por viaje.
                        </p>
                    </div>
                </div>

                <div class="md:col-span-5" x-show="tieneAA" x-transition>
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Recargo Consumo A/A (%)
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-percent text-sm"></i>
                        </span>
                        <input type="number" step="0.5" min="0" max="100" name="recargo_consumo_aa_pct"
                            x-model="recargoAA" placeholder="Ej: 10.00"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                        <span class="px-3 text-xs font-bold border-l flex items-center"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            %
                        </span>
                    </div>
                    <p class="mt-1 text-[11px] text-gray-400">Si se deja en 0, el sistema aplica 8% por defecto.</p>
                    @error('recargo_consumo_aa_pct')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        {{-- Sección 3: Ejes y Neumáticos (Cauchos) --}}
        <section class="space-y-4">
            <div class="pb-2 border-b" style="border-color: var(--border-color);">
                <h2 class="text-sm font-black uppercase tracking-wider flex items-center gap-2" style="color: var(--text-main);">
                    <i class="fas fa-circle-notch text-red-700"></i>
                    <span>Ejes y Neumáticos (Cauchos)</span>
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Cantidad de Ejes
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-arrows-alt-h text-sm"></i>
                        </span>
                        <input type="number" name="cantidad_ejes" min="2" max="6"
                            x-model="cantidadEjes" @input="touched.ejes = true"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                    </div>
                    @error('cantidad_ejes')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Cantidad de Cauchos
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-compact-disc text-sm"></i>
                        </span>
                        <input type="number" name="cantidad_cauchos" min="4" max="24"
                            x-model="cantidadCauchos" @input="touched.cauchos = true"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                    </div>
                    @error('cantidad_cauchos')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Medida de Cauchos <span class="normal-case font-medium text-gray-400">(opcional)</span>
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-ruler-combined text-sm"></i>
                        </span>
                        <input type="text" name="medida_cauchos" placeholder="Ej: 295/80 R22.5" maxlength="60"
                            x-model="medidaCauchos" @input="touched.medida = true"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none uppercase">
                    </div>
                    @error('medida_cauchos')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Presión Recomendada (PSI) <span class="normal-case font-medium text-gray-400">(opcional)</span>
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-gauge text-sm"></i>
                        </span>
                        <input type="number" name="presion_cauchos_psi" min="20" max="160" placeholder="Ej: 110"
                            x-model="presionPsi" @input="touched.psi = true"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                        <span class="px-3 text-xs font-bold border-l flex items-center"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            PSI
                        </span>
                    </div>
                    @error('presion_cauchos_psi')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        {{-- Sección 4: Kilometraje y Operación --}}
        <section class="space-y-4">
            <div class="pb-2 border-b" style="border-color: var(--border-color);">
                <h2 class="text-sm font-black uppercase tracking-wider flex items-center gap-2" style="color: var(--text-main);">
                    <i class="fas fa-road text-red-700"></i>
                    <span>Kilometraje y Operación</span>
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        KM Actual
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-road text-sm"></i>
                        </span>
                        <input type="number" step="0.01" min="0" max="9999999" name="km_actual"
                            placeholder="Ej: 50000.00" value="{{ $v('km_actual') }}"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                    </div>
                    @error('km_actual')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        KM Próx. Mantenimiento
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-wrench text-sm"></i>
                        </span>
                        <input type="number" step="0.01" min="0" max="9999999" name="km_proximo_mantenimiento"
                            placeholder="Ej: 55000.00" value="{{ $v('km_proximo_mantenimiento') }}"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                    </div>
                    @error('km_proximo_mantenimiento')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="{{ $puedeElegirSede ? 'md:col-span-3' : 'md:col-span-6' }}">
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Estado Operativo
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="background-color: var(--input-bg); border-color: var(--input-border);">
                        <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-info-circle text-sm"></i>
                        </span>
                        <select name="estado"
                            style="color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                            <option value="disponible" {{ $v('estado', 'disponible') == 'disponible' ? 'selected' : '' }}>Disponible</option>
                            @if ($v('estado') === 'en_ruta')
                                <option value="en_ruta" selected>En Ruta</option>
                            @endif
                            <option value="mantenimiento" {{ $v('estado') == 'mantenimiento' ? 'selected' : '' }}>Mantenimiento</option>
                            <option value="inactivo" {{ $v('estado') == 'inactivo' ? 'selected' : '' }}>Inactivo</option>
                        </select>
                    </div>
                    @error('estado')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                @if ($puedeElegirSede)
                    <div class="md:col-span-3">
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Sede
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="background-color: var(--input-bg); border-color: var(--input-border);">
                            <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-building text-sm"></i>
                            </span>
                            <select name="sed_id"
                                style="color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                                <option value="">-- Sede actual --</option>
                                @foreach ($sedes as $sede)
                                    <option value="{{ $sede->id_sed }}" {{ $v('sed_id') == $sede->id_sed ? 'selected' : '' }}>
                                        {{ $sede->nombre_sed }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('sed_id')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>
        </section>

        <div class="pt-6 border-t flex items-center justify-end gap-3"
            style="border-color: var(--border-color);">
            <a href="{{ $rutaVolver }}"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                style="border-color: var(--border-color); color: var(--text-main);">
                Cancelar
            </a>

            <button type="submit"
                class="rd-submit-btn inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl text-white font-extrabold text-sm shadow-md active:scale-95 transition-all bg-red-800 hover:bg-red-900">
                <i class="fas fa-check text-xs"></i>
                {{ $esEdicion ? 'Actualizar' : 'Guardar' }}
            </button>
        </div>
    </form>
</div>

{{-- Modal: Nuevo Modelo --}}
<div id="modalAddModelo" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-sm p-4 overflow-y-auto">
    <div class="relative w-full max-w-md rounded-2xl border shadow-xl transition-all"
        style="background-color: var(--bg-card); border-color: var(--border-color);">

        <div class="flex items-center justify-between p-4 sm:p-5 border-b" style="border-color: var(--border-color);">
            <h5 class="text-base font-extrabold uppercase tracking-wider flex items-center gap-2" style="color: var(--text-main);">
                <i class="fas fa-car text-red-700"></i> Nuevo Modelo
            </h5>
            <button type="button" onclick="closeModal('modalAddModelo')"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors text-2xl font-bold leading-none"
                aria-label="Cerrar">&times;</button>
        </div>

        <div class="p-4 sm:p-6 space-y-4">
            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">Marca</label>
                <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                    style="background-color: var(--input-bg); border-color: var(--input-border);">
                    <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                        style="border-color: var(--border-color);">
                        <i class="fas fa-industry text-sm"></i>
                    </span>
                    <select id="newModeloMarca" style="color: var(--text-main);"
                        class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                        <option value="">-- Seleccione una marca --</option>
                        @foreach ($marcas as $marca)
                            <option value="{{ $marca->id_mav }}">{{ $marca->nombre_mav }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="errorModeloMarca" class="mt-1.5 text-xs font-semibold text-rose-500" style="display:none;"></div>
            </div>

            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">Nombre del Modelo</label>
                <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                    style="background-color: var(--input-bg); border-color: var(--input-border);">
                    <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                        style="border-color: var(--border-color);">
                        <i class="fas fa-tag text-sm"></i>
                    </span>
                    <input type="text" id="newModeloNombre" placeholder="Ej: NPR / Coaster" maxlength="100"
                        style="color: var(--text-main);"
                        class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                </div>
                <div id="errorModeloNombre" class="mt-1.5 text-xs font-semibold text-rose-500" style="display:none;"></div>
            </div>

            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                    Descripción <span class="text-xs font-normal lowercase text-gray-400">(opcional)</span>
                </label>
                <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                    style="background-color: var(--input-bg); border-color: var(--input-border);">
                    <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                        style="border-color: var(--border-color);">
                        <i class="fas fa-align-left text-sm"></i>
                    </span>
                    <input type="text" id="newModeloDescripcion" placeholder="Ej: Autobús interurbano" maxlength="255"
                        style="color: var(--text-main);"
                        class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 p-4 sm:p-5 border-t" style="border-color: var(--border-color);">
            <button type="button" onclick="closeModal('modalAddModelo')"
                class="inline-flex items-center justify-center px-4 py-2 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                style="border-color: var(--border-color); color: var(--text-main);">
                Cancelar
            </button>
            <button type="button" id="btnGuardarModelo"
                class="inline-flex items-center justify-center gap-2 px-5 py-2 rounded-xl text-white font-extrabold text-sm shadow-md active:scale-95 transition-all bg-red-800 hover:bg-red-900">
                <i class="fas fa-check text-xs"></i> Guardar y Seleccionar
            </button>
        </div>
    </div>
</div>

{{-- Modal: Nuevo Combustible --}}
<div id="modalAddCombustible" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-sm p-4 overflow-y-auto">
    <div class="relative w-full max-w-md rounded-2xl border shadow-xl transition-all"
        style="background-color: var(--bg-card); border-color: var(--border-color);">

        <div class="flex items-center justify-between p-4 sm:p-5 border-b" style="border-color: var(--border-color);">
            <h5 class="text-base font-extrabold uppercase tracking-wider flex items-center gap-2" style="color: var(--text-main);">
                <i class="fas fa-gas-pump text-red-700"></i> Nuevo Tipo de Combustible
            </h5>
            <button type="button" onclick="closeModal('modalAddCombustible')"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors text-2xl font-bold leading-none"
                aria-label="Cerrar">&times;</button>
        </div>

        <div class="p-4 sm:p-6 space-y-4">
            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">Nombre</label>
                <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                    style="background-color: var(--input-bg); border-color: var(--input-border);">
                    <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                        style="border-color: var(--border-color);">
                        <i class="fas fa-gas-pump text-sm"></i>
                    </span>
                    <input type="text" id="newCombustibleNombre" placeholder="Ej: Gasoil / Diésel" maxlength="100"
                        style="color: var(--text-main);"
                        class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                </div>
                <div id="errorCombustibleNombre" class="mt-1.5 text-xs font-semibold text-rose-500" style="display:none;"></div>
            </div>

            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                    Descripción <span class="text-xs font-normal lowercase text-gray-400">(opcional)</span>
                </label>
                <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                    style="background-color: var(--input-bg); border-color: var(--input-border);">
                    <span class="flex items-center justify-center px-3.5 text-gray-400 border-r"
                        style="border-color: var(--border-color);">
                        <i class="fas fa-align-left text-sm"></i>
                    </span>
                    <input type="text" id="newCombustibleDescripcion" placeholder="Ej: Diésel automotriz" maxlength="255"
                        style="color: var(--text-main);"
                        class="w-full px-3 py-2.5 text-sm font-medium bg-transparent border-none focus:ring-0 focus:outline-none">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 p-4 sm:p-5 border-t" style="border-color: var(--border-color);">
            <button type="button" onclick="closeModal('modalAddCombustible')"
                class="inline-flex items-center justify-center px-4 py-2 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                style="border-color: var(--border-color); color: var(--text-main);">
                Cancelar
            </button>
            <button type="button" id="btnGuardarCombustible"
                class="inline-flex items-center justify-center gap-2 px-5 py-2 rounded-xl text-white font-extrabold text-sm shadow-md active:scale-95 transition-all bg-red-800 hover:bg-red-900">
                <i class="fas fa-check text-xs"></i> Guardar y Seleccionar
            </button>
        </div>
    </div>
</div>

<script>
    function vehiculoForm(inicial) {
        const sugeridosPorTipo = {
            autobus:   { ejes: '2', cauchos: '6', medida: '295/80 R22.5', psi: '110', pasajeros: '45', peso: '9500' },
            minibus:   { ejes: '2', cauchos: '6', medida: '215/75 R17.5', psi: '90',  pasajeros: '28', peso: '5500' },
            van:       { ejes: '2', cauchos: '4', medida: '225/70 R15C',  psi: '65',  pasajeros: '15', peso: '2800' },
            camioneta: { ejes: '2', cauchos: '4', medida: '265/70 R17',   psi: '38',  pasajeros: '5',  peso: '2200' },
            sedan:     { ejes: '2', cauchos: '4', medida: '205/55 R16',   psi: '33',  pasajeros: '5',  peso: '1450' },
        };

        return {
            esEdicion: Boolean(inicial.esEdicion),
            tipoVehiculo: inicial.tipoVehiculo || 'autobus',
            cantidadEjes: inicial.cantidadEjes || '2',
            cantidadCauchos: inicial.cantidadCauchos || '6',
            medidaCauchos: inicial.medidaCauchos || '',
            presionPsi: inicial.presionPsi || '',
            cantidadPasajeros: inicial.cantidadPasajeros || '',
            peso: inicial.peso || '',
            tieneAA: Boolean(inicial.tieneAA),
            recargoAA: inicial.recargoAA || '0',
            capacidadTanque: inicial.capacidadTanque || '',
            nivelCombustible: inicial.nivelCombustible || '0',
            touched: {
                ejes: Boolean(inicial.esEdicion),
                cauchos: Boolean(inicial.esEdicion),
                medida: Boolean(inicial.esEdicion && inicial.medidaCauchos),
                psi: Boolean(inicial.esEdicion && inicial.presionPsi),
                pasajeros: Boolean(inicial.esEdicion && inicial.cantidadPasajeros),
                peso: Boolean(inicial.esEdicion && inicial.peso),
            },
            get porcentajeCombustible() {
                const cap = parseFloat(this.capacidadTanque) || 0;
                const niv = parseFloat(this.nivelCombustible) || 0;
                if (cap <= 0) return 0;
                return Math.min(100, Math.max(0, (niv / cap) * 100));
            },
            get colorBarraCombustible() {
                const pct = this.porcentajeCombustible;
                if (pct < 20) return 'bg-rose-500';
                if (pct < 50) return 'bg-amber-500';
                return 'bg-emerald-500';
            },
            aplicarSugeridosPorTipo(forzar = false) {
                const preset = sugeridosPorTipo[this.tipoVehiculo];
                if (!preset) return;

                if (forzar || (!this.esEdicion && !this.touched.ejes) || this.cantidadEjes === '') {
                    this.cantidadEjes = preset.ejes;
                }
                if (forzar || (!this.esEdicion && !this.touched.cauchos) || this.cantidadCauchos === '') {
                    this.cantidadCauchos = preset.cauchos;
                }
                if (forzar || (!this.esEdicion && !this.touched.medida) || this.medidaCauchos === '') {
                    this.medidaCauchos = preset.medida;
                }
                if (forzar || (!this.esEdicion && !this.touched.psi) || this.presionPsi === '') {
                    this.presionPsi = preset.psi;
                }
                if (forzar || (!this.esEdicion && !this.touched.pasajeros) || this.cantidadPasajeros === '') {
                    this.cantidadPasajeros = preset.pasajeros;
                }
                if (forzar || (!this.esEdicion && !this.touched.peso) || this.peso === '') {
                    this.peso = preset.peso;
                }
            },
        };
    }

    const CSRF = '{{ csrf_token() }}';

    function openModal(id) {
        const modal = document.getElementById(id);
        if (modal) { modal.classList.remove('hidden'); modal.classList.add('flex'); }
    }
    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); }
    }

    document.querySelectorAll('[data-toggle="modal"]').forEach(btn => {
        btn.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target')?.replace('#', '');
            if (targetId) openModal(targetId);
        });
    });

    function toastExito(mensaje) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: mensaje,
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
        });
    }

    document.getElementById('btnGuardarModelo')?.addEventListener('click', function() {
        const marca       = document.getElementById('newModeloMarca').value;
        const nombre      = document.getElementById('newModeloNombre').value.trim();
        const descripcion = document.getElementById('newModeloDescripcion').value.trim();
        const errMarca    = document.getElementById('errorModeloMarca');
        const errNombre   = document.getElementById('errorModeloNombre');
        errMarca.style.display = 'none';
        errNombre.style.display = 'none';

        let valido = true;
        if (!marca)  { errMarca.textContent  = 'Seleccione una marca.';   errMarca.style.display  = 'block'; valido = false; }
        if (!nombre) { errNombre.textContent = 'El nombre es obligatorio.'; errNombre.style.display = 'block'; valido = false; }
        if (!valido) return;

        fetch('/admin/transporte/maestros/bus_modelos/store', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ marca_id: marca, nombre, descripcion }),
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const select = document.getElementById('selectModelo');
                const option = new Option(`${res.modelo.marca_nombre} - ${res.modelo.nombre}`, res.modelo.id, true, true);
                select.appendChild(option);
                select.value = res.modelo.id;
                document.getElementById('newModeloMarca').value       = '';
                document.getElementById('newModeloNombre').value      = '';
                document.getElementById('newModeloDescripcion').value = '';
                closeModal('modalAddModelo');
                toastExito(`Modelo "${res.modelo.nombre}" agregado y seleccionado.`);
            } else {
                if (res.errors?.marca_id) { errMarca.textContent  = res.errors.marca_id[0]; errMarca.style.display  = 'block'; }
                if (res.errors?.nombre)   { errNombre.textContent = res.errors.nombre[0];   errNombre.style.display = 'block'; }
            }
        })
        .catch(() => {
            errNombre.textContent = 'Error inesperado, intente de nuevo.';
            errNombre.style.display = 'block';
        });
    });

    document.getElementById('btnGuardarCombustible')?.addEventListener('click', function() {
        const nombre      = document.getElementById('newCombustibleNombre').value.trim();
        const descripcion = document.getElementById('newCombustibleDescripcion').value.trim();
        const errNombre   = document.getElementById('errorCombustibleNombre');
        errNombre.style.display = 'none';

        if (!nombre) { errNombre.textContent = 'El nombre es obligatorio.'; errNombre.style.display = 'block'; return; }

        fetch('/admin/transporte/maestros/bus_tipo_combustibles/store', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ nombre, descripcion }),
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const select = document.getElementById('selectCombustible');
                const option = new Option(res.tipo.nombre, res.tipo.id, true, true);
                select.appendChild(option);
                select.value = res.tipo.id;
                document.getElementById('newCombustibleNombre').value      = '';
                document.getElementById('newCombustibleDescripcion').value = '';
                closeModal('modalAddCombustible');
                toastExito(`"${res.tipo.nombre}" agregado y seleccionado.`);
            } else if (res.errors?.nombre) {
                errNombre.textContent = res.errors.nombre[0];
                errNombre.style.display = 'block';
            }
        })
        .catch(() => {
            errNombre.textContent = 'Error inesperado, intente de nuevo.';
            errNombre.style.display = 'block';
        });
    });

    function mostrarErrorInline(input, msg) {
        limpiarErrorInline(input);
        const container = input.parentElement.parentElement;
        const div = document.createElement('div');
        div.className = 'text-rose-500 text-xs font-semibold mt-1 error-inline';
        div.textContent = msg;
        container.appendChild(div);
    }
    function limpiarErrorInline(input) {
        const container = input.parentElement.parentElement;
        const prev = container.querySelector('.error-inline');
        if (prev) prev.remove();
    }

    function validarNivelTanque() {
        const inputCap = document.getElementById('capacidad_tanque');
        const inputNivel = document.getElementById('nivel_combustible');
        if (!inputNivel) return true;

        const valNivel = inputNivel.value.trim();
        if (!valNivel) {
            limpiarErrorInline(inputNivel);
            return true;
        }

        const cap = parseFloat(inputCap?.value);
        const nivel = parseFloat(valNivel);

        if (isNaN(nivel) || nivel < 0) {
            mostrarErrorInline(inputNivel, 'El nivel de combustible no puede ser negativo.');
            return false;
        }
        if (!isNaN(cap) && cap > 0 && nivel > cap) {
            mostrarErrorInline(inputNivel, `No puede superar la capacidad del tanque (${cap.toFixed(2)} L).`);
            return false;
        }
        if (nivel > 1000) {
            mostrarErrorInline(inputNivel, 'No puede superar 1000 litros.');
            return false;
        }
        limpiarErrorInline(inputNivel);
        return true;
    }

    document.getElementById('capacidad_tanque')?.addEventListener('input', validarNivelTanque);
    document.getElementById('nivel_combustible')?.addEventListener('input', validarNivelTanque);
    document.getElementById('nivel_combustible')?.closest('form')?.addEventListener('submit', function(e) {
        if (!validarNivelTanque()) {
            e.preventDefault();
            document.getElementById('nivel_combustible')?.focus();
        }
    });
    document.addEventListener('DOMContentLoaded', validarNivelTanque);

    let placaTimer = null;
    const inputPlaca = document.querySelector('[name="placa"]');
    const excludeId  = {{ $vehiculo->id_vtr ?? 'null' }};
    if (inputPlaca) {
        inputPlaca.addEventListener('input', function() {
            const val = this.value.trim();
            limpiarErrorInline(this);
            if (!val) return;
            clearTimeout(placaTimer);
            placaTimer = setTimeout(() => {
                const url = `/admin/transporte/maestros/bus_vehiculos/verificar-placa?placa=${encodeURIComponent(val)}`
                    + (excludeId ? `&exclude=${excludeId}` : '');
                fetch(url, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF } })
                    .then(r => r.json())
                    .then(res => {
                        if (res.existe) mostrarErrorInline(inputPlaca, 'Esta placa ya está registrada.');
                    });
            }, 500);
        });
    }
</script>
