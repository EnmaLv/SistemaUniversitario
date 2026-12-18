<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Bandeja de Informes - Bienestar Estudiantil
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Visualiza e imprime los informes psicológicos emitidos con confidencialidad preservada o solicita un informe institucional al área de Psicología.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.psicologia.maestros.cambio_pnf.reporte') }}"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                        <i class="fas fa-chart-pie text-indigo-600 dark:text-indigo-400"></i>
                        <span>Reporte Cambio PNF</span>
                    </a>
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-5 shadow-sm mb-4 space-y-4">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    Solicitar Informe al Área de Psicología
                </h2>
                <form method="POST" action="{{ route('admin.psicologia.maestros.informes.solicitar') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Estudiante / Paciente</label>
                        <select name="paciente_use_id" required style="background-color: var(--input-bg, rgba(0,0,0,0.02)); border-color: var(--input-border, var(--border-color)); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-sm">
                            <option value="">Selecciona paciente...</option>
                            @foreach ($pacientes as $pac)
                                @php $pp = $pac->persona; @endphp
                                <option value="{{ $pac->id_use }}">{{ $pp ? trim($pp->nombres_per . ' ' . $pp->apellidos_per) : $pac->username_use }} (V-{{ $pp->cedula_per ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Psicólogo Asignado</label>
                        <select name="psicologo_use_id" required style="background-color: var(--input-bg, rgba(0,0,0,0.02)); border-color: var(--input-border, var(--border-color)); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-sm">
                            <option value="">Selecciona psicólogo...</option>
                            @foreach ($psicologos as $psi)
                                @php $psP = $psi->persona; @endphp
                                <option value="{{ $psi->id_use }}">{{ $psP ? trim($psP->nombres_per . ' ' . $psP->apellidos_per) : $psi->username_use }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Tipo</label>
                        <select name="tipo_informe_ips" required style="background-color: var(--input-bg, rgba(0,0,0,0.02)); border-color: var(--input-border, var(--border-color)); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-sm">
                            <option value="institucional">Institucional</option>
                            <option value="cambio_pnf">Cambio de PNF</option>
                            <option value="resumen_atencion">Resumen de Atención</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Motivo de Solicitud</label>
                        <input type="text" name="motivo_referencia_ips" required placeholder="Referencia institucional..."
                            style="background-color: var(--input-bg, rgba(0,0,0,0.02)); border-color: var(--input-border, var(--border-color)); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-sm">
                    </div>
                    <div class="md:col-span-4 flex justify-end">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white text-xs font-extrabold shadow-md active:scale-95 transition-all">
                            <i class="fas fa-paper-plane text-xs"></i>
                            <span>Enviar Solicitud a Psicología</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Card de Buscador + Filtros --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">
                <form method="GET" action="{{ route('admin.psicologia.maestros.informes.bienestar') }}"
                    class="relative w-full">
                    <input type="hidden" name="tipo_informe_ips" value="{{ request('tipo_informe_ips') }}">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ request('buscar') }}"
                        placeholder="Buscar estudiante por nombre o cédula..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    <button type="button" id="filtersToggle"
                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:text-indigo-600 hover:border-indigo-300 dark:hover:border-indigo-800 shadow-sm active:scale-95 transition-all"
                        title="Filtros">
                        <i class="fas fa-filter text-sm"></i>
                    </button>
                </div>
            </div>

            {{-- Filtros colapsables --}}
            <div id="filters" style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="{{ request('tipo_informe_ips') ? '' : 'hidden' }} p-3 rounded-2xl border shadow-sm mb-3">
                <form method="GET" action="{{ route('admin.psicologia.maestros.informes.bienestar') }}"
                    class="flex flex-col sm:flex-row sm:items-end gap-4">
                    <input type="hidden" name="buscar" value="{{ request('buscar') }}">

                    <div class="flex-1">
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Tipo
                        </label>
                        <select name="tipo_informe_ips"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                            <option value="">Todos</option>
                            <option value="resumen_atencion" {{ request('tipo_informe_ips') === 'resumen_atencion' ? 'selected' : '' }}>Resumen de Atención</option>
                            <option value="cambio_pnf" {{ request('tipo_informe_ips') === 'cambio_pnf' ? 'selected' : '' }}>Cambio de PNF</option>
                            <option value="institucional" {{ request('tipo_informe_ips') === 'institucional' ? 'selected' : '' }}>Institucional</option>
                        </select>
                    </div>

                    <div class="flex gap-2 mb-0.5">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white font-extrabold text-xs shadow-md active:scale-95 transition-all">
                            <i class="fas fa-check text-[10px]"></i> Aplicar
                        </button>
                        <a href="{{ route('admin.psicologia.maestros.informes.bienestar') }}"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-times text-[10px]"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border overflow-hidden shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">Código</th>
                                <th class="px-6 py-4 text-center">Estudiante</th>
                                <th class="px-6 py-4 text-center">Psicólogo</th>
                                <th class="px-6 py-4 text-center">Tipo</th>
                                <th class="px-6 py-4 text-center">Fecha Emisión</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($informes as $inf)
                                @php
                                    $pacP = optional($inf->paciente)->persona;
                                    $psiP = optional($inf->psicologo)->persona;
                                @endphp
                                <x-table-row :id="$inf->id_ips">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ $inf->codigo_ips }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <p class="font-bold" style="color: var(--text-main);">{{ $pacP ? trim($pacP->nombres_per . ' ' . $pacP->apellidos_per) : 'N/A' }}</p>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400">V-{{ $pacP->cedula_per ?? '-' }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $psiP ? trim($psiP->nombres_per . ' ' . $psiP->apellidos_per) : 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap uppercase font-bold" style="color: var(--text-main);">
                                        {{ str_replace('_', ' ', $inf->tipo_informe_ips) }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ \Carbon\Carbon::parse($inf->updated_at)->format('d/m/Y') }}
                                    </td>

                                    <x-table-actions :id="$inf->id_ips">
                                        <a href="{{ route('admin.psicologia.maestros.informes.show', $inf->id_ips) }}"
                                            onclick="event.stopPropagation()"
                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-sky-500 hover:bg-sky-100 dark:hover:bg-sky-950/50 transition-colors"
                                            title="Ver">
                                            <i class="fas fa-eye text-xs"></i>
                                        </a>
                                        <a href="{{ route('admin.psicologia.maestros.informes.pdf', $inf->id_ips) }}"
                                            target="_blank" onclick="event.stopPropagation()"
                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                            title="Imprimir PDF">
                                            <i class="fas fa-file-pdf text-xs"></i>
                                        </a>
                                    </x-table-actions>
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-inbox text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay informes emitidos en la bandeja de Bienestar.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if (method_exists($informes, 'hasPages') && $informes->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $informes->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    <script>
        document.getElementById('filtersToggle')?.addEventListener('click', function() {
            document.getElementById('filters')?.classList.toggle('hidden');
        });
    </script>
</x-app-layout>
