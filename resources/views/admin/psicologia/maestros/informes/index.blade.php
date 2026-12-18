<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Informes Psicológicos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        {{ $esPsicologo ? 'Solicitudes recibidas e informes emitibles para impresión con firma física y envío institucional.' : 'Solicita tu informe psicológico emitible y descarga tus comprobantes emitidos.' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if ($esBienestar)
                        <a href="{{ route('admin.psicologia.maestros.informes.bienestar') }}"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-inbox text-indigo-600 dark:text-indigo-400"></i>
                            <span>Bandeja Bienestar</span>
                        </a>
                    @endif
                    @if ($esPsicologo)
                        <a href="{{ route('admin.psicologia.maestros.informes.create') }}"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Emitir Nuevo Informe</span>
                        </a>
                    @endif
                </div>
            </div>

            @if (!$esPsicologo && !$esBienestar)
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-5 shadow-sm mb-4 space-y-4">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        Solicitar Informe Psicológico
                    </h2>
                    <form method="POST" action="{{ route('admin.psicologia.maestros.informes.solicitar') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Cita de Referencia (Opcional)</label>
                            <select name="cps_id" style="background-color: var(--input-bg, rgba(0,0,0,0.02)); border-color: var(--input-border, var(--border-color)); color: var(--text-main);"
                                class="w-full rounded-xl border px-3 py-2.5 text-sm">
                                <option value="">-- Seleccionar cita atendida --</option>
                                @foreach ($citasPaciente as $c)
                                    <option value="{{ $c->id_cps }}">
                                        {{ $c->fecha_cps ? \Carbon\Carbon::parse($c->fecha_cps)->format('d/m/Y') : 'S/F' }} · {{ optional(optional($c->psicologo)->persona)->nombres_per ?? 'Psicólogo' }} ({{ ucfirst($c->estado_cita_cps) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Psicólogo (si no eliges cita)</label>
                            <select name="psicologo_use_id" style="background-color: var(--input-bg, rgba(0,0,0,0.02)); border-color: var(--input-border, var(--border-color)); color: var(--text-main);"
                                class="w-full rounded-xl border px-3 py-2.5 text-sm">
                                <option value="">-- Tomar psicólogo de la cita o último --</option>
                                @foreach ($psicologosDisponibles as $psi)
                                    <option value="{{ $psi->id_use }}">{{ trim(($psi->nombres_per ?? '') . ' ' . ($psi->apellidos_per ?? '')) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1">Motivo / Destino del Informe</label>
                            <input type="text" name="motivo_referencia_ips" required maxlength="1000"
                                placeholder="Ej. Constancia para Bienestar / Trámite académico..."
                                style="background-color: var(--input-bg, rgba(0,0,0,0.02)); border-color: var(--input-border, var(--border-color)); color: var(--text-main);"
                                class="w-full rounded-xl border px-3 py-2.5 text-sm">
                        </div>
                        <div class="md:col-span-3 flex justify-end">
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white text-xs font-extrabold shadow-md active:scale-95 transition-all">
                                <i class="fas fa-file-signature text-xs"></i>
                                <span>Solicitar Informe Psicológico</span>
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            @if ($esPsicologo)
                {{-- Filtros --}}
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-3 rounded-2xl border shadow-sm mb-3">
                    <form method="GET" action="{{ route('admin.psicologia.maestros.informes.index') }}"
                        class="flex flex-col sm:flex-row sm:items-end gap-4">
                        <div class="flex-1">
                            <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                                Estado
                            </label>
                            <select name="estado_ips"
                                style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                                class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                                <option value="">Todos</option>
                                <option value="solicitado" {{ request('estado_ips') === 'solicitado' ? 'selected' : '' }}>Solicitados (Pendientes)</option>
                                <option value="emitido" {{ request('estado_ips') === 'emitido' ? 'selected' : '' }}>Emitidos</option>
                            </select>
                        </div>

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
                            <a href="{{ route('admin.psicologia.maestros.informes.index') }}"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                                <i class="fas fa-times text-[10px]"></i> Limpiar
                            </a>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">Código</th>
                                <th class="px-6 py-4 text-center">Paciente</th>
                                <th class="px-6 py-4 text-center">Tipo / Solicitante</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Envío Correo</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($informes as $inf)
                                @php
                                    $pacPer = optional($inf->paciente)->persona;
                                @endphp
                                <x-table-row :id="$inf->id_ips">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ $inf->codigo_ips }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <p class="font-bold" style="color: var(--text-main);">{{ $pacPer ? trim($pacPer->nombres_per . ' ' . $pacPer->apellidos_per) : 'N/A' }}</p>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400">V-{{ $pacPer->cedula_per ?? '-' }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <p class="font-bold uppercase" style="color: var(--text-main);">{{ str_replace('_', ' ', $inf->tipo_informe_ips) }}</p>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400">Solicitado por: {{ ucfirst($inf->solicitado_por_ips) }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-black uppercase {{ $inf->estado_ips === 'emitido' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200 dark:border-amber-800' }}">
                                            {{ ucfirst($inf->estado_ips) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($inf->enviado_correo_en_ips)
                                            <span class="text-emerald-600 dark:text-emerald-400 font-bold"><i class="fas fa-envelope-open-text mr-1"></i> {{ $inf->correo_destino_ips }}</span>
                                        @else
                                            <span class="text-gray-400">Sin envío externo</span>
                                        @endif
                                    </td>

                                    <x-table-actions :id="$inf->id_ips">
                                        <a href="{{ route('admin.psicologia.maestros.informes.show', $inf->id_ips) }}"
                                            onclick="event.stopPropagation()"
                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-sky-500 hover:bg-sky-100 dark:hover:bg-sky-950/50 transition-colors"
                                            title="{{ ($esPsicologo && $inf->estado_ips === 'solicitado') ? 'Redactar y Emitir' : 'Ver' }}">
                                            <i class="fas fa-eye text-xs"></i>
                                        </a>
                                        @if ($inf->estado_ips === 'emitido')
                                            <a href="{{ route('admin.psicologia.maestros.informes.pdf', $inf->id_ips) }}"
                                                target="_blank" onclick="event.stopPropagation()"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                title="PDF Firma Física">
                                                <i class="fas fa-file-pdf text-xs"></i>
                                            </a>
                                        @endif
                                    </x-table-actions>
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-file-medical-alt text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No existen informes registrados aún.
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
</x-app-layout>
