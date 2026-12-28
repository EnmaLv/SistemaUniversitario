<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Gestión de Beneficios
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per ?? auth()->user()->name }}</span> ·
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                @canRoute('admin.becas.beneficios.store')
                <div class="flex items-center gap-3">
                    <button type="button" onclick="abrirModalCrearBeneficio()"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-plus text-xs"></i>
                        <span>Nuevo Beneficio</span>
                    </button>
                </div>
                @endcanRoute
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">

                <form action="{{ route('admin.becas.beneficios.index') }}" method="GET"
                    class="relative w-full">
                    <input type="hidden" name="activo" value="{{ request('activo', 1) }}">

                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ request('buscar') }}"
                        placeholder="Buscar beneficio..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    <button type="button" id="filtersToggle"
                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-950/50 hover:text-red-600 hover:border-red-300 dark:hover:border-red-800 shadow-sm active:scale-95 transition-all"
                        title="Filtros">
                        <i class="fas fa-filter text-sm"></i>
                    </button>
                </div>
            </div>

            <div id="filters" style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="{{ request('activo', 1) == 0 ? '' : 'hidden' }} p-3 rounded-2xl border shadow-sm mb-3">
                <form action="{{ route('admin.becas.beneficios.index') }}" method="GET"
                    class="flex flex-col sm:flex-row sm:items-end gap-4">
                    <input type="hidden" name="buscar" value="{{ request('buscar') }}">

                    <div class="flex-1">
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Estado
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-toggle-on text-xs"></i>
                            </span>
                            <select name="activo"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                <option value="1" @if (request('activo', 1) == 1) selected @endif>Solo activos</option>
                                <option value="0" @if (request('activo') === '0') selected @endif>Solo inactivos</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex gap-2 mb-0.5">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-red-700 hover:bg-red-800 text-white font-extrabold text-xs shadow-md shadow-red-600/20 active:scale-95 transition-all">
                            <i class="fas fa-check text-[10px]"></i> Aplicar
                        </button>
                        <a href="{{ route('admin.becas.beneficios.index') }}"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-times text-[10px]"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">

                <div class="overflow-x-auto" id="printArea">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">#</th>
                                <th class="px-6 py-4 text-center">Nombre</th>
                                <th class="px-6 py-4 text-center">Descripción</th>
                                <th class="px-6 py-4 text-center">Slug</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($beneficios as $beneficio)
                                <x-table-row :id="$beneficio->id_bes">
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400 font-bold">
                                        {{ ($beneficios->currentPage() - 1) * $beneficios->perPage() + $loop->iteration }}
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold"
                                        style="color: var(--text-main);">
                                        {{ $beneficio->nombre_beneficio_bes }}
                                    </td>

                                    <td class="px-6 py-4 text-center text-gray-500 dark:text-gray-400 max-w-xs truncate">
                                        {{ $beneficio->descripcion_bes ?: '—' }}
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-black rounded-md text-gray-500 dark:text-gray-400 border border-gray-300 dark:border-gray-800 font-mono">
                                            {{ $beneficio->slug_bes }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($beneficio->estaActivo())
                                            <span class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900">
                                                <i class="fas fa-check-circle text-[8px]"></i> Activo
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900">
                                                <i class="fas fa-times-circle text-[8px]"></i> Inactivo
                                            </span>
                                        @endif
                                    </td>

                                    <x-table-actions :id="$beneficio->id_bes" baseUrl="admin/becas/beneficios"
                                        :status="1" :show="false"
                                        :on-edit="'abrirModalEditarBeneficio(' .
                                            json_encode([
                                                'nombre_beneficio' => $beneficio->nombre_beneficio_bes,
                                                'descripcion' => $beneficio->descripcion_bes,
                                                'status' => $beneficio->estaActivo() ? 1 : 0,
                                            ], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) .
                                            ', `' .
                                            route('admin.becas.beneficios.update', $beneficio->id_bes) .
                                            '`)'" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="6"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-gift text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay beneficios registrados
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($beneficios->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $beneficios->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    {{-- Modal para crear y editar beneficio --}}
    <div id="modalBeneficio"
        class="fixed inset-0 z-50 {{ $errors->has('nombre_beneficio') || $errors->has('descripcion') || $errors->has('status') ? 'flex' : 'hidden' }} items-center justify-center p-4">

        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="cerrarModalBeneficio()"></div>

        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="relative w-full max-w-md rounded-2xl border shadow-xl overflow-hidden">

            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h3 class="flex items-center gap-2 text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    <i id="modalBeneficioIcon" class="fas fa-plus-circle text-red-800"></i>
                    <span id="modalBeneficioTitle">Nuevo Beneficio</span>
                </h3>
                <button type="button" onclick="cerrarModalBeneficio()"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form id="modalBeneficioForm" action="{{ old('_modal_action', route('admin.becas.beneficios.store')) }}" method="POST" class="rd-prevent-double-submit">
                @csrf
                <input type="hidden" name="_method" id="modalBeneficioMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal_action" id="modalBeneficioAction" value="{{ old('_modal_action', route('admin.becas.beneficios.store')) }}">

                <div class="px-5 py-5 flex flex-col gap-4">
                    <div>
                        <label for="modalBeneficioNombre" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Nombre del beneficio <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-gift text-sm"></i>
                            </span>
                            <input type="text" id="modalBeneficioNombre" name="nombre_beneficio" maxlength="255" required
                                placeholder="Ej: Ayuda económica" value="{{ old('nombre_beneficio') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('nombre_beneficio')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalBeneficioDescripcion" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Descripción <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-start justify-center px-3.5 pt-3 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-align-left text-sm"></i>
                            </span>
                            <textarea id="modalBeneficioDescripcion" name="descripcion" rows="3"
                                placeholder="Descripción del beneficio"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">{{ old('descripcion') }}</textarea>
                        </div>
                        @error('descripcion')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <span class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Estado
                        </span>
                        <label class="inline-flex cursor-pointer items-center gap-3 px-3 py-2 rounded-xl border" style="border-color: var(--border-color);">
                            <input type="hidden" name="status" value="0">
                            <input type="checkbox" id="modalBeneficioStatus" name="status" value="1" class="peer sr-only"
                                {{ old('status', 1) ? 'checked' : '' }}>
                            <span class="relative h-6 w-10 rounded-full bg-gray-300 transition peer-checked:bg-red-700 dark:bg-gray-700">
                                <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white transition peer-checked:translate-x-4"></span>
                            </span>
                            <span class="text-sm font-semibold" style="color: var(--text-main);">Activo</span>
                        </label>
                        @error('status')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-5 py-4 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="cerrarModalBeneficio()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rd-submit-btn inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-check text-xs"></i> <span id="modalBeneficioBtnText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('filtersToggle').addEventListener('click', function () {
            document.getElementById('filters').classList.toggle('hidden');
        });

        function abrirModalCrearBeneficio() {
            const storeUrl = @json(route('admin.becas.beneficios.store'));
            document.getElementById('modalBeneficioForm').action = storeUrl;
            document.getElementById('modalBeneficioAction').value = storeUrl;
            document.getElementById('modalBeneficioMethod').value = 'POST';
            document.getElementById('modalBeneficioTitle').innerText = 'Nuevo Beneficio';
            document.getElementById('modalBeneficioBtnText').innerText = 'Guardar';
            document.getElementById('modalBeneficioIcon').className = 'fas fa-plus-circle text-red-800';
            document.getElementById('modalBeneficioNombre').value = '';
            document.getElementById('modalBeneficioDescripcion').value = '';
            document.getElementById('modalBeneficioStatus').checked = true;
            const modal = document.getElementById('modalBeneficio');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalBeneficioNombre')?.focus(), 50);
        }

        function abrirModalEditarBeneficio(beneficio, updateUrl) {
            document.getElementById('modalBeneficioForm').action = updateUrl;
            document.getElementById('modalBeneficioAction').value = updateUrl;
            document.getElementById('modalBeneficioMethod').value = 'PUT';
            document.getElementById('modalBeneficioTitle').innerText = 'Editar Beneficio';
            document.getElementById('modalBeneficioBtnText').innerText = 'Actualizar';
            document.getElementById('modalBeneficioIcon').className = 'fas fa-edit text-red-800';
            document.getElementById('modalBeneficioNombre').value = beneficio.nombre_beneficio || '';
            document.getElementById('modalBeneficioDescripcion').value = beneficio.descripcion || '';
            document.getElementById('modalBeneficioStatus').checked = Number(beneficio.status) === 1;
            const modal = document.getElementById('modalBeneficio');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalBeneficioNombre')?.focus(), 50);
        }

        function cerrarModalBeneficio() {
            const modal = document.getElementById('modalBeneficio');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') cerrarModalBeneficio();
        });
    </script>
</x-app-layout>