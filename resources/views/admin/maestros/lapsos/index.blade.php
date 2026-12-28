<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Lapsos académicos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Períodos académicos vigentes para becas, actividades deportivas y atención psicológica.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <button type="button" onclick="abrirModalCrearLapso()"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-plus text-xs"></i>
                        <span>Nuevo lapso</span>
                    </button>
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3">
                <form action="{{ route('admin.maestros.lapsos.index') }}" method="GET" class="relative w-full">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="q" value="{{ $buscar }}"
                        placeholder="Buscar por código (ej. 2026-II)..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500 transition-all">
                </form>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">Código</th>
                                <th class="px-6 py-4 text-center">Inicio</th>
                                <th class="px-6 py-4 text-center">Fin</th>
                                <th class="px-6 py-4 text-center">Solicitudes</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($lapsos as $lapso)
                                <x-table-row :id="$lapso->id_laa">
                                    <td class="px-6 py-4 text-center font-extrabold whitespace-nowrap" style="color: var(--text-main);">
                                        {{ $lapso->codigo_laa }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $lapso->fecha_inicio_laa?->format('d/m/Y') ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $lapso->fecha_fin_laa?->format('d/m/Y') ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($lapso->permite_solicitudes_laa)
                                            <span class="inline-flex rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-black uppercase text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">Abiertas</span>
                                        @else
                                            <span class="inline-flex rounded-lg border border-gray-200 bg-gray-100 px-2.5 py-1 text-[10px] font-black uppercase text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">Cerradas</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($lapso->es_actual_laa)
                                            <span class="inline-flex rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-black uppercase text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">Actual</span>
                                        @else
                                            <span class="inline-flex rounded-lg border border-gray-200 bg-gray-100 px-2.5 py-1 text-[10px] font-black uppercase text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">Histórico</span>
                                        @endif
                                    </td>
                                    <x-table-actions :id="$lapso->id_laa" :show="false" :toggle="false"
                                        :on-edit="'abrirModalEditarLapso(' . json_encode([
                                            'codigo_laa' => $lapso->codigo_laa,
                                            'fecha_inicio_laa' => $lapso->fecha_inicio_laa?->format('Y-m-d'),
                                            'fecha_fin_laa' => $lapso->fecha_fin_laa?->format('Y-m-d'),
                                            'permite_solicitudes_laa' => (bool) $lapso->permite_solicitudes_laa,
                                            'es_actual_laa' => (bool) $lapso->es_actual_laa,
                                        ], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) . ', `' . route('admin.maestros.lapsos.update', $lapso->id_laa) . '`)'">
                                        @if (! $lapso->es_actual_laa)
                                            <form method="POST" action="{{ route('admin.maestros.lapsos.activar', $lapso->id_laa) }}" class="inline">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" onclick="event.stopPropagation()"
                                                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-600 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors"
                                                    title="Marcar como lapso actual">
                                                    <i class="fas fa-check text-xs"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </x-table-actions>
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-400 font-bold text-xs uppercase tracking-wider">
                                        No hay lapsos académicos registrados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($lapsos->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $lapsos->appends(request()->query())->links('components.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal Crear / Editar Lapso --}}
    <div id="modalLapso"
        class="fixed inset-0 z-50 {{ $errors->hasAny(['codigo_laa', 'fecha_inicio_laa', 'fecha_fin_laa']) ? 'flex' : 'hidden' }} items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="cerrarModalLapso()"></div>
        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="relative w-full max-w-md mx-3 max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-xl">
            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h3 id="modalLapsoTitle" class="text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    Nuevo lapso académico
                </h3>
                <button type="button" onclick="cerrarModalLapso()"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form id="modalLapsoForm" action="{{ route('admin.maestros.lapsos.store') }}" method="POST" class="rd-prevent-double-submit">
                @csrf
                <input type="hidden" name="_method" id="modalLapsoMethod" value="POST">

                <div class="px-5 py-5 flex flex-col gap-4">
                    <div>
                        <label for="modalLapsoCodigo" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Código <span class="text-rose-600">*</span>
                        </label>
                        <input type="text" id="modalLapsoCodigo" name="codigo_laa" maxlength="20" required
                            placeholder="Ej: 2027-I" value="{{ old('codigo_laa') }}"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500">
                        @error('codigo_laa')
                            <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="modalLapsoInicio" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Inicio <span class="text-rose-600">*</span>
                            </label>
                            <input type="date" id="modalLapsoInicio" name="fecha_inicio_laa" required value="{{ old('fecha_inicio_laa') }}"
                                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                class="w-full rounded-xl border px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500">
                        </div>
                        <div>
                            <label for="modalLapsoFin" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Fin <span class="text-rose-600">*</span>
                            </label>
                            <input type="date" id="modalLapsoFin" name="fecha_fin_laa" required value="{{ old('fecha_fin_laa') }}"
                                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                class="w-full rounded-xl border px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500">
                        </div>
                    </div>

                    <div class="space-y-2 pt-1">
                        <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer" style="color: var(--text-main);">
                            <input type="hidden" name="permite_solicitudes_laa" value="0">
                            <input type="checkbox" id="modalLapsoSolicitudes" name="permite_solicitudes_laa" value="1" checked>
                            Permite solicitudes de becas y servicios
                        </label>
                        <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer" style="color: var(--text-main);">
                            <input type="hidden" name="es_actual_laa" value="0">
                            <input type="checkbox" id="modalLapsoActual" name="es_actual_laa" value="1">
                            Establecer como lapso actual del sistema
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-5 py-4 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="cerrarModalLapso()"
                        class="px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rd-submit-btn inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-check text-xs"></i> <span id="modalLapsoBtnText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModalCrearLapso() {
            document.getElementById('modalLapsoForm').action = @json(route('admin.maestros.lapsos.store'));
            document.getElementById('modalLapsoMethod').value = 'POST';
            document.getElementById('modalLapsoTitle').innerText = 'Nuevo lapso académico';
            document.getElementById('modalLapsoBtnText').innerText = 'Guardar';
            document.getElementById('modalLapsoCodigo').value = '';
            document.getElementById('modalLapsoInicio').value = '';
            document.getElementById('modalLapsoFin').value = '';
            document.getElementById('modalLapsoSolicitudes').checked = true;
            document.getElementById('modalLapsoActual').checked = false;
            const modal = document.getElementById('modalLapso');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function abrirModalEditarLapso(lapso, updateUrl) {
            document.getElementById('modalLapsoForm').action = updateUrl;
            document.getElementById('modalLapsoMethod').value = 'PUT';
            document.getElementById('modalLapsoTitle').innerText = 'Editar lapso académico';
            document.getElementById('modalLapsoBtnText').innerText = 'Actualizar';
            document.getElementById('modalLapsoCodigo').value = lapso.codigo_laa || '';
            document.getElementById('modalLapsoInicio').value = lapso.fecha_inicio_laa || '';
            document.getElementById('modalLapsoFin').value = lapso.fecha_fin_laa || '';
            document.getElementById('modalLapsoSolicitudes').checked = !!lapso.permite_solicitudes_laa;
            document.getElementById('modalLapsoActual').checked = !!lapso.es_actual_laa;
            const modal = document.getElementById('modalLapso');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function cerrarModalLapso() {
            const modal = document.getElementById('modalLapso');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') cerrarModalLapso(); });
    </script>
</x-app-layout>
