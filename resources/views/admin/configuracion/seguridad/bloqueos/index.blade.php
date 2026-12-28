<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Bloqueos de seguridad
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Cuentas con bloqueo temporal o permanente · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>
            </div>

            {{-- Card de Buscador + Filtros --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">

                <form action="{{ route('admin.configuracion.seguridad.bloqueos.index') }}" method="GET"
                    class="relative w-full">
                    <input type="hidden" name="tipo" value="{{ $tipo }}">

                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="q" value="{{ $busqueda }}"
                        placeholder="Buscar por usuario o nombre..."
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
                class="{{ $tipo ? '' : 'hidden' }} p-3 rounded-2xl border shadow-sm mb-3">
                <form action="{{ route('admin.configuracion.seguridad.bloqueos.index') }}" method="GET"
                    class="flex flex-col sm:flex-row sm:items-end gap-4">
                    <input type="hidden" name="q" value="{{ $busqueda }}">

                    <div class="flex-1">
                        <label
                            class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Tipo de bloqueo
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-user-lock text-xs"></i>
                            </span>
                            <select name="tipo"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                <option value="">Todos los bloqueos</option>
                                <option value="temporal" @selected($tipo === 'temporal')>Temporales</option>
                                <option value="permanente" @selected($tipo === 'permanente')>Permanentes</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex gap-2 mb-0.5">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-red-700 hover:bg-red-800 text-white font-extrabold text-xs shadow-md shadow-red-600/20 active:scale-95 transition-all">
                            <i class="fas fa-check text-[10px]"></i> Aplicar
                        </button>
                        <a href="{{ route('admin.configuracion.seguridad.bloqueos.index') }}"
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
                                <th class="px-6 py-4 text-center">Usuario</th>
                                <th class="px-6 py-4 text-center">Tipo</th>
                                <th class="px-6 py-4 text-center">Motivo</th>
                                <th class="px-6 py-4 text-center">Bloqueado el</th>
                                <th class="px-6 py-4 text-center">Intentos</th>
                                <th class="px-6 py-4 text-center">Último login</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($usuarios as $usuario)
                                @php
                                    $permanente = (bool) $usuario->bloqueado_use;
                                    $esPropio = (int) $usuario->id_use === (int) auth()->id();
                                @endphp
                                <x-table-row :id="$usuario->id_use">
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold text-gray-500 dark:text-gray-400">
                                        {{ ($usuarios->currentPage() - 1) * $usuarios->perPage() + $loop->iteration }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap" style="color: var(--text-main);">
                                        <span class="block font-bold">{{ $usuario->username_use }}</span>
                                        <span class="block text-[11px] text-gray-500 dark:text-gray-400">{{ $usuario->nombre_completo }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @if ($permanente)
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-red-100 px-2.5 py-1 text-[10px] font-black uppercase text-red-700 dark:bg-red-950/50 dark:text-red-300">
                                                <i class="fas fa-ban"></i> Permanente
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-amber-100 px-2.5 py-1 text-[10px] font-black uppercase text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">
                                                <i class="fas fa-hourglass-half"></i> Temporal
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">
                                        {{ $motivos[$usuario->motivo_bloqueo_use] ?? ($usuario->motivo_bloqueo_use ?? '—') }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap" style="color: var(--text-main);">
                                        {{ $usuario->bloqueado_en_use?->format('d/m/Y H:i') ?? '—' }}
                                        @if (! $permanente && $usuario->bloqueado_hasta_use)
                                            <span class="block text-[11px] text-gray-500 dark:text-gray-400">hasta {{ $usuario->bloqueado_hasta_use->format('d/m/Y H:i') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        <span class="block" title="Contraseñas incorrectas seguidas">Contraseña: <strong>{{ $usuario->intentos_fallidos_use }}</strong></span>
                                        <span class="block" title="Llaves maestras incorrectas seguidas">Llave: <strong>{{ $usuario->intentos_llave_fallidos_use }}</strong></span>
                                        <span class="block" title="Bloqueos temporales en la ventana actual">Bloqueos: <strong>{{ $usuario->bloqueos_temporales_use }}</strong></span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $usuario->ultimo_login_use?->format('d/m/Y H:i') ?? 'Nunca' }}
                                        @if ($usuario->ultimo_login_ip_use)
                                            <span class="block text-[11px]">{{ $usuario->ultimo_login_ip_use }}</span>
                                        @endif
                                    </td>
                                    @if ($esPropio)
                                        <td class="px-6 py-4 text-center whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1 rounded-lg border border-gray-300 dark:border-gray-800 px-3 py-1 text-xs font-bold text-gray-500 dark:text-gray-400">
                                                <i class="fas fa-lock"></i> Tu cuenta
                                            </span>
                                        </td>
                                    @else
                                        <x-table-actions :id="$usuario->id_use" :show="false" :edit="false" :toggle="false">
                                            @canRoute('admin.configuracion.seguridad.bloqueos.desbloquear')
                                                <form action="{{ route('admin.configuracion.seguridad.bloqueos.desbloquear', $usuario->id_use) }}" method="POST" class="inline form-desbloquear" data-usuario="{{ $usuario->username_use }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" onclick="event.stopPropagation()" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors" title="Desbloquear">
                                                        <i class="fas fa-unlock text-xs"></i>
                                                    </button>
                                                </form>
                                            @endcanRoute
                                        </x-table-actions>
                                    @endif
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="8"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-shield-alt text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay usuarios bloqueados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($usuarios->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $usuarios->links('components.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.getElementById('filtersToggle').addEventListener('click', function() {
            document.getElementById('filters').classList.toggle('hidden');
        });

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.form-desbloquear').forEach(function (formulario) {
                formulario.addEventListener('submit', function (evento) {
                    evento.preventDefault();
                    const texto = 'Se reiniciarán los contadores de intentos de ' + formulario.dataset.usuario + ' y podrá volver a iniciar sesión.';

                    if (typeof Swal === 'undefined') {
                        if (confirm('¿Desbloquear usuario? ' + texto)) {
                            formulario.submit();
                        }
                        return;
                    }

                    Swal.fire({
                        title: '¿Desbloquear usuario?',
                        text: texto,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: 'var(--color-primary)',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Sí, desbloquear',
                        cancelButtonText: 'Cancelar'
                    }).then(function (resultado) {
                        if (resultado.isConfirmed) {
                            formulario.submit();
                        }
                    });
                });
            });
        });
    </script>
</x-app-layout>
