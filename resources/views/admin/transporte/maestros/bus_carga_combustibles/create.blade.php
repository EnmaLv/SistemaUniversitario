<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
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

                <form action="{{ route('admin.transporte.maestros.bus_carga_combustibles.store') }}" method="POST"
                    class="p-6 space-y-6 rd-prevent-double-submit">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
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
                                            data-km="{{ $v->km_actual_vtr }}">
                                            {{ $v->placa_vtr }} — {{ $v->modelo->nombre_mov ?? '' }} (KM: {{ number_format($v->km_actual_vtr, 0) }})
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
                                Viaje Asociado
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-route text-sm"></i></span>
                                <select name="bus_viaje_id"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none">
                                    <option value="">-- Seleccione Viaje --</option>
                                    @foreach($viajes as $viaje)
                                        <option value="{{ $viaje->id_vjt }}" {{ old('bus_viaje_id') == $viaje->id_vjt ? 'selected' : '' }}>
                                            #{{ $viaje->id_vjt }} | {{ $viaje->vehiculo->placa_vtr ?? '' }} - {{ $viaje->ruta->nombre_rtr ?? '' }} ({{ $viaje->fecha_inicio_vjt ? $viaje->fecha_inicio_vjt->format('d/m/Y') : 'Prog.' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('bus_viaje_id')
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

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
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

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Boca / Tanque #
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-plug text-sm"></i></span>
                                <input type="number" name="boca_numero" id="inputBocaNumero"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    placeholder="Ej: 1" value="{{ old('boca_numero', 1) }}" min="1" max="10">
                            </div>
                            @error('boca_numero')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                KM al Cargar (Odómetro)
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-tachometer-alt text-sm"></i></span>
                                <input type="number" name="km_al_cargar" id="inputKmCargar" step="0.01"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    placeholder="Ej: 52400.00" value="{{ old('km_al_cargar') }}" min="0" max="9999999"
                                    oninput="this.value=this.value.replace(/[^0-9.]/g,'').slice(0,10)">
                            </div>
                            @error('km_al_cargar')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Litros Cargados
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-fill-drip text-sm"></i></span>
                                <input type="number" name="litros" id="inputLitros" step="0.01"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    placeholder="Ej: 80.50" value="{{ old('litros') }}" min="0.1" max="1000"
                                    oninput="calcularTotalCombustible()">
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

                    <div class="flex justify-end gap-3 pt-4 border-t" style="border-color: var(--border-color);">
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
            function calcularTotalCombustible() {
                const litros = parseFloat(document.getElementById('inputLitros').value) || 0;
                const precio = parseFloat(document.getElementById('inputPrecio').value) || 0;
                document.getElementById('inputTotal').value = (litros * precio).toFixed(2);
            }

            document.getElementById('selectVehiculo')?.addEventListener('change', function () {
                const opt = this.options[this.selectedIndex];
                if (opt && opt.value) {
                    const combId = opt.dataset.combustible;
                    const km = opt.dataset.km;
                    if (combId) {
                        document.getElementById('selectTipoCombustible').value = combId;
                    }
                    if (km && !document.getElementById('inputKmCargar').value) {
                        document.getElementById('inputKmCargar').value = km;
                    }
                }
            });

            calcularTotalCombustible();
        </script>
    @endpush
</x-app-layout>
