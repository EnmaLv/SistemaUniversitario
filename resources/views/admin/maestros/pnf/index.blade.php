<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    @include('components.alert')

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">Programas de Formación</h1>
            <p class="mt-1 text-xs font-medium text-gray-500 sm:text-sm dark:text-gray-400">
                Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per }}</span> ·
                {{ \Carbon\Carbon::now()->format('d/m/Y') }}
            </p>
        </div>
        <div class="flex items-center gap-3">
            @canRoute('admin.maestros.pnf.store')
                <button type="button" onclick="abrirModalCrearPnf()"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                    <i class="fas fa-plus text-xs"></i>
                    <span>Nuevo programa</span>
                </button>
            @endcanRoute
        </div>
    </div>
    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
        class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">
        <form action="{{ route('admin.maestros.pnf.index') }}" method="GET" class="relative w-full">
            <input type="hidden" name="status_id" value="{{ request('status_id', 1) }}">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400"><i class="fas fa-search text-sm"></i></div>
            <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar programa de formación..."
                class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all"
                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);">
        </form>
        <div class="flex items-center gap-3 shrink-0">
            <div class="flex shrink-0 cursor-pointer items-center gap-2 rounded-xl border px-3 py-2"
                style="border-color: var(--border-color);"
                role="button"
                tabindex="0"
                onclick="window.location.href = this.dataset.url"
                onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); window.location.href = this.dataset.url; }"
                data-url="{{ request()->fullUrlWithQuery(['status_id' => (int) request('status_id', 1) === 1 ? 2 : 1]) }}">
                <span class="text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Activos</span>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="checkbox" id="estadoToggle" class="peer sr-only" tabindex="-1"
                        {{ (int) request('status_id', 1) === 1 ? 'checked' : '' }}
                        aria-label="Mostrar programas activos">
                    <div class="w-10 h-6 bg-gray-300 dark:bg-gray-700 rounded-full peer peer-checked:bg-red-700 transition-colors relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-4"></div>
                </label>
            </div>
        </div>
    </div>

    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
        class="rounded-2xl border shadow-sm overflow-hidden">
        <div class="overflow-x-auto" id="printArea">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                        <th class="px-6 py-4 text-center" style="width:80px;">#</th><th class="px-6 py-4 text-center">Programa de Formación</th><th class="px-6 py-4 text-center">Correo de coordinación</th><th class="px-6 py-4 text-center" style="width:140px;">Estado</th><th class="px-6 py-4 text-center" style="width:120px;">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                    @forelse($pnfs as $pnf)
                        <x-table-row :id="$pnf->id_prg">
                            <td class="px-6 py-4 text-center whitespace-nowrap"><span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">{{ ($pnfs->currentPage() - 1) * $pnfs->perPage() + $loop->iteration }}</span></td>
                            <td class="px-6 py-4 text-center whitespace-nowrap font-bold" style="color: var(--text-main);">{{ $pnf->nombre_prg }}</td>
                            <td class="px-6 py-4 text-center whitespace-nowrap" style="color: var(--text-muted);">{{ $pnf->correo_coordinacion_prg ?: '—' }}</td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @if ($pnf->status_id == 1)
                                    <span class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-[10px] font-black text-emerald-600 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-400"><i class="fas fa-check-circle"></i> Activo</span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1 text-[10px] font-black text-rose-600 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-400"><i class="fas fa-times-circle"></i> Inactivo</span>
                                @endif
                            </td>
                            <x-table-actions :id="$pnf->id_prg" baseUrl="admin/maestros/pnf" :status="$pnf->status_id == 1" :show="false" :edit="false" :toggle="false">
                                        @canRoute('admin.maestros.pnf.update')
                                            <button type="button"
                                                onclick="event.stopPropagation(); abrirModalEditarPnf({{ json_encode(['nombre' => $pnf->nombre_prg, 'correo' => $pnf->correo_coordinacion_prg, 'status_id' => $pnf->status_id], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) }}, '{{ route('admin.maestros.pnf.update', ['id' => $pnf->id_prg]) }}')"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-amber-500 hover:bg-amber-100 dark:hover:bg-amber-950/50 transition-colors" title="Editar">
                                                <i class="fas fa-edit text-xs"></i>
                                            </button>
                                        @endcanRoute
                                        @if ($pnf->status_id == 1)
                                            @canRoute('admin.maestros.pnf.destroy')
                                                <form action="{{ route('admin.maestros.pnf.destroy', ['id' => $pnf->id_prg]) }}" method="POST" class="inline">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors" onclick="event.stopPropagation(); confirmDelete(event, this)" title="Inactivar"><i class="fas fa-trash-alt text-xs"></i></button>
                                                </form>
                                            @endcanRoute
                                        @else
                                            @canRoute('admin.maestros.pnf.activar')
                                                <form action="{{ route('admin.maestros.pnf.activar', $pnf->id_prg) }}" method="POST" class="inline">
                                                    @csrf @method('PUT')
                                                    <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors" onclick="event.stopPropagation(); confirmDelete(event, this)" title="Activar"><i class="fas fa-check text-xs"></i></button>
                                                </form>
                                            @endcanRoute
                                        @endif
                            </x-table-actions>
                        </x-table-row>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-xs font-bold uppercase tracking-wider text-gray-400"><i class="fas fa-graduation-cap mb-3 block text-3xl text-gray-300 dark:text-gray-700"></i>No hay programas de formación registrados</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pnfs->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                {{ $pnfs->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
            </div>
        @endif
    </div>

    {{-- Modal para crear y editar programa de formación --}}
    <div id="modalPnf"
        class="fixed inset-0 z-50 {{ $errors->has('nombre') || $errors->has('correo_coordinacion_prg') || $errors->has('status_id') ? 'flex' : 'hidden' }} items-center justify-center p-4">

        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="cerrarModalPnf()"></div>

        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="relative w-full max-w-md mx-3 max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-xl">

            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h3 class="flex items-center gap-2 text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    <i id="modalPnfIcon" class="fas fa-plus-circle text-red-800"></i>
                    <span id="modalPnfTitle">Nuevo Programa de Formación</span>
                </h3>
                <button type="button" onclick="cerrarModalPnf()"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form id="modalPnfForm" action="{{ old('_modal_action', route('admin.maestros.pnf.store')) }}" method="POST" class="rd-prevent-double-submit">
                @csrf
                <input type="hidden" name="_method" id="modalPnfMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal_action" id="modalPnfAction" value="{{ old('_modal_action', route('admin.maestros.pnf.store')) }}">
                <input type="hidden" name="from" value="{{ request('from') }}">

                <div class="px-5 py-5 flex flex-col gap-4">
                    <div>
                        <label for="modalPnfNombre" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Nombre del programa <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-graduation-cap text-sm"></i>
                            </span>
                            <input type="text" id="modalPnfNombre" name="nombre" maxlength="255" required
                                placeholder="Ej: Ingeniería en Informática" value="{{ old('nombre') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('nombre')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalPnfCorreo" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Correo de coordinación <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-envelope text-sm"></i>
                            </span>
                            <input type="email" id="modalPnfCorreo" name="correo_coordinacion_prg" maxlength="255"
                                placeholder="coordinacion@uptp.edu.ve" value="{{ old('correo_coordinacion_prg') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('correo_coordinacion_prg')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="modalPnfStatusWrap" class="{{ old('_method') === 'PUT' ? '' : 'hidden' }}">
                        <label for="modalPnfStatus" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Estado
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-toggle-on text-sm"></i>
                            </span>
                            <select id="modalPnfStatus" name="status_id"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                <option value="1" {{ old('status_id', 1) == 1 ? 'selected' : '' }}>Activo</option>
                                <option value="2" {{ old('status_id') == 2 ? 'selected' : '' }}>Inactivo</option>
                            </select>
                        </div>
                        @error('status_id')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-5 py-4 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="cerrarModalPnf()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rd-submit-btn inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-check text-xs"></i> <span id="modalPnfBtnText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
        </div>
    </div>
@push('js')
    <script>
        function abrirModalCrearPnf() {
            const storeUrl = @json(route('admin.maestros.pnf.store'));
            document.getElementById('modalPnfForm').action = storeUrl;
            document.getElementById('modalPnfAction').value = storeUrl;
            document.getElementById('modalPnfMethod').value = 'POST';
            document.getElementById('modalPnfTitle').innerText = 'Nuevo Programa de Formación';
            document.getElementById('modalPnfBtnText').innerText = 'Guardar';
            document.getElementById('modalPnfIcon').className = 'fas fa-plus-circle text-red-800';
            document.getElementById('modalPnfNombre').value = '';
            document.getElementById('modalPnfCorreo').value = '';
            document.getElementById('modalPnfStatus').value = '1';
            document.getElementById('modalPnfStatusWrap').classList.add('hidden');
            const modal = document.getElementById('modalPnf');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalPnfNombre')?.focus(), 50);
        }

        function abrirModalEditarPnf(pnf, updateUrl) {
            document.getElementById('modalPnfForm').action = updateUrl;
            document.getElementById('modalPnfAction').value = updateUrl;
            document.getElementById('modalPnfMethod').value = 'PUT';
            document.getElementById('modalPnfTitle').innerText = 'Editar Programa de Formación';
            document.getElementById('modalPnfBtnText').innerText = 'Actualizar';
            document.getElementById('modalPnfIcon').className = 'fas fa-edit text-red-800';
            document.getElementById('modalPnfNombre').value = pnf.nombre || '';
            document.getElementById('modalPnfCorreo').value = pnf.correo || '';
            document.getElementById('modalPnfStatus').value = String(pnf.status_id || 1);
            document.getElementById('modalPnfStatusWrap').classList.remove('hidden');
            const modal = document.getElementById('modalPnf');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalPnfNombre')?.focus(), 50);
        }

        function cerrarModalPnf() {
            const modal = document.getElementById('modalPnf');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') cerrarModalPnf();
        });

        function confirmDelete(event, button) {
            event.preventDefault();
            Swal.fire({ title: '¿Estás seguro?', text: button.closest('form').action.includes('/activar') ? '¿Desea activar el programa?' : '¿Desea inactivar el programa?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#991b1b', cancelButtonColor: '#4b5563', confirmButtonText: 'Sí, continuar', cancelButtonText: 'Cancelar' }).then((result) => { if (result.isConfirmed) button.closest('form').submit(); });
        }
    </script>
@endpush
</x-app-layout>
