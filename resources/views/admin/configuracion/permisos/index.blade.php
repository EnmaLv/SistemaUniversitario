<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Permisos especiales
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Asignación granular por usuario · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <span
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-200 dark:border-gray-700 px-4 py-2 text-xs font-bold text-gray-500 dark:text-gray-400"
                    style="background-color: var(--bg-card);">
                    <i class="fas fa-info-circle" style="color: var(--color-primary);"></i>
                    Los permisos especiales se suman al rol base
                </span>
            </div>

            {{-- Card de Buscador --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">

                <form action="{{ route('admin.configuracion.permisos.index') }}" method="GET"
                    class="relative w-full">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="q" value="{{ request('q') }}"
                        placeholder="Buscar por nombre o usuario..."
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
                                <th class="px-6 py-4 text-center">Identificación</th>
                                <th class="px-6 py-4 text-center">Nombre y apellido</th>
                                <th class="px-6 py-4 text-center">Rol asignado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($usuarios as $usuario)
                                <x-table-row :id="$usuario->id_use">
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400 font-bold">
                                        {{ $loop->iteration + ($usuarios->currentPage() - 1) * $usuarios->perPage() }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800 font-mono">
                                            {{ $usuario->username_use }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold" style="color: var(--text-main);">
                                        {{ $usuario->persona->nombres_per . ' ' . $usuario->persona->apellidos_per ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @php
                                            $rolNombre =
                                                $usuario->roles->pluck('nombre_rol')->first() ?:
                                                $usuario->perfil->nombre_perfil ?? 'Usuario Base';
                                        @endphp
                                        <span class="inline-flex items-center gap-1 rounded-lg border border-gray-300 dark:border-gray-800 px-2.5 py-1 text-xs font-medium text-gray-500 dark:text-gray-400">
                                            <i class="fas fa-briefcase text-[10px]"></i> {{ $rolNombre }}
                                        </span>
                                        @if ($usuario->permisos_directos_count > 0)
                                            <span class="ml-1 inline-flex items-center gap-1 rounded-lg border border-red-200 dark:border-red-900 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-red-700 dark:text-red-400 bg-red-50 dark:bg-red-950/30">
                                                <i class="fas fa-sliders-h"></i> {{ $usuario->permisos_directos_count }} excepciones
                                            </span>
                                        @endif
                                    </td>

                                    @php
                                        $auth = auth()->user();
                                        $isSelfAdmin =
                                            $auth && $auth->id_use == $usuario->id_use && $auth->esSuperAdmin();
                                    @endphp

                                    @if (!$isSelfAdmin)
                                        <x-table-actions :id="$usuario->id_use" baseUrl="admin/configuracion/permisos"
                                            :show="false" :toggle="false" />
                                    @else
                                        <td class="px-6 py-4 text-center whitespace-nowrap">
                                            <span class="text-gray-400 dark:text-gray-500 text-xs font-bold"
                                                title="El administrador principal no puede editar sus propios permisos granulares">
                                                <i class="fas fa-lock mr-1"></i> Protegido
                                            </span>
                                        </td>
                                    @endif
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="5"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-users-slash text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No se encontraron usuarios para la búsqueda.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($usuarios->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $usuarios->appends(request()->query())->onEachSide(1)->links('components.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
