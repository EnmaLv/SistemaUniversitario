<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Registrar Mantenimiento
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per ?? auth()->user()->name }}</span> ·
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

                <form action="{{ route('admin.transporte.maestros.bus_mantenimientos.store') }}" method="POST"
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
                                <select name="bus_vehiculo_id"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none">
                                    <option value="">-- Seleccione --</option>
                                    @foreach($vehiculos as $vehiculo)
                                        <option value="{{ $vehiculo->id_vtr }}" {{ old('bus_vehiculo_id') == $vehiculo->id_vtr ? 'selected' : '' }}>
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
                                    <option value="">-- Seleccione --</option>
                                    <option value="preventivo" {{ old('tipo') == 'preventivo' ? 'selected' : '' }}>Preventivo</option>
                                    <option value="correctivo" {{ old('tipo') == 'correctivo' ? 'selected' : '' }}>Correctivo</option>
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
                                    <option value="pendiente"  {{ old('estado', 'pendiente') == 'pendiente'  ? 'selected' : '' }}>Pendiente</option>
                                    <option value="en_proceso" {{ old('estado') == 'en_proceso' ? 'selected' : '' }}>En Proceso</option>
                                    <option value="completado" {{ old('estado') == 'completado' ? 'selected' : '' }}>Completado</option>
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
                                placeholder="Ej: Cambio de aceite y filtros" value="{{ old('titulo') }}"
                                maxlength="150" oninput="this.value=this.value.slice(0,150)">
                        </div>
                        @error('titulo')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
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
                                    value="{{ old('fecha', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}">
                            </div>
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
                                    placeholder="Ej: 150.00" value="{{ old('costo') }}"
                                    min="0" max="9999999"
                                    oninput="this.value=this.value.replace(/[^0-9.]/g,'').slice(0,10)">
                            </div>
                            @error('costo')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                KM al momento del servicio <span class="normal-case font-medium text-gray-400">(opcional)</span>
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-road text-sm"></i></span>
                                <input type="number" name="km_al_servicio" step="0.01"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    placeholder="Ej: 50000.00" value="{{ old('km_al_servicio') }}"
                                    min="0" max="9999999"
                                    oninput="this.value=this.value.replace(/[^0-9.]/g,'').slice(0,10)">
                            </div>
                            @error('km_al_servicio')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Próximo KM de mantenimiento <span class="normal-case font-medium text-gray-400">(opcional)</span>
                            </label>
                            <div class="flex items-center rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="background-color: var(--input-bg); border-color: var(--border-color);">
                                <span class="px-3.5 text-gray-400"><i class="fas fa-tachometer-alt text-sm"></i></span>
                                <input type="number" name="proximo_km" step="0.01"
                                    style="color: var(--text-main);"
                                    class="w-full border-0 bg-transparent pr-3 py-2.5 text-sm font-medium outline-none"
                                    placeholder="Ej: 55000.00" value="{{ old('proximo_km') }}"
                                    min="0" max="9999999"
                                    oninput="this.value=this.value.replace(/[^0-9.]/g,'').slice(0,10)">
                            </div>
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
                                    value="{{ old('proxima_fecha') }}"
                                    min="{{ date('Y-m-d', strtotime('+1 day')) }}">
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
                            placeholder="Detalla el trabajo realizado, piezas cambiadas, observaciones..."
                            maxlength="2000"
                            oninput="this.value=this.value.slice(0,2000); document.getElementById('contadorDesc').textContent=this.value.length">{{ old('descripcion') }}</textarea>
                        <p class="mt-1 text-xs text-gray-400"><span id="contadorDesc">{{ strlen(old('descripcion', '')) }}</span>/2000 caracteres</p>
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
                            <i class="fas fa-check text-xs"></i>
                            <span>Guardar</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('js')
        <script>
            document.querySelector('[name="proxima_fecha"]')?.addEventListener('change', function () {
                const fecha = document.querySelector('[name="fecha"]')?.value;
                const proximaFecha = this.value;
                const group = this.closest('.form-group');
                if (fecha && proximaFecha && proximaFecha <= fecha) {
                    let err = group.querySelector('.error-inline');
                    if (!err) {
                        err = document.createElement('p');
                        err.className = 'mt-1.5 text-xs font-semibold text-rose-500 error-inline';
                        group.appendChild(err);
                    }
                    err.textContent = 'La próxima fecha debe ser posterior a la fecha del servicio.';
                } else {
                    group?.querySelector('.error-inline')?.remove();
                }
            });
        </script>
    @endpush
</x-app-layout>
