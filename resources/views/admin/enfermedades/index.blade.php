<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Catálogo de Enfermedades
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Bienvenido <span class="font-bold">{{ auth()->user()->persona->nombres_per }}</span> ·
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @canRoute('admin.enfermedades.store')
                        <button type="button" onclick="abrirModalCrearEnfermedad('modal-create-edit')"
                            class="w-full sm:w-auto min-h-[42px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nueva Enfermedad</span>
                        </button>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de Buscador + Estado --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">

                <form action="{{ route('admin.enfermedades.index') }}" method="GET" class="relative w-full">
                    <input type="hidden" name="tipo" value="{{ $tipo }}">
                    <input type="hidden" name="activo" value="{{ request('activo', 1) }}">
                    @if ($returnTo)
                        <input type="hidden" name="return_to" value="{{ $returnTo }}">
                    @endif
                    @if ($editing)
                        <input type="hidden" name="editing" value="{{ $editing }}">
                    @endif

                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="search" value="{{ request('search', $search) }}"
                        placeholder="Buscar por código CIE-10/DSM-5 o nombre del diagnóstico..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass }} transition-all">
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    {{-- Toggle estado --}}
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl border"
                        style="border-color: var(--border-color);">
                        <span
                            class="text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Activos</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" id="estadoToggle" class="sr-only peer"
                                {{ request('activo', 1) == 1 ? 'checked' : '' }}>
                            <div
                                class="w-10 h-6 bg-gray-300 dark:bg-gray-700 rounded-full peer peer-checked:bg-red-800 transition-colors relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-4">
                            </div>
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
                            <tr
                                class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center" style="width: 80px;">#</th>
                                <th class="px-6 py-4 text-center">Código CIE-10</th>
                                <th class="px-6 py-4 text-center">Diagnóstico / Nombre</th>
                                <th class="px-6 py-4 text-center">Gravedad</th>
                                <th class="px-6 py-4 text-center" style="width: 120px;">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($enfermedades as $enfermedad)
                                <x-table-row :id="$enfermedad->id_efm">
                                    {{-- Numeración --}}
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($enfermedades->currentPage() - 1) * $enfermedades->perPage() + $loop->iteration }}
                                        </span>
                                    </td>

                                    {{-- Código CIE-10 --}}
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-mono font-bold bg-red-50 dark:bg-red-950/40 text-red-800 dark:text-red-300 border border-red-200 dark:border-red-900/40">
                                            {{ $enfermedad->codigo_efm ?: 'S/C' }}
                                        </span>
                                    </td>

                                    {{-- Nombre / Diagnóstico --}}
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold"
                                        style="color: var(--text-main);">
                                        {{ $enfermedad->nombre_efm }}
                                    </td>

                                    {{-- Nivel de Gravedad --}}
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @php
                                            $nivel = (int) ($enfermedad->nivel_gravedad_efm ?? 0);
                                        @endphp

                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[12px] font-black uppercase tracking-wider 
                                            {{ $nivel >= 4
                                                ? 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800'
                                                : ($nivel >= 2
                                                    ? 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-800'
                                                    : 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800') }}">

                                            <i
                                                class="fas {{ $nivel >= 4 ? 'fa-triangle-exclamation' : ($nivel >= 2 ? 'fa-circle-exclamation' : 'fa-circle-check') }} text-[9px]"></i>
                                            {{ $nivel }}
                                        </span>
                                    </td>

                                    {{-- Componente de Acciones --}}
                                    <x-table-actions 
                                    :id="$enfermedad->id_efm" 
                                    baseUrl="admin/enfermedades" 
                                    :status="$enfermedad->status_id == 1"
                                    :show="false" 
                                    :on-edit="'abrirModalEditarEnfermedad(' .
                                        htmlspecialchars(json_encode($enfermedad), ENT_QUOTES, 'UTF-8') .
                                        ', `' .
                                        route('admin.enfermedades.update', $enfermedad->id_efm) .
                                        '`)'">
                                    </x-table-actions>

                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="5"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i
                                            class="fas fa-folder-open text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay enfermedades registradas
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($enfermedades->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $enfermedades->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    @include('admin.enfermedades.modal-create-edit', [
        'modalId' => 'modal-create-edit',
        'tipo' => $tipo,
        'returnTo' => $returnTo,
        'editing' => $editing,
        'categoriaTexto' => $categoriaTexto,
    ])

    <script>
        // Toggle de estado (activo/inactivo)
        document.getElementById('estadoToggle').addEventListener('change', function() {
            const params = new URLSearchParams(window.location.search);
            params.set('activo', this.checked ? 1 : 0);
            window.location.href = "{{ route('admin.enfermedades.index') }}?" + params.toString();
        });
    </script>
</x-app-layout>
