<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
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

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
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

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Vehículo
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-bus text-sm"></i></span>
                                <select name="bus_vehiculo_id"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none">
                                    <option value="">-- Seleccione --</option>
                                    @foreach($vehiculos as $vehiculo)
                                        <option value="{{ $vehiculo->id_vtr }}"
                                            data-km-actual="{{ (float) ($vehiculo->km_actual_vtr ?? 0) }}"
                                            data-km-proximo="{{ $vehiculo->km_proximo_mantenimiento_vtr !== null ? (float) $vehiculo->km_proximo_mantenimiento_vtr : '' }}"
                                            data-estado="{{ $vehiculo->estado_operativo_vtr }}"
                                            {{ old('bus_vehiculo_id', $busMantenimiento->vtr_id) == $vehiculo->id_vtr ? 'selected' : '' }}>
                                            {{ $vehiculo->placa_vtr }} — {{ $vehiculo->modelo->nombre_mov ?? '' }}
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
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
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
                                Estado
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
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

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Título
                        </label>
                        <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="background-color: var(--input-bg); border-color: var(--border-color);">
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

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Fecha del Servicio
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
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
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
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

                        <div class="form-group">
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                KM al momento del servicio <span class="normal-case font-medium text-gray-400">(opcional)</span>
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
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

                        <div class="form-group">
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                KM al llegar <span class="normal-case font-medium text-gray-400">(opcional)</span>
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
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
                        <div class="form-group">
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Próximo KM de mantenimiento <span class="normal-case font-medium text-gray-400">(opcional)</span>
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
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

                        <div class="form-group">
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Próxima Fecha de mantenimiento <span class="normal-case font-medium text-gray-400">(opcional)</span>
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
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
                            style="background-color: var(--input-bg); border-color: var(--border-color); color: var(--text-main); resize: none;"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-medium outline-none focus:ring-2 focus:ring-red-500 transition-all"
                            maxlength="2000"
                            oninput="this.value=this.value.slice(0,2000); document.getElementById('contadorDesc').textContent=this.value.length">{{ old('descripcion', $busMantenimiento->getRawOriginal('descripcion_mnv')) }}</textarea>
                        <p class="mt-1 text-xs text-gray-400"><span id="contadorDesc">{{ strlen($busMantenimiento->getRawOriginal('descripcion_mnv') ?? '') }}</span>/2000 caracteres</p>
                        @error('descripcion')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t" style="border-color: var(--border-color);">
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
            (function () {
                const selectVehiculo = document.querySelector('[name="bus_vehiculo_id"]');
                const inputFecha = document.querySelector('[name="fecha"]');
                const inputProximaFecha = document.querySelector('[name="proxima_fecha"]');
                const inputKmServicio = document.querySelector('[name="km_al_servicio"]');
                const inputKmLlegar = document.querySelector('[name="km_al_llegar"]');
                const inputProximoKm = document.querySelector('[name="proximo_km"]');
                const infoKm = document.getElementById('infoKmVehiculo');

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
