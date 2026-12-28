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
                        Estados de Ánimo
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Gestión de la escala emocional del 1 al 10 para el módulo de Salud Mental.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @canRoute('admin.psicologia.maestros.estado_animos.store')
                        <button type="button" onclick="abrirModalCrearEstadoAnimo()"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nuevo Estado de Ánimo</span>
                        </button>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de Buscador --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">
                <form action="{{ route('admin.psicologia.maestros.estado_animos.index') }}" method="GET"
                    class="relative w-full">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ request('buscar') }}"
                        placeholder="Buscar por nombre o nivel..."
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
                                <th class="px-6 py-4 text-center">Escala</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($estados as $estado)
                                @php
                                    $colorClass = match (true) {
                                        $estado->valor_esa <= 2 => 'bg-rose-500',
                                        $estado->valor_esa <= 4 => 'bg-amber-500',
                                        $estado->valor_esa <= 6 => 'bg-yellow-400',
                                        $estado->valor_esa <= 8 => 'bg-emerald-400',
                                        default => 'bg-emerald-600',
                                    };
                                    $barWidth = ($estado->valor_esa / 10) * 100;
                                    $enUso = isset($idsEnUso)
                                        ? in_array((int) $estado->id_esa, $idsEnUso, true)
                                        : \App\Models\salud\EstadoAnimo::enUsoUltimaNota($estado->id_esa);
                                @endphp

                                <x-table-row :id="$estado->id_esa">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900">
                                            {{ $estado->valor_esa }}/10
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold uppercase"
                                        style="color: var(--text-main);">
                                        {{ $estado->nombre_esa }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap min-w-[140px]">
                                        <div class="flex items-center justify-center">
                                            <div class="w-28 bg-gray-100 dark:bg-gray-800 rounded-full h-2 overflow-hidden border border-gray-200/50 dark:border-gray-700/50">
                                                <div class="h-full rounded-full {{ $colorClass }} transition-all duration-500" style="width: {{ $barWidth }}%"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($enUso)
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800"
                                                title="Este estado está siendo usado en la última nota de evolución de un paciente y no puede editarse ni eliminarse.">
                                                <i class="fas fa-lock text-[9px]"></i> En uso
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                Disponible
                                            </span>
                                        @endif
                                    </td>

                                    @if ($enUso)
                                        <x-table-actions :id="$estado->id_esa" />
                                    @else
                                        <x-table-actions :id="$estado->id_esa"
                                            baseUrl="admin/psicologia/maestros/estado_animos"
                                            :show="false" :edit="true" :toggle="false"
                                            :on-edit="'abrirModalEditarEstadoAnimo(' .
                                                json_encode(['nombre' => $estado->nombre_esa, 'valor' => $estado->valor_esa], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) .
                                                ', `' .
                                                route('admin.psicologia.maestros.estado_animos.update', $estado->id_esa) .
                                                '`)'">
                                            @canRoute('admin.psicologia.maestros.estado_animos.destroy')
                                                <form action="{{ route('admin.psicologia.maestros.estado_animos.destroy', $estado->id_esa) }}"
                                                    method="POST" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button"
                                                        onclick="event.stopPropagation(); AppModal.confirm('Confirmar', '¿Estás seguro de eliminar este estado de ánimo? El valor quedará libre.').then(c => { if(c) this.closest('form').submit(); });"
                                                        class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                        title="Eliminar Estado de Ánimo">
                                                        <i class="fas fa-trash-alt text-xs"></i>
                                                    </button>
                                                </form>
                                            @endcanRoute
                                        </x-table-actions>
                                    @endif
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="5"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-smile-beam text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay estados de ánimo registrados
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($estados->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $estados->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    {{-- Modal para crear y editar estado de ánimo --}}
    <div id="modalEstadoAnimo"
        class="fixed inset-0 z-50 {{ $errors->has('nombre') || $errors->has('valor') ? 'flex' : 'hidden' }} items-center justify-center p-3 sm:p-4">

        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="cerrarModalEstadoAnimo()"></div>

        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="relative w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-xl">

            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h3 class="flex items-center gap-2 text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    <i id="modalEstadoAnimoIcon" class="fas fa-plus-circle text-red-800"></i>
                    <span id="modalEstadoAnimoTitle">Nuevo Estado de Ánimo</span>
                </h3>
                <button type="button" onclick="cerrarModalEstadoAnimo()"
                    class="w-10 h-10 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form id="modalEstadoAnimoForm" action="{{ old('_modal_action', route('admin.psicologia.maestros.estado_animos.store')) }}" method="POST" class="rd-prevent-double-submit">
                @csrf
                <input type="hidden" name="_method" id="modalEstadoAnimoMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal_action" id="modalEstadoAnimoAction" value="{{ old('_modal_action', route('admin.psicologia.maestros.estado_animos.store')) }}">

                <div class="px-5 py-5 flex flex-col gap-4">
                    <div>
                        <label for="modalEstadoAnimoNombre" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Nombre del Estado <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-smile text-sm"></i>
                            </span>
                            <input type="text" id="modalEstadoAnimoNombre" name="nombre" maxlength="50" required
                                placeholder="Ej: Esperanzado, Motivado..." value="{{ old('nombre') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('nombre')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalEstadoAnimoValor" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Valor en la Escala (1 - 10) <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-sliders-h text-sm"></i>
                            </span>
                            <select id="modalEstadoAnimoValor" name="valor" required
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                <option value="">Selecciona un valor disponible...</option>
                                @foreach (($valoresDisponibles ?? []) as $v)
                                    <option value="{{ $v }}" {{ old('valor') == $v ? 'selected' : '' }}>Nivel {{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('valor')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                        <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                            1 = Nivel más bajo · 10 = Nivel más alto. Solo valores disponibles.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-5 py-4 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="cerrarModalEstadoAnimo()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rd-submit-btn inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-check text-xs"></i> <span id="modalEstadoAnimoBtnText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const ESTADO_ANIMO_VALORES_LIBRES = @json(array_values($valoresDisponibles ?? []));

        function poblarValoresEstadoAnimo(valorActual = null) {
            const select = document.getElementById('modalEstadoAnimoValor');
            if (!select) return;
            const valores = [...ESTADO_ANIMO_VALORES_LIBRES];
            if (valorActual !== null && valorActual !== '' && !valores.includes(Number(valorActual))) {
                valores.push(Number(valorActual));
            }
            valores.sort((a, b) => a - b);
            select.innerHTML = '<option value="">Selecciona un valor disponible...</option>';
            valores.forEach(v => {
                const opt = document.createElement('option');
                opt.value = v;
                opt.textContent = 'Nivel ' + v;
                if (valorActual !== null && Number(valorActual) === Number(v)) {
                    opt.selected = true;
                }
                select.appendChild(opt);
            });
        }

        function abrirModalCrearEstadoAnimo() {
            const storeUrl = @json(route('admin.psicologia.maestros.estado_animos.store'));
            document.getElementById('modalEstadoAnimoForm').action = storeUrl;
            document.getElementById('modalEstadoAnimoAction').value = storeUrl;
            document.getElementById('modalEstadoAnimoMethod').value = 'POST';
            document.getElementById('modalEstadoAnimoTitle').innerText = 'Nuevo Estado de Ánimo';
            document.getElementById('modalEstadoAnimoBtnText').innerText = 'Guardar';
            document.getElementById('modalEstadoAnimoIcon').className = 'fas fa-plus-circle text-red-800';
            document.getElementById('modalEstadoAnimoNombre').value = '';
            poblarValoresEstadoAnimo(null);
            const modal = document.getElementById('modalEstadoAnimo');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalEstadoAnimoNombre')?.focus(), 50);
        }

        function abrirModalEditarEstadoAnimo(estado, updateUrl) {
            document.getElementById('modalEstadoAnimoForm').action = updateUrl;
            document.getElementById('modalEstadoAnimoAction').value = updateUrl;
            document.getElementById('modalEstadoAnimoMethod').value = 'PUT';
            document.getElementById('modalEstadoAnimoTitle').innerText = 'Editar Estado de Ánimo';
            document.getElementById('modalEstadoAnimoBtnText').innerText = 'Actualizar';
            document.getElementById('modalEstadoAnimoIcon').className = 'fas fa-edit text-red-800';
            document.getElementById('modalEstadoAnimoNombre').value = estado.nombre || '';
            poblarValoresEstadoAnimo(estado.valor);
            const modal = document.getElementById('modalEstadoAnimo');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalEstadoAnimoNombre')?.focus(), 50);
        }

        function cerrarModalEstadoAnimo() {
            const modal = document.getElementById('modalEstadoAnimo');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') cerrarModalEstadoAnimo();
        });
    </script>
</x-app-layout>
