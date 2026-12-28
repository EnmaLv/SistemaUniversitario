<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Tipos de actividad
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Categorías de actividades de Bienestar Estudiantil separadas por módulo (Deporte, Psicología, etc.).
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <button type="button" onclick="abrirModalCrearTipo()"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-plus text-xs"></i>
                        <span>Nuevo tipo</span>
                    </button>
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col sm:flex-row gap-3">
                <form action="{{ route('admin.maestros.tipos_actividad.index') }}" method="GET" class="flex flex-1 flex-col sm:flex-row gap-2.5">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" name="q" value="{{ $buscar }}"
                            placeholder="Buscar tipo de actividad..."
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>
                    <select name="mod_id" onchange="this.form.submit()"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="rounded-xl border px-3 py-2.5 text-sm font-medium sm:w-56">
                        <option value="">Todos los módulos</option>
                        @foreach ($modulos as $mod)
                            <option value="{{ $mod->id_mod }}" @selected((string) $modId === (string) $mod->id_mod)>{{ $mod->nombre_mod }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">Módulo</th>
                                <th class="px-6 py-4 text-center">Nombre</th>
                                <th class="px-6 py-4 text-center">Código</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($tipos as $tipo)
                                <x-table-row :id="$tipo->id_tab">
                                    <td class="px-6 py-4 text-center font-bold" style="color: var(--text-main);">
                                        {{ $tipo->modulo?->nombre_mod ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-center font-bold" style="color: var(--text-main);">
                                        {{ $tipo->nombre_tab }}
                                    </td>
                                    <td class="px-6 py-4 text-center font-mono text-gray-500 dark:text-gray-400">
                                        {{ $tipo->codigo_tab }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ((int) $tipo->status_id === 1)
                                            <span class="inline-flex rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-black uppercase text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">Activo</span>
                                        @else
                                            <span class="inline-flex rounded-lg border border-gray-200 bg-gray-100 px-2.5 py-1 text-[10px] font-black uppercase text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">Inactivo</span>
                                        @endif
                                    </td>
                                    <x-table-actions :id="$tipo->id_tab" baseUrl="admin/maestros/tipos-actividad" :show="false"
                                        :status="(int) $tipo->status_id === 1"
                                        :on-edit="'abrirModalEditarTipo(' . json_encode([
                                            'mod_id' => $tipo->mod_id,
                                            'nombre_tab' => $tipo->nombre_tab,
                                            'codigo_tab' => $tipo->codigo_tab,
                                        ], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) . ', `' . route('admin.maestros.tipos_actividad.update', $tipo->id_tab) . '`)'" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-gray-400 font-bold text-xs uppercase tracking-wider">
                                        No hay tipos de actividad registrados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($tipos->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $tipos->appends(request()->query())->links('components.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal Crear / Editar Tipo de Actividad --}}
    <div id="modalTipoActividad"
        class="fixed inset-0 z-50 {{ $errors->hasAny(['mod_id', 'nombre_tab', 'codigo_tab']) ? 'flex' : 'hidden' }} items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="cerrarModalTipo()"></div>
        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="relative w-full max-w-md mx-3 max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-xl">
            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h3 id="modalTipoTitle" class="text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    Nuevo tipo de actividad
                </h3>
                <button type="button" onclick="cerrarModalTipo()"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form id="modalTipoForm" action="{{ route('admin.maestros.tipos_actividad.store') }}" method="POST" class="rd-prevent-double-submit">
                @csrf
                <input type="hidden" name="_method" id="modalTipoMethod" value="POST">

                <div class="px-5 py-5 flex flex-col gap-4">
                    <div>
                        <label for="modalTipoModulo" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Módulo <span class="text-rose-600">*</span>
                        </label>
                        <select id="modalTipoModulo" name="mod_id" required
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500">
                            <option value="">Seleccione un módulo...</option>
                            @foreach ($modulos as $mod)
                                <option value="{{ $mod->id_mod }}" @selected((string) old('mod_id') === (string) $mod->id_mod)>{{ $mod->nombre_mod }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="modalTipoNombre" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Nombre <span class="text-rose-600">*</span>
                        </label>
                        <input type="text" id="modalTipoNombre" name="nombre_tab" maxlength="120" required
                            placeholder="Ej: Taller preventivo, Entrenamiento" value="{{ old('nombre_tab') }}"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>

                    <div>
                        <label for="modalTipoCodigo" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Código interno <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <input type="text" id="modalTipoCodigo" name="codigo_tab" maxlength="60"
                            placeholder="Se genera automáticamente si se deja vacío" value="{{ old('codigo_tab') }}"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-5 py-4 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="cerrarModalTipo()"
                        class="px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rd-submit-btn inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-check text-xs"></i> <span id="modalTipoBtnText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModalCrearTipo() {
            document.getElementById('modalTipoForm').action = @json(route('admin.maestros.tipos_actividad.store'));
            document.getElementById('modalTipoMethod').value = 'POST';
            document.getElementById('modalTipoTitle').innerText = 'Nuevo tipo de actividad';
            document.getElementById('modalTipoBtnText').innerText = 'Guardar';
            document.getElementById('modalTipoModulo').value = '';
            document.getElementById('modalTipoNombre').value = '';
            document.getElementById('modalTipoCodigo').value = '';
            const modal = document.getElementById('modalTipoActividad');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function abrirModalEditarTipo(tipo, updateUrl) {
            document.getElementById('modalTipoForm').action = updateUrl;
            document.getElementById('modalTipoMethod').value = 'PUT';
            document.getElementById('modalTipoTitle').innerText = 'Editar tipo de actividad';
            document.getElementById('modalTipoBtnText').innerText = 'Actualizar';
            document.getElementById('modalTipoModulo').value = tipo.mod_id ? String(tipo.mod_id) : '';
            document.getElementById('modalTipoNombre').value = tipo.nombre_tab || '';
            document.getElementById('modalTipoCodigo').value = tipo.codigo_tab || '';
            const modal = document.getElementById('modalTipoActividad');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function cerrarModalTipo() {
            const modal = document.getElementById('modalTipoActividad');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') cerrarModalTipo(); });
    </script>
</x-app-layout>
