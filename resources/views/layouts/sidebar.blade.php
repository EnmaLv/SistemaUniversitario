@php
    use App\AdminLTE\Filters\ModuleFilter;

    if (auth()->check()) {
        (new ModuleFilter())->asegurarSesion(auth()->id());
    }

    $moduloActivo = session('modulo_activo');
    $modulosPermitidos = session('modulos_permitidos', []);

    $sidebarHover = 'hover:bg-[#623739]';
    $btnSelectBg = 'bg-white/20 hover:bg-[#623739] border-white/20';
    $activeItemBg = 'bg-[#623739] ring-1 ring-white/20';
    $moduloConfig = [
        'administracion' => ['icon' => 'fas fa-cog', 'label' => 'Administración'],
        'comedor' => ['icon' => 'fas fa-utensils', 'label' => 'Comedor'],
        'salud' => ['icon' => 'fas fa-heartbeat', 'label' => 'Salud'],
        'psicologia' => ['icon' => 'fas fa-brain', 'label' => 'Psicología'],
        'beca' => ['icon' => 'fas fa-graduation-cap', 'label' => 'Beca'],
        'transporte' => ['icon' => 'fas fa-bus', 'label' => 'Transporte'],
        'deporte' => ['icon' => 'fas fa-running', 'label' => 'Deportes'],
    ];
    $fallbackConf = ['icon' => 'fas fa-cubes', 'label' => 'Módulo'];

    $modulosDisponibles = !$moduloActivo
        ? \Illuminate\Support\Facades\Cache::remember('ui.modulos_activos', 600, function () {
            return \App\Models\Modulo::where('status_id', 1)
                ->orderBy('nombre_mod')
                ->get(['id_mod', 'key_mod', 'nombre_mod']);
        })->whereIn('key_mod', $modulosPermitidos)->values()
        : collect();
@endphp

<div x-show="mobileSidebarOpen" x-cloak @click="mobileSidebarOpen = false"
    x-transition:enter="transition-opacity ease-out duration-200"
    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity ease-in duration-150"
    x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
    class="fixed inset-0 bg-black/60 backdrop-blur-[1px] z-40 lg:hidden"></div>

<aside id="main-sidebar"
    :class="[
        sidebarOpen ? 'lg:w-64' : 'lg:w-20',
        mobileSidebarOpen ? 'flex translate-x-0' : 'hidden lg:flex lg:translate-x-0'
    ]"
    @click="if ($event.target.closest('a') && window.innerWidth < 1024) mobileSidebarOpen = false"
    class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] lg:max-w-none lg:static lg:inset-auto lg:z-20 flex-col h-full border-r shadow-2xl lg:shadow-sm pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] flex-shrink-0 transition-all duration-300 ease-in-out overflow-y-auto invisible-scrollbar"
    x-data="{ activeSection: '{{ request()->segment(2) ?? request()->segment(1) }}' }">

    <div class="flex items-center px-3 h-12 mb-2" :class="(sidebarOpen || mobileSidebarOpen) ? 'justify-between' : 'justify-center'">
        <a href="{{ Route::has('home') ? route('home') : url('/') }}"
            class="flex items-center gap-3 transition-colors overflow-hidden group rounded-lg p-1.5 {{ $sidebarHover }}"
            :class="(sidebarOpen || mobileSidebarOpen) ? 'flex' : 'hidden'" title="Inicio">
            <div
                class="h-8 w-8 rounded-lg bg-white/10 flex items-center justify-center text-white flex-shrink-0 group-hover:bg-white/20 transition-all">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-5.5a1.5 1.5 0 0 0-3 0V21H4a1 1 0 0 1-1-1V9.5z" />
                </svg>
            </div>
            <span class="font-bold text-sm text-white whitespace-nowrap">Inicio</span>
        </a>

        <button type="button" @click="window.innerWidth < 1024 ? (mobileSidebarOpen = false) : (sidebarOpen = !sidebarOpen)"
            class="h-10 w-10 lg:h-8 lg:w-8 flex items-center justify-center rounded-lg text-white/80 hover:text-white {{ $sidebarHover }} transition-colors flex-shrink-0"
            title="Alternar menú" aria-label="Alternar menú">
            <svg class="h-4 w-4 transition-transform duration-300" :class="(sidebarOpen || mobileSidebarOpen) ? 'rotate-180' : ''"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="9 18 15 12 9 6"></polyline>
            </svg>
        </button>
    </div>

    <div class="px-3 mb-3 md:hidden w-full" x-show="sidebarOpen || mobileSidebarOpen">
        <x-selector-sede />
    </div>

    <div class="mx-3 mb-3 border-t border-white/15"></div>
    @if (!$moduloActivo)
        <div class="mx-3 mb-3 flex flex-col gap-0.5">
            @forelse ($modulosDisponibles as $mod)
                @php $conf = $moduloConfig[$mod->key_mod] ?? $fallbackConf; @endphp

                <form action="{{ route('admin.modulos.cambiar') }}" method="POST" class="m-0">
                    @csrf
                    <input type="hidden" name="modulo" value="{{ $mod->key_mod }}">

                    <button type="submit"
                        class="w-full flex items-center gap-3 h-10 rounded-lg transition-all duration-200
                            text-white/85 hover:bg-white/10 hover:text-white"
                        :class="sidebarOpen ? 'px-3' : 'justify-center px-0'" title="{{ $mod->nombre_mod }}">

                        <i class="{{ $conf['icon'] }} w-5 text-center flex-shrink-0 text-sm"></i>

                        <span class="text-sm font-medium whitespace-nowrap overflow-hidden transition-all duration-300"
                            :class="sidebarOpen ? 'opacity-100 max-w-[160px]' : 'opacity-0 max-w-0'">
                            {{ $mod->nombre_mod }}
                        </span>
                    </button>
                </form>
            @empty
                <div class="px-3 py-2 text-xs text-white/50 text-center" x-show="sidebarOpen">
                    No hay módulos disponibles
                </div>
            @endforelse
        </div>
    @else
        @php $conf = $moduloConfig[$moduloActivo] ?? $fallbackConf; @endphp
        <div class="mx-3 mb-3">
            <div class="px-3 py-2 rounded-lg bg-black/20 border border-white/10 flex items-center justify-between"
                :class="sidebarOpen ? 'flex' : 'hidden'">
                <div class="flex items-center gap-2 min-w-0">
                    <i class="{{ $conf['icon'] }} text-white/90 text-sm flex-shrink-0"></i>
                    <span class="text-[11px] font-bold text-white/90 uppercase tracking-wider truncate">
                        Módulo: <span class="text-white">{{ $conf['label'] }}</span>
                    </span>
                </div>
                <a href="{{ route('admin.modulos.seleccionar') }}"
                    class="text-white/80 hover:text-white transition-colors flex-shrink-0 ml-2"
                    title="Quitar módulo / Cambiar de módulo">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                </a>
            </div>

            <div class="flex flex-col items-center gap-1" :class="sidebarOpen ? 'hidden' : 'flex'">
                <div class="h-9 w-9 rounded-lg bg-black/20 border border-white/10 flex items-center justify-center"
                    title="Módulo: {{ $conf['label'] }}">
                    <i class="{{ $conf['icon'] }} text-white/90 text-sm"></i>
                </div>
                <a href="{{ route('admin.modulos.seleccionar') }}"
                    class="h-8 w-8 rounded-lg text-white/70 hover:text-white hover:bg-white/10 flex items-center justify-center transition-colors"
                    title="Quitar módulo / Cambiar de módulo">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                </a>
            </div>
        </div>
    @endif

    <nav class="flex flex-col gap-1 px-3 flex-1">
        @canModule('comedor')
        @includeIf('layouts.sidebar.comedor')
        @endcanModule

        @canModule('transporte')
        @includeIf('layouts.sidebar.transporte')
        @endcanModule

        @canModule('salud')
        @includeIf('layouts.sidebar.salud')
        @endcanModule

        @canModule('psicologia')
        @includeIf('layouts.sidebar.psicologia')
        @endcanModule

        @canModule('beca')
        @includeIf('layouts.sidebar.becas')
        @endcanModule

        @canModule('deporte')
        @includeIf('layouts.sidebar.deportes')
        @endcanModule

        @canModule('administracion')
        @includeIf('layouts.sidebar.administracion')
        @endcanModule

        <div class="mt-auto px-2 pt-3 border-t border-gray-100 dark:border-gray-700">
            <a href="{{ route('chat.index') }}"
                class="group flex items-center gap-3 h-11 w-full rounded-xl transition-all duration-200 relative {{ request()->routeIs('chat.*') ? 'sidebar-item-active ' . $activeItemBg . ' text-white shadow-sm' : 'text-white/85 ' . $sidebarHover . ' hover:text-white' }}"
                :class="sidebarOpen ? 'px-3' : 'justify-center px-0'"
                title="Mensajes">
                <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <span
                    class="sidebar-text text-sm font-medium whitespace-nowrap overflow-hidden transition-all duration-300"
                    :class="sidebarOpen ? 'opacity-100 max-w-[160px]' : 'opacity-0 max-w-0'">Mensajes</span>
                @php $unreadMsgs = \App\Models\Usuario::contarMensajesNoLeidos(auth()->id()); @endphp
                <span
                    class="chat-badge absolute -top-0.5 right-1.5 min-w-[18px] h-[18px] px-0.5 flex items-center justify-center rounded-full bg-red-500 text-white text-[10px] font-bold border-2 border-white dark:border-gray-800 shadow"
                    data-count="{{ $unreadMsgs }}" style="{{ $unreadMsgs > 0 ? '' : 'display: none;' }}">
                    {{ $unreadMsgs > 99 ? '99+' : $unreadMsgs }}
                </span>
            </a>
        </div>

        <script>
            window.updateChatBadge = function(count) {
                const badge = document.querySelector('.chat-badge');
                if (!badge) return;
                if (count === undefined) {
                    count = parseInt(badge.dataset.count || '0', 10);
                }
                badge.dataset.count = count;
                badge.textContent = count > 99 ? '99+' : count;
                badge.style.display = count > 0 ? '' : 'none';
            };

            window.incrementChatBadge = function(by = 1) {
                const badge = document.querySelector('.chat-badge');
                if (!badge) return;
                const current = parseInt(badge.dataset.count || '0', 10);
                window.updateChatBadge(current + by);
            };

            window.recalculateChatBadge = function(contacts) {
                if (!Array.isArray(contacts)) return;
                const total = contacts.reduce((sum, c) => sum + (c.unreadCount || 0), 0);
                window.updateChatBadge(total);
            };

            document.addEventListener('DOMContentLoaded', () => {
                const authId = {{ auth()->id() ?? 'null' }};
                if (!authId) return;

                if (window.Echo) {
                    window.Echo.private('App.Models.Usuario.' + authId)
                        .listen('.MessageSent', (e) => {
                            window.incrementChatBadge();
                        });
                }

                let lastNotifiedMsgId = null;
                let pollingChatResumen = false;
                const enPantallaChat = () => window.location.pathname.startsWith('/mensajes');

                const revisarResumenChat = () => {
                    if (document.visibilityState !== 'visible' || pollingChatResumen) return;
                    pollingChatResumen = true;

                    fetch('{{ route('chat.resumen_no_leidos') }}', {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    })
                        .then(r => r.ok ? r.json() : null)
                        .then(data => {
                            if (!data) return;
                            window.updateChatBadge(Number(data.total_unread || 0));

                            if (data.latest && data.latest.id) {
                                const msgId = Number(data.latest.id);
                                if (lastNotifiedMsgId === null) {
                                    lastNotifiedMsgId = msgId;
                                } else if (msgId > lastNotifiedMsgId) {
                                    lastNotifiedMsgId = msgId;
                                    if (!enPantallaChat() && window.Toast) {
                                        window.Toast.fire({
                                            icon: 'info',
                                            title: 'Nuevo mensaje de ' + (data.latest.sender_name || 'Chat'),
                                            text: data.latest.body || '',
                                            didOpen: (toast) => {
                                                toast.style.cursor = 'pointer';
                                                toast.addEventListener('click', () => {
                                                    window.location.href = '{{ route('chat.index') }}';
                                                });
                                            }
                                        });
                                    }
                                }
                            }
                        })
                        .catch(() => {})
                        .finally(() => { pollingChatResumen = false; });
                };

                if (!enPantallaChat()) {
                    setTimeout(revisarResumenChat, 4000);
                    setInterval(revisarResumenChat, 15000);
                }
            });
        </script>
    </nav>
</aside>
