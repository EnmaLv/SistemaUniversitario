<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            @if (session('error'))
                <div class="p-4 mb-6 text-sm text-rose-800 rounded-2xl bg-rose-50 dark:bg-rose-900/30 dark:text-rose-400 border border-rose-200 dark:border-rose-800 flex items-center gap-3">
                    <i class="fas fa-exclamation-circle text-rose-600 dark:text-rose-400 text-lg"></i>
                    <span><strong class="font-black uppercase tracking-wider text-[10px] block mb-0.5">Error</strong>{{ session('error') }}</span>
                </div>
            @endif

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Avances de Sesión
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Gestiona las opciones de avance configurables para las notas de evolución en Salud Mental.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @canRoute('admin.psicologia.maestros.avances_sesion.create')
                        <a href="{{ route('admin.psicologia.maestros.avances_sesion.create') }}"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nuevo Avance</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de Buscador --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">
                <form action="{{ route('admin.psicologia.maestros.avances_sesion.index') }}" method="GET"
                    class="relative w-full">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Buscar por nombre o nivel de avance..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                </form>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">Valor</th>
                                <th class="px-6 py-4 text-center">Nombre</th>
                                <th class="px-6 py-4 text-center">Origen</th>
                                <th class="px-6 py-4 text-center">Escala</th>
                                <th class="px-6 py-4 text-center">Descripción</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($avances as $avance)
                                @php
                                    $valorColor = match(true) {
                                        $avance->valor_avs >= 7 => 'bg-emerald-500',
                                        $avance->valor_avs >= 4 => 'bg-amber-500',
                                        default => 'bg-rose-500',
                                    };
                                    $barWidth = ($avance->valor_avs / 10) * 100;
                                    $enUso = !$avance->es_sistema_avs && \App\Models\salud\AvanceSesion::enUsoUltimaNota($avance->id_avs, Auth::id());
                                @endphp

                                <x-table-row :id="$avance->id_avs">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-900">
                                            {{ $avance->valor_avs }}/10
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold uppercase"
                                        style="color: var(--text-main);">
                                        {{ $avance->nombre_avs }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($avance->es_sistema_avs)
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800">
                                                <i class="fas fa-shield-alt text-[9px]"></i> Sistema
                                            </span>
                                        @elseif ($enUso)
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                                <i class="fas fa-lock text-[9px]"></i> En Uso
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 border border-gray-200 dark:border-gray-700">
                                                <i class="fas fa-user text-[9px]"></i> Personalizado
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap min-w-[140px]">
                                        <div class="flex items-center justify-center gap-2">
                                            <div class="w-24 bg-gray-100 dark:bg-gray-800 rounded-full h-2 overflow-hidden border border-gray-200/50 dark:border-gray-700/50">
                                                <div class="h-full rounded-full {{ $valorColor }} transition-all duration-500" style="width: {{ $barWidth }}%"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center text-gray-500 dark:text-gray-400 max-w-xs truncate">
                                        {{ $avance->descripcion_avs ?? 'Sin descripción configurada.' }}
                                    </td>

                                    @if ($avance->es_sistema_avs || $enUso)
                                        <x-table-actions :id="$avance->id_avs" />
                                    @else
                                        <x-table-actions :id="$avance->id_avs"
                                            baseUrl="admin/psicologia/maestros/avances_sesion"
                                            :show="false" :edit="true" :toggle="false">
                                            @canRoute('admin.psicologia.maestros.avances_sesion.destroy')
                                                <form action="{{ route('admin.psicologia.maestros.avances_sesion.destroy', $avance->id_avs) }}"
                                                    method="POST" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button"
                                                        onclick="event.stopPropagation(); AppModal.confirm('Confirmar', '¿Estás seguro de eliminar este avance? Se realizará un borrado lógico.').then(c => { if(c) this.closest('form').submit(); });"
                                                        class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                        title="Eliminar Avance">
                                                        <i class="fas fa-trash-alt text-xs"></i>
                                                    </button>
                                                </form>
                                            @endcanRoute
                                        </x-table-actions>
                                    @endif
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="6"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-chart-line text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay avances de sesión registrados
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($avances->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $avances->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
