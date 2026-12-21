<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex items-center justify-between gap-4">
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                    Editar Taller: {{ $taller->nombre_acb }}
                </h1>
                <a href="{{ route('admin.psicologia.maestros.talleres.show', $taller->id_acb) }}"
                    class="px-4 py-2 rounded-xl border text-xs font-bold"
                    style="border-color: var(--border-color); color: var(--text-main);">
                    <i class="fas fa-arrow-left mr-1"></i> Volver
                </a>
            </div>

            <form method="POST" action="{{ route('admin.psicologia.maestros.talleres.update', $taller->id_acb) }}"
                x-data="{ alcance: '{{ old('alcance_acb', $taller->alcance_acb) }}' }"
                style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-6 space-y-5 shadow-sm">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tipo de Actividad</label>
                        <select name="tab_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                            <option value="">Taller / Charla General</option>
                            @foreach ($tipos as $tipo)
                                <option value="{{ $tipo->id_tab }}" {{ old('tab_id', $taller->tab_id) == $tipo->id_tab ? 'selected' : '' }}>{{ $tipo->nombre_tab }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Modalidad</label>
                        <select name="alcance_acb" x-model="alcance" required
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                            <option value="todos">Público (con anuncio y pre-registro)</option>
                            <option value="programa_seccion">Segmentado por PNF / Sección</option>
                            <option value="interno">Interno (sin anuncio)</option>
                        </select>
                    </div>
                </div>

                <div x-show="alcance === 'programa_seccion'" x-transition class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-xl border bg-gray-50/50 dark:bg-black/20" style="border-color: var(--border-color);">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">PNF Destino</label>
                        <select name="prg_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                            <option value="">Selecciona PNF...</option>
                            @foreach ($programas as $prog)
                                <option value="{{ $prog->id_prg }}" {{ old('prg_id', $taller->prg_id) == $prog->id_prg ? 'selected' : '' }}>{{ $prog->nombre_prg }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Sección / Trayecto</label>
                        <input type="text" name="seccion_acb" value="{{ old('seccion_acb', $taller->seccion_acb) }}"
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Título del Taller o Charla</label>
                    <input type="text" name="nombre_acb" value="{{ old('nombre_acb', $taller->nombre_acb) }}" required
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Descripción</label>
                    <textarea name="descripcion_acb" rows="3"
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border p-3.5 text-sm">{{ old('descripcion_acb', $taller->descripcion_acb) }}</textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Lugar</label>
                        <input type="text" name="lugar_acb" value="{{ old('lugar_acb', $taller->lugar_acb) }}" required
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Sede</label>
                        <select name="sed_id" required style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                            @foreach ($sedes as $sede)
                                <option value="{{ $sede->id_sed }}" {{ old('sed_id', $taller->sed_id) == $sede->id_sed ? 'selected' : '' }}>{{ $sede->nombre_sed }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Frecuencia</label>
                        <select name="tipo_acb" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                            <option value="esporadica" {{ old('tipo_acb', $taller->tipo_acb) === 'esporadica' ? 'selected' : '' }}>Sesión única</option>
                            <option value="recurrente" {{ old('tipo_acb', $taller->tipo_acb) === 'recurrente' ? 'selected' : '' }}>Recurrente</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Fecha Inicio</label>
                        <input type="date" name="fecha_inicio_acb" value="{{ old('fecha_inicio_acb', $taller->fecha_inicio_acb) }}" required
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Fecha Fin</label>
                        <input type="date" name="fecha_fin_acb" value="{{ old('fecha_fin_acb', $taller->fecha_fin_acb) }}"
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Hora Inicio</label>
                        <input type="time" name="hora_inicio_bab"
                            value="{{ old('hora_inicio_bab', $taller->bloque ? \Carbon\Carbon::parse($taller->bloque->hora_inicio_bab)->format('H:i') : '09:00') }}" required
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Hora Fin</label>
                        <input type="time" name="hora_fin_bab"
                            value="{{ old('hora_fin_bab', $taller->bloque ? \Carbon\Carbon::parse($taller->bloque->hora_fin_bab)->format('H:i') : '11:00') }}" required
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Cupo Máximo</label>
                        <input type="number" name="cupo_maximo_bab" min="1" value="{{ old('cupo_maximo_bab', optional($taller->bloque)->cupo_maximo_bab) }}"
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm">
                    </div>
                </div>

                <div x-show="alcance !== 'interno'" x-transition class="space-y-2.5 pt-2">
                    <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
                        <input type="checkbox" name="crear_publicacion" value="1" {{ $taller->publicacion ? 'checked' : '' }} class="rounded border-gray-300 text-red-800 focus:ring-red-800">
                        <span>Mantener anuncio activo en el Mural</span>
                    </label>
                    <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
                        <input type="checkbox" name="con_inscripcion_acb" value="1" {{ $taller->con_inscripcion_acb ? 'checked' : '' }} class="rounded border-gray-300 text-red-800 focus:ring-red-800">
                        <span>Permitir pre-registro en línea</span>
                    </label>
                    <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
                        <input type="checkbox" name="publicar_homepage_acb" value="1" {{ $taller->publicar_homepage_acb ? 'checked' : '' }} class="rounded border-gray-300 text-red-800 focus:ring-red-800">
                        <span>Mostrar en Homepage público</span>
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t" style="border-color: var(--border-color);">
                    <a href="{{ route('admin.psicologia.maestros.talleres.show', $taller->id_acb) }}"
                        class="px-5 py-2.5 rounded-xl border text-xs font-bold"
                        style="border-color: var(--border-color); color: var(--text-main);">Cancelar</a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs sm:text-sm font-extrabold shadow-md">
                        <i class="fas fa-save mr-1"></i> Actualizar Taller
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
