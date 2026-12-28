<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Sedes y anexos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per ?? auth()->user()->name }}</span> ·
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    @canRoute('admin.maestros.sedes.store')
                        <button type="button" onclick="abrirModalCrearSede()"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nueva sede</span>
                        </button>
                    @endcanRoute
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">
                <form action="{{ route('admin.maestros.sedes.index') }}" method="GET" class="relative w-full">
                    <input type="hidden" name="activo" value="{{ request('activo', 1) }}">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ request('buscar') }}"
                        placeholder="Buscar sede o anexo..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl border"
                        style="border-color: var(--border-color);">
                        <span id="estadoToggleLabel"
                            class="text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            Activos
                        </span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="estadoToggle" class="sr-only peer"
                                {{ request('activo', 1) == 1 ? 'checked' : '' }}>
                            <span
                                class="w-10 h-6 bg-gray-300 dark:bg-gray-700 rounded-full peer peer-checked:bg-red-700 transition-colors relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-4">
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto" id="printArea">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center" style="width:80px;">#</th>
                                <th class="px-6 py-4 text-center">Nombre</th>
                                <th class="px-6 py-4 text-center">Dirección</th>
                                <th class="px-6 py-4 text-center">Teléfono</th>
                                <th class="px-6 py-4 text-center" style="width:140px;">Estado</th>
                                <th class="px-6 py-4 text-center" style="width:120px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($sedes as $sede)
                                <x-table-row :id="$sede->id_sed">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($sedes->currentPage() - 1) * $sedes->perPage() + $loop->iteration }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold"
                                        style="color:var(--text-main);">
                                        {{ $sede->nombre_sed }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $sede->direccion_sed ?: 'Sin dirección' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $sede->telefono_sed ?: 'Sin teléfono' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if((int) $sede->status_id === 1)
                                            <span
                                                class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900">
                                                <i class="fas fa-check-circle"></i> Activo
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900">
                                                <i class="fas fa-times-circle"></i> Inactivo
                                            </span>
                                        @endif
                                    </td>
                                    <x-table-actions :id="$sede->id_sed" baseUrl="admin/maestros/sedes"
                                        :status="(int) $sede->status_id === 1" :show="false"
                                        :on-edit="'abrirModalEditarSede(' .
                                            json_encode(['nombre' => $sede->nombre_sed, 'telefono' => $sede->telefono_sed, 'direccion' => $sede->direccion_sed], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) .
                                            ', `' .
                                            route('admin.maestros.sedes.update', $sede->id_sed) .
                                            '`)'" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="6"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-building text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay sedes registradas
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($sedes->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $sedes->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal para crear y editar sede --}}
    <div id="modalSede"
        class="fixed inset-0 z-50 {{ $errors->has('nombre') || $errors->has('telefono') || $errors->has('direccion') ? 'flex' : 'hidden' }} items-center justify-center p-4">

        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="cerrarModalSede()"></div>

        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="relative w-full max-w-md mx-3 max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-xl">

            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h3 class="flex items-center gap-2 text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    <i id="modalSedeIcon" class="fas fa-plus-circle text-red-800"></i>
                    <span id="modalSedeTitle">Nueva Sede o Anexo</span>
                </h3>
                <button type="button" onclick="cerrarModalSede()"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form id="modalSedeForm" action="{{ old('_modal_action', route('admin.maestros.sedes.store')) }}" method="POST" class="rd-prevent-double-submit">
                @csrf
                <input type="hidden" name="_method" id="modalSedeMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal_action" id="modalSedeAction" value="{{ old('_modal_action', route('admin.maestros.sedes.store')) }}">
                <input type="hidden" name="from" value="{{ request('from') }}">

                <div class="px-5 py-5 flex flex-col gap-4">
                    <div>
                        <label for="modalSedeNombre" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Nombre de la sede <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-building text-sm"></i>
                            </span>
                            <input type="text" id="modalSedeNombre" name="nombre" maxlength="255" required
                                placeholder="Ej: Sede principal" value="{{ old('nombre') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('nombre')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalSedeTelefono" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Teléfono <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-phone text-sm"></i>
                            </span>
                            <input type="text" id="modalSedeTelefono" name="telefono" maxlength="30"
                                placeholder="(123) 456-7890" value="{{ old('telefono') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('telefono')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalSedeDireccion" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Dirección <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-map-marker-alt text-sm"></i>
                            </span>
                            <input type="text" id="modalSedeDireccion" name="direccion" maxlength="255"
                                placeholder="Ingrese la dirección de la sede" value="{{ old('direccion') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('direccion')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-5 py-4 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="cerrarModalSede()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rd-submit-btn inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-check text-xs"></i> <span id="modalSedeBtnText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('js')
        <script>
            document.getElementById('estadoToggle')?.addEventListener('change', function() {
                const url = new URL(window.location.href);
                url.searchParams.set('activo', this.checked ? '1' : '0');
                window.location.href = url.toString();
            });

            function abrirModalCrearSede() {
                const storeUrl = @json(route('admin.maestros.sedes.store'));
                document.getElementById('modalSedeForm').action = storeUrl;
                document.getElementById('modalSedeAction').value = storeUrl;
                document.getElementById('modalSedeMethod').value = 'POST';
                document.getElementById('modalSedeTitle').innerText = 'Nueva Sede o Anexo';
                document.getElementById('modalSedeBtnText').innerText = 'Guardar';
                document.getElementById('modalSedeIcon').className = 'fas fa-plus-circle text-red-800';
                document.getElementById('modalSedeNombre').value = '';
                document.getElementById('modalSedeTelefono').value = '';
                document.getElementById('modalSedeDireccion').value = '';
                const modal = document.getElementById('modalSede');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
                setTimeout(() => document.getElementById('modalSedeNombre')?.focus(), 50);
            }

            function abrirModalEditarSede(sede, updateUrl) {
                document.getElementById('modalSedeForm').action = updateUrl;
                document.getElementById('modalSedeAction').value = updateUrl;
                document.getElementById('modalSedeMethod').value = 'PUT';
                document.getElementById('modalSedeTitle').innerText = 'Editar Sede o Anexo';
                document.getElementById('modalSedeBtnText').innerText = 'Actualizar';
                document.getElementById('modalSedeIcon').className = 'fas fa-edit text-red-800';
                document.getElementById('modalSedeNombre').value = sede.nombre || '';
                document.getElementById('modalSedeTelefono').value = sede.telefono || '';
                document.getElementById('modalSedeDireccion').value = sede.direccion || '';
                const modal = document.getElementById('modalSede');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
                setTimeout(() => document.getElementById('modalSedeNombre')?.focus(), 50);
            }

            function cerrarModalSede() {
                const modal = document.getElementById('modalSede');
                if (!modal) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.style.overflow = '';
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') cerrarModalSede();
            });
        </script>
    @endpush
</x-app-layout>
