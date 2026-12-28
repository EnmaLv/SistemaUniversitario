<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Registrar Carga de Combustible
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

                <form id="formCargaCombustible" action="{{ route('admin.transporte.maestros.bus_carga_combustibles.store') }}" method="POST"
                    class="p-6 space-y-6 rd-prevent-double-submit">
                    @csrf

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
                                        <option value="{{ $v->id_vtr }}" {{ old('bus_vehiculo_id') == $v->id_vtr ? 'selected' : '' }}
                                            data-combustible="{{ $v->tcb_id }}"
                                            data-km="{{ (float) ($v->km_actual_vtr ?? 0) }}"
                                            data-capacidad="{{ (float) ($v->capacidad_tanque_litros_vtr ?? 0) }}"
                                            data-nivel="{{ (float) ($v->nivel_combustible_actual_vtr ?? 0) }}"
                                            data-consumo-urbano="{{ (float) ($v->consumo_urbano_vtr ?? 0) }}"
                                            data-consumo-carretera="{{ (float) ($v->consumo_carretera_vtr ?? 0) }}">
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
                                        <option value="{{ $tipo->id_tcb }}" {{ old('bus_tipo_combustible_id') == $tipo->id_tcb ? 'selected' : '' }}>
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

                    {{-- Panel de estado real del tanque --}}
                    <div id="panelTanque" class="hidden rounded-2xl border p-4 space-y-3"
                        style="background-color: var(--input-bg); border-color: var(--border-color);">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider" style="color: var(--text-main);">
                                <i class="fas fa-gas-pump text-red-700"></i>
                                <span>Estado del Tanque y Estimación de Traslado</span>
                            </div>
                            <button type="button" id="btnLlenarMax"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-red-800/10 hover:bg-red-800/20 px-3 py-1 text-xs font-bold text-red-700 dark:text-red-400 transition-all">
                                <i class="fas fa-fill-drip"></i>
                                <span>Llenar al máximo</span>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                            <div class="rounded-xl border p-3" style="border-color: var(--border-color);">
                                <span class="block text-[10px] font-bold uppercase text-gray-400">En tanque actual</span>
                                <span id="statNivelActual" class="text-sm font-extrabold" style="color: var(--text-main);">0.00 / 0.00 L</span>
                            </div>
                            <div class="rounded-xl border p-3" style="border-color: var(--border-color);">
                                <span class="block text-[10px] font-bold uppercase text-gray-400">Máximo a cargar</span>
                                <span id="statMaxCargable" class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400">0.00 L</span>
                            </div>
                            <div class="rounded-xl border p-3" style="border-color: var(--border-color);">
                                <span class="block text-[10px] font-bold uppercase text-gray-400">Consumo traslado</span>
                                <span id="statConsumoTraslado" class="text-sm font-extrabold text-amber-600 dark:text-amber-400">0.00 L (0 km)</span>
                            </div>
                            <div class="rounded-xl border p-3" style="border-color: var(--border-color);">
                                <span class="block text-[10px] font-bold uppercase text-gray-400">Nivel al llegar a univ.</span>
                                <span id="statNivelFinal" class="text-sm font-extrabold text-red-700 dark:text-red-400">0.00 L</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <div class="flex-1 h-2 rounded-full bg-gray-200 dark:bg-gray-800 overflow-hidden">
                                <div id="barraTanque" class="h-full rounded-full bg-emerald-500 transition-all duration-300" style="width: 0%;"></div>
                            </div>
                            <span id="textoPorcentajeTanque" class="text-xs font-bold text-gray-500 dark:text-gray-400 min-w-[42px] text-right">0%</span>
                        </div>
                        <p id="detalleCalculoTanque" class="text-[11px] text-gray-500 dark:text-gray-400"></p>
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
                                    value="{{ old('fecha', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}">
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
                                    placeholder="Ej: 52406.00" value="{{ old('km_al_cargar') }}" min="0" max="9999999"
                                    oninput="this.value=this.value.replace(/[^0-9.]/g,'').slice(0,10); actualizarSimulacionTanque();">
                            </div>
                            <p class="mt-1 text-[11px] text-gray-400">Odómetro al regresar de la bomba a la universidad (descuenta el consumo del traslado).</p>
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
                                    placeholder="Ej: 10.00" value="{{ old('litros') }}" min="0.01" max="1000"
                                    oninput="calcularTotalCombustible(); actualizarSimulacionTanque();">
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
                                    placeholder="Ej: 0.50" value="{{ old('precio_litros', 0.50) }}" min="0.01" max="999999"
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
                                    value="{{ old('total', 0) }}" readonly>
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
                            oninput="this.value=this.value.slice(0,2000); document.getElementById('contadorObs').textContent=this.value.length">{{ old('observaciones') }}</textarea>
                        <p class="mt-1 text-xs text-gray-400"><span id="contadorObs">{{ strlen(old('observaciones', '')) }}</span>/2000 caracteres</p>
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
                            <i class="fas fa-check text-xs"></i>
                            <span>Guardar Carga</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('js')
        <script>
            let ultimoMaxCargable = 0;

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

            function actualizarSimulacionTanque() {
                const select = document.getElementById('selectVehiculo');
                const opt = select?.options?.[select.selectedIndex];
                const panel = document.getElementById('panelTanque');
                const inputKm = document.getElementById('inputKmCargar');
                const inputLitros = document.getElementById('inputLitros');

                if (!opt || !opt.value) {
                    panel?.classList.add('hidden');
                    setInlineError(inputKm, '');
                    setInlineError(inputLitros, '');
                    return true;
                }

                panel?.classList.remove('hidden');

                const kmActual = parseFloat(opt.dataset.km || '0');
                const capacidad = parseFloat(opt.dataset.capacidad || '0');
                const nivelActual = parseFloat(opt.dataset.nivel || '0');
                const consumoUrb = parseFloat(opt.dataset.consumoUrbano || '0');
                const consumoCar = parseFloat(opt.dataset.consumoCarretera || '0');
                const consumoKm = consumoUrb > 0 ? consumoUrb : consumoCar;

                const kmLlegar = inputKm?.value !== '' ? parseFloat(inputKm.value) : kmActual;
                const litros = inputLitros?.value !== '' ? parseFloat(inputLitros.value) : 0;

                let valido = true;
                if (inputKm?.value !== '' && kmLlegar < kmActual) {
                    setInlineError(inputKm, `El KM al llegar no puede ser menor al kilometraje actual del vehículo (${kmActual.toFixed(2)} km).`);
                    valido = false;
                } else {
                    setInlineError(inputKm, '');
                }

                const distancia = Math.max(0, kmLlegar - kmActual);
                const consumoTraslado = Math.round(distancia * consumoKm * 100) / 100;
                const consumoIda = consumoTraslado / 2;
                const consumoVuelta = consumoTraslado / 2;
                const nivelEnBomba = Math.max(0, nivelActual - consumoIda);
                const maxCargable = Math.max(0, Math.round((capacidad - nivelEnBomba) * 100) / 100);
                ultimoMaxCargable = maxCargable;

                if (inputLitros) {
                    inputLitros.max = maxCargable.toFixed(2);
                }

                if (inputLitros?.value !== '' && litros > maxCargable + 0.001) {
                    setInlineError(inputLitros, `No puede cargar más de ${maxCargable.toFixed(2)} L (capacidad ${capacidad.toFixed(2)} L).`);
                    valido = false;
                } else {
                    setInlineError(inputLitros, '');
                }

                const nivelTrasCarga = Math.min(capacidad, nivelEnBomba + Math.max(0, litros));
                const nivelFinal = Math.max(0, Math.round((nivelTrasCarga - consumoVuelta) * 100) / 100);
                const pct = capacidad > 0 ? Math.min(100, Math.max(0, (nivelFinal / capacidad) * 100)) : 0;

                document.getElementById('statNivelActual').textContent = `${nivelActual.toFixed(2)} / ${capacidad.toFixed(2)} L`;
                document.getElementById('statMaxCargable').textContent = `${maxCargable.toFixed(2)} L`;
                document.getElementById('statConsumoTraslado').textContent = `${consumoTraslado.toFixed(2)} L (${distancia.toFixed(1)} km)`;
                document.getElementById('statNivelFinal').textContent = `${nivelFinal.toFixed(2)} L`;

                const barra = document.getElementById('barraTanque');
                barra.style.width = pct + '%';
                barra.classList.remove('bg-emerald-500', 'bg-amber-500', 'bg-rose-500');
                if (pct < 20) barra.classList.add('bg-rose-500');
                else if (pct < 50) barra.classList.add('bg-amber-500');
                else barra.classList.add('bg-emerald-500');
                document.getElementById('textoPorcentajeTanque').textContent = `${Math.round(pct)}%`;

                document.getElementById('detalleCalculoTanque').textContent = distancia > 0
                    ? `Cálculo: salió con ${nivelActual.toFixed(2)} L − ${consumoIda.toFixed(2)} L (ida) = ${nivelEnBomba.toFixed(2)} L en bomba + ${Math.max(0, litros).toFixed(2)} L cargados − ${consumoVuelta.toFixed(2)} L (regreso) = ${nivelFinal.toFixed(2)} L al llegar (${consumoKm.toFixed(3)} L/km).`
                    : `Tanque actual ${nivelActual.toFixed(2)} L de ${capacidad.toFixed(2)} L. Si el vehículo recorrió distancia hacia/desde la bomba, actualiza "KM al Llegar" para descontar el consumo del traslado.`;

                return valido;
            }

            document.getElementById('selectVehiculo')?.addEventListener('change', function () {
                const opt = this.options[this.selectedIndex];
                if (opt && opt.value) {
                    const combId = opt.dataset.combustible;
                    const km = opt.dataset.km;
                    if (combId) {
                        document.getElementById('selectTipoCombustible').value = combId;
                    }
                    if (km) {
                        document.getElementById('inputKmCargar').value = parseFloat(km).toFixed(2);
                    }
                }
                actualizarSimulacionTanque();
            });

            document.getElementById('btnLlenarMax')?.addEventListener('click', function () {
                const inputLitros = document.getElementById('inputLitros');
                if (inputLitros && ultimoMaxCargable > 0) {
                    inputLitros.value = ultimoMaxCargable.toFixed(2);
                    calcularTotalCombustible();
                    actualizarSimulacionTanque();
                }
            });

            document.getElementById('formCargaCombustible')?.addEventListener('submit', function (e) {
                if (!actualizarSimulacionTanque()) {
                    e.preventDefault();
                }
            });

            calcularTotalCombustible();
            actualizarSimulacionTanque();
        </script>
    @endpush
</x-app-layout>
