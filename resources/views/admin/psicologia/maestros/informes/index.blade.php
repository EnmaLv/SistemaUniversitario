<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight flex items-center gap-3" style="color: var(--text-main);">
                        <i class="fas fa-file-medical-alt text-red-800 dark:text-red-400"></i>
                        <span>Informes Psicológicos</span>
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                        {{ $esPsicologo ? 'Solicitudes recibidas e informes emitibles para impresión con firma física y envío institucional.' : 'Solicita tu informe psicológico emitible y descarga tus comprobantes emitidos.' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($esPsicologo)
                        <a href="{{ route('admin.psicologia.maestros.informes.create') }}"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs sm:text-sm font-extrabold shadow-md">
                            <i class="fas fa-plus"></i>
                            <span>Emitir Nuevo Informe</span>
                        </a>
                    @endif
                    @if ($esBienestar)
                        <a href="{{ route('admin.psicologia.maestros.informes.bienestar') }}"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border text-xs font-bold"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-inbox text-indigo-600"></i>
                            <span>Bandeja Bienestar</span>
                        </a>
                    @endif
                </div>
            </div>

            @if (!$esPsicologo && !$esBienestar)
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-extrabold flex items-center gap-2" style="color: var(--text-main);">
                        <i class="fas fa-paper-plane text-red-800"></i>
                        <span>Solicitar Informe Psicológico</span>
                    </h2>
                    <form method="POST" action="{{ route('admin.psicologia.maestros.informes.solicitar') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Cita de Referencia (Opcional)</label>
                            <select name="cps_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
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
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Psicólogo (si no eliges cita)</label>
                            <select name="psicologo_use_id" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                class="w-full rounded-xl border px-3 py-2.5 text-sm">
                                <option value="">-- Tomar psicólogo de la cita o último --</option>
                                @foreach ($psicologosDisponibles as $psi)
                                    <option value="{{ $psi->id_use }}">{{ trim(($psi->nombres_per ?? '') . ' ' . ($psi->apellidos_per ?? '')) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Motivo / Destino del Informe</label>
                            <input type="text" name="motivo_referencia_ips" required maxlength="1000"
                                placeholder="Ej. Constancia para Bienestar / Trámite académico..."
                                style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                class="w-full rounded-xl border px-3 py-2.5 text-sm">
                        </div>
                        <div class="md:col-span-3 flex justify-end">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                                <i class="fas fa-file-signature mr-1"></i> Solicitar Informe Psicológico
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            @if ($esPsicologo)
                <form method="GET" action="{{ route('admin.psicologia.maestros.informes.index') }}"
                    style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border p-4 grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Estado</label>
                        <select name="estado_ips" style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3 py-2 text-sm">
                            <option value="">Todos</option>
                            <option value="solicitado" {{ request('estado_ips') === 'solicitado' ? 'selected' : '' }}>Solicitados (Pendientes)</option>
                            <option value="emitido" {{ request('estado_ips') === 'emitido' ? 'selected' : '' }}>Emitidos</option>
                        </select>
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
                        <a href="{{ route('admin.psicologia.maestros.informes.index') }}" class="px-4 py-2 rounded-xl border text-xs font-bold"
                            style="border-color: var(--border-color); color: var(--text-main);">Limpiar</a>
                    </div>
                </form>
            @endif

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b text-[11px] font-black uppercase tracking-wider text-gray-400" style="border-color: var(--border-color);">
                                <th class="px-5 py-4">Código</th>
                                <th class="px-5 py-4">Paciente</th>
                                <th class="px-5 py-4">Tipo / Solicitante</th>
                                <th class="px-5 py-4">Estado</th>
                                <th class="px-5 py-4">Envío Correo</th>
                                <th class="px-5 py-4 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--border-color);">
                            @forelse ($informes as $inf)
                                @php
                                    $pacPer = optional($inf->paciente)->persona;
                                @endphp
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                                    <td class="px-5 py-4 font-extrabold" style="color: var(--text-main);">{{ $inf->codigo_ips }}</td>
                                    <td class="px-5 py-4">
                                        <p class="font-bold">{{ $pacPer ? trim($pacPer->nombres_per . ' ' . $pacPer->apellidos_per) : 'N/A' }}</p>
                                        <p class="text-[11px] text-gray-500">V-{{ $pacPer->cedula_per ?? '-' }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="font-bold uppercase">{{ str_replace('_', ' ', $inf->tipo_informe_ips) }}</p>
                                        <p class="text-[11px] text-gray-500">Solicitado por: {{ ucfirst($inf->solicitado_por_ips) }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase {{ $inf->estado_ips === 'emitido' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200 dark:border-amber-800' }}">
                                            {{ ucfirst($inf->estado_ips) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($inf->enviado_correo_en_ips)
                                            <span class="text-emerald-600 font-bold"><i class="fas fa-envelope-open-text mr-1"></i> {{ $inf->correo_destino_ips }}</span>
                                        @else
                                            <span class="text-gray-400">Sin envío externo</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-right space-x-1">
                                        <a href="{{ route('admin.psicologia.maestros.informes.show', $inf->id_ips) }}"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border text-xs font-bold"
                                            style="border-color: var(--border-color); color: var(--text-main);">
                                            <i class="fas fa-eye"></i> {{ ($esPsicologo && $inf->estado_ips === 'solicitado') ? 'Redactar y Emitir' : 'Ver' }}
                                        </a>
                                        @if ($inf->estado_ips === 'emitido')
                                            <a href="{{ route('admin.psicologia.maestros.informes.pdf', $inf->id_ips) }}" target="_blank"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                                                <i class="fas fa-print"></i> PDF Firma Física
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-400">No existen informes registrados aún.</td>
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
