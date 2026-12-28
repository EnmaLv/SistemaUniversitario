<div>
    @include('components.alert')

    @php
        $turnos = [
            ['key' => 'desayuno', 'label' => 'Desayuno', 'hora' => '09:00 – 10:00', 'icon' => 'fa-mug-saucer'],
            ['key' => 'almuerzo', 'label' => 'Almuerzo', 'hora' => '12:00 – 14:00', 'icon' => 'fa-utensils'],
            ['key' => 'cena',     'label' => 'Cena',     'hora' => '18:00 – 20:00', 'icon' => 'fa-moon'],
        ];
        $totalRacionesForm = collect($desayunos_agregados)->sum(fn($row) => max(0, (int) ($row['cantidad'] ?? 0)));
    @endphp

    <div class="space-y-6">

        {{-- Franja visual de los 3 turnos del comedor --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @foreach ($turnos as $turno)
                @php
                    $esActivo = $horarioPermitido && ($tipoComidaActual === $turno['key']);
                    $esProximo = !$horarioPermitido && isset($proximoHorario['label']) && mb_strtolower($proximoHorario['label']) === mb_strtolower($turno['label']);
                @endphp
                <div style="background-color: var(--bg-card); border-color: {{ $esActivo ? '#16a34a' : 'var(--border-color)' }};"
                    class="rounded-2xl border p-4 shadow-sm flex items-center justify-between gap-3 transition-all {{ $esActivo ? 'ring-2 ring-emerald-500/20' : '' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $esActivo ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400' : 'bg-gray-100 dark:bg-white/5 text-gray-400' }}">
                            <i class="fas {{ $turno['icon'] }} text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold truncate" style="color: var(--text-main);">{{ $turno['label'] }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 tabular-nums">{{ $turno['hora'] }}</p>
                        </div>
                    </div>
                    @if ($esActivo)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> En curso
                        </span>
                    @elseif ($esProximo)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-900 shrink-0">
                            Próximo
                        </span>
                    @else
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 shrink-0">
                            Cerrado
                        </span>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Tarjeta principal de registro del turno --}}
        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="rounded-2xl border shadow-sm overflow-hidden">

            <div class="px-4 sm:px-6 py-4 border-b flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
                style="border-color: var(--border-color);">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold" style="color: var(--text-main);">
                        @if ($horarioPermitido && $tipoComidaLabel)
                            Menú del turno: {{ $tipoComidaLabel }}
                        @else
                            Servicio en espera de horario
                        @endif
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        @if ($horarioPermitido && $tipoComidaLabel)
                            Selecciona las recetas preparadas y la cantidad de raciones a servir ({{ $ventanaActual }}).
                        @else
                            {{ $mensajeHorario }}
                        @endif
                    </p>
                </div>

                @if ($horarioPermitido && $tipoComidaLabel)
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-black"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-utensils text-[10px] text-red-700"></i>
                            Total: {{ $totalRacionesForm }} {{ $totalRacionesForm === 1 ? 'ración' : 'raciones' }}
                        </span>
                    </div>
                @elseif ($proximoHorario)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-900 text-xs font-bold shrink-0">
                        <i class="far fa-clock text-xs"></i>
                        Próximo: {{ $proximoHorario['label'] }} · {{ $proximoHorario['hora'] }}@if (!empty($proximoHorario['manana'])) (mañana)@endif
                    </span>
                @endif
            </div>

            <div class="p-4 sm:p-6">
                @if ($inventarioError)
                    <div class="mb-5 p-4 rounded-xl border border-rose-200 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-950/30 flex items-start gap-3">
                        <i class="fas fa-boxes-stacked text-rose-600 dark:text-rose-400 mt-0.5"></i>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-black text-rose-800 dark:text-rose-300">Inventario insuficiente</p>
                            <p class="mt-1 text-xs text-rose-700 dark:text-rose-400 leading-relaxed whitespace-pre-line">{{ $inventarioError }}</p>
                        </div>
                        <button type="button" wire:click="$set('inventarioError', null)"
                            class="w-7 h-7 rounded-lg flex items-center justify-center text-rose-400 hover:text-rose-700 hover:bg-rose-100 dark:hover:bg-rose-900/30 shrink-0">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                    </div>
                @endif

                @if (!empty($inventarioAdvertencias))
                    <div class="mb-5 p-4 rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50 dark:bg-amber-950/30 flex items-start gap-3">
                        <i class="fas fa-triangle-exclamation text-amber-600 dark:text-amber-400 mt-0.5"></i>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-black text-amber-800 dark:text-amber-300">Avisos sobre la receta</p>
                            <ul class="mt-1 space-y-1 text-xs text-amber-700 dark:text-amber-400 list-disc pl-4">
                                @foreach ($inventarioAdvertencias as $adv)
                                    <li>{{ $adv }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" wire:click="$set('inventarioAdvertencias', [])"
                            class="w-7 h-7 rounded-lg flex items-center justify-center text-amber-400 hover:text-amber-700 hover:bg-amber-100 dark:hover:bg-amber-900/30 shrink-0">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                    </div>
                @endif

                @if ($errors->has('existe') || $errors->has('horario'))
                    <div class="mb-5 p-3.5 rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50 dark:bg-amber-950/30 flex items-center gap-2.5 text-xs font-bold text-amber-800 dark:text-amber-300">
                        <i class="fas fa-info-circle text-amber-600 dark:text-amber-400"></i>
                        <span>{{ $errors->first('existe') ?: $errors->first('horario') }}</span>
                    </div>
                @endif

                @if ($horarioPermitido && $tipoComidaLabel)
                    <form wire:submit.prevent="saveDesayuno" autocomplete="off">
                        <div class="space-y-3">
                            @foreach ($desayunos_agregados as $index => $desayuno)
                                <div wire:key="desayuno-{{ $index }}"
                                    class="rounded-xl border p-4 transition-colors"
                                    style="border-color: var(--border-color); background-color: rgba(0,0,0,0.015);">

                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                        <div class="md:col-span-7">
                                            <label class="block text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                                Plato #{{ $index + 1 }}
                                            </label>
                                            <div class="flex items-stretch rounded-xl border overflow-hidden transition-all focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-500 @error('desayunos_agregados.' . $index . '.receta_id') border-rose-400 @enderror"
                                                style="border-color: var(--border-color); background-color: var(--bg-card);">
                                                <span class="flex items-center justify-center px-3 border-r text-gray-400 bg-gray-50 dark:bg-black/20"
                                                    style="border-color: var(--border-color);">
                                                    <i class="fas fa-utensils text-xs"></i>
                                                </span>
                                                <select
                                                    wire:model.live="desayunos_agregados.{{ $index }}.receta_id"
                                                    @disabled($desayuno_registrado)
                                                    style="background-color: transparent; color: var(--text-main);"
                                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-60">
                                                    <option value="">— Seleccione una receta —</option>
                                                    @foreach ($comidas as $comida)
                                                        <option value="{{ $comida->id_rct }}">{{ $comida->nombre_rct }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            @error('desayunos_agregados.' . $index . '.receta_id')
                                                <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="md:col-span-3">
                                            <label class="block text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                                Raciones
                                            </label>
                                            <div class="flex items-stretch rounded-xl border overflow-hidden transition-all focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-500 @error('desayunos_agregados.' . $index . '.cantidad') border-rose-400 @enderror"
                                                style="border-color: var(--border-color); background-color: var(--bg-card);">
                                                <span class="flex items-center justify-center px-3 border-r text-gray-400 bg-gray-50 dark:bg-black/20"
                                                    style="border-color: var(--border-color);">
                                                    <i class="fas fa-hashtag text-xs"></i>
                                                </span>
                                                <input type="number" min="1"
                                                    wire:model.live="desayunos_agregados.{{ $index }}.cantidad"
                                                    placeholder="Ej: 50"
                                                    @disabled($desayuno_registrado)
                                                    style="background-color: transparent; color: var(--text-main);"
                                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-60">
                                            </div>
                                            @error('desayunos_agregados.' . $index . '.cantidad')
                                                <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="md:col-span-2">
                                            @if (count($desayunos_agregados) > 1 && !$desayuno_registrado)
                                                <button type="button" wire:click="removeDesayuno({{ $index }})"
                                                    class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl border px-3 py-2.5 text-xs font-bold text-gray-500 hover:border-rose-400 hover:text-rose-600 hover:bg-rose-50/50 dark:hover:bg-rose-950/20 transition-all"
                                                    style="border-color: var(--border-color);">
                                                    <i class="fas fa-trash-alt text-xs"></i>
                                                    <span>Quitar</span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if ($errors->has('general') || $errors->has('duplicado'))
                            <div class="mt-4 p-3.5 rounded-xl border border-rose-200 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-950/30 flex items-center gap-2.5 text-xs font-bold text-rose-700 dark:text-rose-300">
                                <i class="fas fa-exclamation-circle text-rose-600 dark:text-rose-400"></i>
                                <span>{{ $errors->first('general') ?: $errors->first('duplicado') }}</span>
                            </div>
                        @endif

                        @if (!$desayuno_registrado)
                            <div class="mt-5 pt-4 border-t flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3"
                                style="border-color: var(--border-color);">
                                <button type="button" wire:click="addDesayuno"
                                    class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 rounded-xl border px-4 py-2.5 text-xs sm:text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                                    style="border-color: var(--border-color); color: var(--text-main);">
                                    <i class="fas fa-plus text-xs"></i>
                                    <span>Agregar otro plato</span>
                                </button>

                                @canAction(['registro_comida', 'comedor_registro_comida'], 'crear')
                                    <button type="submit"
                                        class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 hover:bg-red-900 text-white text-sm font-extrabold px-6 py-2.5 shadow-md active:scale-95 transition-all">
                                        <i class="fas fa-check text-xs"></i>
                                        <span>Guardar {{ $tipoComidaLabel }}</span>
                                    </button>
                                @endcanAction
                            </div>
                        @else
                            <div class="mt-5 p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50/60 dark:bg-emerald-950/20 flex items-center justify-between gap-3 flex-wrap">
                                <div class="flex items-center gap-2.5 text-xs font-bold text-emerald-800 dark:text-emerald-300">
                                    <i class="fas fa-check-circle text-emerald-600"></i>
                                    <span>El turno de {{ $tipoComidaLabel }} de hoy ya está registrado y listo para pasar asistencia.</span>
                                </div>
                                @canRoute('admin.movimientos.registro_diario.index')
                                    <a href="{{ route('admin.movimientos.registro_diario.index') }}"
                                        class="inline-flex items-center gap-1.5 text-xs font-extrabold text-emerald-700 dark:text-emerald-300 hover:underline">
                                        <span>Pasar asistencia</span>
                                        <i class="fas fa-arrow-right text-[10px]"></i>
                                    </a>
                                @endcanRoute
                            </div>
                        @endif
                    </form>
                @else
                    <div class="py-6 text-center">
                        <div class="w-12 h-12 rounded-2xl bg-gray-100 dark:bg-white/5 text-gray-400 flex items-center justify-center mx-auto mb-3">
                            <i class="far fa-clock text-xl"></i>
                        </div>
                        <p class="text-sm font-bold" style="color: var(--text-main);">
                            El formulario se habilitará automáticamente al iniciar el siguiente turno
                        </p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Mientras tanto puedes consultar el historial de comidas servidas o preparar tus recetas.
                        </p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Historial de comidas servidas --}}
        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="rounded-2xl border shadow-sm overflow-hidden">

            <div class="px-4 sm:px-6 py-4 border-b flex flex-col lg:flex-row lg:items-center gap-4" style="border-color: var(--border-color);">
                <div>
                    <h2 class="text-base font-extrabold" style="color: var(--text-main);">
                        Historial de comidas servidas
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Consumo por receta y turno registrado en el comedor.
                    </p>
                </div>

                <div class="relative w-full lg:w-80 lg:ml-auto">
                    <i class="fas fa-search absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400 pointer-events-none text-xs"></i>
                    <input type="text" name="buscar" value="{{ $buscar ?? '' }}"
                        wire:model.live.debounce.400ms="buscar"
                        placeholder="Buscar por nombre de receta…"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-9 pr-4 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-500 transition-all placeholder-gray-400">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <th class="px-4 py-3 text-center" style="width: 64px;">#</th>
                            <th class="px-4 py-3 text-left">Receta</th>
                            <th class="px-4 py-3 text-center" style="width: 140px;">Turno</th>
                            <th class="px-4 py-3 text-center" style="width: 130px;">Raciones</th>
                            <th class="px-4 py-3 text-center" style="width: 180px;">Fecha y hora</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                        @forelse ($data as $registro)
                            @php
                                $tipoReg = $registro->tipo_comida_drc ?? null;
                                $labelTipo = match ($tipoReg) {
                                    'desayuno' => 'Desayuno',
                                    'almuerzo' => 'Almuerzo',
                                    'cena'     => 'Cena',
                                    default    => '—',
                                };
                                $iconTipo = match ($tipoReg) {
                                    'desayuno' => 'fa-mug-saucer',
                                    'almuerzo' => 'fa-utensils',
                                    'cena'     => 'fa-moon',
                                    default    => 'fa-circle',
                                };
                            @endphp

                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 text-[11px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                        {{ $loop->iteration + ($data->currentPage() - 1) * $data->perPage() }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 font-bold" style="color: var(--text-main);">
                                    {{ $registro->receta->nombre_rct ?? 'Receta eliminada' }}
                                </td>

                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[10px] font-black rounded-lg border"
                                        style="border-color: var(--border-color); color: var(--text-main);">
                                        <i class="fas {{ $iconTipo }} text-[9px] opacity-60"></i>
                                        {{ $labelTipo }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 text-[11px] font-black rounded-lg bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-900 tabular-nums">
                                        {{ $registro->cantidad_servida_drc }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-center whitespace-nowrap text-gray-500 dark:text-gray-400 tabular-nums">
                                    {{ \Carbon\Carbon::parse($registro->created_at)->format('d/m/Y · h:i A') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-xs font-bold uppercase tracking-wider text-gray-400">
                                    <i class="fas fa-inbox text-2xl mb-2 block text-gray-300 dark:text-gray-700"></i>
                                    @if ($buscar)
                                        No se encontraron registros para «{{ $buscar }}»
                                    @else
                                        Aún no se ha registrado ningún consumo
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($data->hasPages())
                <div class="px-6 py-4 border-t flex justify-center" style="border-color: var(--border-color);">
                    {{ $data->appends(request()->query())->links() }}
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('livewire:init', () => {
                Livewire.on('swal', (payload) => {
                    const data = Array.isArray(payload) ? payload[0] : payload;
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: data.title,
                            text: data.text,
                            icon: data.icon,
                            confirmButtonColor: '#991b1b',
                            confirmButtonText: 'Aceptar',
                        });
                    } else {
                        alert((data.title || '') + '\n\n' + (data.text || ''));
                    }
                });

                Livewire.on('notify-inventario', (payload) => {
                    const data = Array.isArray(payload) ? payload[0] : payload;
                    const mensaje = data?.message || 'No hay suficiente inventario para completar el registro.';

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Inventario insuficiente',
                            text: mensaje,
                            confirmButtonColor: '#991b1b',
                            confirmButtonText: 'Entendido',
                        });
                    } else {
                        alert('Inventario insuficiente\n\n' + mensaje);
                    }
                });
            });
        </script>
    @endpush
</div>
