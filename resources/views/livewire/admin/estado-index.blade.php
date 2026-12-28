<div x-data="{ abrirCrear: false, abrirEditar: false }">
    @include('admin.estado.modales.createModal')
    @include('admin.estado.modales.editModal')

    <script>
        (() => {
            const registerEstadoListeners = () => {
                Livewire.on('abrir-modal-crear-estado', () => {
                    const modal = document.getElementById('modalCrearEstado');
                    if (modal) {
                        modal.classList.remove('hidden');
                        modal.classList.add('flex');
                        document.getElementById('nombre_estado_crear')?.focus();
                    }
                });
                Livewire.on('abrir-modal-editar-estado', () => {
                    const modal = document.getElementById('modalEditarEstado');
                    if (modal) {
                        modal.classList.remove('hidden');
                        modal.classList.add('flex');
                        document.getElementById('nombre_estado_editar')?.focus();
                    }
                });
                Livewire.on('swal', data => {
                    if (data.title === '¡Éxito!') {
                        document.getElementById('modalCrearEstado')?.classList.add('hidden');
                        document.getElementById('modalCrearEstado')?.classList.remove('flex');
                    }
                    if (data.title === 'Actualizado') {
                        document.getElementById('modalEditarEstado')?.classList.add('hidden');
                        document.getElementById('modalEditarEstado')?.classList.remove('flex');
                    }
                    Swal.fire({
                        icon: data.icon, title: data.title, text: data.text,
                        confirmButtonColor: '#991b1b', timer: 3000, timerProgressBar: true
                    });
                });
            Livewire.on('confirm-delete', data => {
                Swal.fire({
                    title: '¿Estás seguro?', text: '¿Desea inactivar el estado?', icon: 'warning',
                    showCancelButton: true, confirmButtonText: 'Sí, inactivar',
                    cancelButtonText: 'Cancelar', confirmButtonColor: '#991b1b',
                    cancelButtonColor: '#4b5563'
                }).then(result => {
                    if (result.isConfirmed) Livewire.dispatch('destroy-estado', { id: data.id });
                });
            });
            Livewire.on('confirm-activate', data => {
                Swal.fire({
                    title: '¿Reactivar estado?',
                    text: 'El estado volverá a estar disponible en el sistema.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, reactivar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#991b1b',
                    cancelButtonColor: '#4b5563'
                }).then(result => {
                    if (result.isConfirmed) Livewire.dispatch('activate-estado', { id: data.id });
                });
            });
            };

            if (window.Livewire) {
                registerEstadoListeners();
            } else {
                document.addEventListener('livewire:init', registerEstadoListeners, { once: true });
            }
        })();
    </script>

    {{-- Card de Buscador + Estado --}}
    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
        class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">
        <div class="relative w-full">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                <i class="fas fa-search text-sm"></i>
            </div>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Buscar estado..."
                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <div class="flex items-center gap-2 px-3 py-2 rounded-xl border" style="border-color: var(--border-color);">
                <span class="text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Activos</span>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input wire:model.live="filtroEstado" type="checkbox" class="sr-only peer">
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
                        <th class="px-6 py-4 text-center" style="width:80px;">#</th>
                        <th class="px-6 py-4 text-center">Estado</th>
                        <th class="px-6 py-4 text-center">Estado del registro</th>
                        <th class="px-6 py-4 text-center" style="width:120px;">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                    @forelse ($estados as $datos)
                        <x-table-row :id="$datos->id_esd">
                            <td class="px-6 py-4 text-center whitespace-nowrap"><span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">{{ ($estados->currentPage()-1)*$estados->perPage()+$loop->iteration }}</span></td>
                            <td class="px-6 py-4 text-center whitespace-nowrap font-bold" style="color:var(--text-main);">{{ $datos->nombre_esd }}</td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @if((int) $datos->status_id === 1)
                                    <span class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900"><i class="fas fa-check-circle"></i> Activo</span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-3 py-1 text-[10px] font-black rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900"><i class="fas fa-times-circle"></i> Inactivo</span>
                                @endif
                            </td>
                            <x-table-actions :id="$datos->id_esd" baseUrl="admin/estado" :status="(int) $datos->status_id === 1" :show="false" :edit="false" :toggle="false">
                                @canAction('ubicaciones_estados', 'editar')
                                    <button type="button" onclick="event.stopPropagation()" wire:click="edit({{ $datos->id_esd }})" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-amber-500 hover:bg-amber-100 dark:hover:bg-amber-950/50 transition-colors" title="Editar"><i class="fas fa-edit text-xs"></i></button>
                                @endcanAction
                                @if((int) $datos->status_id === 1)
                                    @canAction('ubicaciones_estados', 'eliminar')
                                        <button onclick="event.stopPropagation()" wire:click="confirmDestroy({{ $datos->id_esd }})" type="button" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors" title="Inactivar"><i class="fas fa-trash-alt text-xs"></i></button>
                                    @endcanAction
                                @else
                                    @canAction('ubicaciones_estados', 'activar')
                                        <button onclick="event.stopPropagation()" wire:click="confirmActivate({{ $datos->id_esd }})" type="button" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors" title="Activar"><i class="fas fa-check text-xs"></i></button>
                                    @endcanAction
                                @endif
                            </x-table-actions>
                        </x-table-row>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                <i class="fas fa-map-marked-alt text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                No hay estados registrados
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($estados->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">{{ $estados->onEachSide(1)->links('components.pagination-livewire') }}</div>
        @endif
    </div>
</div>
