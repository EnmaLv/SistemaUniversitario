@php
    $editando = $espacio !== null;
    $sedeActual = old('sed_id', $espacio?->sed_id ?? \App\Support\Sedes\SedeActiva::idParaCrear());
    $estiloCampo = 'background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);';
@endphp
<x-app-layout>

    @include('components.alert')

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

            <a href="{{ route('admin.deportes.espacios.index') }}"
                class="inline-flex items-center gap-2 text-sm font-semibold transition-colors hover:opacity-80"
                style="color:var(--text-muted);">
                <i class="fas fa-arrow-left text-xs"></i>
                Volver a espacios
            </a>

            <div class="mt-2 mb-6">
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">
                    {{ $editando ? 'Editar espacio deportivo' : 'Registrar espacio deportivo' }}
                </h1>
                <p class="mt-1 text-sm" style="color:var(--text-muted);">
                    Registra la instalación, su ubicación y la sede donde estará disponible.
                </p>
            </div>

            @include('admin.deportes.partials.errores')

            <form method="POST"
                action="{{ $editando ? route('admin.deportes.espacios.update', $espacio->id_epd) : route('admin.deportes.espacios.store') }}"
                class="space-y-5 rounded-2xl border p-5 shadow-sm sm:p-6"
                style="background-color:var(--bg-card);border-color:var(--border-color);">
                @csrf
                @if ($editando)
                    @method('PUT')
                @endif

                <div>
                    <label for="nombre_epd" class="mb-2 block text-sm font-bold" style="color:var(--text-main);">
                        Nombre <span class="text-red-600">*</span>
                    </label>
                    <div class="flex items-stretch overflow-hidden rounded-xl border focus-within:ring-2 focus-within:ring-red-500"
                        style="border-color:var(--border-color);">
                        <span class="flex items-center justify-center border-r px-3.5 text-gray-400"
                            style="border-color:var(--border-color);background-color:var(--input-bg);">
                            <i class="fas fa-map-marker-alt text-xs"></i>
                        </span>
                        <input id="nombre_epd" type="text" name="nombre_epd" maxlength="150" required
                            value="{{ old('nombre_epd', $espacio?->nombre_epd) }}"
                            class="w-full border-0 px-3 py-2.5 text-sm focus:outline-none focus:ring-0"
                            style="background-color:var(--input-bg);color:var(--text-main);"
                            placeholder="Ej. Cancha de usos múltiples">
                    </div>
                </div>

                <div>
                    <label for="ubicacion_epd" class="mb-2 block text-sm font-bold" style="color:var(--text-main);">
                        Ubicación
                    </label>
                    <div class="flex items-stretch overflow-hidden rounded-xl border focus-within:ring-2 focus-within:ring-red-500"
                        style="border-color:var(--border-color);">
                        <span class="flex items-center justify-center border-r px-3.5 text-gray-400"
                            style="border-color:var(--border-color);background-color:var(--input-bg);">
                            <i class="fas fa-location-dot text-xs"></i>
                        </span>
                        <input id="ubicacion_epd" type="text" name="ubicacion_epd" maxlength="255"
                            value="{{ old('ubicacion_epd', $espacio?->ubicacion_epd) }}"
                            class="w-full border-0 px-3 py-2.5 text-sm focus:outline-none focus:ring-0"
                            style="background-color:var(--input-bg);color:var(--text-main);"
                            placeholder="Ej. Detrás del edificio administrativo">
                    </div>
                </div>

                <div>
                    <label for="sed_id" class="mb-2 block text-sm font-bold" style="color:var(--text-main);">
                        Sede
                    </label>
                    <div class="flex items-stretch overflow-hidden rounded-xl border focus-within:ring-2 focus-within:ring-red-500"
                        style="border-color:var(--border-color);">
                        <span class="flex items-center justify-center border-r px-3.5 text-gray-400"
                            style="border-color:var(--border-color);background-color:var(--input-bg);">
                            <i class="fas fa-building text-xs"></i>
                        </span>
                        <select id="sed_id" name="sed_id"
                            class="w-full border-0 px-3 py-2.5 text-sm focus:outline-none focus:ring-0"
                            style="background-color:var(--input-bg);color:var(--text-main);"
                            @disabled($sedes->count() <= 1)> 
                            @foreach ($sedes as $sede)
                                <option value="{{ $sede->id_sed }}" @selected((int) $sedeActual === (int) $sede->id_sed)>
                                    {{ $sede->nombre_sed }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if ($sedes->count() <= 1)
                        <input type="hidden" name="sed_id" value="{{ $sedes->first()?->id_sed ?? $sedeActual }}">
                    @endif
                </div>

                <div>
                    <label for="descripcion_epd" class="mb-2 block text-sm font-bold" style="color:var(--text-main);">
                        Descripción
                    </label>
                    <textarea id="descripcion_epd" name="descripcion_epd" rows="4" maxlength="2000"
                        class="w-full rounded-xl border px-3 py-2.5 text-sm"
                        style="{{ $estiloCampo }}"
                        placeholder="Superficie, condiciones, capacidad...">{{ old('descripcion_epd', $espacio?->descripcion_epd) }}</textarea>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t pt-5 sm:flex-row sm:justify-end"
                    style="border-color:var(--border-color);">
                    <a href="{{ route('admin.deportes.espacios.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border px-4 py-2.5 text-sm font-bold transition-all hover:opacity-80"
                        style="border-color:var(--border-color);color:var(--text-main);">
                        Cancelar
                    </a>
                    @canRoute($editando ? 'admin.deportes.espacios.update' : 'admin.deportes.espacios.store')
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 px-5 py-2.5 text-sm font-extrabold text-white shadow-lg transition-all hover:bg-red-900 active:scale-95">
                            <i class="fas fa-save text-xs"></i>
                            Guardar
                        </button>
                    @endcanRoute
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
