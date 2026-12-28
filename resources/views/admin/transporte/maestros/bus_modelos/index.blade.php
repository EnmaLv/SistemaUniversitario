<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')
            {{-- Encabezado de la página --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Modelos de buses
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per }}</span> ·
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @canRoute('admin.transporte.maestros.bus_modelos.store')
                        <button type="button" onclick="openModal('modalCrear')"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 min-h-[40px] px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nuevo modelo</span>
                        </button>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de Buscador + Estado --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex items-center gap-2">
                <form action="{{ route('admin.transporte.maestros.bus_modelos.index') }}" method="GET" class="relative flex-1 min-w-0">
                    <input type="hidden" name="estado" value="{{ request('estado', 1) }}">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar modelo..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl border" style="border-color: var(--border-color);">
                        <span class="text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Activos</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="estadoToggle" class="sr-only peer" {{ request('estado', 1) == 1 ? 'checked' : '' }}>
                            <div class="w-10 h-6 bg-gray-300 dark:bg-gray-700 rounded-full peer peer-checked:bg-red-700 transition-colors relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-4"></div>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto" id="printArea">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">#</th>
                                <th class="px-6 py-4 text-center">Marca</th>
                                <th class="px-6 py-4 text-center">Nombre</th>
                                <th class="px-6 py-4 text-center">Descripción</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($modelos as $modelo)
                                <x-table-row :id="$modelo->id_mov" data-id="{{ $modelo->id_mov }}">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($modelos->currentPage() - 1) * $modelos->perPage() + $loop->iteration }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center font-bold" style="color: var(--text-main);">{{ $modelo->busMarca->nombre_mav ?? 'Sin marca' }}</td>
                                    <td class="px-6 py-4 text-center font-bold" style="color: var(--text-main);">{{ $modelo->nombre_mov }}</td>
                                    <td class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">{{ $modelo->descripcion_mov ?: 'Sin descripción' }}</td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($modelo->estaActivo())
                                            <span class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-[10px] font-black text-emerald-600 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-400"><i class="fas fa-check-circle"></i> Activo</span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1 text-[10px] font-black text-rose-600 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-400"><i class="fas fa-times-circle"></i> Inactivo</span>
                                        @endif
                                    </td>
                                    <x-table-actions :id="$modelo->id_mov" baseUrl="admin/transporte/maestros/bus_modelos" :show="false" :toggle="false"
                                        :on-edit="'abrirModalEditarModelo(' . json_encode(['id' => $modelo->id_mov, 'nombre' => $modelo->nombre_mov, 'descripcion' => $modelo->descripcion_mov, 'marca_id' => $modelo->mav_id, 'marca_nombre' => $modelo->busMarca->nombre_mav ?? null], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) . ')'">
                                        @if ($modelo->estaActivo())
                                            @canRoute('admin.transporte.maestros.bus_modelos.destroy')
                                            <form action="{{ route('admin.transporte.maestros.bus_modelos.destroy', $modelo) }}" method="POST" class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                    onclick="event.stopPropagation(); confirmAccion(event, this, 'inactivar', 'modelo')" title="Inactivar">
                                                    <i class="fas fa-trash-alt text-xs"></i>
                                                </button>
                                            </form>
                                            @endcanRoute
                                        @else
                                            @canRoute('admin.transporte.maestros.bus_modelos.activar')
                                            <form action="{{ route('admin.transporte.maestros.bus_modelos.activar', $modelo) }}" method="POST" class="inline">
                                                @csrf @method('PUT')
                                                <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors"
                                                    onclick="event.stopPropagation(); confirmAccion(event, this, 'activar', 'modelo')" title="Activar">
                                                    <i class="fas fa-check text-xs"></i>
                                                </button>
                                            </form>
                                            @endcanRoute
                                        @endif
                                    </x-table-actions>
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">No hay modelos registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($modelos->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $modelos->onEachSide(1)->links('components.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ==================== MODAL CREAR ==================== --}}
    <div class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" id="modalCrear" tabindex="-1" aria-hidden="true">
        <div class="w-full max-w-lg max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-2xl" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="flex items-center justify-between border-b px-5 py-4" style="border-color:var(--border-color);">
                    <h5 class="text-lg font-black" style="color:var(--text-main);">
                        <i class="fas fa-plus-circle mr-2" style="color:var(--color-primary)"></i>Nuevo Modelo
                    </h5>
                    <button type="button" class="text-gray-400 hover:text-red-600" onclick="closeModal('modalCrear')"><span>&times;</span></button>
                </div>
                <form id="formCrear" action="{{ route('admin.transporte.maestros.bus_modelos.store') }}" method="POST">
                    @csrf
                    <div class="space-y-4 p-5">
                        <div>
                            <label class="mb-1 block text-sm font-bold" style="color:var(--text-main);">Marca</label>
                            <div class="flex items-center rounded-xl border" style="background-color:var(--input-bg);border-color:var(--border-color);">
                                <span class="px-3 text-gray-400"><i class="fas fa-industry"></i></span>
                                <select name="marca_id" class="w-full border-0 bg-transparent px-3 py-2.5 text-sm outline-none focus:ring-0" style="color:var(--text-main);">
                                    <option value="">-- Seleccione una marca --</option>
                                    @foreach ($marcas as $marca)
                                        <option value="{{ $marca->id_mav }}">{{ $marca->nombre_mav }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-bold" style="color:var(--text-main);">Nombre</label>
                            <div class="flex items-center rounded-xl border" style="background-color:var(--input-bg);border-color:var(--border-color);">
                                <span class="px-3 text-gray-400"><i class="fas fa-tag"></i></span>
                                <input type="text" name="nombre" class="w-full border-0 bg-transparent px-3 py-2.5 text-sm outline-none focus:ring-0" style="color:var(--text-main);"
                                    placeholder="Ej: Corolla" maxlength="100" autofocus>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-bold" style="color:var(--text-main);">Descripción <span class="text-xs text-gray-400">(opcional)</span></label>
                            <div class="flex items-center rounded-xl border" style="background-color:var(--input-bg);border-color:var(--border-color);">
                                <span class="px-3 text-gray-400"><i class="fas fa-align-left"></i></span>
                                <input type="text" name="descripcion" class="w-full border-0 bg-transparent px-3 py-2.5 text-sm outline-none focus:ring-0" style="color:var(--text-main);"
                                    placeholder="Ej: Sedán compacto" maxlength="255">
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t p-5" style="border-color:var(--border-color);">
                        <button type="button" onclick="closeModal('modalCrear')" class="rounded-xl border px-4 py-2 text-sm font-bold text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800">Cancelar</button>
                        <button type="submit" class="rounded-xl bg-red-800 px-4 py-2 text-sm font-bold text-white hover:bg-red-900">
                            <i class="fas fa-check"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
    </div>

    {{-- ==================== MODAL EDITAR ==================== --}}
    <div class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" id="modalEditar" tabindex="-1" aria-hidden="true">
        <div class="w-full max-w-lg max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-2xl" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="flex items-center justify-between border-b px-5 py-4" style="border-color:var(--border-color);">
                    <h5 class="text-lg font-black" style="color:var(--text-main);">
                        <i class="fas fa-edit mr-2" style="color:var(--color-primary)"></i>Editar Modelo
                    </h5>
                    <button type="button" class="text-gray-400 hover:text-red-600" onclick="closeModal('modalEditar')"><span>&times;</span></button>
                </div>
                <form id="formEditar" action="" method="POST">
                    @csrf @method('PUT')
                    <div class="space-y-4 p-5">
                        <div>
                            <label class="mb-1 block text-sm font-bold" style="color:var(--text-main);">Marca</label>
                            <div class="flex items-center rounded-xl border" style="background-color:var(--input-bg);border-color:var(--border-color);">
                                <span class="px-3 text-gray-400"><i class="fas fa-industry"></i></span>
                                <select id="editMarca" name="marca_id" class="w-full border-0 bg-transparent px-3 py-2.5 text-sm outline-none focus:ring-0" style="color:var(--text-main);">
                                    <option value="">-- Seleccione una marca --</option>
                                    @foreach ($marcas as $marca)
                                        <option value="{{ $marca->id_mav }}">{{ $marca->nombre_mav }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-bold" style="color:var(--text-main);">Nombre</label>
                            <div class="flex items-center rounded-xl border" style="background-color:var(--input-bg);border-color:var(--border-color);">
                                <span class="px-3 text-gray-400"><i class="fas fa-tag"></i></span>
                                <input type="text" id="editNombre" name="nombre"
                                    class="w-full border-0 bg-transparent px-3 py-2.5 text-sm outline-none focus:ring-0" style="color:var(--text-main);" placeholder="Nombre del modelo" maxlength="100">
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-bold" style="color:var(--text-main);">Descripción <span class="text-xs text-gray-400">(opcional)</span></label>
                            <div class="flex items-center rounded-xl border" style="background-color:var(--input-bg);border-color:var(--border-color);">
                                <span class="px-3 text-gray-400"><i class="fas fa-align-left"></i></span>
                                <input type="text" id="editDescripcion" name="descripcion"
                                    class="w-full border-0 bg-transparent px-3 py-2.5 text-sm outline-none" style="color:var(--text-main);" placeholder="Descripción del modelo"
                                    maxlength="255">
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t p-5" style="border-color:var(--border-color);">
                        <button type="button" onclick="closeModal('modalEditar')" class="rounded-xl border px-4 py-2 text-sm font-bold text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800">Cancelar</button>
                        <button type="submit" class="rounded-xl bg-red-800 px-4 py-2 text-sm font-bold text-white hover:bg-red-900">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
    </div>


@push('js')
    <script>
        function openModal(id) {
            const modal = document.getElementById(id);
            if (!modal) {
                return;
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            if (!modal) {
                return;
            }

            modal.classList.remove('flex');
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('overflow-hidden');
        }

        function abrirModalEditarModelo(modelo) {
            document.getElementById('editMarca').value = modelo.marca_id ?? '';
            document.getElementById('editNombre').value = modelo.nombre ?? '';
            document.getElementById('editDescripcion').value = modelo.descripcion === 'Ninguna' ? '' : (modelo.descripcion ?? '');
            document.getElementById('formEditar').action = `/admin/transporte/maestros/bus_modelos/${modelo.id}`;
            document.getElementById('formEditar').dataset.id = modelo.id;
            openModal('modalEditar');
        }

        const CSRF = '{{ csrf_token() }}';
        const puedeEditarFila = @json(auth()->user()->puedeRuta('admin.transporte.maestros.bus_modelos.update'));
        const puedeInactivarFila = @json(auth()->user()->puedeRuta('admin.transporte.maestros.bus_modelos.destroy'));
        const BASE_URL = '/admin/transporte/maestros/bus_modelos';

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

        function mostrarErrores(errors, formId) {
            document.querySelectorAll(`${formId} .text-danger`).forEach(e => e.remove());
            document.querySelectorAll(`${formId} .border-red-300`).forEach(e => e.classList.remove('border-red-300'));
            Object.keys(errors).forEach(function(campo) {
                const input = document.querySelector(`${formId} [name="${campo}"]`);
                if (input) {
                    input.classList.add('border-red-300');
                    const div = document.createElement('div');
                    div.className = 'text-danger mt-1';
                    div.innerHTML = `<b>${errors[campo][0]}</b>`;
                    const field = input.closest('div.flex.items-center.rounded-xl.border') || input.parentElement;
                    field.insertAdjacentElement('afterend', div);
                }
            });
        }

        // Ã¢â€â‚¬Ã¢â€â‚¬ CREAR Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
        document.getElementById('formCrear').addEventListener('submit', function(e) {
            e.preventDefault();
            fetch(this.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json'
                    },
                    body: new FormData(this),
                })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        closeModal('modalCrear');
                        this.reset();
                        agregarFilaTabla(res.modelo);
                        toastExito(res.message);
                    } else {
                        mostrarErrores(res.errors ?? {}, '#formCrear');
                    }
                });
        });

        // Ã¢â€â‚¬Ã¢â€â‚¬ EDITAR Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
        document.querySelectorAll('.btn-abrir-editar').forEach(bindEditar);

        function bindEditar(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('editNombre').value = this.dataset.nombre;
                document.getElementById('editDescripcion').value = this.dataset.descripcion === 'Ninguna' ? '' :
                    this.dataset.descripcion;
                document.getElementById('editMarca').value = this.dataset.marca;
                document.getElementById('formEditar').action = `${BASE_URL}/${this.dataset.id}`;
            });
        }

        document.getElementById('formEditar').addEventListener('submit', function(e) {
            e.preventDefault();
            const data = new FormData(this);
            data.append('_method', 'PUT');
            fetch(this.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json'
                    },
                    body: data,
                })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        closeModal('modalEditar');
                        actualizarFilaTabla(res.modelo);
                        toastExito(res.message);
                    } else {
                        mostrarErrores(res.errors ?? {}, '#formEditar');
                    }
                });
        });

        // Ã¢â€â‚¬Ã¢â€â‚¬ INACTIVAR / ACTIVAR Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
        function confirmAccion(event, button, accion, entidad) {
            event.preventDefault();
            Swal.fire({
                title: @json('¿Estás seguro?'),
                text: @json('¿Desea') + ` ${accion} el ${entidad}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#991b1b',
                cancelButtonColor: '#4b5563',
                confirmButtonText: @json('Sí') + `, ${accion}`,
                cancelButtonText: @json('Cancelar')
            }).then((result) => {
                if (!result.isConfirmed) return;
                const form = button.closest('form');
                fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': CSRF,
                            'Accept': 'application/json'
                        },
                        body: new FormData(form),
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success) {
                            button.closest('tr').remove();
                            toastExito(res.message);
                        }
                    });
            });
        }

        // Ã¢â€â‚¬Ã¢â€â‚¬ Helpers DOM Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
        let contadorFilas = {{ $modelos->total() }};

        function agregarFilaTabla(modelo) {
            contadorFilas++;
            const tbody = document.querySelector('table tbody');
            const vacio = tbody.querySelector('td[colspan]');
            if (vacio) vacio.closest('tr').remove();

            const descripcion = modelo.descripcion || 'Ninguna';
            const fila = `
        <tr data-id="${modelo.id}" class="fila-tabla cursor-pointer transition-colors hover:bg-gray-50/60 dark:hover:bg-white/[0.02]" onclick="toggleAccionesTabla(event, ${modelo.id})">
            <td class="px-6 py-4 text-center whitespace-nowrap">
                <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                    ${contadorFilas}
                </span>
            </td>
            <td class="px-6 py-4 text-center font-bold" style="color: var(--text-main);">${modelo.marca_nombre}</td>
            <td class="px-6 py-4 text-center font-bold" style="color: var(--text-main);">${modelo.nombre}</td>
            <td class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">${descripcion}</td>
            <td class="whitespace-nowrap px-6 py-4 text-center"><span class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-[10px] font-black text-emerald-600 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-400"><i class="fas fa-check-circle"></i> Activo</span></td>
            <td class="whitespace-nowrap px-6 py-4">
                <div class="acciones-wrap relative flex h-8 items-center justify-center">
                    <div class="acciones-trigger flex h-8 w-8 items-center justify-center rounded-xl border text-gray-500 shadow-sm transition-all hover:bg-rose-50 hover:text-rose-600 dark:border-gray-600/50 dark:text-gray-400 dark:hover:bg-rose-950/50"><i class="fas fa-ellipsis-vertical text-xs"></i></div>
                    <div class="acciones-panel">
                    ${puedeEditarFila ? `
                    <button type="button" onclick="event.stopPropagation()" class="btn-abrir-editar flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 transition-colors hover:bg-amber-100 hover:text-amber-500 dark:hover:bg-amber-950/50"
                        data-id="${modelo.id}"
                        data-nombre="${modelo.nombre}"
                        data-descripcion="${descripcion}"
                        data-marca="${modelo.marca_id}"

                        title="Editar">
                        <i class="fas fa-edit text-xs"></i>
                    </button>
                    ` : ''}
                    ${puedeInactivarFila ? `
                    <form action="${BASE_URL}/${modelo.id}" method="POST" style="display:inline;">
                        <input type="hidden" name="_token" value="${CSRF}">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 transition-colors hover:bg-rose-100 hover:text-rose-500 dark:hover:bg-rose-950/50"
                            onclick="event.stopPropagation(); confirmAccion(event, this, 'inactivar', 'modelo')" title="Inactivar">
                            <i class="fas fa-trash-alt text-xs"></i>
                        </button>
                    </form>
                    ` : ''}
                    </div>
                </div>
            </td>
        </tr>`;
            tbody.insertAdjacentHTML('beforeend', fila);
            const btnEditarNuevo = tbody.querySelector(`tr[data-id="${modelo.id}"] .btn-abrir-editar`);
            if (btnEditarNuevo) bindEditar(btnEditarNuevo);
        }

        function actualizarFilaTabla(modelo) {
            const fila = document.querySelector(`tr[data-id="${modelo.id}"]`);
            if (!fila) return;
            const descripcion = modelo.descripcion || 'Ninguna';
            fila.cells[1].textContent = modelo.marca_nombre;
            fila.cells[2].textContent = modelo.nombre;
            fila.cells[3].textContent = descripcion;
            const btn = fila.querySelector('.btn-abrir-editar');
            if (btn) {
                btn.dataset.nombre = modelo.nombre;
                btn.dataset.descripcion = descripcion;
                btn.dataset.marca = modelo.marca_id;
            }
        }

        // Ã¢â€â‚¬Ã¢â€â‚¬ Toggle estado Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
        document.getElementById('estadoToggle').addEventListener('change', function() {
            const params = new URLSearchParams(window.location.search);
            params.set('estado', this.checked ? 1 : 0);
            window.location.href = "{{ route('admin.transporte.maestros.bus_modelos.index') }}?" + params
            .toString();
        });
    </script>
@endpush
</x-app-layout>
