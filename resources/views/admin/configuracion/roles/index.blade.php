<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Roles
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Definición de permisos y accesos · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @canRoute('admin.configuracion.roles.create')
                        <a href="{{ route('admin.configuracion.roles.create') }}"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Crear rol</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de Buscador --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">

                <form action="{{ route('admin.configuracion.roles.index') }}" method="GET"
                    class="relative w-full">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="q" value="{{ request('q') }}"
                        placeholder="Buscar por nombre o descripción..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                </form>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">

                <div class="overflow-x-auto" id="printArea">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">#</th>
                                <th class="px-6 py-4 text-center">Nombre del rol</th>
                                <th class="px-6 py-4 text-center">Descripción</th>
                                <th class="px-6 py-4 text-center">Permisos</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($roles as $rol)
                                <x-table-row :id="$rol->id_rol">
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold text-gray-500 dark:text-gray-400">
                                        {{ ($roles->currentPage()-1)*$roles->perPage()+$loop->iteration }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold" style="color: var(--text-main);">
                                        <span class="inline-flex items-center gap-1 rounded-lg border border-gray-300 dark:border-gray-800 px-3 py-1 text-xs font-extrabold uppercase tracking-wide" style="color: var(--color-primary);">
                                            <i class="fas fa-user-tag"></i>
                                            {{ strtoupper($rol->nombre_rol) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">
                                        <span title="{{ $rol->descripcion_rol }}">
                                            {{ \Illuminate\Support\Str::limit($rol->descripcion_rol, 80) ?? 'Sin descripción' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 rounded-lg border border-gray-300 dark:border-gray-800 px-2.5 py-1 text-xs font-bold" style="color: var(--text-main);">
                                            <i class="fas fa-key text-[10px]" style="color: var(--color-primary);"></i>
                                            {{ $rol->permisos_count }}
                                        </span>
                                    </td>
                                    @php
                                        $protected = ['Empleado', 'Obrero', 'Administrador'];
                                        $isProtected = in_array(strtolower($rol->nombre_rol ?? ''), array_map('strtolower', $protected));
                                    @endphp
                                    @if (!$isProtected)
                                        <x-table-actions :id="$rol->id_rol" baseUrl="admin/configuracion/roles" :show="false" :toggle="false">
                                            @canRoute('admin.configuracion.roles.destroy')
                                            <form action="{{ route('admin.configuracion.roles.destroy', $rol->id_rol) }}"
                                                method="POST" class="inline delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" onclick="event.stopPropagation()"
                                                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors btn-delete"
                                                    title="Eliminar rol">
                                                    <i class="fas fa-trash-alt text-xs"></i>
                                                </button>
                                            </form>
                                            @endcanRoute
                                        </x-table-actions>
                                    @else
                                        <td class="px-6 py-4 text-center whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1 rounded-lg border border-gray-300 dark:border-gray-800 px-3 py-1 text-xs font-bold text-gray-500 dark:text-gray-400">
                                                <i class="fas fa-lock"></i> Protegido
                                            </span>
                                        </td>
                                    @endif
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="5"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-shield-alt text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No se encontraron roles registrados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($roles->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $roles->appends(request()->query())->links('components.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            // Integración de SweetAlert2 para la eliminación
            document.querySelectorAll('.btn-delete').forEach(button => {
                button.addEventListener('click', function(){
                    Swal.fire({
                        title: '¿Eliminar Rol?',
                        text: "Esto podría afectar el acceso de los usuarios vinculados.",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: 'var(--color-primary)',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Sí, eliminar',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            this.closest('form').submit();
                        }
                    })
                });
            });
        });
    </script>
</x-app-layout>
