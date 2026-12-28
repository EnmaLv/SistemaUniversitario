<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            @if (session('error'))
                <div
                    class="p-4 mb-6 text-sm text-rose-800 rounded-2xl bg-rose-50 dark:bg-rose-900/30 dark:text-rose-400 border border-rose-200 dark:border-rose-800 flex items-center gap-3">
                    <i class="fas fa-exclamation-circle text-rose-600 dark:text-rose-400 text-lg"></i>
                    <span><strong
                            class="font-black uppercase tracking-wider text-[10px] block mb-0.5">Error</strong>{{ session('error') }}</span>
                </div>
            @endif

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Grupos de Horarios
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Gestiona las agrupaciones y la disponibilidad de horarios para Salud Mental.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @if (empty($tieneCitasPendientes))
                        @canRoute('admin.psicologia.maestros.grupos_horarios.store')
                            <button type="button" onclick="abrirModalCrearGrupoHorario()"
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                                <i class="fas fa-plus text-xs"></i>
                                <span>Nuevo Grupo</span>
                            </button>
                        @endcanRoute
                    @endif
                    <a href="{{ route('admin.psicologia.maestros.horarios.index') }}"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                        <i class="fas fa-arrow-left text-xs"></i>
                        <span>Volver a Horarios</span>
                    </a>
                </div>
            </div>

            @if (!empty($lapsoActivo))
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-4 mb-4 rounded-2xl border flex flex-wrap items-center justify-between gap-3 shadow-sm">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-red-50 dark:bg-red-950/50 text-red-600 dark:text-red-400 flex items-center justify-center">
                            <i class="fas fa-calendar-check"></i>
                        </span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Lapso Académico Activo</p>
                            <p class="text-sm font-extrabold" style="color: var(--text-main);">
                                {{ $lapsoActivo->codigo_laa }} · Del {{ \Carbon\Carbon::parse($lapsoActivo->fecha_inicio_laa)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($lapsoActivo->fecha_fin_laa)->format('d/m/Y') }}
                            </p>
                        </div>
                    </div>
                    <span class="text-[11px] font-bold px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                        Calendario sujeto a lapso vigente
                    </span>
                </div>
            @endif

            @if (!empty($tieneCitasPendientes))
                <div
                    class="p-4 mb-4 text-xs sm:text-sm text-amber-800 dark:text-amber-400 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex items-center gap-3 shadow-xs">
                    <i class="fas fa-lock text-amber-600 dark:text-amber-400 text-base shrink-0"></i>
                    <span><strong>Acción Restringida:</strong> No puedes modificar ni cambiar de estado los grupos de
                        horarios mientras existan citas pendientes o confirmadas.</span>
                </div>
            @endif

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">Nombre del Grupo</th>
                                <th class="px-6 py-4 text-center">Bloques</th>
                                <th class="px-6 py-4 text-center">Lapso</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($grupos as $grupo)
                                @php
                                    $esActivo = $grupo->status_id == \App\Models\salud\GrupoHorario::STATUS_ACTIVE;
                                @endphp

                                <x-table-row :id="$grupo->id_gha">
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold uppercase"
                                        style="color: var(--text-main);">
                                        {{ $grupo->nombre_gha }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 font-bold text-[11px]">
                                            <i class="fas fa-clock text-[10px]"></i> {{ $grupo->horarios->count() }} bloques
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if (!empty($grupo->laa_id) && isset($lapsosMap) && $lapsosMap->has($grupo->laa_id))
                                            @php $lapGrupo = $lapsosMap->get($grupo->laa_id); @endphp
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-800">
                                                <i class="fas fa-graduation-cap text-[9px]"></i> {{ $lapGrupo->codigo_laa }}
                                            </span>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider {{ $esActivo ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 border border-gray-200 dark:border-gray-700' }}">
                                            <i class="fas {{ $esActivo ? 'fa-check-circle' : 'fa-pause-circle' }} text-[9px]"></i>
                                            {{ $esActivo ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </td>

                                    <x-table-actions :id="$grupo->id_gha">
                                        <button type="button"
                                            data-target="grupoModal-{{ $grupo->id_gha }}"
                                            onclick="event.stopPropagation(); openGrupoModal(this)"
                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-100 dark:hover:bg-red-950/50 transition-colors"
                                            title="Ver detalle del grupo">
                                            <i class="fas fa-eye text-xs"></i>
                                        </button>

                                        @if (empty($tieneCitasPendientes))
                                            @if (!$esActivo)
                                                @canRoute('admin.psicologia.maestros.grupos_horarios.activate')
                                                    <form action="{{ route('admin.psicologia.maestros.grupos_horarios.activate', $grupo->id_gha) }}"
                                                        method="POST" class="inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" onclick="event.stopPropagation()"
                                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors"
                                                            title="Activar grupo">
                                                            <i class="fas fa-check text-xs"></i>
                                                        </button>
                                                    </form>
                                                @endcanRoute
                                            @else
                                                @canRoute('admin.psicologia.maestros.grupos_horarios.deactivate')
                                                    <form action="{{ route('admin.psicologia.maestros.grupos_horarios.deactivate', $grupo->id_gha) }}"
                                                        method="POST" class="inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" onclick="event.stopPropagation()"
                                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-amber-500 hover:bg-amber-100 dark:hover:bg-amber-950/50 transition-colors"
                                                            title="Desactivar grupo">
                                                            <i class="fas fa-ban text-xs"></i>
                                                        </button>
                                                    </form>
                                                @endcanRoute
                                            @endif

                                            @canRoute('admin.psicologia.maestros.grupos_horarios.update')
                                                <button type="button"
                                                    onclick="event.stopPropagation(); abrirModalEditarGrupoHorario({{ json_encode(['nombre' => $grupo->nombre_gha, 'laa_id' => $grupo->laa_id], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) }}, '{{ route('admin.psicologia.maestros.grupos_horarios.update', $grupo->id_gha) }}')"
                                                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-amber-500 hover:bg-amber-100 dark:hover:bg-amber-950/50 transition-colors"
                                                    title="Editar datos del grupo">
                                                    <i class="fas fa-edit text-xs"></i>
                                                </button>
                                            @endcanRoute

                                            <a href="{{ route('admin.psicologia.maestros.horarios.index', ['grupo' => $grupo->id_gha]) }}"
                                                onclick="event.stopPropagation()"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-100 dark:hover:bg-red-950/50 transition-colors"
                                                title="Editar bloques de este grupo">
                                                <i class="fas fa-calendar-alt text-xs"></i>
                                            </a>

                                            @canRoute('admin.psicologia.maestros.grupos_horarios.destroy')
                                                <form
                                                    action="{{ route('admin.psicologia.maestros.grupos_horarios.destroy', $grupo->id_gha) }}"
                                                    method="POST" data-ajax-reload="true"
                                                    data-confirm-message="¿Estás seguro de eliminar este grupo de horarios?"
                                                    class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" onclick="event.stopPropagation()"
                                                        class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                        title="Eliminar grupo">
                                                        <i class="fas fa-trash-alt text-xs"></i>
                                                    </button>
                                                </form>
                                            @endcanRoute
                                        @endif
                                    </x-table-actions>
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="5"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-calendar-alt text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        Sin grupos de horarios configurados
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Modales de Detalle --}}
            @foreach ($grupos as $grupo)
                <div id="grupoModal-{{ $grupo->id_gha }}"
                    class="modal-container fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-xs p-4">
                    <div style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
                        class="rounded-2xl border shadow-2xl w-full max-w-5xl p-6 overflow-y-auto max-h-[90vh] transition-all">

                        <div
                            class="flex justify-between items-center pb-4 mb-6 border-b border-gray-100 dark:border-gray-800">
                            <div>
                                <h3 class="text-xl font-extrabold tracking-tight"
                                    style="color: var(--text-main);">
                                    Grupo: {{ $grupo->nombre_gha }}
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Distribución de bloques
                                    horarios por día de la semana.</p>
                            </div>
                            <button onclick="closeGrupoModal('grupoModal-{{ $grupo->id_gha }}')"
                                class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-white text-lg rounded-xl transition-all">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
                            @php
                                $dias = \App\Models\salud\Horario::diasSemana();
                                $horariosPorDia = [];
                                foreach ($dias as $dia) {
                                    $horariosPorDia[$dia] = $grupo->horarios
                                        ->where('dia_hpr', $dia)
                                        ->sortBy('hora_inicio_hpr');
                                }
                            @endphp

                            @foreach ($dias as $dia)
                                <div
                                    class="bg-gray-50 dark:bg-gray-800/40 rounded-xl p-3 border border-gray-200/60 dark:border-gray-700/60 flex flex-col">
                                    <h4
                                        class="text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3 text-center">
                                        {{ $dia }}
                                    </h4>
                                    @if ($horariosPorDia[$dia]->isEmpty())
                                        <p
                                            class="text-[11px] text-gray-400 dark:text-gray-500 text-center my-auto py-4 font-medium italic">
                                            Sin bloques
                                        </p>
                                    @else
                                        <div class="space-y-2">
                                            @foreach ($horariosPorDia[$dia] as $horario)
                                                <div
                                                    class="bg-white dark:bg-gray-800 p-2.5 rounded-lg border border-gray-200 dark:border-gray-700 text-center shadow-2xs {{ $horario->status_id == \App\Models\salud\Horario::STATUS_INACTIVE ? 'opacity-50' : '' }}">
                                                    <span
                                                        class="text-xs font-bold text-gray-800 dark:text-gray-200 block">
                                                        {{ \Carbon\Carbon::parse($horario->hora_inicio_hpr)->format('g:i A') }}
                                                        -
                                                        {{ \Carbon\Carbon::parse($horario->hora_fin_hpr)->format('g:i A') }}
                                                    </span>
                                                    @if ($horario->descripcion_hpr)
                                                        <p
                                                            class="text-[10px] text-gray-500 dark:text-gray-400 mt-1 line-clamp-1">
                                                            {{ $horario->descripcion_hpr }}
                                                        </p>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-8 pt-4 border-t border-gray-100 dark:border-gray-800 flex justify-end">
                            <button onclick="closeGrupoModal('grupoModal-{{ $grupo->id_gha }}')"
                                class="px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800 text-xs font-bold text-gray-600 dark:text-gray-300 transition-all">
                                Cerrar Vista
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach

        </div>
    </div>

    <script>
        function openGrupoModal(button) {
            var targetId = button.getAttribute('data-target');
            var modal = document.getElementById(targetId);
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        function closeGrupoModal(modalId) {
            var modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('flex');
                modal.classList.add('hidden');
            }
        }

        function handleAjaxReloadForm(form) {
            form.addEventListener('submit', function(event) {
                event.preventDefault();

                if (form.dataset.ajaxReload !== 'true') return;

                var doSubmit = function() {
                    var token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    if (!token) {
                        if (window.AppModal) {
                            AppModal.alert('Error',
                                'No se pudo obtener CSRF token. Recarga la página e inténtalo de nuevo.');
                        } else {
                            alert('No se pudo obtener el token CSRF.');
                        }
                        return;
                    }

                    var formData = new FormData(form);
                    if (form.method.toUpperCase() === 'POST' && form.querySelector('input[name="_method"]')) {
                        formData.set('_method', form.querySelector('input[name="_method"]').value);
                    }

                    fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: formData
                    }).then(function(response) {
                        if (!response.ok) {
                            return response.json().then(function(body) {
                                throw new Error(body.message ||
                                    'No se pudo completar la acción.');
                            });
                        }
                        return response.json();
                    }).then(function(result) {
                        if (result && result.status === 'success') {
                            window.location.reload();
                        } else {
                            throw new Error(result.message || 'No se pudo completar la acción.');
                        }
                    }).catch(function(error) {
                        console.error('Error en acción de horario:', error);
                        if (window.AppModal) {
                            AppModal.alert('Error', error.message ||
                                'Error al procesar la acción. Recarga la página e inténtalo nuevamente.'
                            );
                        } else {
                            alert(error.message || 'Error al procesar la acción.');
                        }
                    });
                };

                if (form.dataset.confirmMessage) {
                    if (window.AppModal) {
                        AppModal.confirm('Confirmar', form.dataset.confirmMessage).then(function(confirmed) {
                            if (confirmed) doSubmit();
                        });
                    } else {
                        if (confirm(form.dataset.confirmMessage)) doSubmit();
                    }
                } else {
                    doSubmit();
                }
            });
        }

        document.querySelectorAll('form[data-ajax-reload="true"]').forEach(handleAjaxReloadForm);

        document.addEventListener('click', function(event) {
            var target = event.target;
            if (target.classList.contains('modal-container')) {
                target.classList.remove('flex');
                target.classList.add('hidden');
            }
        });

        function abrirModalCrearGrupoHorario() {
            const storeUrl = @json(route('admin.psicologia.maestros.grupos_horarios.store'));
            document.getElementById('modalGrupoHorarioForm').action = storeUrl;
            document.getElementById('modalGrupoHorarioAction').value = storeUrl;
            document.getElementById('modalGrupoHorarioMethod').value = 'POST';
            document.getElementById('modalGrupoHorarioTitle').innerText = 'Nuevo Grupo de Horarios';
            document.getElementById('modalGrupoHorarioBtnText').innerText = 'Guardar';
            document.getElementById('modalGrupoHorarioIcon').className = 'fas fa-plus-circle text-red-800';
            document.getElementById('modalGrupoHorarioNombre').value = '';
            document.getElementById('modalGrupoHorarioLapso').value = @json((string) (optional($lapsoActivo ?? null)->id_laa ?? ''));
            const modal = document.getElementById('modalGrupoHorario');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalGrupoHorarioNombre')?.focus(), 50);
        }

        function abrirModalEditarGrupoHorario(grupo, updateUrl) {
            document.getElementById('modalGrupoHorarioForm').action = updateUrl;
            document.getElementById('modalGrupoHorarioAction').value = updateUrl;
            document.getElementById('modalGrupoHorarioMethod').value = 'PUT';
            document.getElementById('modalGrupoHorarioTitle').innerText = 'Editar Grupo de Horarios';
            document.getElementById('modalGrupoHorarioBtnText').innerText = 'Actualizar';
            document.getElementById('modalGrupoHorarioIcon').className = 'fas fa-edit text-red-800';
            document.getElementById('modalGrupoHorarioNombre').value = grupo.nombre || '';
            document.getElementById('modalGrupoHorarioLapso').value = grupo.laa_id ? String(grupo.laa_id) : '';
            const modal = document.getElementById('modalGrupoHorario');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalGrupoHorarioNombre')?.focus(), 50);
        }

        function cerrarModalGrupoHorario() {
            const modal = document.getElementById('modalGrupoHorario');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') cerrarModalGrupoHorario();
        });
    </script>

    {{-- Modal para crear y editar grupo de horarios --}}
    <div id="modalGrupoHorario"
        class="fixed inset-0 z-50 {{ $errors->has('nombre') || $errors->has('laa_id') ? 'flex' : 'hidden' }} items-center justify-center p-3 sm:p-4">

        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="cerrarModalGrupoHorario()"></div>

        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="relative w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-xl">

            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h3 class="flex items-center gap-2 text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    <i id="modalGrupoHorarioIcon" class="fas fa-plus-circle text-red-800"></i>
                    <span id="modalGrupoHorarioTitle">Nuevo Grupo de Horarios</span>
                </h3>
                <button type="button" onclick="cerrarModalGrupoHorario()"
                    class="w-10 h-10 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form id="modalGrupoHorarioForm" action="{{ old('_modal_action', route('admin.psicologia.maestros.grupos_horarios.store')) }}" method="POST" class="rd-prevent-double-submit">
                @csrf
                <input type="hidden" name="_method" id="modalGrupoHorarioMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal_action" id="modalGrupoHorarioAction" value="{{ old('_modal_action', route('admin.psicologia.maestros.grupos_horarios.store')) }}">

                <div class="px-5 py-5 flex flex-col gap-4">
                    <div>
                        <label for="modalGrupoHorarioNombre" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Nombre del Grupo <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-layer-group text-sm"></i>
                            </span>
                            <input type="text" id="modalGrupoHorarioNombre" name="nombre" maxlength="255" required
                                placeholder="Ej: Horario Regular 2026-II" value="{{ old('nombre') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                        </div>
                        @error('nombre')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalGrupoHorarioLapso" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Lapso Académico <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-graduation-cap text-sm"></i>
                            </span>
                            <select id="modalGrupoHorarioLapso" name="laa_id"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                <option value="">-- Usar lapso académico activo --</option>
                                @foreach (($lapsos ?? ($lapsosMap ?? [])) as $lap)
                                    <option value="{{ $lap->id_laa }}" {{ old('laa_id', optional($lapsoActivo ?? null)->id_laa) == $lap->id_laa ? 'selected' : '' }}>
                                        {{ $lap->codigo_laa }} ({{ \Carbon\Carbon::parse($lap->fecha_inicio_laa)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($lap->fecha_fin_laa)->format('d/m/Y') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('laa_id')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-5 py-4 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="cerrarModalGrupoHorario()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rd-submit-btn inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-check text-xs"></i> <span id="modalGrupoHorarioBtnText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
