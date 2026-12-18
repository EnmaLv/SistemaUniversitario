<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Recetas y Platos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per }}</span> ·
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @canRoute('admin.maestros.recetas.store')
                    <button type="button" onclick="abrirModalCrearReceta()"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-plus text-xs"></i>
                        <span>Nueva Receta</span>
                    </button>
                    @endcanRoute
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">
                <form action="{{ route('admin.maestros.recetas.index') }}" method="GET" class="relative w-full">
                    <input type="hidden" name="estado" value="{{ request('estado', 1) }}">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ request('buscar') }}"
                        placeholder="Buscar receta..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-sky-500 transition-all">
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl border" style="border-color: var(--border-color);">
                        <span class="text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Activas</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="estadoToggle" class="sr-only peer" {{ request('estado', 1) == 1 ? 'checked' : '' }}>
                            <div class="w-10 h-6 bg-gray-300 dark:bg-gray-700 rounded-full peer peer-checked:bg-red-700 transition-colors relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-4"></div>
                        </label>
                    </div>
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto" id="printArea">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center" style="width: 80px;">#</th>
                                <th class="px-6 py-4 text-center">Nombre</th>
                                <th class="px-6 py-4 text-center">Descripción</th>
                                <th class="px-6 py-4 text-center" style="width: 140px;">Estado</th>
                                <th class="px-6 py-4 text-center" style="width: 120px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($recetas as $receta)
                                <x-table-row :id="$receta->id_rct">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($recetas->currentPage() - 1) * $recetas->perPage() + $loop->iteration }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold" style="color: var(--text-main);">
                                        {{ $receta->nombre_rct }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $receta->descripcion_rct ?: '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($receta->status_id == 1)
                                            <span class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900">
                                                <i class="fas fa-check-circle"></i> Activo
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900">
                                                <i class="fas fa-times-circle"></i> Inactivo
                                            </span>
                                        @endif
                                    </td>
                                    <x-table-actions
                                        :id="$receta->id_rct"
                                        baseUrl="admin/maestros/recetas"
                                        :status="$receta->status_id == 1"
                                        :show="false"
                                        :on-edit="'abrirModalEditarReceta(' .
                                            json_encode(['nombre' => $receta->nombre_rct, 'descripcion' => $receta->descripcion_rct], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) .
                                            ', `' .
                                            route('admin.maestros.recetas.update', $receta->id_rct) .
                                            '`)'" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-utensils text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay recetas registradas
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($recetas->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $recetas->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal para crear y editar receta --}}
    <div id="modalReceta"
        class="fixed inset-0 z-50 {{ $errors->has('nombre') || $errors->has('descripcion') ? 'flex' : 'hidden' }} items-center justify-center p-4">

        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="cerrarModalReceta()"></div>

        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="relative w-full max-w-md rounded-2xl border shadow-xl overflow-hidden">

            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h3 class="flex items-center gap-2 text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    <i id="modalRecetaIcon" class="fas fa-plus-circle text-red-800"></i>
                    <span id="modalRecetaTitle">Nueva Receta</span>
                </h3>
                <button type="button" onclick="cerrarModalReceta()"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form id="modalRecetaForm" action="{{ old('_modal_action', route('admin.maestros.recetas.store')) }}" method="POST" class="rd-prevent-double-submit">
                @csrf
                <input type="hidden" name="_method" id="modalRecetaMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal_action" id="modalRecetaAction" value="{{ old('_modal_action', route('admin.maestros.recetas.store')) }}">
                <input type="hidden" name="from" value="{{ request('from') }}">

                <div class="px-5 py-5 flex flex-col gap-4">
                    <div>
                        <label for="modalRecetaNombre" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Nombre de la receta <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-utensils text-sm"></i>
                            </span>
                            <input type="text" id="modalRecetaNombre" name="nombre" maxlength="255" required
                                placeholder="Ej: Arepa con pollo" value="{{ old('nombre') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('nombre')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalRecetaDescripcion" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Descripción <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-start justify-center px-3.5 pt-3 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-align-left text-sm"></i>
                            </span>
                            <textarea id="modalRecetaDescripcion" name="descripcion" rows="3"
                                placeholder="Describe brevemente la receta"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">{{ old('descripcion') }}</textarea>
                        </div>
                        @error('descripcion')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-5 py-4 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="cerrarModalReceta()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rd-submit-btn inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-check text-xs"></i> <span id="modalRecetaBtnText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('estadoToggle')?.addEventListener('change', function () {
            const params = new URLSearchParams(window.location.search);
            params.set('estado', this.checked ? 1 : 0);
            window.location.href = "{{ route('admin.maestros.recetas.index') }}?" + params.toString();
        });

        function abrirModalCrearReceta() {
            const storeUrl = @json(route('admin.maestros.recetas.store'));
            document.getElementById('modalRecetaForm').action = storeUrl;
            document.getElementById('modalRecetaAction').value = storeUrl;
            document.getElementById('modalRecetaMethod').value = 'POST';
            document.getElementById('modalRecetaTitle').innerText = 'Nueva Receta';
            document.getElementById('modalRecetaBtnText').innerText = 'Guardar';
            document.getElementById('modalRecetaIcon').className = 'fas fa-plus-circle text-red-800';
            document.getElementById('modalRecetaNombre').value = '';
            document.getElementById('modalRecetaDescripcion').value = '';
            const modal = document.getElementById('modalReceta');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalRecetaNombre')?.focus(), 50);
        }

        function abrirModalEditarReceta(receta, updateUrl) {
            document.getElementById('modalRecetaForm').action = updateUrl;
            document.getElementById('modalRecetaAction').value = updateUrl;
            document.getElementById('modalRecetaMethod').value = 'PUT';
            document.getElementById('modalRecetaTitle').innerText = 'Editar Receta';
            document.getElementById('modalRecetaBtnText').innerText = 'Actualizar';
            document.getElementById('modalRecetaIcon').className = 'fas fa-edit text-red-800';
            document.getElementById('modalRecetaNombre').value = receta.nombre || '';
            document.getElementById('modalRecetaDescripcion').value = receta.descripcion || '';
            const modal = document.getElementById('modalReceta');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalRecetaNombre')?.focus(), 50);
        }

        function cerrarModalReceta() {
            const modal = document.getElementById('modalReceta');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') cerrarModalReceta();
        });
    </script>
</x-app-layout>
