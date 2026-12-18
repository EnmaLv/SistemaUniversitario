<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight flex items-center gap-3" style="color: var(--text-main);">
                        <i class="fas fa-clipboard-check text-red-800 dark:text-red-400"></i>
                        <span>Asistencia: {{ $taller->nombre_acb }}</span>
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                        Confirma con 1 clic los pre-registrados o busca en vivo por cédula a cualquier participante (guardando snapshot de PNF y Semestre).
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.psicologia.maestros.talleres.show', $taller->id_acb) }}"
                        class="px-4 py-2 rounded-xl border text-xs font-bold"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        <i class="fas fa-arrow-left mr-1"></i> Volver al Taller
                    </a>
                    <a href="{{ route('admin.psicologia.maestros.talleres.reporte', ['acb_id' => $taller->id_acb]) }}"
                        class="px-4 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                        <i class="fas fa-chart-bar mr-1"></i> Ver Estadísticas / PDF
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.psicologia.maestros.talleres.asistencia', $taller->id_acb) }}"
                style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-4 flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Fecha de la Sesión</label>
                    <input type="date" name="fecha_sab" value="{{ $fechaSab }}"
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                        class="rounded-xl border px-3.5 py-2 text-sm">
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                    <i class="fas fa-sync mr-1"></i> Cambiar Sesión
                </button>
                <span class="text-xs text-gray-500 ml-auto">
                    Lugar: <strong>{{ $taller->lugar_acb ?: '-' }}</strong> · Sesión del <strong>{{ \Carbon\Carbon::parse($fechaSab)->format('d/m/Y') }}</strong>
                </span>
            </form>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-6 space-y-4 shadow-sm">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-gray-500 flex items-center gap-2">
                    <i class="fas fa-id-card text-red-800"></i>
                    <span>Buscador en Vivo por Cédula (Asistencia Directa Sin Pre-registro)</span>
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                    <div>
                        <label for="buscarCedulaInput" class="block text-xs font-bold uppercase text-gray-500 mb-1">Buscar por Cédula</label>
                        <input id="buscarCedulaInput" type="text" placeholder="Escribe al menos 3 dígitos de la cédula..."
                            oninput="buscarPersonaPorCedula(this.value)"
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm">
                        <div id="resultadosCedula" class="mt-3 space-y-2"></div>
                    </div>

                    <form method="POST" action="{{ route('admin.psicologia.maestros.talleres.registrar_cedula', $taller->id_acb) }}"
                        class="p-4 rounded-xl border bg-gray-50/50 dark:bg-black/20 space-y-3" style="border-color: var(--border-color);">
                        @csrf
                        <input type="hidden" name="fecha_sab" value="{{ $fechaSab }}">
                        <p class="text-xs font-bold" style="color: var(--text-main);">Registro rápido por cédula exacta</p>
                        <div class="flex gap-2">
                            <input type="text" name="cedula" required placeholder="Ej. 28123456"
                                style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                                class="flex-1 rounded-xl border px-3 py-2 text-sm">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold whitespace-nowrap">
                                <i class="fas fa-user-plus mr-1"></i> Marcar Presente
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-6 space-y-4 shadow-sm">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-gray-500">
                    Estudiantes Pre-registrados ({{ $preinscritos->count() }})
                </h2>

                @if ($preinscritos->isEmpty())
                    <p class="text-xs text-gray-400">No hay estudiantes pre-registrados en este taller.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b text-[10px] font-black uppercase text-gray-400" style="border-color: var(--border-color);">
                                    <th class="py-3 pr-4">Estudiante</th>
                                    <th class="py-3 pr-4">Cédula</th>
                                    <th class="py-3 pr-4">PNF</th>
                                    <th class="py-3 pr-4">Semestre</th>
                                    <th class="py-3 pr-4 text-center">Estado Actual</th>
                                    <th class="py-3 text-right">Confirmar en 1 Clic</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y" style="border-color: var(--border-color);">
                                @foreach ($preinscritos as $pre)
                                    <tr>
                                        <td class="py-3 pr-4 font-bold">{{ trim($pre->nombres_per . ' ' . $pre->apellidos_per) }}</td>
                                        <td class="py-3 pr-4">V-{{ $pre->cedula_per }}</td>
                                        <td class="py-3 pr-4">{{ $pre->nombre_prg ?? 'Sin PNF' }}</td>
                                        <td class="py-3 pr-4">{{ $pre->semestre_per ?? '-' }}</td>
                                        <td class="py-3 pr-4 text-center">
                                            @if ($pre->estado_asistencia === 'presente')
                                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">Presente</span>
                                            @elseif ($pre->estado_asistencia === 'ausente')
                                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-rose-50 text-rose-700 border border-rose-200">Ausente</span>
                                            @else
                                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase bg-gray-100 text-gray-500">Pendiente</span>
                                            @endif
                                        </td>
                                        <td class="py-3 text-right space-x-1">
                                            <form method="POST" action="{{ route('admin.psicologia.maestros.talleres.confirmar_preregistro', $taller->id_acb) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="per_id" value="{{ $pre->per_id }}">
                                                <input type="hidden" name="iab_id" value="{{ $pre->id_iab }}">
                                                <input type="hidden" name="fecha_sab" value="{{ $fechaSab }}">
                                                <input type="hidden" name="estado_aab" value="presente">
                                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                                                    <i class="fas fa-check mr-1"></i> Asistió
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.psicologia.maestros.talleres.confirmar_preregistro', $taller->id_acb) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="per_id" value="{{ $pre->per_id }}">
                                                <input type="hidden" name="iab_id" value="{{ $pre->id_iab }}">
                                                <input type="hidden" name="fecha_sab" value="{{ $fechaSab }}">
                                                <input type="hidden" name="estado_aab" value="ausente">
                                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                                                    <i class="fas fa-times mr-1"></i> No asistió
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-6 space-y-4 shadow-sm">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-gray-500">
                    Participantes Registrados por Cédula sin Pre-registro ({{ $asistentesEspontaneos->count() }})
                </h2>
                @if ($asistentesEspontaneos->isEmpty())
                    <p class="text-xs text-gray-400">No se han registrado asistentes directos sin pre-registro en esta sesión.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b text-[10px] font-black uppercase text-gray-400" style="border-color: var(--border-color);">
                                    <th class="py-2 pr-4">Nombres y Apellidos</th>
                                    <th class="py-2 pr-4">Cédula</th>
                                    <th class="py-2 pr-4">PNF (Snapshot)</th>
                                    <th class="py-2 pr-4">Semestre (Snapshot)</th>
                                    <th class="py-2 pr-4">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y" style="border-color: var(--border-color);">
                                @foreach ($asistentesEspontaneos as $esp)
                                    <tr>
                                        <td class="py-2.5 pr-4 font-bold">{{ trim($esp->nombres_per . ' ' . $esp->apellidos_per) }}</td>
                                        <td class="py-2.5 pr-4">V-{{ $esp->cedula_per }}</td>
                                        <td class="py-2.5 pr-4">{{ $esp->nombre_prg ?? 'Sin PNF' }}</td>
                                        <td class="py-2.5 pr-4">{{ $esp->semestre_aab ?? '-' }}</td>
                                        <td class="py-2.5 pr-4 font-bold text-emerald-600 uppercase">{{ $esp->estado_aab }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        let cedulaTimer = null;
        const csrfTokenTaller = '{{ csrf_token() }}';
        const urlRegistrarCedula = '{{ route('admin.psicologia.maestros.talleres.registrar_cedula', $taller->id_acb) }}';
        const fechaSabTaller = '{{ $fechaSab }}';

        function escapeHtmlTaller(str) {
            const d = document.createElement('div');
            d.textContent = str || '';
            return d.innerHTML;
        }

        function buscarPersonaPorCedula(val) {
            clearTimeout(cedulaTimer);
            const cont = document.getElementById('resultadosCedula');
            const digits = (val || '').replace(/\D+/g, '');
            if (digits.length < 3) {
                cont.innerHTML = '';
                return;
            }
            cedulaTimer = setTimeout(() => {
                fetch(`{{ route('admin.psicologia.maestros.talleres.buscar_cedula') }}?cedula=${encodeURIComponent(digits)}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(data => {
                    const lista = data.personas || [];
                    if (lista.length === 0) {
                        cont.innerHTML = '<p class="text-xs text-gray-400">Sin coincidencias.</p>';
                        return;
                    }
                    cont.innerHTML = lista.map(p => `
                        <form method="POST" action="${urlRegistrarCedula}"
                            class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl border text-xs"
                            style="border-color: var(--border-color);">
                            <input type="hidden" name="_token" value="${csrfTokenTaller}">
                            <input type="hidden" name="per_id" value="${p.id_per}">
                            <input type="hidden" name="fecha_sab" value="${fechaSabTaller}">
                            <div>
                                <p class="font-bold">${escapeHtmlTaller(p.nombre_completo)}</p>
                                <p class="text-[11px] text-gray-500">V-${escapeHtmlTaller(p.cedula)} · ${escapeHtmlTaller(p.pnf)} · Sem: ${escapeHtmlTaller(p.semestre)}</p>
                            </div>
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                                <i class="fas fa-plus mr-1"></i> Registrar Asistencia
                            </button>
                        </form>
                    `).join('');
                });
            }, 250);
        }
    </script>
</x-app-layout>
