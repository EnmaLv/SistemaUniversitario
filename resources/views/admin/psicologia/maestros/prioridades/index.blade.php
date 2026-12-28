<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Listado de Prioridades
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Niveles de gravedad en la agenda de citas.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @canRoute('admin.psicologia.maestros.prioridades.store')
                        <button type="button" onclick="abrirModalCrearPrioridad()"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nueva Prioridad</span>
                        </button>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de Buscador --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">
                <form action="{{ route('admin.psicologia.maestros.prioridades.index') }}" method="GET"
                    class="relative w-full">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ request('buscar') }}"
                        placeholder="Buscar prioridad..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-red-500' }} transition-all">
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
                                <th class="px-6 py-4 text-center">Nombre</th>
                                <th class="px-6 py-4 text-center">Nivel de Gravedad</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($prioridades as $prioridad)
                                <x-table-row :id="$prioridad->id_pat" class="disease-row">
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <div class="inline-flex items-center justify-center gap-3">
                                            <div
                                                class="w-2.5 h-2.5 rounded-full {{ $prioridad->nombre_pat === 'crítica' ? 'bg-rose-500' : ($prioridad->nombre_pat === 'alta' ? 'bg-amber-500' : ($prioridad->nombre_pat === 'media' ? 'bg-red-700' : ($prioridad->nombre_pat === 'baja' ? 'bg-emerald-500' : 'bg-red-700'))) }}">
                                            </div>
                                            <span class="font-bold uppercase tracking-wider text-xs"
                                                style="color: var(--text-main);">
                                                {{ $prioridad->nombre_pat }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span
                                            class="inline-flex items-center px-3 py-1 text-[10px] font-black rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                                            Nivel {{ $prioridad->nivel_gravedad_pat }}
                                        </span>
                                    </td>

                                    @if ($prioridad->psicologo_use_id === null)
                                        <x-table-actions :id="$prioridad->id_pat" />
                                    @else
                                        <x-table-actions :id="$prioridad->id_pat">
                                            @canRoute('admin.psicologia.maestros.prioridades.destroy')
                                                <form id="form-delete-{{ $prioridad->id_pat }}"
                                                    action="{{ route('admin.psicologia.maestros.prioridades.destroy', $prioridad->id_pat) }}"
                                                    method="POST" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button"
                                                        onclick="event.stopPropagation(); confirmDeletePrioridad({{ $prioridad->id_pat }}, '{{ $prioridad->nivel_gravedad_pat }}', {{ $prioridad->uso_count }})"
                                                        class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                        title="Eliminar Prioridad">
                                                        <i class="fas fa-trash-alt text-xs"></i>
                                                    </button>
                                                </form>
                                            @endcanRoute
                                        </x-table-actions>
                                    @endif
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="3"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        No hay prioridades registradas
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($prioridades->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $prioridades->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    {{-- Modal para crear prioridad --}}
    <div id="modalPrioridad"
        class="fixed inset-0 z-50 {{ $errors->has('nombre') || $errors->has('nivel_gravedad') ? 'flex' : 'hidden' }} items-center justify-center p-3 sm:p-4">

        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="cerrarModalPrioridad()"></div>

        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="relative w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-xl">

            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h3 class="flex items-center gap-2 text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    <i class="fas fa-plus-circle text-red-800"></i>
                    <span>Nueva Prioridad</span>
                </h3>
                <button type="button" onclick="cerrarModalPrioridad()"
                    class="w-10 h-10 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form action="{{ route('admin.psicologia.maestros.prioridades.store') }}" method="POST" class="rd-prevent-double-submit">
                @csrf

                <div class="px-5 py-5 flex flex-col gap-4">
                    <div>
                        <label for="modalPrioridadNombre" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Nombre de Prioridad <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-flag text-sm"></i>
                            </span>
                            <input type="text" id="modalPrioridadNombre" name="nombre" maxlength="50" required
                                placeholder="Ej: Especial, Seguimiento Continuo..." value="{{ old('nombre') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('nombre')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalPrioridadNivel" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Nivel de Gravedad <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-signal text-sm"></i>
                            </span>
                            <select id="modalPrioridadNivel" name="nivel_gravedad" required
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                <option value="">Selecciona un nivel libre...</option>
                                @foreach ([2, 3, 4, 6, 8, 9] as $nivel)
                                    <option value="{{ $nivel }}" {{ old('nivel_gravedad') == $nivel ? 'selected' : '' }}>Nivel {{ $nivel }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('nivel_gravedad')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                        <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                            Los niveles 1 (Baja), 5 (Media), 7 (Alta) y 10 (Crítica) están reservados por el sistema.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-5 py-4 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="cerrarModalPrioridad()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rd-submit-btn inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-check text-xs"></i> <span>Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>

<script>
    function abrirModalCrearPrioridad() {
        document.getElementById('modalPrioridadNombre').value = '';
        document.getElementById('modalPrioridadNivel').value = '';
        const modal = document.getElementById('modalPrioridad');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        setTimeout(() => document.getElementById('modalPrioridadNombre')?.focus(), 50);
    }

    function cerrarModalPrioridad() {
        const modal = document.getElementById('modalPrioridad');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') cerrarModalPrioridad();
    });
    function confirmDeletePrioridad(id, nivel, usoCount) {
        if (usoCount > 0) {
            window.AppModal.show(
                'Acción no permitida',
                'No puedes eliminar esta prioridad porque está siendo utilizada por uno o más pacientes.', {
                    type: 'alert',
                    btnText: 'Entendido'
                }
            );
        } else {
            window.AppModal.show(
                '¿Eliminar Prioridad?',
                '¿Seguro que deseas eliminar esta prioridad? El nivel ' + nivel + ' quedará libre.', {
                    type: 'confirm',
                    btnText: 'Sí, eliminar',
                    intent: 'danger'
                }
            ).then(result => {
                if (result) document.getElementById('form-delete-' + id).submit();
            });
        }
    }
</script>
