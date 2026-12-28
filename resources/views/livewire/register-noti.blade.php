<div class="space-y-5" x-data="{
    finalizarModal: false,
    abrirModal() { this.finalizarModal = true },
    cerrarModal() { this.finalizarModal = false }
}" @open-modal.window="abrirModal()"
    @finalizar-dia-guardado.window="cerrarModal()">

    @include('components.alert')

    @php
        $servidas = max(0, (int) ($racionesServidas ?? 0));
        $disponibles = max(0, (int) ($racionesDisponibles ?? 0));
        $entregadas = max(0, $servidas - $disponibles);
        $porcentajeUso = $servidas > 0 ? min(100, round(($entregadas / $servidas) * 100)) : 0;
        $barraColor = $porcentajeUso >= 90 ? 'bg-rose-600' : ($porcentajeUso >= 70 ? 'bg-amber-500' : 'bg-emerald-600');
    @endphp

    {{-- Strip de 3 KPIs rápidos del turno --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        {{-- KPI 1: Turno actual --}}
        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="rounded-2xl border p-4 shadow-sm flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 {{ $horarioPermitido && $tipoComidaLabel ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400' : 'bg-gray-100 dark:bg-white/5 text-gray-400' }}">
                @if ($tipoComidaActual === 'desayuno')
                    <i class="fas fa-mug-saucer"></i>
                @elseif ($tipoComidaActual === 'almuerzo')
                    <i class="fas fa-utensils"></i>
                @elseif ($tipoComidaActual === 'cena')
                    <i class="fas fa-moon"></i>
                @else
                    <i class="far fa-clock"></i>
                @endif
            </div>
            <div class="min-w-0">
                <p class="text-[10px] font-black uppercase tracking-wider text-gray-400 dark:text-gray-500">
                    Turno actual
                </p>
                <p class="text-sm font-extrabold truncate" style="color: var(--text-main);">
                    {{ $horarioPermitido && $tipoComidaLabel ? $tipoComidaLabel : 'Fuera de horario' }}
                </p>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">
                    @if ($horarioPermitido && $ventanaActual)
                        {{ $ventanaActual }}
                    @elseif ($proximoHorario)
                        Próximo: {{ $proximoHorario['label'] }} ({{ $proximoHorario['hora'] }})
                    @else
                        Desayuno 9-10 · Almuerzo 12-14 · Cena 18-20
                    @endif
                </p>
            </div>
        </div>

        {{-- KPI 2: Raciones disponibles + barra de progreso --}}
        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="rounded-2xl border p-4 shadow-sm flex flex-col justify-center">
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <span class="text-[10px] font-black uppercase tracking-wider text-gray-400 dark:text-gray-500">
                    Raciones disponibles
                </span>
                <span class="text-sm font-extrabold tabular-nums" style="color: var(--text-main);">
                    {{ $disponibles }} <span class="text-xs font-semibold text-gray-400">/ {{ $servidas }}</span>
                </span>
            </div>
            <div class="w-full h-2 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                <div class="h-full rounded-full {{ $barraColor }} transition-all duration-300" style="width: {{ $porcentajeUso }}%"></div>
            </div>
            <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                {{ $entregadas }} {{ $entregadas === 1 ? 'entregada' : 'entregadas' }} ({{ $porcentajeUso }}% del turno)
            </p>
        </div>

        {{-- KPI 3: Estado del lector --}}
        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="rounded-2xl border p-4 shadow-sm flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[10px] font-black uppercase tracking-wider text-gray-400 dark:text-gray-500">
                    Estación de escaneo
                </p>
                <p class="text-sm font-extrabold mt-0.5" style="color: var(--text-main);">
                    {{ $enableInput ? 'Lista para registrar' : 'En espera' }}
                </p>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">
                    {{ $enableInput ? 'Foco automático en cédula / QR' : 'Registro temporalmente inactivo' }}
                </p>
            </div>
            @if ($enableInput)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900 shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Activa
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 border border-gray-200 dark:border-gray-700 shrink-0">
                    <i class="fas fa-lock text-[9px]"></i> Bloqueada
                </span>
            @endif
        </div>
    </div>

    {{-- Zona principal en 2 columnas: Escáner (izq) + Lista del día (der) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        {{-- Panel izquierdo: Estación de Escaneo QR / Cédula --}}
        <div class="lg:col-span-4 rounded-2xl border shadow-sm overflow-hidden lg:sticky lg:top-20"
            style="background-color: var(--bg-card); border-color: var(--border-color);">

            <div class="px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h2 class="text-base font-extrabold" style="color: var(--text-main);">
                    Registrar ingreso
                </h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Escanea el carnet QR o escribe la cédula del estudiante.
                </p>
            </div>

            <div class="p-5">
                <form wire:submit.prevent="save" autocomplete="off">
                    @csrf

                    <label for="cedula"
                        class="block text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Cédula del estudiante
                    </label>

                    <div class="flex items-stretch gap-2">
                        <div class="flex-1 flex items-stretch rounded-xl border overflow-hidden transition-all focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-500 @error('cedula') border-rose-400 @enderror"
                            style="border-color: var(--border-color); background-color: var(--bg-card);">
                            <span class="flex items-center justify-center px-3.5 border-r text-gray-400 bg-gray-50 dark:bg-black/20"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-qrcode text-sm"></i>
                            </span>
                            <input type="tel" id="cedula" wire:model="cedula" @disabled(!$enableInput)
                                placeholder="Ej: 28123456" maxlength="8" inputmode="numeric" autocomplete="off"
                                class="w-full px-3 py-3 text-base font-bold tracking-wider border-none focus:ring-0 focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed tabular-nums"
                                style="background-color: transparent; color: var(--text-main);">
                        </div>

                        @canAction(['registro_diario', 'comedor_registro_diario'], 'crear')
                            <button type="submit" @disabled(!$enableInput)
                                class="min-w-[48px] min-h-[48px] inline-flex items-center justify-center rounded-xl bg-red-800 hover:bg-red-900 text-white text-sm font-extrabold px-4 shadow-md transition-all active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed shrink-0"
                                title="Registrar estudiante">
                                <i class="fas fa-check"></i>
                            </button>
                        @endcanAction
                    </div>

                    <p class="mt-2 text-[11px] text-gray-400 dark:text-gray-500">
                        Solo números (máx. 8 dígitos). Presiona <kbd class="px-1.5 py-0.5 rounded border text-[10px] font-mono" style="border-color: var(--border-color);">Enter</kbd> o escanea directamente.
                    </p>

                    @error('cedula')
                        <div class="mt-3 p-2.5 rounded-xl border border-rose-200 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-950/30 flex items-center gap-2 text-xs font-semibold text-rose-700 dark:text-rose-300">
                            <i class="fas fa-exclamation-circle text-rose-600 dark:text-rose-400"></i>
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                </form>

                {{-- Notificación en vivo del último escaneo --}}
                @if ($showNotification && isset($notification['message']))
                    @php
                        $type = $notification['type'] ?? 'info';
                        $palette = [
                            'success' => [
                                'border' => 'border-emerald-200 dark:border-emerald-800/60',
                                'bg' => 'bg-emerald-50 dark:bg-emerald-950/30',
                                'icon' => 'fa-circle-check text-emerald-600 dark:text-emerald-400',
                                'label' => 'text-emerald-800 dark:text-emerald-300',
                                'text' => 'text-emerald-700 dark:text-emerald-400',
                            ],
                            'danger' => [
                                'border' => 'border-rose-200 dark:border-rose-800/60',
                                'bg' => 'bg-rose-50 dark:bg-rose-950/30',
                                'icon' => 'fa-circle-xmark text-rose-600 dark:text-rose-400',
                                'label' => 'text-rose-800 dark:text-rose-300',
                                'text' => 'text-rose-700 dark:text-rose-400',
                            ],
                        ][$type] ?? [
                            'border' => 'border-amber-200 dark:border-amber-800/60',
                            'bg' => 'bg-amber-50 dark:bg-amber-950/30',
                            'icon' => 'fa-circle-info text-amber-600 dark:text-amber-400',
                            'label' => 'text-amber-800 dark:text-amber-300',
                            'text' => 'text-amber-700 dark:text-amber-400',
                        ];
                    @endphp

                    <div wire:key="notif-{{ md5($notification['message'] . microtime()) }}" x-data="{ visible: true }"
                        x-init="setTimeout(() => { visible = false; $wire.set('showNotification', false); }, 4500)"
                        x-show="visible" x-transition
                        class="mt-4 p-3 rounded-xl border {{ $palette['border'] }} {{ $palette['bg'] }} flex items-start gap-2.5">
                        <i class="fas {{ $palette['icon'] }} mt-0.5 text-sm"></i>
                        <div class="min-w-0 flex-1">
                            <p class="text-[11px] font-black uppercase tracking-wider {{ $palette['label'] }}">
                                {{ $type === 'success' ? 'Ingreso aprobado' : 'Aviso' }}
                            </p>
                            <p class="mt-0.5 text-xs {{ $palette['text'] }} leading-relaxed break-words">
                                {{ $notification['message'] }}
                            </p>
                        </div>
                        <button type="button" @click="visible = false; $wire.set('showNotification', false)"
                            class="w-6 h-6 rounded flex items-center justify-center opacity-60 hover:opacity-100 shrink-0">
                            <i class="fas fa-times text-[10px]"></i>
                        </button>
                    </div>
                @endif

                {{-- Alertas contextuales compactas --}}
                @if ($limiteAlcanzado)
                    <div class="mt-4 p-3 rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50 dark:bg-amber-950/30 flex items-start gap-2.5">
                        <i class="fas fa-triangle-exclamation text-amber-600 dark:text-amber-400 mt-0.5 text-xs"></i>
                        <div class="min-w-0 flex-1">
                            <p class="text-[11px] font-black uppercase tracking-wider text-amber-800 dark:text-amber-300">Límite alcanzado</p>
                            <p class="mt-0.5 text-xs text-amber-700 dark:text-amber-400">{{ $limiteAlcanzado }}</p>
                        </div>
                        <button type="button" wire:click="$set('limiteAlcanzado', null)" class="text-amber-500 hover:text-amber-700">
                            <i class="fas fa-times text-[10px]"></i>
                        </button>
                    </div>
                @endif

                @if (!$horarioPermitido)
                    <div class="mt-4 p-3.5 rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/70 dark:bg-amber-950/20 text-xs text-amber-800 dark:text-amber-300 space-y-1.5">
                        <p class="font-extrabold flex items-center gap-1.5">
                            <i class="far fa-clock"></i> Fuera del horario de servicio
                        </p>
                        <p class="text-[11px] opacity-90">{{ $mensajeHorario }}</p>
                    </div>
                @elseif (!$enableInput && $receta_diario && $racionesDisponibles <= 0)
                    <div class="mt-4 p-3.5 rounded-xl border border-rose-200 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-950/30 text-xs text-rose-700 dark:text-rose-300">
                        <p class="font-extrabold flex items-center gap-1.5">
                            <i class="fas fa-lock"></i> Raciones agotadas
                        </p>
                        <p class="mt-0.5 text-[11px]">Ya se entregaron todas las raciones de {{ $tipoComidaLabel }} para hoy.</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Panel derecho: Tabla de ingresos del día --}}
        <div class="lg:col-span-8 rounded-2xl border shadow-sm overflow-hidden"
            style="background-color: var(--bg-card); border-color: var(--border-color);">

            <div class="p-4 sm:p-5 border-b space-y-3" style="border-color: var(--border-color);">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-extrabold" style="color: var(--text-main);">
                            Asistencia del comedor
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Estudiantes registrados en el período seleccionado.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                            @click="document.getElementById('filtros-diario').classList.toggle('hidden')"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                            style="border-color: var(--border-color); color: var(--text-main);"
                            title="Filtrar por fechas">
                            <i class="fas fa-filter text-[11px]"></i>
                            <span>Fechas</span>
                        </button>

                        @canRoute('admin.movimientos.registro_diario.export_excel')
                            <a href="{{ route('admin.movimientos.registro_diario.export_excel', request()->only(['buscar', 'fecha_desde', 'fecha_hasta'])) }}"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-emerald-300 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 px-3 py-2 text-xs font-extrabold hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-all"
                                target="_blank" rel="noopener" title="Exportar a Excel">
                                <i class="fas fa-file-excel text-[11px]"></i>
                                <span>Excel</span>
                            </a>
                        @endcanRoute

                        @canRoute('admin.movimientos.registro_diario.export_pdf')
                            <a href="{{ route('admin.movimientos.registro_diario.export_pdf', request()->only(['buscar', 'fecha_desde', 'fecha_hasta'])) }}"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-rose-300 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400 px-3 py-2 text-xs font-extrabold hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-all"
                                target="_blank" rel="noopener" title="Exportar a PDF">
                                <i class="fas fa-file-pdf text-[11px]"></i>
                                <span>PDF</span>
                            </a>
                        @endcanRoute

                        @if ($showBtnFinalizar)
                            @canAction(['registro_diario', 'comedor_registro_diario'], 'editar')
                                <button type="button" @click="abrirModal()"
                                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold px-3.5 py-2 shadow-sm active:scale-95 transition-all"
                                    title="Finalizar la jornada del día">
                                    <i class="fas fa-flag-checkered text-[11px]"></i>
                                    <span>Finalizar día</span>
                                </button>
                            @endcanAction
                        @endif
                    </div>
                </div>

                {{-- Buscador --}}
                <div class="relative w-full">
                    <i class="fas fa-search absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400 pointer-events-none text-xs"></i>
                    <input type="text" name="buscar" value="{{ $buscar }}"
                        wire:model.live.debounce.400ms="buscar" placeholder="Buscar por nombre, apellido o PNF…"
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-9 pr-4 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-500 transition-all placeholder-gray-400">
                </div>

                {{-- Filtros colapsables por fecha --}}
                <div id="filtros-diario" class="hidden pt-1">
                    <div class="rounded-xl border p-3.5"
                        style="border-color: var(--border-color); background-color: rgba(0,0,0,0.015);">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-1">Desde</label>
                                <input type="date" wire:model.live="fecha_desde" max="{{ date('Y-m-d') }}"
                                    style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
                                    class="w-full px-3 py-2 rounded-xl border text-xs font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            </div>
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-wider text-gray-400 mb-1">Hasta</label>
                                <input type="date" wire:model.live="fecha_hasta" max="{{ date('Y-m-d') }}"
                                    style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);"
                                    class="w-full px-3 py-2 rounded-xl border text-xs font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            </div>
                            <button type="button"
                                wire:click="$set('fecha_desde', '{{ date('Y-m-d') }}'); $set('fecha_hasta', '{{ date('Y-m-d') }}'); $set('buscar', '')"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                                style="border-color: var(--border-color); color: var(--text-main);">
                                <i class="fas fa-rotate-left text-[10px]"></i>
                                <span>Restablecer</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <th class="px-3 py-3 text-center" style="width: 56px;">#</th>
                            <th class="px-3 py-3 text-left">Estudiante</th>
                            <th class="px-3 py-3 text-left">PNF</th>
                            <th class="px-3 py-3 text-center">Fecha</th>
                            <th class="px-3 py-3 text-center">Estado</th>
                            <th class="px-3 py-3 text-center" style="width: 72px;">Ver</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                        @forelse ($data as $registro)
                            <x-table-row :id="$registro->id_rgc">
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 text-[11px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                        {{ ($data->currentPage() - 1) * $data->perPage() + $loop->iteration }}
                                    </span>
                                </td>

                                <td class="px-3 py-3" style="color: var(--text-main);">
                                    <p class="font-bold leading-tight">{{ $registro->nombres_per }} {{ $registro->apellidos_per }}</p>
                                </td>

                                <td class="px-3 py-3 text-gray-500 dark:text-gray-400 max-w-[180px] truncate" title="{{ $registro->nombre_prg ?? '—' }}">
                                    {{ $registro->nombre_prg ?? '—' }}
                                </td>

                                <td class="px-3 py-3 text-center whitespace-nowrap text-gray-500 dark:text-gray-400 tabular-nums">
                                    {{ \Carbon\Carbon::parse($registro->fecha_comedor_rgc)->format('d/m/Y') }}
                                </td>

                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-[10px] font-black rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900">
                                        <i class="fas fa-check-circle text-[9px]"></i> Aprobado
                                    </span>
                                </td>

                                <x-table-actions :id="$registro->id_rgc" :show="false" :edit="false" :toggle="false">
                                    <a href="{{ route('admin.movimientos.registro_diario.show', $registro->id_rgc) }}"
                                        onclick="event.stopPropagation()"
                                        class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-950/50 transition-colors"
                                        title="Ver detalle">
                                        <i class="fas fa-eye text-xs"></i>
                                    </a>
                                </x-table-actions>
                            </x-table-row>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-xs font-bold uppercase tracking-wider text-gray-400">
                                    <i class="fas fa-clipboard-list text-2xl mb-2 block text-gray-300 dark:text-gray-700"></i>
                                    @if ($buscar)
                                        No se encontraron registros para «{{ $buscar }}»
                                    @else
                                        Aún no se ha registrado ningún ingreso en este período
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($data->hasPages())
                <div class="px-5 py-4 border-t flex justify-center" style="border-color: var(--border-color);">
                    {{ $data->onEachSide(1)->links('components.pagination-livewire') }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Finalizar Día --}}
    <div x-show="finalizarModal" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0" class="fixed inset-0 z-50 flex items-center justify-center p-4"
        style="background-color: rgba(0,0,0,0.45); backdrop-filter: blur(4px);" @click.self="cerrarModal()"
        @keydown.escape.window="cerrarModal()">

        <div class="w-full max-w-md mx-3 max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-xl"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            style="background-color: var(--bg-card); border-color: var(--border-color);">

            <div class="px-5 py-4 border-b flex items-center justify-between" style="border-color: var(--border-color);">
                <h3 class="flex items-center gap-2 text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    <i class="fas fa-flag-checkered text-red-800"></i>
                    <span>Cierre de jornada</span>
                </h3>
                <button type="button" @click="cerrarModal()"
                    class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form wire:submit.prevent="finalizarDia">
                <div class="px-5 py-5 flex flex-col gap-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Fecha de cierre
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden opacity-75"
                                style="border-color: var(--border-color);">
                                <span class="flex items-center justify-center px-3 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-calendar-day text-xs"></i>
                                </span>
                                <input wire:model="fecha" type="date" readonly
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-2.5 py-2 text-xs font-semibold border-none focus:ring-0 cursor-not-allowed">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                                Raciones sobrantes
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden opacity-75"
                                style="border-color: var(--border-color);">
                                <span class="flex items-center justify-center px-3 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-utensils text-xs"></i>
                                </span>
                                <input wire:model="sobrante" type="number" readonly min="0"
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-2.5 py-2 text-xs font-semibold border-none focus:ring-0 cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Motivo del cierre <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-clipboard-list text-sm"></i>
                            </span>
                            <select wire:model="motivo"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none">
                                <option value="">— Seleccione el motivo —</option>
                                <option value="Baja personal">Baja asistencia del personal operativo</option>
                                <option value="Suspension actividades">Suspensión de actividades académicas</option>
                                <option value="Horario reducido">Reducción de jornada académica</option>
                                <option value="Baja asistencia estudiantil">Baja asistencia estudiantil no prevista</option>
                                <option value="Cambio horario estudiantes">Cambio inesperado en horarios académicos</option>
                                <option value="Sobreestimacion demanda">Sobreestimación de la demanda diaria</option>
                                <option value="Entrega tardia">Entrega tardía de alimentos preparados</option>
                                <option value="Emergencia">Emergencia o contingencia</option>
                                <option value="Otro">Otro (especificar en observaciones)</option>
                            </select>
                        </div>
                        @error('motivo')
                            <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Acción tomada con el sobrante <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-hand-holding-heart text-sm"></i>
                            </span>
                            <input wire:model="accion" type="text"
                                placeholder="Ej: Donación, refrigeración, descarte…"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none">
                        </div>
                        @error('accion')
                            <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="px-5 py-4 border-t flex items-center justify-end gap-2" style="border-color: var(--border-color);">
                    <button type="button" @click="cerrarModal()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    @canAction(['registro_diario', 'comedor_registro_diario'], 'editar')
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-sm font-bold shadow-md active:scale-95 transition-all">
                            <i class="fas fa-check text-xs"></i>
                            <span>Guardar y finalizar</span>
                        </button>
                    @endcanAction
                </div>
            </form>
        </div>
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
                        timer: 5000,
                        timerProgressBar: true,
                    });
                } else {
                    alert((data.title || '') + '\n\n' + (data.text || ''));
                }
            });

            Livewire.on('notify-limite', (payload) => {
                const data = Array.isArray(payload) ? payload[0] : payload;
                const mensaje = data?.message || 'Se alcanzó el límite de raciones.';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Límite alcanzado',
                        text: mensaje,
                        confirmButtonColor: '#991b1b',
                        confirmButtonText: 'Entendido',
                    });
                }
            });

            Livewire.on('finalizar-dia-guardado', (payload) => {
                const data = Array.isArray(payload) ? payload[0] : payload;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: data.icon || 'success',
                        title: data.title || '¡Listo!',
                        text: data.text || '',
                        confirmButtonColor: '#991b1b',
                        timer: 3500,
                        timerProgressBar: true,
                    });
                } else {
                    alert((data.title || '') + '\n\n' + (data.text || ''));
                }
            });
        });

        (function() {
            function isTypingInAnotherField() {
                const a = document.activeElement;
                if (!a) return false;
                const tag = a.tagName;
                if (tag !== 'INPUT' && tag !== 'TEXTAREA' && tag !== 'SELECT') return false;
                return a.id !== 'cedula';
            }

            function isModalOpen() {
                const modal = document.querySelector('[x-show="finalizarModal"]');
                if (!modal) return false;
                return modal.getAttribute('style')?.includes('display: block') === true ||
                    (modal.style.display !== 'none' && !modal.style.display);
            }

            function focusCedula() {
                const cedula = document.getElementById('cedula');
                if (!cedula || cedula.disabled) return;
                if (isTypingInAnotherField()) return;
                if (isModalOpen()) return;
                cedula.focus({ preventScroll: true });
            }

            document.addEventListener('DOMContentLoaded', () => setTimeout(focusCedula, 150));
            document.addEventListener('livewire:navigated', () => setTimeout(focusCedula, 150));

            document.addEventListener('click', (e) => {
                const t = e.target;
                if (!t) return;
                if (t.closest('input, textarea, select, button, a, label, [contenteditable="true"]')) return;
                focusCedula();
            });

            window.addEventListener('focus', () => focusCedula());

            document.addEventListener('input', (e) => {
                if (e.target && e.target.id === 'cedula') {
                    let v = e.target.value.replace(/[^0-9]/g, '');
                    if (v.length > 8) v = v.slice(0, 8);
                    if (v !== e.target.value) e.target.value = v;
                }
            });
        })();
    </script>
@endpush
