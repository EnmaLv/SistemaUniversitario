<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            <div x-data="{ search: '', items: {{ json_encode($campos->pluck('titulo_cne')->map(function ($t) {return strtolower($t);})) }} }">
                {{-- Encabezado de la página --}}
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                            Campos de Evolución
                        </h1>
                        <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                            Gestiona tus campos personalizados para las notas de evolución.
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        @canRoute('admin.psicologia.maestros.campos_evolucion.create')
                            <a href="{{ route('admin.psicologia.maestros.campos_evolucion.create') }}"
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                                <i class="fas fa-plus text-xs"></i>
                                <span>Nuevo Campo</span>
                            </a>
                        @endcanRoute
                    </div>
                </div>

                {{-- Card de Buscador --}}
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">
                    <div class="relative w-full">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" x-model="search" placeholder="Buscar campo de evolución..."
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                    </div>
                </div>

                {{-- Card de la Tabla --}}
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr
                                    class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                    <th class="px-6 py-4 text-center">Título / Nombre del Campo</th>
                                    <th class="px-6 py-4 text-center">Tipo</th>
                                    <th class="px-6 py-4 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                                @forelse($campos as $campo)
                                    <x-table-row :id="$campo->id_cne"
                                        x-show="search === '' || '{{ strtolower($campo->titulo_cne) }}'.includes(search.toLowerCase())">
                                        <td class="px-6 py-4 text-center whitespace-nowrap font-bold"
                                            style="color: var(--text-main);">
                                            {{ $campo->titulo_cne }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            @if (is_null($campo->psicologo_use_id))
                                                <span
                                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 border border-amber-200 dark:border-amber-800/50">
                                                    <i class="fas fa-shield-alt text-[9px]"></i>
                                                    Predefinido
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800/50">
                                                    <i class="fas fa-user-edit text-[9px]"></i>
                                                    Personalizado
                                                </span>
                                            @endif
                                        </td>

                                        @if (!is_null($campo->psicologo_use_id))
                                            <x-table-actions :id="$campo->id_cne"
                                                baseUrl="admin/psicologia/maestros/campos_evolucion"
                                                :show="false" :edit="true" :toggle="false">
                                                @canRoute('admin.psicologia.maestros.campos_evolucion.destroy')
                                                    <form action="{{ route('admin.psicologia.maestros.campos_evolucion.destroy', $campo->id_cne) }}"
                                                        method="POST" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button"
                                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                            onclick="event.stopPropagation(); window.AppModal.confirm('Confirmar eliminación', '¿Estás seguro de eliminar este campo?').then(c => { if(c) this.closest('form').submit(); })"
                                                            title="Eliminar">
                                                            <i class="fas fa-trash-alt text-xs"></i>
                                                        </button>
                                                    </form>
                                                @endcanRoute
                                            </x-table-actions>
                                        @else
                                            <x-table-actions :id="$campo->id_cne" />
                                        @endif
                                    </x-table-row>
                                @empty
                                    <tr>
                                        <td colspan="3"
                                            class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                            <i class="fas fa-folder-open text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                            No se encontraron campos de evolución registrados.
                                        </td>
                                    </tr>
                                @endforelse

                                <tr x-show="search !== '' && !items.some(t => t.includes(search.toLowerCase()))" x-cloak>
                                    <td colspan="3"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-magnifying-glass text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        Sin coincidencias para la búsqueda.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    @if ($campos->hasPages())
                        <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                            {{ $campos->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
