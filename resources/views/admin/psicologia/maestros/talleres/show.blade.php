<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('components.alert')

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase bg-indigo-50 text-indigo-700 border border-indigo-200">
                        {{ $taller->nombre_tab ?? 'Taller de Psicología' }}
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight mt-1" style="color: var(--text-main);">
                        {{ $taller->nombre_acb }}
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.psicologia.maestros.talleres.index') }}"
                        class="px-4 py-2 rounded-xl border text-xs font-bold"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        <i class="fas fa-arrow-left mr-1"></i> Talleres
                    </a>
                    @if ($esGestor)
                        <a href="{{ route('admin.psicologia.maestros.talleres.edit', $taller->id_acb) }}"
                            class="px-4 py-2 rounded-xl border text-xs font-bold"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-edit mr-1"></i> Editar
                        </a>
                        <a href="{{ route('admin.psicologia.maestros.talleres.asistencia', $taller->id_acb) }}"
                            class="px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold shadow-sm">
                            <i class="fas fa-clipboard-check mr-1"></i> Tomar Asistencia
                        </a>
                    @elseif (!empty($taller->con_inscripcion_acb) && $taller->alcance_acb !== 'interno')
                        @if ($yaPreregistrado)
                            <span class="px-4 py-2 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-extrabold border border-emerald-200">
                                <i class="fas fa-check-circle mr-1"></i> Pre-registro confirmado
                            </span>
                        @else
                            <form method="POST" action="{{ route('admin.psicologia.maestros.talleres.preregistrar', $taller->id_acb) }}">
                                @csrf
                                <button type="submit" class="px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold">
                                    Pre-registrar mi asistencia
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border p-6 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs sm:text-sm shadow-sm">
                <div class="space-y-2">
                    <p><strong>Fecha:</strong> {{ \Carbon\Carbon::parse($taller->fecha_inicio_acb)->format('d/m/Y') }}
                        @if ($taller->fecha_fin_acb && $taller->fecha_fin_acb !== $taller->fecha_inicio_acb)
                            al {{ \Carbon\Carbon::parse($taller->fecha_fin_acb)->format('d/m/Y') }}
                        @endif
                    </p>
                    @if ($taller->bloque)
                        <p><strong>Horario:</strong> {{ \Carbon\Carbon::parse($taller->bloque->hora_inicio_bab)->format('g:i A') }} - {{ \Carbon\Carbon::parse($taller->bloque->hora_fin_bab)->format('g:i A') }}</p>
                    @endif
                    <p><strong>Lugar:</strong> {{ $taller->lugar_acb ?: 'No especificado' }} ({{ $taller->nombre_sed ?? 'Sede' }})</p>
                </div>
                <div class="space-y-2">
                    <p><strong>Modalidad:</strong>
                        @if ($taller->alcance_acb === 'todos')
                            Taller público (Mural{{ $taller->publicar_homepage_acb ? ' + Homepage' : '' }})
                        @elseif ($taller->alcance_acb === 'programa_seccion')
                            Segmentado: {{ $taller->nombre_prg ?? 'PNF' }} {{ $taller->seccion_acb ? '· Sec. ' . $taller->seccion_acb : '' }}
                        @else
                            Taller interno (sin anuncio)
                        @endif
                    </p>
                    <p><strong>Lapso:</strong> {{ $taller->codigo_laa ?? 'General' }}</p>
                    <p><strong>Responsable:</strong> {{ trim(($taller->psi_nombres ?? '') . ' ' . ($taller->psi_apellidos ?? '')) ?: 'Área de Psicología' }}</p>
                </div>
                @if ($taller->descripcion_acb)
                    <div class="md:col-span-2 pt-3 border-t" style="border-color: var(--border-color);">
                        <p class="text-xs font-bold uppercase text-gray-400 mb-1">Descripción</p>
                        <p class="whitespace-pre-line text-gray-600 dark:text-gray-300">{{ $taller->descripcion_acb }}</p>
                    </div>
                @endif
            </div>

            @if ($esGestor)
                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-6 space-y-4">
                    <h2 class="text-sm font-extrabold uppercase text-gray-500">Estudiantes Pre-registrados ({{ $preinscritos->count() }})</h2>
                    @if ($preinscritos->isEmpty())
                        <p class="text-xs text-gray-400">No hay estudiantes pre-registrados aún.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b text-[10px] font-black uppercase text-gray-400" style="border-color: var(--border-color);">
                                        <th class="py-2 pr-4">Estudiante</th>
                                        <th class="py-2 pr-4">Cédula</th>
                                        <th class="py-2 pr-4">PNF</th>
                                        <th class="py-2 pr-4">Semestre</th>
                                        <th class="py-2 pr-4">Origen</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y" style="border-color: var(--border-color);">
                                    @foreach ($preinscritos as $pre)
                                        <tr>
                                            <td class="py-2.5 pr-4 font-bold">{{ trim(implode(' ', array_filter([$pre->nombres_per ?? '', $pre->segundo_nombre_per ?? '', $pre->apellidos_per ?? '', $pre->segundo_apellido_per ?? '']))) }}</td>
                                            <td class="py-2.5 pr-4">V-{{ $pre->cedula_per }}</td>
                                            <td class="py-2.5 pr-4">{{ $pre->nombre_prg ?? 'Sin PNF' }}</td>
                                            <td class="py-2.5 pr-4">{{ $pre->semestre_per ?? '-' }}</td>
                                            <td class="py-2.5 pr-4 uppercase">{{ $pre->origen_iab }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                @if (isset($preinscripcionesExternas) && $preinscripcionesExternas->isNotEmpty())
                    <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-6 space-y-4">
                        <div>
                            <h2 class="text-sm font-extrabold uppercase text-gray-500">Preinscripciones Externas Recibidas ({{ $preinscripcionesExternas->count() }})</h2>
                            <p class="text-xs text-gray-400 mt-0.5">Al confirmar, los datos se transfieren 1 a 1 a la tabla Persona con perfil Estudiante externo (sin cuenta de intranet).</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b text-[10px] font-black uppercase text-gray-400" style="border-color: var(--border-color);">
                                        <th class="py-2 pr-4">Solicitante</th>
                                        <th class="py-2 pr-4">Contacto / Procedencia</th>
                                        <th class="py-2 pr-4">Estado</th>
                                        <th class="py-2 pr-4 text-right">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y" style="border-color: var(--border-color);">
                                    @foreach ($preinscripcionesExternas as $ext)
                                        <tr>
                                            <td class="py-2.5 pr-4">
                                                <p class="font-bold">{{ $ext->nombreCompleto() }}</p>
                                                <p class="text-gray-400 font-mono">
                                                    {{ $ext->nacionalidad_pea }}-{{ $ext->cedula_pea }} · {{ $ext->genero_pea }}
                                                    @if ($ext->fecha_nacimiento_pea)
                                                        · Nac. {{ $ext->fecha_nacimiento_pea->format('d/m/Y') }}
                                                    @endif
                                                </p>
                                            </td>
                                            <td class="py-2.5 pr-4 text-gray-500">
                                                <p>{{ $ext->telefono_pea }} · {{ $ext->correo_pea }}</p>
                                                @if ($ext->institucion_procedencia_pea)
                                                    <p>{{ $ext->institucion_procedencia_pea }}</p>
                                                @endif
                                            </td>
                                            <td class="py-2.5 pr-4 uppercase font-bold">{{ $ext->estado_pea }}</td>
                                            <td class="py-2.5 pr-4 text-right">
                                                @if ($ext->estaPendiente())
                                                    <div class="inline-flex items-center gap-2">
                                                        <form method="POST" action="{{ route('admin.psicologia.maestros.talleres.preinscripciones_externas.confirmar', [$taller->id_acb, $ext->id_pea]) }}">
                                                            @csrf
                                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold">Confirmar</button>
                                                        </form>
                                                        <form method="POST" action="{{ route('admin.psicologia.maestros.talleres.preinscripciones_externas.descartar', [$taller->id_acb, $ext->id_pea]) }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="px-3 py-1.5 rounded-lg border text-red-700 font-bold" style="border-color: var(--border-color);">Descartar</button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <div style="background-color: var(--bg-card); border-color: var(--border-color);" class="rounded-2xl border p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-extrabold uppercase text-gray-500">Asistencias Confirmadas ({{ $asistencias->where('estado_aab', 'presente')->count() }})</h2>
                        <a href="{{ route('admin.psicologia.maestros.talleres.reporte', ['acb_id' => $taller->id_acb]) }}"
                            class="text-xs font-bold text-red-800 hover:underline">Ver reporte estadístico →</a>
                    </div>
                    @if ($asistencias->isEmpty())
                        <p class="text-xs text-gray-400">Aún no se han tomado asistencias en este taller.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b text-[10px] font-black uppercase text-gray-400" style="border-color: var(--border-color);">
                                        <th class="py-2 pr-4">Fecha</th>
                                        <th class="py-2 pr-4">Participante</th>
                                        <th class="py-2 pr-4">Cédula</th>
                                        <th class="py-2 pr-4">PNF</th>
                                        <th class="py-2 pr-4">Semestre</th>
                                        <th class="py-2 pr-4">Estado</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y" style="border-color: var(--border-color);">
                                    @foreach ($asistencias as $as)
                                        <tr>
                                            <td class="py-2 pr-4">{{ \Carbon\Carbon::parse($as->fecha_sab)->format('d/m/Y') }}</td>
                                            <td class="py-2 pr-4 font-bold">{{ trim($as->nombres_per . ' ' . $as->apellidos_per) }}</td>
                                            <td class="py-2 pr-4">V-{{ $as->cedula_per }}</td>
                                            <td class="py-2 pr-4">{{ $as->nombre_prg ?? 'Sin PNF' }}</td>
                                            <td class="py-2 pr-4">{{ $as->semestre_aab ?? '-' }}</td>
                                            <td class="py-2 pr-4 uppercase font-bold {{ $as->estado_aab === 'presente' ? 'text-emerald-600' : 'text-rose-600' }}">{{ $as->estado_aab }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
