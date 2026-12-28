<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Editar Carga de Combustible #{{ $busCargaCombustible->id_ccb }}
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per ?? auth()->user()->name }}</span> ·
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <a href="{{ route('admin.transporte.maestros.bus_carga_combustibles.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border px-5 py-2.5 text-sm font-bold transition-all hover:bg-gray-100 dark:hover:bg-gray-800"
                    style="border-color: var(--border-color); color: var(--text-main);">
                    <i class="fas fa-arrow-left text-xs"></i>
                    <span>Volver</span>
                </a>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b" style="border-color: var(--border-color);">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider" style="color: var(--text-main);">
                        Datos de la Recarga
                    </h2>
                </div>

                <form id="formCargaCombustible" action="{{ route('admin.transporte.maestros.bus_carga_combustibles.update', $busCargaCombustible) }}" method="POST"
                    class="p-6 space-y-6 rd-prevent-double-submit">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Vehículo
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-bus text-sm"></i></span>
                                <select name="bus_vehiculo_id" id="selectVehiculo"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none">
                                    <option value="">-- Seleccione Vehículo --</option>
                                    @foreach($vehiculos as $v)
                                        <option value="{{ $v->id_vtr }}"
                                            data-combustible="{{ $v->tcb_id }}"
                                            data-km="{{ (float) ($v->km_actual_vtr ?? 0) }}"
                                            data-capacidad="{{ (float) ($v->capacidad_tanque_litros_vtr ?? 0) }}"
                                            data-nivel="{{ (float) ($v->nivel_combustible_actual_vtr ?? 0) }}"
                                            data-consumo-urbano="{{ (float) ($v->consumo_urbano_vtr ?? 0) }}"
                                            data-consumo-carretera="{{ (float) ($v->consumo_carretera_vtr ?? 0) }}"
                                            {{ old('bus_vehiculo_id', $busCargaCombustible->vtr_id) == $v->id_vtr ? 'selected' : '' }}>
                                            {{ $v->placa_vtr }} — {{ $v->modelo->nombre_mov ?? '' }} ({{ number_format((float) $v->nivel_combustible_actual_vtr, 2) }} / {{ number_format((float) $v->capacidad_tanque_litros_vtr, 2) }} L)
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
                                Tipo de Combustible
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-gas-pump text-sm"></i></span>
                                <select name="bus_tipo_combustible_id" id="selectTipoCombustible"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none">
                                    <option value="">-- Seleccione Tipo --</option>
                                    @foreach($tipos as $tipo)
                                        <option value="{{ $tipo->id_tcb }}"
                                            {{ old('bus_tipo_combustible_id', $busCargaCombustible->tcb_id) == $tipo->id_tcb ? 'selected' : '' }}>
                                            {{ $tipo->nombre_tcb }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('bus_tipo_combustible_id')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div id="panelTanque" class="hidden rounded-2xl border p-4 space-y-2"
                        style="background-color: var(--input-bg); border-color: var(--border-color);">
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-xs">
                            <div class="rounded-xl border p-3" style="border-color: var(--border-color);">
                                <span class="block text-[10px] font-bold uppercase text-gray-400">Tanque actual</span>
                                <span id="statNivelActual" class="text-sm font-extrabold" style="color: var(--text-main);">0.00 / 0.00 L</span>
                            </div>
                            <div class="rounded-xl border p-3" style="border-color: var(--border-color);">
                                <span class="block text-[10px] font-bold uppercase text-gray-400">Máximo permitido en esta carga</span>
                                <span id="statMaxCargable" class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400">0.00 L</span>
                            </div>
                            <div class="rounded-xl border p-3" style="border-color: var(--border-color);">
                                <span class="block text-[10px] font-bold uppercase text-gray-400">KM actual del vehículo</span>
                                <span id="statKmVehiculo" class="text-sm font-extrabold text-red-700 dark:text-red-400">0.00 km</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Fecha de Carga
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-calendar-alt text-sm"></i></span>
                                <input type="date" name="fecha"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    value="{{ old('fecha', $busCargaCombustible->fecha_ccb ? $busCargaCombustible->fecha_ccb->format('Y-m-d') : date('Y-m-d')) }}"
                                    max="{{ date('Y-m-d') }}">
                            </div>
                            @error('fecha')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                KM al Llegar (Odómetro)
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-tachometer-alt text-sm"></i></span>
                                <input type="number" name="km_al_cargar" id="inputKmCargar" step="0.01"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    value="{{ old('km_al_cargar', $busCargaCombustible->km_al_cargar_ccb) }}" min="0" max="9999999"
                                    oninput="this.value=this.value.replace(/[^0-9.]/g,'').slice(0,10); validarEdicionTanque();">
                            </div>
                            @error('km_al_cargar')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div class="form-group">
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Litros Cargados
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-fill-drip text-sm"></i></span>
                                <input type="number" name="litros" id="inputLitros" step="0.01"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    value="{{ old('litros', $busCargaCombustible->litros_ccb) }}" min="0.01" max="1000"
                                    oninput="calcularTotalCombustible(); validarEdicionTanque();">
                            </div>
                            @error('litros')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Precio por Litro ($)
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-dollar-sign text-sm"></i></span>
                                <input type="number" name="precio_litros" id="inputPrecio" step="0.01"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    value="{{ old('precio_litros', $busCargaCombustible->precio_litro_ccb) }}" min="0.01" max="999999"
                                    oninput="calcularTotalCombustible()">
                            </div>
                            @error('precio_litros')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Total a Pagar ($) <span class="normal-case font-medium text-gray-400">(auto)</span>
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-receipt text-sm"></i></span>
                                <input type="number" id="inputTotal" step="0.01"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-extrabold text-red-700 dark:text-red-400 outline-none cursor-not-allowed"
                                    value="{{ old('total', $busCargaCombustible->total_ccb) }}" readonly>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Observaciones <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <textarea name="observaciones" rows="3"
                            style="background-color: var(--input-bg); border-color: var(--border-color); color: var(--text-main); resize: none;"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-red-500 transition-all"
                            placeholder="Estación de servicio, número de factura o ticket..."
                            maxlength="2000"
                            oninput="this.value=this.value.slice(0,2000); document.getElementById('contadorObs').textContent=this.value.length">{{ old('observaciones', $busCargaCombustible->observaciones_ccb) }}</textarea>
                        <p class="mt-1 text-xs text-gray-400"><span id="contadorObs">{{ strlen($busCargaCombustible->observaciones_ccb ?? '') }}</span>/2000 caracteres</p>
                        @error('observaciones')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-4 border-t" style="border-color: var(--border-color);">
                        <a href="{{ route('admin.transporte.maestros.bus_carga_combustibles.index') }}"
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
            const vehiculoOriginalId = "{{ $busCargaCombustible->vtr_id }}";
            const litrosOriginales = {{ (float) $busCargaCombustible->litros_ccb }};
            const kmOriginal = {{ (float) $busCargaCombustible->km_al_cargar_ccb }};

            function setInlineError(input, msg) {
                const group = input?.closest('.form-group');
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

            function calcularTotalCombustible() {
                const litros = parseFloat(document.getElementById('inputLitros').value) || 0;
                const precio = parseFloat(document.getElementById('inputPrecio').value) || 0;
                document.getElementById('inputTotal').value = (litros * precio).toFixed(2);
            }

            function validarEdicionTanque() {
                const select = document.getElementById('selectVehiculo');
                const opt = select?.options?.[select.selectedIndex];
                const panel = document.getElementById('panelTanque');
                const inputKm = document.getElementById('inputKmCargar');
                const inputLitros = document.getElementById('inputLitros');

                if (!opt || !opt.value) {
                    panel?.classList.add('hidden');
                    return true;
                }

                panel?.classList.remove('hidden');

                const kmActual = parseFloat(opt.dataset.km || '0');
                const capacidad = parseFloat(opt.dataset.capacidad || '0');
                const nivelActual = parseFloat(opt.dataset.nivel || '0');
                const mismoVehiculo = opt.value === vehiculoOriginalId;

                const minKm = mismoVehiculo ? Math.min(kmActual, kmOriginal) : kmActual;
                const nivelSinEsta = mismoVehiculo ? Math.max(0, nivelActual - litrosOriginales) : nivelActual;
                const maxCargable = Math.max(0, Math.round((capacidad - nivelSinEsta) * 100) / 100);

                document.getElementById('statNivelActual').textContent = `${nivelActual.toFixed(2)} / ${capacidad.toFixed(2)} L`;
                document.getElementById('statMaxCargable').textContent = `${maxCargable.toFixed(2)} L`;
                document.getElementById('statKmVehiculo').textContent = `${kmActual.toFixed(2)} km`;

                let valido = true;
                const kmVal = inputKm?.value !== '' ? parseFloat(inputKm.value) : null;
                const litVal = inputLitros?.value !== '' ? parseFloat(inputLitros.value) : null;

                if (kmVal !== null && kmVal < minKm) {
                    setInlineError(inputKm, `El KM al llegar no puede ser menor a ${minKm.toFixed(2)} km.`);
                    valido = false;
                } else {
                    setInlineError(inputKm, '');
                }

                if (litVal !== null && litVal > maxCargable + 0.001) {
                    setInlineError(inputLitros, `Supera el espacio disponible en el tanque (máximo ${maxCargable.toFixed(2)} L).`);
                    valido = false;
                } else {
                    setInlineError(inputLitros, '');
                }

                return valido;
            }

            document.getElementById('selectVehiculo')?.addEventListener('change', function () {
                const opt = this.options[this.selectedIndex];
                if (opt && opt.value && opt.dataset.combustible) {
                    document.getElementById('selectTipoCombustible').value = opt.dataset.combustible;
                }
                validarEdicionTanque();
            });

            document.getElementById('formCargaCombustible')?.addEventListener('submit', function (e) {
                if (!validarEdicionTanque()) {
                    e.preventDefault();
                }
            });

            calcularTotalCombustible();
            validarEdicionTanque();
        </script>
    @endpush
</x-app-layout>
