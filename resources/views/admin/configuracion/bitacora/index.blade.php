<x-app-layout>
    @php
        $colorNivel = [
            'info'        => 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300',
            'advertencia' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300',
            'critico'     => 'bg-red-100 text-red-700 dark:bg-red-950/50 dark:text-red-300',
        ];
        $consultaExportar = array_filter($filtros, fn ($valor) => $valor !== null && $valor !== '');
        $hayFiltros = collect(['modulo', 'accion', 'nivel', 'ip', 'desde', 'hasta'])->contains(fn ($k) => !empty($filtros[$k] ?? ''));
    @endphp

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Bitácora de auditoría
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Registro inmutable de la actividad del sistema · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @canRoute('admin.configuracion.bitacora.exportar_pdf')
                        <a href="{{ route('admin.configuracion.bitacora.exportar_pdf', $consultaExportar) }}"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-file-pdf text-red-600"></i>
                            <span>Exportar PDF</span>
                        </a>
                    @endcanRoute
                    @canRoute('admin.configuracion.bitacora.exportar_csv')
                        <a href="{{ route('admin.configuracion.bitacora.exportar_csv', $consultaExportar) }}"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-file-csv text-xs"></i>
                            <span>Exportar CSV</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de Buscador + Filtros --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">

                <form action="{{ route('admin.configuracion.bitacora.index') }}" method="GET"
                    class="relative w-full">
                    <input type="hidden" name="modulo" value="{{ $filtros['modulo'] ?? '' }}">
                    <input type="hidden" name="accion" value="{{ $filtros['accion'] ?? '' }}">
                    <input type="hidden" name="nivel" value="{{ $filtros['nivel'] ?? '' }}">
                    <input type="hidden" name="ip" value="{{ $filtros['ip'] ?? '' }}">
                    <input type="hidden" name="desde" value="{{ $filtros['desde'] ?? '' }}">
                    <input type="hidden" name="hasta" value="{{ $filtros['hasta'] ?? '' }}">

                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="usuario" value="{{ $filtros['usuario'] ?? '' }}"
                        placeholder="Buscar por username o ID..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    <button type="button" id="filtersToggle"
                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-950/50 hover:text-red-600 hover:border-red-300 dark:hover:border-red-800 shadow-sm active:scale-95 transition-all"
                        title="Filtros">
                        <i class="fas fa-filter text-sm"></i>
                    </button>
                </div>
            </div>

            {{-- Filtros colapsables --}}
            <div id="filters" style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="{{ $hayFiltros ? '' : 'hidden' }} p-3 rounded-2xl border shadow-sm mb-3">
                <form action="{{ route('admin.configuracion.bitacora.index') }}" method="GET"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                    <input type="hidden" name="usuario" value="{{ $filtros['usuario'] ?? '' }}">

                    <div>
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Módulo
                        </label>
                        <select name="modulo"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                            <option value="">Todos</option>
                            @foreach ($modulos as $modulo)
                                <option value="{{ $modulo }}" @selected(($filtros['modulo'] ?? '') === $modulo)>{{ $modulo }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Acción
                        </label>
                        <select name="accion"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                            <option value="">Todas</option>
                            @foreach ($acciones as $accion)
                                <option value="{{ $accion }}" @selected(($filtros['accion'] ?? '') === $accion)>{{ $accion }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Nivel
                        </label>
                        <select name="nivel"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                            <option value="">Todos</option>
                            @foreach ($niveles as $nivel)
                                <option value="{{ $nivel }}" @selected(($filtros['nivel'] ?? '') === $nivel)>{{ ucfirst($nivel) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Dirección IP
                        </label>
                        <input type="text" name="ip" value="{{ $filtros['ip'] ?? '' }}" placeholder="Ej: 192.168."
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                    </div>

                    <div>
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Desde
                        </label>
                        <input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                    </div>

                    <div>
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Hasta
                        </label>
                        <input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                    </div>

                    <div class="sm:col-span-2 flex justify-end gap-2 mb-0.5">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-red-700 hover:bg-red-800 text-white font-extrabold text-xs shadow-md shadow-red-600/20 active:scale-95 transition-all">
                            <i class="fas fa-check text-[10px]"></i> Aplicar
                        </button>
                        <a href="{{ route('admin.configuracion.bitacora.index') }}"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-times text-[10px]"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto" id="printArea">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">#</th>
                                <th class="px-6 py-4 text-center">Fecha y hora</th>
                                <th class="px-6 py-4 text-center">Usuario</th>
                                <th class="px-6 py-4 text-center">Módulo</th>
                                <th class="px-6 py-4 text-center">Acción</th>
                                <th class="px-6 py-4 text-center">Detalle</th>
                                <th class="px-6 py-4 text-center">IP</th>
                                <th class="px-6 py-4 text-center">Nivel</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($registros as $registro)
                                <x-table-row :id="$registro->id_bis">
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold text-gray-500 dark:text-gray-400">
                                        {{ $registro->id_bis }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap" style="color: var(--text-main);">
                                        {{ $registro->created_at?->format('d/m/Y H:i:s') }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap" style="color: var(--text-main);">
                                        <span class="font-bold">{{ $registro->nombre_usuario_bis ?? 'Sistema' }}</span>
                                        @if ($registro->use_id)
                                            <span class="block text-[10px] text-gray-500 dark:text-gray-400">ID {{ $registro->use_id }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $registro->modulo_bis }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[11px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ $registro->tipo_evento_bis }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center max-w-xs text-gray-500 dark:text-gray-400">
                                        @if ($registro->tabla_afectada_bis)
                                            <span class="block text-xs font-bold" style="color: var(--text-main);">{{ $registro->tabla_afectada_bis }}{{ $registro->registro_id_bis ? ' #' . $registro->registro_id_bis : '' }}</span>
                                        @endif
                                        @if ($registro->metodo_http_bis)
                                            <span class="block truncate text-[11px]" title="{{ $registro->ruta_bis }}">{{ $registro->metodo_http_bis }} {{ $registro->ruta_bis }} {{ $registro->codigo_respuesta_bis ? '· ' . $registro->codigo_respuesta_bis : '' }}</span>
                                        @endif
                                        @if ($registro->observacion_bis)
                                            <span class="block truncate text-[11px]" title="{{ $registro->observacion_bis }}">{{ \Illuminate\Support\Str::limit($registro->observacion_bis, 70) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $registro->direccion_ip_bis ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex rounded-lg px-2.5 py-1 text-[10px] font-black uppercase {{ $colorNivel[$registro->nivel_bis] ?? $colorNivel['info'] }}">{{ ucfirst($registro->nivel_bis) }}</span>
                                    </td>

                                    <x-table-actions :id="$registro->id_bis" baseUrl="admin/configuracion/bitacora" :edit="false" :toggle="false" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="9"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-clipboard-list text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay eventos que coincidan con los filtros.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($registros->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $registros->links('components.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.getElementById('filtersToggle').addEventListener('click', function() {
            document.getElementById('filters').classList.toggle('hidden');
        });
    </script>
</x-app-layout>
