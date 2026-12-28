@php
    $titulo = $titulo ?? 'Crear producto';
    $metodo = $metodo ?? 'POST';
    $rutaVolver = $rutaVolver ?? url()->previous();
    $categorias = $categorias ?? [];
    $unidades = $unidades ?? [];
    $envases = $envases ?? [];
    $esMedicamento = $esMedicamento ?? false;
    $modelo = $modelo ?? null;

    $unidadesPorPresentacion = old('unidades_presentacion_pdt', optional($modelo)->unidades_presentacion_pdt ?? 1);
    $presentacionDispensacion = old('presentacion_dispensacion_pdt', optional($modelo)->presentacion_dispensacion_pdt);
@endphp

<div style="background-color: var(--bg-card); border-color: var(--border-color);"
    class="rounded-2xl border shadow-sm p-4 sm:p-6 mb-8">

    <form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="rd-prevent-double-submit">
        @csrf
        @if ($metodo !== 'POST')
            @method($metodo)
        @endif

        <input type="hidden" name="from" value="{{ request('from') }}">
        <input type="hidden" name="tipo" value="{{ $esMedicamento ? 'medicamento' : 'alimento' }}">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-6">
            <div class="lg:col-span-9 flex flex-col gap-6">

                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mb-4">
                    <div class="md:col-span-3">
                        <label class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5">
                            Código
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden opacity-60"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-barcode text-sm"></i>
                            </span>
                            <input type="text" value="{{ optional($modelo)->codigo_pdt ?? 'Automático' }}" disabled
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none">
                        </div>
                        @error('codigo')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-4">
                        <div class="flex justify-between items-end mb-1.5">
                            <label class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400">
                                Categoría
                            </label>
                            @canRoute('admin.maestros.categorias.store')
                                <a href="{{ route('admin.maestros.categorias.index') }}"
                                    class="text-[10px] font-bold transition-colors text-red-700 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300">
                                    + Nueva
                                </a>
                            @endcanRoute
                        </div>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-tags text-sm"></i>
                            </span>
                            <select id="categoria_id" name="categoria_id"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                <option value="" selected disabled>Seleccione...</option>
                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria->id_cap }}"
                                        {{ old('categoria_id', optional($modelo)->cap_id ?? request('categoria_id')) == $categoria->id_cap ? 'selected' : '' }}>
                                        {{ $categoria->nombre_cap }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('categoria_id')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-5">
                        <label class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5">
                            Nombre del producto
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-tag text-sm"></i>
                            </span>
                            <input type="text" name="nombre" placeholder="Ej: Paracetamol 500mg"
                                value="{{ old('nombre', optional($modelo)->nombre_pdt) }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('nombre')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if ($esMedicamento)
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mb-4">
                        <div class="md:col-span-3 min-w-0">
                            <label
                                class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5">
                                Unidad base del producto
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                                style="border-color: var(--border-color);">
                                <span
                                    class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-balance-scale text-sm"></i>
                                </span>
                                <select name="unidad_id" id="unidad_id"
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                    <option value="" selected disabled>Seleccione...</option>
                                    @foreach ($unidades as $unidad)
                                        <option value="{{ $unidad->id_unm }}"
                                            data-abreviatura="{{ $unidad->abreviatura_unm }}"
                                            {{ old('unidad_id', optional($modelo)->unm_id) == $unidad->id_unm ? 'selected' : '' }}>
                                            {{ $unidad->nombre_unm }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('unidad_id')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-3 min-w-0">
                            <label
                                class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5">
                                Presentación de compra
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                                style="border-color: var(--border-color);">
                                <span
                                    class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-box text-sm"></i>
                                </span>
                                <select name="presentacion_id"
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                    <option value="" selected disabled>Seleccione...</option>
                                    @foreach ($envases as $envase)
                                        <option value="{{ $envase->id_enp }}"
                                            {{ old('presentacion_id', optional($modelo)->enp_id) == $envase->id_enp ? 'selected' : '' }}>
                                            {{ $envase->nombre_enp }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('presentacion_id')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-3 min-w-0">
                            <label
                                class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5">
                                Unidades por envase
                                <span class="help-tip" tabindex="0">
                                    !
                                    <span class="help-popup">
                                        ¿Cuántas unidades base trae 1 envase?<br>
                                        Ej: Caja x100 = 100 · Frasco 120ml = 120 · Saco 1kg = 1000
                                    </span>
                                </span>
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                                style="border-color: var(--border-color);">
                                <span
                                    class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-layer-group text-sm"></i>
                                </span>
                                <input type="number" name="unidades_presentacion_pdt" min="0.001" step="0.001"
                                    placeholder="Ej: 100" value="{{ $unidadesPorPresentacion }}"
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                            </div>
                            @error('unidades_presentacion_pdt')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-3 min-w-0">
                            <label
                                class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5">
                                Forma de dispensar
                                <span class="help-tip" tabindex="0">
                                    !
                                    <span class="help-popup">
                                        El doctor escribirá la cantidad en esta unidad.<br>
                                        Si es cucharada/cucharadita, el sistema le pedirá los ml por cucharada al
                                        momento de la receta.
                                    </span>
                                </span>
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                                style="border-color: var(--border-color);">
                                <span
                                    class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-pills text-sm"></i>
                                </span>
                                <select name="presentacion_dispensacion_pdt" id="presentacion_dispensacion_pdt"
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                    <option value="" {{ !$presentacionDispensacion ? 'selected' : '' }}>
                                        Seleccione...</option>
                                    <option value="pastilla"
                                        {{ $presentacionDispensacion == 'pastilla' ? 'selected' : '' }}>Pastilla
                                    </option>
                                    <option value="cápsula"
                                        {{ $presentacionDispensacion == 'cápsula' ? 'selected' : '' }}>Cápsula
                                    </option>
                                    <option value="tableta"
                                        {{ $presentacionDispensacion == 'tableta' ? 'selected' : '' }}>Tableta
                                    </option>
                                    <option value="cucharada"
                                        {{ $presentacionDispensacion == 'cucharada' ? 'selected' : '' }}>Cucharada (15
                                        ml)</option>
                                    <option value="cucharadita"
                                        {{ $presentacionDispensacion == 'cucharadita' ? 'selected' : '' }}>Cucharadita
                                        (5 ml)</option>
                                    <option value="ml"
                                        {{ $presentacionDispensacion == 'ml' ? 'selected' : '' }}>
                                        Mililitro (ml)</option>
                                </select>
                            </div>
                            @error('presentacion_dispensacion_pdt')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mb-4">

                        <div class="md:col-span-6 min-w-0">
                            <label
                                class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5">
                                Unidad de medida
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                                style="border-color: var(--border-color);">
                                <span
                                    class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-balance-scale text-sm"></i>
                                </span>
                                <select name="unidad_id" id="unidad_id"
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                    <option value="" selected disabled>Seleccione...</option>
                                    @foreach ($unidades as $unidad)
                                        <option value="{{ $unidad->id_unm }}"
                                            data-abreviatura="{{ $unidad->abreviatura_unm }}"
                                            {{ old('unidad_id', optional($modelo)->unm_id) == $unidad->id_unm ? 'selected' : '' }}>
                                            {{ $unidad->nombre_unm }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('unidad_id')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-6 min-w-0">
                            <label
                                class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5"
                                id="label-peso">
                                Peso / Contenido
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                                style="border-color: var(--border-color);">
                                <span
                                    class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-weight text-sm"></i>
                                </span>
                                <input type="number" name="peso_contenido_pdt" min="0" step="0.01"
                                    placeholder="0.00"
                                    value="{{ old('peso_contenido_pdt', optional($modelo)->peso_contenido_pdt) }}"
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                            </div>
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                Ej: harina 1000 (g) · mantequilla 500 (g)
                            </p>
                            @error('peso_contenido_pdt')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5">
                            Precio base (USD)
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r font-bold text-sm"
                                style="border-color: var(--border-color);">
                                $
                            </span>
                            <input type="number" name="costo_usd_ppr" min="0" step="0.01" placeholder="0.00"
                                value="{{ old('costo_usd_ppr', optional(optional($modelo)->precioProducto)->costo_usd_ppr ?? optional(optional($modelo)->precioProducto)->precio_usd_ppr) }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                            {{ $esMedicamento ? 'Costo de compra de un envase (caja, frasco…), en dólares.' : 'Costo de compra por kilo o litro (o por unidad si se cuenta por piezas), en dólares. Compras lo trae solo.' }}
                        </p>
                        @error('costo_usd_ppr')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5">
                            Stock mínimo
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-arrow-down text-sm"></i>
                            </span>
                            <input type="number" name="stock_minimo_pdt" min="0" placeholder="Ej: 10"
                                value="{{ old('stock_minimo_pdt', optional($modelo)->stock_minimo_pdt ? intval($modelo->stock_minimo_pdt) : '') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('stock_minimo_pdt')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5">
                            Stock máximo
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-arrow-up text-sm"></i>
                            </span>
                            <input type="number" name="stock_maximo_pdt" min="0" placeholder="Ej: 100"
                                value="{{ old('stock_maximo_pdt', optional($modelo)->stock_maximo_pdt ? intval($modelo->stock_maximo_pdt) : '') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('stock_maximo_pdt')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5">
                        Descripción detallada
                    </label>
                    <textarea name="descripcion" id="descripcion">{{ old('descripcion', optional($modelo)->descripcion_pdt) }}</textarea>
                    @error('descripcion')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <div class="lg:col-span-3">
                <div class="sticky top-6">
                    <label class="block text-[16px] font-black uppercase tracking-wider dark:text-gray-400 mb-1.5">
                        Imagen del producto
                    </label>

                    @php $imagenActual = optional($modelo)->imagen_pdt; @endphp

                    <label for="imagen"
                        class="flex flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed p-6 text-center cursor-pointer hover:border-red-400 hover:bg-red-50/40 dark:hover:bg-red-950/10 transition-colors"
                        style="border-color: var(--border-color); background-color: rgba(0,0,0,0.02); min-height: 250px;">

                        <img id="imgPreview" src="{{ $imagenActual ? asset('storage/' . $imagenActual) : '#' }}"
                            style="{{ $imagenActual ? 'display:block;' : 'display:none;' }}"
                            class="w-full rounded-xl shadow-sm mb-2 object-cover">

                        <div id="imgPlaceholderIcon" style="{{ $imagenActual ? 'display:none;' : 'display:flex;' }}"
                            class="flex-col items-center justify-center gap-2">
                            <div
                                class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center mb-2">
                                <i class="fas fa-cloud-upload-alt text-2xl text-gray-400"></i>
                            </div>
                            <span class="text-sm font-bold text-gray-500 dark:text-gray-400">Subir imagen</span>
                            <span class="text-[10px] uppercase font-bold tracking-wider text-gray-400">PNG, JPG hasta
                                2MB</span>
                        </div>

                        <em id="fileName"
                            class="text-xs text-red-700 dark:text-red-400 font-medium not-italic mt-2 truncate max-w-full"></em>

                        <input type="file" name="imagen" id="imagen" accept="image/*"
                            onchange="previewImage(event)" class="hidden">
                    </label>

                    @error('imagen')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <div class="mt-8 pt-6 border-t flex items-center justify-end gap-3"
            style="border-color: var(--border-color);">
            <a href="{{ $rutaVolver }}"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                style="border-color: var(--border-color); color: var(--text-main);">
                Cancelar
            </a>

            <button type="submit"
                class="rd-submit-btn inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl text-white font-bold text-sm shadow-md active:scale-95 transition-all
                bg-red-800 hover:bg-red-900">
                <i class="fas fa-save text-xs"></i> {{ $modelo ? 'Actualizar' : 'Guardar' }}
            </button>
        </div>
    </form>
</div>

<style>
    .help-tip {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 16px;
        height: 16px;
        border-radius: 9999px;
        background: var(--border-color, #cbd5e1);
        color: #fff;
        font-size: 10px;
        font-weight: 900;
        cursor: pointer;
        user-select: none;
        margin-left: 4px;
        vertical-align: middle;
    }

    .help-tip .help-popup {
        display: none;
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        z-index: 50;
        width: 240px;
        padding: 10px 12px;
        background: var(--bg-card, #fff);
        color: var(--text-main, #111);
        border: 1px solid var(--border-color, #e5e7eb);
        border-radius: 10px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, .12);
        font-size: 11px;
        line-height: 1.4;
        font-weight: 500;
        text-transform: none;
        letter-spacing: normal;
        text-align: left;
        white-space: normal;
    }

    .help-tip.is-open .help-popup {
        display: block;
    }

    .ck.ck-editor {
        width: 100% !important;
    }

    .ck.ck-editor__editable {
        width: 100% !important;
        min-height: 250px;
        box-sizing: border-box;
        border-bottom-left-radius: 0.75rem !important;
        border-bottom-right-radius: 0.75rem !important;
        border-color: var(--border-color) !important;
    }

    .ck.ck-toolbar {
        border-top-left-radius: 0.75rem !important;
        border-top-right-radius: 0.75rem !important;
        border-color: var(--border-color) !important;
    }

    @media (max-width: 768px) {
        .ck.ck-editor__editable {
            min-height: 200px;
            padding: 10px;
        }
    }
</style>

<script>
    function previewImage(event) {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.getElementById('imgPreview');
                const icon = document.getElementById('imgPlaceholderIcon');
                img.style.display = 'block';
                img.src = e.target.result;
                if (icon) icon.style.display = 'none';
            };
            reader.readAsDataURL(file);
            const fileName = document.getElementById('fileName');
            if (fileName) fileName.textContent = file.name;
        }
    }
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.addEventListener('click', function(e) {
            const tip = e.target.closest('.help-tip');
            const open = document.querySelectorAll('.help-tip.is-open');

            if (!tip) {
                open.forEach(el => el.classList.remove('is-open'));
                return;
            }

            const wasOpen = tip.classList.contains('is-open');
            open.forEach(el => el.classList.remove('is-open'));
            if (!wasOpen) tip.classList.add('is-open');

            e.stopPropagation();
        });
        const unidadSelect = document.getElementById('unidad_id');
        const labelPeso = document.getElementById('label-peso');
        if (unidadSelect && labelPeso) {
            unidadSelect.addEventListener('change', function() {
                const abrev = this.options[this.selectedIndex].getAttribute('data-abreviatura');
                labelPeso.textContent = abrev ? `Peso / Contenido (en ${abrev})` : 'Peso / Contenido';
            });
        }
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const descripcionEl = document.querySelector('#descripcion');
        if (descripcionEl) {
            ClassicEditor.create(descripcionEl, {
                toolbar: {
                    items: [
                        'heading', '|', 'bold', 'italic', 'underline', 'strikethrough', 'subscript',
                        '|', 'link', 'bulletedList', 'numberedList', '|', 'outdent', 'indent', '|',
                        'undo', 'redo'
                    ],
                    shouldNotGroupWhenFull: true
                },
                language: 'es'
            }).then(editor => {
                const editorEl = editor.ui.view.element;
                editorEl.style.width = '100%';
                editorEl.querySelector('.ck-editor__editable').style.width = '100%';
            }).catch(error => {
                console.error('Error al inicializar CKEditor:', error);
            });
        }
    });
</script>
