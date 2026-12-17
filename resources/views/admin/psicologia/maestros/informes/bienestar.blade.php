<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight flex items-center gap-3" style="color: var(--text-main);">
                        <i class="fas fa-inbox text-red-800 dark:text-red-400"></i>
                        <span>Bandeja de Informes - Bienestar Estudiantil</span>
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                        Visualiza e imprime los informes psicológicos emitidos con confidencialidad preservada o solicita un informe institucional al área de Psicología.
                    </p>
                </div>
                <a href="{{ route('admin.psicologia.maestros.cambio_pnf.reporte') }}"
                    class="px-4 py-2 rounded-xl border text-xs font-bold"
                    style="border-color: var(--border-color); color: var(--text-main);">
                    <i class="fas fa-chart-pie mr-1 text-indigo-600"></i> Reporte Cambio PNF
                </a>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-6 shadow-sm space-y-4">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-gray-500">Solicitar Informe al Área de Psicología</h2>
                <form method="POST" action="{{ route('admin.psicologia.maestros.informes.solicitar') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Estudiante / Paciente</label>
                        <select name="paciente_use_id" required style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-sm">
                            <option value="">Selecciona paciente...</option>
                            @foreach ($pacientes as $pac)
                                @php $pp = $pac->persona; @endphp
                                <option value="{{ $pac->id_use }}">{{ $pp ? trim($pp->nombres_per . ' ' . $pp->apellidos_per) : $pac->username_use }} (V-{{ $pp->cedula_per ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Psicólogo Asignado</label>
                        <select name="psicologo_use_id" required style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-sm">
                            <option value="">Selecciona psicólogo...</option>
                            @foreach ($psicologos as $psi)
                                @php $psP = $psi->persona; @endphp
                                <option value="{{ $psi->id_use }}">{{ $psP ? trim($psP->nombres_per . ' ' . $psP->apellidos_per) : $psi->username_use }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tipo</label>
                        <select name="tipo_informe_ips" required style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-sm">
                            <option value="institucional">Institucional</option>
                            <option value="cambio_pnf">Cambio de PNF</option>
                            <option value="resumen_atencion">Resumen de Atención</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Motivo de Solicitud</label>
                        <input type="text" name="motivo_referencia_ips" required placeholder="Referencia institucional..."
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-sm">
                    </div>
                    <div class="md:col-span-4 flex justify-end">
                        <button type="submit" class="px-5 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                            <i class="fas fa-paper-plane mr-1"></i> Enviar Solicitud a Psicología
                        </button>
                    </div>
                </form>
            </div>

            <form method="GET" action="{{ route('admin.psicologia.maestros.informes.bienestar') }}"
                style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-4 grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Buscar Estudiante / Cédula</label>
                    <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Nombre o cédula..."
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tipo</label>
                    <select name="tipo_informe_ips" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="w-full rounded-xl border px-3 py-2 text-sm">
                        <option value="">Todos</option>
                        <option value="resumen_atencion" {{ request('tipo_informe_ips') === 'resumen_atencion' ? 'selected' : '' }}>Resumen de Atención</option>
                        <option value="cambio_pnf" {{ request('tipo_informe_ips') === 'cambio_pnf' ? 'selected' : '' }}>Cambio de PNF</option>
                        <option value="institucional" {{ request('tipo_informe_ips') === 'institucional' ? 'selected' : '' }}>Institucional</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">Filtrar</button>
                    <a href="{{ route('admin.psicologia.maestros.informes.bienestar') }}" class="px-4 py-2 rounded-xl border text-xs font-bold"
                        style="border-color: var(--border-color); color: var(--text-main);">Limpiar</a>
                </div>
            </form>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border overflow-hidden shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b text-[11px] font-black uppercase text-gray-400" style="border-color: var(--border-color);">
                                <th class="px-5 py-4">Código</th>
                                <th class="px-5 py-4">Estudiante</th>
                                <th class="px-5 py-4">Psicólogo</th>
                                <th class="px-5 py-4">Tipo</th>
                                <th class="px-5 py-4">Fecha Emisión</th>
                                <th class="px-5 py-4 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--border-color);">
                            @forelse ($informes as $inf)
                                @php
                                    $pacP = optional($inf->paciente)->persona;
                                    $psiP = optional($inf->psicologo)->persona;
                                @endphp
                                <tr>
                                    <td class="px-5 py-4 font-extrabold">{{ $inf->codigo_ips }}</td>
                                    <td class="px-5 py-4">
                                        <p class="font-bold">{{ $pacP ? trim($pacP->nombres_per . ' ' . $pacP->apellidos_per) : 'N/A' }}</p>
                                        <p class="text-[11px] text-gray-500">V-{{ $pacP->cedula_per ?? '-' }}</p>
                                    </td>
                                    <td class="px-5 py-4">{{ $psiP ? trim($psiP->nombres_per . ' ' . $psiP->apellidos_per) : 'N/A' }}</td>
                                    <td class="px-5 py-4 uppercase font-bold">{{ str_replace('_', ' ', $inf->tipo_informe_ips) }}</td>
                                    <td class="px-5 py-4">{{ \Carbon\Carbon::parse($inf->updated_at)->format('d/m/Y') }}</td>
                                    <td class="px-5 py-4 text-right space-x-1">
                                        <a href="{{ route('admin.psicologia.maestros.informes.show', $inf->id_ips) }}"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border text-xs font-bold"
                                            style="border-color: var(--border-color);">
                                            <i class="fas fa-eye"></i> Ver
                                        </a>
                                        <a href="{{ route('admin.psicologia.maestros.informes.pdf', $inf->id_ips) }}" target="_blank"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-red-800 text-white text-xs font-extrabold">
                                            <i class="fas fa-print"></i> Imprimir PDF
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-400">No hay informes emitidos en la bandeja de Bienestar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (method_exists($informes, 'links'))
                    <div class="p-4 border-t" style="border-color: var(--border-color);">{{ $informes->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
