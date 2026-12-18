<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            <div x-data="{ search: '', items: {{ json_encode($plantillas->pluck('titulo_sph')->map(function($t) { return strtolower($t); })) }} }">
                {{-- Encabezado de la página --}}
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                            Anexos Clínicos
                        </h1>
                        <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                            Campos adicionales para evaluaciones específicas según las necesidades del paciente.
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        @canRoute('admin.psicologia.maestros.plantillas.create')
                            <a href="{{ route('admin.psicologia.maestros.plantillas.create') }}"
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                                <i class="fas fa-plus text-xs"></i>
                                <span>Nuevo Anexo</span>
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
                        <input type="text" x-model="search"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all"
                            placeholder="Buscar por título...">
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
                                    <th class="px-6 py-4 text-center">Título</th>
                                    <th class="px-6 py-4 text-center">Descripción</th>
                                    <th class="px-6 py-4 text-center">Estado</th>
                                    <th class="px-6 py-4 text-center">Acciones</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                                @forelse($plantillas as $plantilla)
                                    <x-table-row :id="$plantilla->id_sph"
                                        x-show="search === '' || '{{ strtolower($plantilla->titulo_sph) }}'.includes(search.toLowerCase())">
                                        <td class="px-6 py-4 text-center whitespace-nowrap font-bold"
                                            style="color: var(--text-main);">
                                            {{ $plantilla->titulo_sph }}
                                        </td>
                                        <td class="px-6 py-4 text-center text-gray-500 dark:text-gray-400 max-w-md truncate">
                                            {{ $plantilla->descripcion_general_sph ?? 'Sin descripción adicional.' }}
                                        </td>
                                        <td class="px-6 py-4 text-center whitespace-nowrap">
                                            @if ($plantilla->esta_en_uso)
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 border border-amber-200 dark:border-amber-800/50"
                                                    title="Esta plantilla ya está siendo utilizada por un paciente y no puede ser modificada.">
                                                    <i class="fas fa-lock text-[9px]"></i>
                                                    En uso
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/50">
                                                    Disponible
                                                </span>
                                            @endif
                                        </td>

                                        @if ($plantilla->esta_en_uso)
                                            <x-table-actions :id="$plantilla->id_sph" />
                                        @else
                                            <x-table-actions :id="$plantilla->id_sph"
                                                baseUrl="admin/psicologia/maestros/plantillas"
                                                :show="false" :edit="true" :toggle="false">
                                                @canRoute('admin.psicologia.maestros.plantillas.destroy')
                                                    <form action="{{ route('admin.psicologia.maestros.plantillas.destroy', $plantilla->id_sph) }}"
                                                        method="POST" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button"
                                                            onclick="event.stopPropagation(); window.AppModal.confirm('Confirmar eliminación', '¿Estás seguro de eliminar esta plantilla?').then(c => { if(c) this.closest('form').submit(); });"
                                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                            title="Eliminar Plantilla">
                                                            <i class="fas fa-trash-alt text-xs"></i>
                                                        </button>
                                                    </form>
                                                @endcanRoute
                                            </x-table-actions>
                                        @endif
                                    </x-table-row>
                                @empty
                                    <tr>
                                        <td colspan="4"
                                            class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                            <i class="fas fa-folder-open text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                            No tienes plantillas creadas
                                        </td>
                                    </tr>
                                @endforelse

                                <tr x-show="search !== '' && !items.some(t => t.includes(search.toLowerCase()))" x-cloak>
                                    <td colspan="4"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-search text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        Sin anexos clínicos encontrados
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    @if($plantillas->hasPages())
                        <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                            {{ $plantillas->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
