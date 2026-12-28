<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Disciplinas
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Deportes que se practican (fútbol, voleibol...). Regístralos aquí y luego úsalos al crear actividades y torneos.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @canRoute('admin.deportes.actividades.create')
                        <button type="button" onclick="abrirModalCrearDisciplina()"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 min-h-[40px] px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Registrar disciplina</span>
                        </button>
                    @endcanRoute
                </div>
            </div>

            @include('admin.deportes.partials.errores')

            <div x-data="{ filtrosAbiertos: {{ $estado !== '' ? 'true' : 'false' }} }">
                {{-- Card de Buscador + Filtros --}}
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-2.5 rounded-2xl border shadow-sm mb-3 flex items-center gap-2">

                    <form action="{{ route('admin.deportes.actividades.index') }}" method="GET" class="relative flex-1 min-w-0">
                        <input type="hidden" name="estado" value="{{ $estado }}">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" name="q" value="{{ $buscar }}"
                            placeholder="Buscar por nombre..."
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                    </form>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="filtrosAbiertos = !filtrosAbiertos"
                            class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-950/50 hover:text-red-600 hover:border-red-300 dark:hover:border-red-800 shadow-sm active:scale-95 transition-all"
                            title="Filtros">
                            <i class="fas fa-filter text-sm"></i>
                        </button>
                    </div>
                </div>

                {{-- Filtros colapsables --}}
                <div x-show="filtrosAbiertos" x-transition
                    style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-3 rounded-2xl border shadow-sm mb-3">
                    <form action="{{ route('admin.deportes.actividades.index') }}" method="GET"
                        class="flex flex-col sm:flex-row sm:items-end gap-3 sm:gap-4">
                        <input type="hidden" name="q" value="{{ $buscar }}">

                        <div class="flex-1 min-w-0">
                            <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                                Estado
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                                style="border-color: var(--border-color);">
                                <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-circle-half-stroke text-xs"></i>
                                </span>
                                <select name="estado"
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full min-h-[40px] px-3 py-2 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                    <option value="" @selected($estado === '')>Todas</option>
                                    <option value="1" @selected($estado === '1')>Activas</option>
                                    <option value="2" @selected($estado === '2')>Inactivas</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex gap-2 mb-0.5 w-full sm:w-auto">
                            <button type="submit"
                                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white font-extrabold text-xs shadow-md shadow-red-600/20 active:scale-95 transition-all">
                                <i class="fas fa-check text-[10px]"></i> Aplicar
                            </button>
                            <a href="{{ route('admin.deportes.actividades.index') }}"
                                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                                <i class="fas fa-times text-[10px]"></i> Limpiar
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">

                <div class="overflow-x-auto" id="printArea">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">#</th>
                                <th class="px-6 py-4 text-center">Disciplina</th>
                                <th class="px-6 py-4 text-center">Descripción</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($actividades as $actividad)
                                <x-table-row :id="$actividad->id_acd">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($actividades->currentPage() - 1) * $actividades->perPage() + $loop->iteration }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold" style="color: var(--text-main);">
                                        {{ $actividad->nombre_acd }}
                                    </td>
                                    <td class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">
                                        {{ \Illuminate\Support\Str::limit($actividad->descripcion_acd, 100) ?: 'Sin descripción' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @include('admin.deportes.partials.estado', ['status' => $actividad->status_id])
                                    </td>
                                    <x-table-actions :id="$actividad->id_acd" baseUrl="admin/deportes/actividades" :show="false"
                                        :status="(int) $actividad->status_id === 1"
                                        :on-edit="'abrirModalEditarDisciplina(' . json_encode(['nombre_acd' => $actividad->nombre_acd, 'descripcion_acd' => $actividad->descripcion_acd], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) . ', `' . route('admin.deportes.actividades.update', $actividad->id_acd) . '`)'" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="5"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-running text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        <p>No hay disciplinas registradas.</p>
                                        <p class="mt-1 normal-case font-medium">Usa el botón "Registrar disciplina" para agregar la primera, por ejemplo Fútbol sala.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($actividades->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $actividades->appends(request()->query())->links('components.pagination') }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    {{-- Modal Crear / Editar Disciplina --}}
    <div id="modalDisciplina"
        class="fixed inset-0 z-50 {{ $errors->hasAny(['nombre_acd', 'descripcion_acd']) ? 'flex' : 'hidden' }} items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="cerrarModalDisciplina()"></div>
        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="relative w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-xl">
            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h3 id="modalDisciplinaTitle" class="text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    Registrar disciplina
                </h3>
                <button type="button" onclick="cerrarModalDisciplina()"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form id="modalDisciplinaForm" action="{{ route('admin.deportes.actividades.store') }}" method="POST" class="rd-prevent-double-submit">
                @csrf
                <input type="hidden" name="_method" id="modalDisciplinaMethod" value="POST">

                <div class="px-5 py-5 flex flex-col gap-4">
                    <div>
                        <label for="modalDisciplinaNombre" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Nombre <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-tag text-sm"></i>
                            </span>
                            <input type="text" id="modalDisciplinaNombre" name="nombre_acd" maxlength="150" required
                                placeholder="Ej: Fútbol sala, Voleibol" value="{{ old('nombre_acd') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none">
                        </div>
                        @error('nombre_acd')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalDisciplinaDescripcion" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Descripción <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-start justify-center px-3.5 pt-3 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-align-left text-sm"></i>
                            </span>
                            <textarea id="modalDisciplinaDescripcion" name="descripcion_acd" rows="3" maxlength="2000"
                                placeholder="Reglamento, objetivos o requisitos..."
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none">{{ old('descripcion_acd') }}</textarea>
                        </div>
                        @error('descripcion_acd')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-5 py-4 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="cerrarModalDisciplina()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rd-submit-btn inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-check text-xs"></i> <span id="modalDisciplinaBtnText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModalCrearDisciplina() {
            const form = document.getElementById('modalDisciplinaForm');
            form.action = @json(route('admin.deportes.actividades.store'));
            document.getElementById('modalDisciplinaMethod').value = 'POST';
            document.getElementById('modalDisciplinaTitle').innerText = 'Registrar disciplina';
            document.getElementById('modalDisciplinaBtnText').innerText = 'Guardar';
            document.getElementById('modalDisciplinaNombre').value = '';
            document.getElementById('modalDisciplinaDescripcion').value = '';
            const modal = document.getElementById('modalDisciplina');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalDisciplinaNombre')?.focus(), 50);
        }

        function abrirModalEditarDisciplina(disciplina, updateUrl) {
            const form = document.getElementById('modalDisciplinaForm');
            form.action = updateUrl;
            document.getElementById('modalDisciplinaMethod').value = 'PUT';
            document.getElementById('modalDisciplinaTitle').innerText = 'Editar disciplina';
            document.getElementById('modalDisciplinaBtnText').innerText = 'Actualizar';
            document.getElementById('modalDisciplinaNombre').value = disciplina.nombre_acd || '';
            document.getElementById('modalDisciplinaDescripcion').value = disciplina.descripcion_acd || '';
            const modal = document.getElementById('modalDisciplina');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalDisciplinaNombre')?.focus(), 50);
        }

        function cerrarModalDisciplina() {
            const modal = document.getElementById('modalDisciplina');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') cerrarModalDisciplina();
        });
    </script>
</x-app-layout>
