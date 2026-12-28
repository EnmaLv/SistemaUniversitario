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
                    @canRoute('admin.psicologia.maestros.avances_sesion.store')
                        <button type="button" onclick="abrirModalCrearAvance()"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nuevo Avance</span>
                        </button>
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
                                    $enUso = !$avance->es_sistema_avs && (isset($idsEnUso)
                                        ? in_array((int) $avance->id_avs, $idsEnUso, true)
                                        : \App\Models\salud\AvanceSesion::enUsoUltimaNota($avance->id_avs, Auth::id()));
                                @endphp

                                <x-table-row :id="$avance->id_avs">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900">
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
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-red-50 dark:bg-red-950/50 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-800">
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
                                            :show="false" :edit="true" :toggle="false"
                                            :on-edit="'abrirModalEditarAvance(' .
                                                json_encode(['nombre' => $avance->nombre_avs, 'valor' => $avance->valor_avs, 'descripcion' => $avance->descripcion_avs], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) .
                                                ', `' .
                                                route('admin.psicologia.maestros.avances_sesion.update', $avance->id_avs) .
                                                '`)'">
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

    {{-- Modal para crear y editar avance de sesión --}}
    <div id="modalAvance"
        class="fixed inset-0 z-50 {{ $errors->has('nombre') || $errors->has('valor') || $errors->has('descripcion') ? 'flex' : 'hidden' }} items-center justify-center p-3 sm:p-4">

        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="cerrarModalAvance()"></div>

        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="relative w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-xl">

            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h3 class="flex items-center gap-2 text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    <i id="modalAvanceIcon" class="fas fa-plus-circle text-red-800"></i>
                    <span id="modalAvanceTitle">Nuevo Avance de Sesión</span>
                </h3>
                <button type="button" onclick="cerrarModalAvance()"
                    class="w-10 h-10 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form id="modalAvanceForm" action="{{ old('_modal_action', route('admin.psicologia.maestros.avances_sesion.store')) }}" method="POST" class="rd-prevent-double-submit">
                @csrf
                <input type="hidden" name="_method" id="modalAvanceMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal_action" id="modalAvanceAction" value="{{ old('_modal_action', route('admin.psicologia.maestros.avances_sesion.store')) }}">

                <div class="px-5 py-5 flex flex-col gap-4">
                    <div>
                        <label for="modalAvanceNombre" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Nombre del Avance <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-chart-line text-sm"></i>
                            </span>
                            <input type="text" id="modalAvanceNombre" name="nombre" maxlength="100" required
                                placeholder="Ej: Mejoría significativa" value="{{ old('nombre') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('nombre')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalAvanceValor" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Valor Numérico (1 - 10) <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-hashtag text-sm"></i>
                            </span>
                            <input type="number" id="modalAvanceValor" name="valor" min="1" max="10" required
                                placeholder="Ej: 5" value="{{ old('valor') }}"
                                oninput="if(this.value > 10) this.value = 10; if(this.value < 0) this.value = 0; if(this.value.length > 2) this.value = this.value.slice(0, 2);"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('valor')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalAvanceDescripcion" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Descripción <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-start justify-center px-3.5 pt-3 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-align-left text-sm"></i>
                            </span>
                            <textarea id="modalAvanceDescripcion" name="descripcion" rows="3"
                                placeholder="Detalles o criterios para asignar este avance..."
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">{{ old('descripcion') }}</textarea>
                        </div>
                        @error('descripcion')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-5 py-4 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="cerrarModalAvance()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rd-submit-btn inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-check text-xs"></i> <span id="modalAvanceBtnText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModalCrearAvance() {
            const storeUrl = @json(route('admin.psicologia.maestros.avances_sesion.store'));
            document.getElementById('modalAvanceForm').action = storeUrl;
            document.getElementById('modalAvanceAction').value = storeUrl;
            document.getElementById('modalAvanceMethod').value = 'POST';
            document.getElementById('modalAvanceTitle').innerText = 'Nuevo Avance de Sesión';
            document.getElementById('modalAvanceBtnText').innerText = 'Guardar';
            document.getElementById('modalAvanceIcon').className = 'fas fa-plus-circle text-red-800';
            document.getElementById('modalAvanceNombre').value = '';
            document.getElementById('modalAvanceValor').value = '';
            document.getElementById('modalAvanceDescripcion').value = '';
            const modal = document.getElementById('modalAvance');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalAvanceNombre')?.focus(), 50);
        }

        function abrirModalEditarAvance(avance, updateUrl) {
            document.getElementById('modalAvanceForm').action = updateUrl;
            document.getElementById('modalAvanceAction').value = updateUrl;
            document.getElementById('modalAvanceMethod').value = 'PUT';
            document.getElementById('modalAvanceTitle').innerText = 'Editar Avance de Sesión';
            document.getElementById('modalAvanceBtnText').innerText = 'Actualizar';
            document.getElementById('modalAvanceIcon').className = 'fas fa-edit text-red-800';
            document.getElementById('modalAvanceNombre').value = avance.nombre || '';
            document.getElementById('modalAvanceValor').value = avance.valor ?? '';
            document.getElementById('modalAvanceDescripcion').value = avance.descripcion || '';
            const modal = document.getElementById('modalAvance');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalAvanceNombre')?.focus(), 50);
        }

        function cerrarModalAvance() {
            const modal = document.getElementById('modalAvance');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') cerrarModalAvance();
        });
    </script>
</x-app-layout>
