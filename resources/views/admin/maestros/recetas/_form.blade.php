@php
    $esEdicion = isset($receta) && $receta;
    $metodo = $metodo ?? 'POST';
    $productos = $productos ?? collect();
    $unidades = $unidades ?? collect();

    $items = [];
    if (old('producto_id')) {
        $oldProdIds = old('producto_id', []);
        $oldCants = old('cantidad_porcion_rci', []);
        $oldUniIds = old('unidad_id', []);
        foreach ($oldProdIds as $i => $pid) {
            $prod = $productos->firstWhere('id_pdt', $pid);
            $items[] = [
                'producto_id' => $pid,
                'cantidad' => $oldCants[$i] ?? '',
                'unidad_id' => $oldUniIds[$i] ?? '',
                'producto_nombre' => $prod?->nombre_pdt ?? ('Producto #' . $pid),
            ];
        }
    } elseif ($esEdicion && $receta) {
        foreach ($receta->recetaIngredientes as $ing) {
            $items[] = [
                'producto_id' => $ing->pdt_id,
                'cantidad' => rtrim(rtrim(number_format((float) $ing->cantidad_porcion_rci, 4, '.', ''), '0'), '.'),
                'unidad_id' => $ing->unm_id,
                'producto_nombre' => $ing->producto?->nombre_pdt ?? 'Producto eliminado',
            ];
        }
    }
@endphp

<div style="background-color: var(--bg-card); border-color: var(--border-color);"
    class="rounded-2xl border shadow-sm p-5 sm:p-6 mb-8">

    <form id="recetaUnificadaForm" action="{{ $action }}" method="POST" class="rd-prevent-double-submit">
        @csrf
        @if ($metodo !== 'POST')
            @method($metodo)
        @endif
        @if (!$esEdicion)
            <input type="hidden" name="from" value="{{ request('from') }}">
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8">
            {{-- Columna izquierda: Datos del plato --}}
            <div class="lg:col-span-4 flex flex-col gap-5">
                <div class="pb-2 border-b" style="border-color: var(--border-color);">
                    <h2 class="text-sm font-black uppercase tracking-wider" style="color: var(--text-main);">
                        Datos de la Receta
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Información general del plato del comedor.
                    </p>
                </div>

                <div>
                    <label for="nombre" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Nombre del plato <span class="text-rose-600">*</span>
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="border-color: var(--border-color);">
                        <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-utensils text-sm"></i>
                        </span>
                        <input id="nombre" name="nombre" type="text" maxlength="255" required autofocus
                            value="{{ old('nombre', $esEdicion ? $receta->nombre_rct : '') }}"
                            placeholder="Ej: Pabellón criollo, Arepa con pollo"
                            style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none">
                    </div>
                    @error('nombre')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="descripcion" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Descripción <span class="normal-case font-medium text-gray-400">(opcional)</span>
                    </label>
                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                        style="border-color: var(--border-color);">
                        <span class="flex items-start justify-center px-3.5 pt-3 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                            style="border-color: var(--border-color);">
                            <i class="fas fa-align-left text-sm"></i>
                        </span>
                        <textarea id="descripcion" name="descripcion" rows="4"
                            placeholder="Notas de preparación o presentación del plato..."
                            style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                            class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none">{{ old('descripcion', $esEdicion ? $receta->descripcion_rct : '') }}</textarea>
                    </div>
                    @error('descripcion')
                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Tarjeta resumen --}}
                <div class="rounded-xl border p-4 space-y-2"
                    style="border-color: var(--border-color); background-color: rgba(0,0,0,0.015);">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            Ingredientes cargados
                        </span>
                        <span id="contadorIngredientes"
                            class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-black bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-900">
                            {{ count($items) }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                        Indica la cantidad necesaria <strong>por cada porción</strong>. Al registrar las comidas del día, el sistema descontará el inventario automáticamente.
                    </p>
                </div>
            </div>

            {{-- Columna derecha: Ingredientes por porción --}}
            <div class="lg:col-span-8 flex flex-col gap-4">
                <div class="pb-2 border-b flex items-center justify-between gap-2" style="border-color: var(--border-color);">
                    <div>
                        <h2 class="text-sm font-black uppercase tracking-wider" style="color: var(--text-main);">
                            Ingredientes por Porción <span class="text-rose-600">*</span>
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            Agrega los insumos alimentarios y ajusta cantidades directamente en la lista.
                        </p>
                    </div>
                </div>

                {{-- Barra rápida de agregado --}}
                <div class="rounded-xl border p-3.5"
                    style="border-color: var(--border-color); background-color: rgba(0,0,0,0.015);">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                        <div class="md:col-span-5">
                            <label for="producto_select" class="block text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">
                                Insumo / Producto
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="border-color: var(--border-color); background-color: var(--bg-card);">
                                <span class="flex items-center justify-center px-3 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-box text-xs"></i>
                                </span>
                                <select id="producto_select"
                                    style="background-color: transparent; color: var(--text-main);"
                                    class="w-full px-3 py-2 text-sm font-medium border-none focus:ring-0 focus:outline-none">
                                    <option value="">Seleccionar producto...</option>
                                    @foreach ($productos as $producto)
                                        <option value="{{ $producto->id_pdt }}" data-nombre="{{ $producto->nombre_pdt }}">
                                            {{ $producto->nombre_pdt }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label for="cantidad_input" class="block text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">
                                Cantidad
                            </label>
                            <input type="number" step="any" min="0.0001" id="cantidad_input" placeholder="Ej: 150"
                                style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
                                class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500">
                        </div>

                        <div class="md:col-span-3">
                            <label for="unidad_select" class="block text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">
                                Unidad
                            </label>
                            <select id="unidad_select"
                                style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
                                class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500">
                                <option value="">Unidad...</option>
                                @foreach ($unidades as $unidad)
                                    <option value="{{ $unidad->id_unm }}" data-nombre="{{ $unidad->nombre_unm }}">
                                        {{ $unidad->nombre_unm }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <button type="button" id="agregarProducto"
                                class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-sm active:scale-95 transition-all">
                                <i class="fas fa-plus text-xs"></i>
                                <span>Agregar</span>
                            </button>
                        </div>
                    </div>
                </div>

                @if ($errors->has('producto_id') || $errors->has('producto_id.*') || $errors->has('cantidad_porcion_rci.*') || $errors->has('unidad_id.*'))
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-xs font-semibold text-rose-600 dark:text-rose-400">
                        {{ $errors->first('producto_id') ?: $errors->first('producto_id.*') ?: $errors->first('cantidad_porcion_rci.*') ?: $errors->first('unidad_id.*') }}
                    </div>
                @endif

                {{-- Lista editable de ingredientes --}}
                <div class="rounded-xl border overflow-hidden"
                    style="border-color: var(--border-color); background-color: var(--bg-card);">
                    <div class="px-4 py-2.5 bg-gray-50/60 dark:bg-black/20 border-b flex items-center justify-between text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400"
                        style="border-color: var(--border-color);">
                        <span>Lista de preparación</span>
                        <span>Cantidad / Unidad</span>
                    </div>

                    <ul id="listaProductos" class="max-h-[420px] overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800/60">
                        @forelse ($items as $item)
                            <li class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 p-3 sm:px-4 sm:py-3 items-center transition-colors"
                                data-prod-id="{{ $item['producto_id'] }}">
                                <div class="sm:col-span-5 flex items-center gap-3 min-w-0">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-black/20 text-red-700 dark:text-red-400">
                                        <i class="fas fa-carrot text-xs"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold truncate" style="color: var(--text-main);">
                                            {{ $item['producto_nombre'] }}
                                        </div>
                                        <div class="text-[11px] text-gray-400">Por porción</div>
                                    </div>
                                </div>

                                <div class="sm:col-span-7 grid grid-cols-12 gap-2 items-center">
                                    <input type="hidden" name="producto_id[]" value="{{ $item['producto_id'] }}">
                                    <input type="number" step="any" min="0.0001" required
                                        name="cantidad_porcion_rci[]" value="{{ $item['cantidad'] }}"
                                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                        class="col-span-4 w-full min-h-[40px] sm:min-h-0 px-2.5 py-2 sm:py-1.5 rounded-lg border text-xs font-bold text-right focus:outline-none focus:ring-2 focus:ring-red-500">
                                    <select name="unidad_id[]" required
                                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                        class="col-span-6 w-full min-h-[40px] sm:min-h-0 px-2.5 py-2 sm:py-1.5 rounded-lg border text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-red-500">
                                        @foreach ($unidades as $u)
                                            <option value="{{ $u->id_unm }}" {{ (string) $item['unidad_id'] === (string) $u->id_unm ? 'selected' : '' }}>
                                                {{ $u->nombre_unm }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="button"
                                        class="remove-item col-span-2 w-full h-10 sm:h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                        title="Quitar ingrediente">
                                        <i class="fas fa-trash-alt text-xs"></i>
                                    </button>
                                </div>
                            </li>
                        @empty
                            <li class="empty-msg py-10 text-center text-xs font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                                <i class="fas fa-basket-shopping mb-2.5 block text-3xl text-gray-300 dark:text-gray-700"></i>
                                Agrega al menos un ingrediente para armar la receta
                            </li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div class="mt-8 pt-5 border-t flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3"
            style="border-color: var(--border-color);">
            <a href="{{ route('admin.maestros.recetas.index') }}"
                class="w-full sm:w-auto min-h-[44px] sm:min-h-0 inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                style="border-color: var(--border-color); color: var(--text-main);">
                Cancelar
            </a>
            <button type="submit"
                class="rd-submit-btn w-full sm:w-auto min-h-[44px] sm:min-h-0 inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                <i class="fas fa-check text-xs"></i>
                <span>{{ $esEdicion ? 'Actualizar Receta' : 'Guardar Receta' }}</span>
            </button>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectProd = document.getElementById('producto_select');
        const cantidadInput = document.getElementById('cantidad_input');
        const unidadSelect = document.getElementById('unidad_select');
        const btnAgregar = document.getElementById('agregarProducto');
        const lista = document.getElementById('listaProductos');
        const contador = document.getElementById('contadorIngredientes');
        const form = document.getElementById('recetaUnificadaForm');
        const unidadesData = @json($unidades->map(fn($u) => ['id' => $u->id_unm, 'nombre' => $u->nombre_unm])->values());

        function esc(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function actualizarContador() {
            const count = lista.querySelectorAll('li[data-prod-id]').length;
            if (contador) contador.textContent = count;
            if (count === 0 && !lista.querySelector('.empty-msg')) {
                lista.innerHTML = `<li class="empty-msg py-10 text-center text-xs font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                    <i class="fas fa-basket-shopping mb-2.5 block text-3xl text-gray-300 dark:text-gray-700"></i>
                    Agrega al menos un ingrediente para armar la receta
                </li>`;
            }
        }

        function crearFila(prodId, prodNombre, cantidad, unidadId) {
            const empty = lista.querySelector('.empty-msg');
            if (empty) empty.remove();

            const optionsHtml = unidadesData.map(u =>
                `<option value="${u.id}" ${String(u.id) === String(unidadId) ? 'selected' : ''}>${esc(u.nombre)}</option>`
            ).join('');

            const li = document.createElement('li');
            li.className = 'grid grid-cols-1 sm:grid-cols-12 gap-2.5 p-3 sm:px-4 sm:py-3 items-center transition-colors';
            li.dataset.prodId = String(prodId);
            li.innerHTML = `
                <div class="sm:col-span-5 flex items-center gap-3 min-w-0">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-black/20 text-red-700 dark:text-red-400">
                        <i class="fas fa-carrot text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-bold truncate" style="color: var(--text-main);">${esc(prodNombre)}</div>
                        <div class="text-[11px] text-gray-400">Por porción</div>
                    </div>
                </div>
                <div class="sm:col-span-7 grid grid-cols-12 gap-2 items-center">
                    <input type="hidden" name="producto_id[]" value="${esc(prodId)}">
                    <input type="number" step="any" min="0.0001" required
                        name="cantidad_porcion_rci[]" value="${esc(cantidad)}"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="col-span-4 w-full min-h-[40px] sm:min-h-0 px-2.5 py-2 sm:py-1.5 rounded-lg border text-xs font-bold text-right focus:outline-none focus:ring-2 focus:ring-red-500">
                    <select name="unidad_id[]" required
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="col-span-6 w-full min-h-[40px] sm:min-h-0 px-2.5 py-2 sm:py-1.5 rounded-lg border text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-red-500">
                        ${optionsHtml}
                    </select>
                    <button type="button"
                        class="remove-item col-span-2 w-full h-10 sm:h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                        title="Quitar ingrediente">
                        <i class="fas fa-trash-alt text-xs"></i>
                    </button>
                </div>
            `;

            li.querySelector('.remove-item').addEventListener('click', () => {
                li.remove();
                actualizarContador();
            });

            return li;
        }

        lista.querySelectorAll('.remove-item').forEach((btn) => {
            btn.addEventListener('click', () => {
                btn.closest('li')?.remove();
                actualizarContador();
            });
        });

        function agregarIngrediente() {
            const prodId = selectProd.value;
            const prodNombre = selectProd.options[selectProd.selectedIndex]?.dataset?.nombre
                || selectProd.options[selectProd.selectedIndex]?.text?.trim() || '';
            const cantidad = cantidadInput.value;
            const unidadId = unidadSelect.value;

            if (!prodId) {
                window.Swal ? Swal.fire('Falta el producto', 'Selecciona un insumo para agregar.', 'warning') : alert('Selecciona un insumo.');
                return;
            }
            if (!cantidad || Number(cantidad) <= 0) {
                window.Swal ? Swal.fire('Cantidad inválida', 'Ingresa una cantidad mayor a 0.', 'warning') : alert('Ingresa una cantidad válida.');
                cantidadInput.focus();
                return;
            }
            if (!unidadId) {
                window.Swal ? Swal.fire('Falta la unidad', 'Selecciona una unidad de medida.', 'warning') : alert('Selecciona una unidad.');
                unidadSelect.focus();
                return;
            }

            const existente = lista.querySelector(`li[data-prod-id="${CSS.escape(prodId)}"]`);
            if (existente) {
                existente.classList.add('bg-amber-50/70', 'dark:bg-amber-950/30');
                setTimeout(() => existente.classList.remove('bg-amber-50/70', 'dark:bg-amber-950/30'), 1400);
                window.Swal ? Swal.fire('Ingrediente repetido', 'Este insumo ya está en la lista; puedes editar su cantidad directamente.', 'info') : alert('Este insumo ya está en la lista.');
                return;
            }

            lista.appendChild(crearFila(prodId, prodNombre, cantidad, unidadId));
            actualizarContador();

            selectProd.value = '';
            cantidadInput.value = '';
            unidadSelect.value = '';
            selectProd.focus();
        }

        btnAgregar.addEventListener('click', agregarIngrediente);

        [cantidadInput, unidadSelect].forEach(el => {
            el?.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    agregarIngrediente();
                }
            });
        });

        form?.addEventListener('submit', function (e) {
            if (lista.querySelectorAll('li[data-prod-id]').length === 0) {
                e.preventDefault();
                window.Swal
                    ? Swal.fire('Receta incompleta', 'Agrega al menos un ingrediente antes de guardar la receta.', 'warning')
                    : alert('Agrega al menos un ingrediente antes de guardar la receta.');
            }
        });
    });
</script>
