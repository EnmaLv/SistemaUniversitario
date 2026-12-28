@php
    $actividad = $bloque->calendario;
    $esTorneo = (bool) $actividad?->esTorneo();
    $torneo = $bloque->torneos->sortByDesc('id_tde')->first();
    $fecha = $sesion->fecha_sad;
    $titulo = $torneo?->nombre_tde ?? $actividad?->nombre_acb;
    $estiloCampo = 'background-color:var(--input-bg);border-color:var(--input-border);color:var(--text-main);';
    $resultadosPrevios = session('resultados_asistencia', []);
    $config = [
        'estado'      => $estado,
        'esTorneo'    => $esTorneo,
        'resultados'  => $resultadosPrevios,
        'urlMarcar'   => route('admin.deportes.asistencia.store_presentes', $sesion->id_sad),
        'urlQuitar'   => route('admin.deportes.asistencia.store_quitar', $sesion->id_sad),
        'token'       => csrf_token(),
        'puedeQuitar' => \Illuminate\Support\Facades\Auth::user()?->puedeRuta('admin.deportes.asistencia.store_quitar') ?? false,
    ];
@endphp
<x-app-layout>

    @include('components.alert')

    <script>
        window.asistenciaDeportiva = function (config) {
            return {
                estado: config.estado,
                esTorneo: !!config.esTorneo,
                resultados: config.resultados || [],
                cedula: '',
                lista: '',
                filtro: '',
                filtroEquipoEstado: 'todos',
                tabLista: (config.estado.usa_inscritos && !config.estado.cerrada && (config.estado.pendientes || []).length > 0) ? 'pendientes' : 'presentes',
                modalLista: false,
                modalReabrir: false,
                enviando: false,
                marcandoCedula: null,
                error: '',
                confirmarQuitarAbierto: false,
                personaPorQuitar: null,
                get pendientesFiltrados() {
                    const q = this.filtro.trim().toLowerCase();
                    const lista = this.estado.pendientes || [];
                    if (!q) return lista;
                    return lista.filter(p =>
                        (p.nombre || '').toLowerCase().includes(q) ||
                        (p.cedula || '').toLowerCase().includes(q) ||
                        (p.grupo || '').toLowerCase().includes(q)
                    );
                },
                get presentesFiltrados() {
                    const q = this.filtro.trim().toLowerCase();
                    const lista = this.estado.presentes || [];
                    if (!q) return lista;
                    return lista.filter(p =>
                        (p.nombre || '').toLowerCase().includes(q) ||
                        (p.cedula || '').toLowerCase().includes(q) ||
                        (p.grupo || '').toLowerCase().includes(q)
                    );
                },
                get publicoTorneo() {
                    const q = this.filtro.trim().toLowerCase();
                    return (this.estado.presentes || []).filter(p => {
                        if (p.inscrito) return false;
                        if (!q) return true;
                        return (p.nombre || '').toLowerCase().includes(q) || (p.cedula || '').toLowerCase().includes(q);
                    });
                },
                get equiposAgrupados() {
                    const q = this.filtro.trim().toLowerCase();
                    const mapa = {};

                    const asegurar = (nombreEquipo) => {
                        const key = nombreEquipo || 'Sin equipo';
                        if (!mapa[key]) {
                            mapa[key] = { nombre: key, total: 0, presentes: 0, miembros: [] };
                        }
                        return mapa[key];
                    };

                    (this.estado.presentes || []).forEach(p => {
                        if (!p.inscrito) return;
                        const eq = asegurar(p.grupo);
                        eq.total++;
                        eq.presentes++;
                        eq.miembros.push({ ...p, presente: true });
                    });

                    (this.estado.pendientes || []).forEach(p => {
                        const eq = asegurar(p.grupo);
                        eq.total++;
                        eq.miembros.push({ ...p, presente: false });
                    });

                    return Object.values(mapa)
                        .sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'))
                        .map(eq => {
                            const coincideEquipo = q !== '' && eq.nombre.toLowerCase().includes(q);
                            const miembros = eq.miembros
                                .sort((a, b) => (a.nombre || '').localeCompare(b.nombre || '', 'es'))
                                .filter(m => {
                                    if (this.filtroEquipoEstado === 'pendientes' && m.presente) return false;
                                    if (this.filtroEquipoEstado === 'presentes' && !m.presente) return false;
                                    if (!q || coincideEquipo) return true;
                                    return (m.nombre || '').toLowerCase().includes(q) || (m.cedula || '').toLowerCase().includes(q);
                                });
                            return { ...eq, miembros };
                        })
                        .filter(eq => eq.miembros.length > 0);
                },
                get porcentajeInscritos() {
                    if (!this.estado.total_inscritos) return 0;
                    return Math.min(100, Math.round((this.estado.presentes_inscritos * 100) / this.estado.total_inscritos));
                },
                async enviar(texto, desdeLista = false) {
                    texto = (texto || '').trim();
                    if (!texto || this.enviando) {
                        return;
                    }
                    this.enviando = true;
                    this.marcandoCedula = desdeLista ? texto : null;
                    this.error = '';
                    try {
                        const respuesta = await fetch(config.urlMarcar, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.token, 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({ cedulas: texto })
                        });
                        const datos = await respuesta.json();
                        if (!respuesta.ok) {
                            this.error = datos.mensaje || datos.message || 'No se pudo guardar. Intenta de nuevo.';
                            return;
                        }
                        this.estado = datos.estado;
                        this.resultados = datos.resultados.concat(this.resultados).slice(0, 30);
                        if (!desdeLista) {
                            this.cedula = '';
                            this.lista = '';
                            this.modalLista = false;
                        }
                    } catch (e) {
                        this.error = 'No hay conexión con el servidor. Revisa tu conexión e intenta de nuevo.';
                    } finally {
                        this.enviando = false;
                        this.marcandoCedula = null;
                        if (!desdeLista) {
                            this.$nextTick(() => this.$refs.cedula && this.$refs.cedula.focus());
                        }
                    }
                },
                async quitar(id, nombre) {
                    this.personaPorQuitar = { id, nombre };
                    this.confirmarQuitarAbierto = true;
                },
                async confirmarQuitar() {
                    if (!this.personaPorQuitar) {
                        return;
                    }
                    const { id } = this.personaPorQuitar;
                    try {
                        const respuesta = await fetch(config.urlQuitar, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.token, 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({ asistencia_id: id })
                        });
                        const datos = await respuesta.json();
                        if (!respuesta.ok) {
                            this.error = datos.mensaje || datos.message || 'No se pudo quitar.';
                            return;
                        }
                        this.estado = datos.estado;
                    } catch (e) {
                        this.error = 'No hay conexión con el servidor.';
                    } finally {
                        this.confirmarQuitarAbierto = false;
                        this.personaPorQuitar = null;
                    }
                },
                cancelarQuitar() {
                    this.confirmarQuitarAbierto = false;
                    this.personaPorQuitar = null;
                },
                clase(resultado) {
                    return {
                        marcada: 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-300 dark:border-emerald-900/50',
                        no_inscrita: 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/30 dark:text-amber-300 dark:border-amber-900/50',
                        ya_marcada: 'bg-gray-100 text-gray-800 border-gray-300 dark:bg-gray-800/60 dark:text-gray-200 dark:border-gray-700',
                        no_encontrada: 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/30 dark:text-rose-300 dark:border-rose-900/50',
                        invalida: 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/30 dark:text-rose-300 dark:border-rose-900/50'
                    }[resultado] || 'bg-gray-50 text-gray-700 border-gray-200';
                },
                puedeQuitar: config.puedeQuitar
            };
        };
    </script>

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]" x-data="asistenciaDeportiva(@js($config))"
        @keydown.escape.window="modalLista = false; modalReabrir = false; cancelarQuitar()">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('admin.deportes.partials.volver', ['fallback' => route('admin.deportes.asistencia.index')])

            {{-- Encabezado --}}
            <div class="mt-2 mb-6 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">{{ $titulo }}</h1>
                        @if ($sesion->cerrada_sad)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">Asistencia cerrada</span>
                        @else
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">En curso</span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm" style="color:var(--text-muted);">
                        {{ $bloque->actividad?->nombre_acd }} · {{ $bloque->espacio?->nombre_epd }} ·
                        {{ \App\Models\Deporte\DeporteCalendario::DIAS_LEGIBLES[\App\Models\Deporte\DeporteCalendario::diaDeFecha($fecha)] }} {{ $fecha->format('d/m/Y') }} · {{ $bloque->horas() }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto shrink-0">
                    @if (! $sesion->cerrada_sad)
                        @canRoute('admin.deportes.asistencia.store_presentes')
                        <button type="button" @click="modalLista = true"
                            class="inline-flex items-center justify-center gap-2 min-h-[40px] rounded-xl border px-3.5 py-2 text-sm font-bold transition-colors hover:opacity-80"
                            style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                            <i class="fas fa-paste text-xs text-red-700 dark:text-red-400"></i> Pegar cédulas
                        </button>
                        @endcanRoute

                        @canRoute('admin.deportes.asistencia.reporte')
                        <a href="{{ route('admin.deportes.asistencia.reporte', $sesion->id_sad) }}"
                            class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors hover:opacity-80"
                            style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                            <i class="fas fa-list text-xs"></i> Ver reporte
                        </a>
                        @endcanRoute

                        @canRoute('admin.deportes.asistencia.store_cierre')
                        <form method="POST" action="{{ route('admin.deportes.asistencia.store_cierre', $sesion->id_sad) }}"
                            data-confirmar="¿Cerrar la asistencia?"
                            data-confirmar-texto="{{ $actividad?->usaInscritos() ? 'Los participantes que no marcaste quedarán como inasistentes. Si hay un error, podrá reabrirse.' : 'La lista de presentes quedará guardada y cerrada.' }}"
                            data-confirmar-boton="Sí, cerrar">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-red-800 px-4 py-2.5 text-sm font-extrabold text-white shadow-sm transition-colors hover:bg-red-900">
                                <i class="fas fa-lock text-xs"></i> Cerrar asistencia
                            </button>
                        </form>
                        @endcanRoute
                    @else
                        @canRoute('admin.deportes.asistencia.reporte')
                        <a href="{{ route('admin.deportes.asistencia.reporte', $sesion->id_sad) }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-red-800 px-4 py-2.5 text-sm font-extrabold text-white shadow-sm transition-colors hover:bg-red-900">
                            <i class="fas fa-list text-xs"></i> Ver reporte
                        </a>
                        @endcanRoute

                        @canRoute('admin.deportes.asistencia.reabrir')
                        <button type="button" @click="modalReabrir = true"
                            class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors hover:opacity-80"
                            style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                            <i class="fas fa-lock-open text-xs text-amber-600 dark:text-amber-400"></i> Reabrir
                        </button>
                        @endcanRoute
                    @endif
                </div>
            </div>

            @include('admin.deportes.partials.errores')

            {{-- Franja compacta de indicadores --}}
            <div class="mb-6 rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="grid grid-cols-1 divide-y sm:grid-cols-3 sm:divide-y-0 sm:divide-x" style="border-color:var(--border-color);">
                    <div class="p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Presentes</p>
                        <p class="mt-1 text-2xl font-black text-emerald-600 dark:text-emerald-400" x-text="estado.total_presentes">{{ $estado['total_presentes'] }}</p>
                        <p class="text-xs" style="color:var(--text-muted);" x-show="estado.usa_inscritos && estado.total_presentes > estado.presentes_inscritos" x-cloak>
                            Incluye <span x-text="estado.total_presentes - estado.presentes_inscritos"></span> {{ $esTorneo ? 'de público' : 'sin inscripción' }}
                        </p>
                    </div>

                    <template x-if="estado.usa_inscritos">
                        <div class="p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">{{ $esTorneo ? 'Jugadores presentes' : 'Inscritos presentes' }}</p>
                            <p class="mt-1 text-2xl font-black" style="color:var(--text-main);">
                                <span x-text="estado.presentes_inscritos">{{ $estado['presentes_inscritos'] }}</span>
                                <span class="text-sm font-bold" style="color:var(--text-muted);">de <span x-text="estado.total_inscritos">{{ $estado['total_inscritos'] }}</span></span>
                            </p>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                <div class="h-1.5 rounded-full bg-emerald-500 transition-all" :style="'width: ' + porcentajeInscritos + '%'"></div>
                            </div>
                        </div>
                    </template>

                    <div class="p-4">
                        <template x-if="estado.usa_inscritos">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">{{ $sesion->cerrada_sad ? 'Inasistentes' : 'Por marcar' }}</p>
                                <p class="mt-1 text-2xl font-black" :class="(estado.pendientes || []).length > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600'" x-text="(estado.pendientes || []).length">{{ count($estado['pendientes'] ?? []) }}</p>
                            </div>
                        </template>
                        <template x-if="!estado.usa_inscritos">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider" style="color:var(--text-muted);">Estado</p>
                                <p class="mt-1 text-lg font-extrabold {{ $sesion->cerrada_sad ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ $sesion->cerrada_sad ? 'Cerrada' : 'Abierta' }}
                                </p>
                            </div>
                        </template>
                    </div>
                </div>
                @if ($sesion->cerrada_sad && $sesion->cerrada_en_sad)
                    <div class="border-t px-4 py-2 text-xs" style="border-color:var(--border-color);color:var(--text-muted);">
                        Cerrada el {{ $sesion->cerrada_en_sad->format('d/m/Y h:i A') }}{{ $sesion->cerradaPor?->persona ? ' por ' . trim($sesion->cerradaPor->persona->nombres_per . ' ' . $sesion->cerradaPor->persona->apellidos_per) : '' }}.
                    </div>
                @endif
            </div>

            {{-- Barra rápida de escaneo/cédula --}}
            @if (! $sesion->cerrada_sad)
                @canRoute('admin.deportes.asistencia.store_presentes')
                <form method="POST" action="{{ route('admin.deportes.asistencia.store_presentes', $sesion->id_sad) }}"
                    @submit.prevent="enviar(cedula)"
                    class="mb-4 rounded-2xl border p-3.5 shadow-sm"
                    style="background-color:var(--bg-card);border-color:var(--border-color);">
                    @csrf
                    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <label for="cedula" class="sr-only">Cédula de la persona presente</label>
                        <div class="relative flex-1">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                                <i class="fas fa-id-card text-sm"></i>
                            </span>
                            <input id="cedula" x-ref="cedula" type="text" name="cedulas" x-model="cedula" autocomplete="off" autofocus inputmode="numeric"
                                placeholder="{{ $esTorneo ? 'Cédula de jugador (marca en su equipo) o de público asistente...' : 'Escribe o escanea una cédula y pulsa Enter para marcar presente...' }}"
                                class="w-full rounded-xl border py-2.5 pl-10 pr-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-red-500"
                                style="{{ $estiloCampo }}">
                        </div>
                        <button type="submit" :disabled="enviando"
                            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-red-800 px-5 py-2.5 text-sm font-extrabold text-white transition-colors hover:bg-red-900 disabled:opacity-60">
                            <i class="fas fa-check text-xs"></i>
                            <span x-show="!enviando">Marcar presente</span>
                            <span x-show="enviando" x-cloak>Guardando...</span>
                        </button>
                    </div>
                </form>
                @endcanRoute
            @endif

            {{-- Mensajes de error o último resultado --}}
            <div x-show="error" x-cloak class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300" x-text="error"></div>

            <div x-show="resultados.length > 0" x-cloak class="mb-4 rounded-2xl border overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="flex items-center justify-between border-b px-4 py-2 text-xs font-bold" style="border-color:var(--border-color);color:var(--text-muted);">
                    <span>Últimos registros (<span x-text="resultados.length"></span>)</span>
                    <button type="button" @click="resultados = []" class="hover:opacity-75">Limpiar</button>
                </div>
                <ul class="max-h-36 divide-y overflow-y-auto" style="border-color:var(--border-color);">
                    <template x-for="(item, i) in resultados" :key="i">
                        <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 text-xs border-l-4" :class="clase(item.resultado)">
                            <div>
                                <span class="font-mono font-bold" x-text="item.cedula"></span>
                                <span class="font-semibold" x-show="item.nombre" x-text="' · ' + item.nombre"></span>
                            </div>
                            <span x-text="item.mensaje"></span>
                        </li>
                    </template>
                </ul>
            </div>

            @if ($esTorneo)
                {{-- MODO TORNEO: Agrupado por equipos + sección separada de público --}}
                <div class="space-y-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-wrap sm:inline-flex gap-1 rounded-xl border p-1 w-full sm:w-auto" style="background-color:var(--bg-card);border-color:var(--border-color);">
                            <button type="button" @click="filtroEquipoEstado = 'todos'"
                                class="flex-1 sm:flex-initial min-h-[38px] rounded-lg px-2.5 sm:px-3 py-1.5 text-xs font-extrabold transition-colors whitespace-nowrap"
                                :class="filtroEquipoEstado === 'todos' ? 'bg-red-800 text-white' : ''"
                                :style="filtroEquipoEstado !== 'todos' ? 'color:var(--text-muted);' : ''">
                                Todos los equipos
                            </button>
                            <button type="button" @click="filtroEquipoEstado = 'pendientes'"
                                class="flex-1 sm:flex-initial min-h-[38px] rounded-lg px-2.5 sm:px-3 py-1.5 text-xs font-extrabold transition-colors whitespace-nowrap"
                                :class="filtroEquipoEstado === 'pendientes' ? 'bg-red-800 text-white' : ''"
                                :style="filtroEquipoEstado !== 'pendientes' ? 'color:var(--text-muted);' : ''">
                                Por marcar (<span x-text="(estado.pendientes || []).length"></span>)
                            </button>
                            <button type="button" @click="filtroEquipoEstado = 'presentes'"
                                class="flex-1 sm:flex-initial min-h-[38px] rounded-lg px-2.5 sm:px-3 py-1.5 text-xs font-extrabold transition-colors whitespace-nowrap"
                                :class="filtroEquipoEstado === 'presentes' ? 'bg-red-800 text-white' : ''"
                                :style="filtroEquipoEstado !== 'presentes' ? 'color:var(--text-muted);' : ''">
                                Presentes (<span x-text="estado.presentes_inscritos"></span>)
                            </button>
                        </div>

                        <div class="relative w-full sm:w-72">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                <i class="fas fa-search text-xs"></i>
                            </span>
                            <input type="text" x-model="filtro" placeholder="Filtrar equipo, jugador o cédula..."
                                class="w-full rounded-xl border py-2 pl-8 pr-3 text-xs"
                                style="background-color:var(--bg-card);border-color:var(--border-color);color:var(--text-main);">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <template x-for="equipo in equiposAgrupados" :key="equipo.nombre">
                            <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                                <div class="flex items-center justify-between gap-2 border-b px-4 py-3" style="border-color:var(--border-color);background-color:var(--input-bg);">
                                    <h3 class="text-sm font-extrabold truncate" style="color:var(--text-main);" x-text="equipo.nombre"></h3>
                                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                        :class="equipo.presentes === equipo.total ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-gray-200/80 text-gray-700 dark:bg-gray-800 dark:text-gray-300'">
                                        <span x-text="equipo.presentes"></span> / <span x-text="equipo.total"></span> presentes
                                    </span>
                                </div>
                                <ul class="divide-y" style="border-color:var(--border-color);">
                                    <template x-for="jugador in equipo.miembros" :key="jugador.presente ? ('p-' + jugador.id) : ('w-' + jugador.per_id)">
                                        <li class="flex items-center justify-between gap-3 px-4 py-2.5 transition-colors hover:bg-black/[0.02] dark:hover:bg-white/[0.02]">
                                            <div class="min-w-0">
                                                <p class="text-sm font-semibold truncate" style="color:var(--text-main);" x-text="jugador.nombre"></p>
                                                <p class="font-mono text-xs" style="color:var(--text-muted);" x-text="jugador.cedula"></p>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <template x-if="!jugador.presente && !estado.cerrada">
                                                    @canRoute('admin.deportes.asistencia.store_presentes')
                                                    <button type="button" @click="enviar(jugador.cedula, true)" :disabled="enviando"
                                                        class="inline-flex items-center justify-center gap-1.5 min-h-[40px] rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-700 transition-colors hover:bg-emerald-100 disabled:opacity-50 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                        <i class="fas fa-check text-[10px]"></i>
                                                        <span x-text="marcandoCedula === jugador.cedula ? '...' : 'Presente'"></span>
                                                    </button>
                                                    @endcanRoute
                                                </template>
                                                <template x-if="!jugador.presente && estado.cerrada">
                                                    <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700 dark:bg-rose-950/50 dark:text-rose-300">Inasistente</span>
                                                </template>
                                                <template x-if="jugador.presente">
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">Presente</span>
                                                        <button type="button" x-show="!estado.cerrada && puedeQuitar" @click="quitar(jugador.id, jugador.nombre)"
                                                            class="w-9 h-9 flex items-center justify-center rounded-lg text-gray-400 hover:bg-rose-100 hover:text-rose-600 dark:hover:bg-rose-950/50 transition-colors"
                                                            title="Quitar de presentes">
                                                            <i class="fas fa-times text-[11px]"></i>
                                                        </button>
                                                    </div>
                                                </template>
                                            </div>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                    </div>

                    <div x-show="equiposAgrupados.length === 0" x-cloak class="rounded-2xl border p-8 text-center" style="background-color:var(--bg-card);border-color:var(--border-color);">
                        <p class="text-sm font-semibold" style="color:var(--text-main);">No hay jugadores para mostrar con el filtro actual.</p>
                    </div>

                    {{-- Sección separada: Público / asistentes sin equipo --}}
                    <div x-show="publicoTorneo.length > 0" x-cloak class="rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                        <div class="flex items-center justify-between border-b px-4 py-3" style="border-color:var(--border-color);background-color:var(--input-bg);">
                            <div>
                                <h3 class="text-sm font-extrabold" style="color:var(--text-main);">Público asistente (<span x-text="publicoTorneo.length"></span>)</h3>
                                <p class="text-xs" style="color:var(--text-muted);">Personas registradas como asistentes externos que no integran ningún equipo del torneo.</p>
                            </div>
                        </div>
                        <ul class="divide-y" style="border-color:var(--border-color);">
                            <template x-for="persona in publicoTorneo" :key="persona.id">
                                <li class="flex items-center justify-between gap-3 px-4 py-2.5">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold truncate" style="color:var(--text-main);" x-text="persona.nombre"></p>
                                        <p class="font-mono text-xs" style="color:var(--text-muted);" x-text="persona.cedula"></p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">Público</span>
                                        <button type="button" x-show="!estado.cerrada && puedeQuitar" @click="quitar(persona.id, persona.nombre)"
                                            class="w-7 h-7 flex items-center justify-center rounded-lg text-gray-400 hover:bg-rose-100 hover:text-rose-600 dark:hover:bg-rose-950/50 transition-colors"
                                            title="Quitar">
                                            <i class="fas fa-times text-[11px]"></i>
                                        </button>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>
            @else
                {{-- MODO ACTIVIDAD REGULAR / ABIERTA --}}
                <div class="rounded-2xl border shadow-sm overflow-hidden" style="background-color:var(--bg-card);border-color:var(--border-color);">
                    <div class="flex flex-col gap-3 border-b px-4 py-3 sm:flex-row sm:items-center sm:justify-between" style="border-color:var(--border-color);">
                        <div class="flex items-center gap-1">
                            <template x-if="estado.usa_inscritos && !estado.cerrada">
                                <button type="button" @click="tabLista = 'pendientes'"
                                    class="rounded-lg px-3 py-1.5 text-xs font-extrabold transition-colors"
                                    :class="tabLista === 'pendientes' ? 'bg-red-800 text-white' : ''"
                                    :style="tabLista !== 'pendientes' ? 'color:var(--text-muted);' : ''">
                                    Por marcar (<span x-text="(estado.pendientes || []).length"></span>)
                                </button>
                            </template>
                            <button type="button" @click="tabLista = 'presentes'"
                                class="rounded-lg px-3 py-1.5 text-xs font-extrabold transition-colors"
                                :class="tabLista === 'presentes' || !estado.usa_inscritos || estado.cerrada ? 'bg-red-800 text-white' : ''"
                                :style="(tabLista !== 'presentes' && estado.usa_inscritos && !estado.cerrada) ? 'color:var(--text-muted);' : ''">
                                Presentes (<span x-text="estado.total_presentes">{{ $estado['total_presentes'] }}</span>)
                            </button>
                        </div>

                        <div class="relative sm:w-64">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                <i class="fas fa-search text-xs"></i>
                            </span>
                            <input type="text" x-model="filtro" placeholder="Filtrar por nombre o cédula..."
                                class="w-full rounded-xl border py-1.5 pl-8 pr-3 text-xs"
                                style="{{ $estiloCampo }}">
                        </div>
                    </div>

                    <div x-show="estado.usa_inscritos && !estado.cerrada && tabLista === 'pendientes'">
                        <ul class="divide-y" style="border-color:var(--border-color);">
                            <template x-for="persona in pendientesFiltrados" :key="persona.per_id">
                                <li class="flex items-center justify-between gap-3 px-4 py-3 transition-colors hover:bg-black/[0.02] dark:hover:bg-white/[0.02]">
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold truncate" style="color:var(--text-main);" x-text="persona.nombre"></p>
                                        <p class="font-mono text-xs" style="color:var(--text-muted);" x-text="persona.cedula"></p>
                                    </div>
                                    @canRoute('admin.deportes.asistencia.store_presentes')
                                    <button type="button" @click="enviar(persona.cedula, true)" :disabled="enviando"
                                        class="inline-flex shrink-0 items-center justify-center gap-1.5 min-h-[40px] rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-700 transition-colors hover:bg-emerald-100 disabled:opacity-50 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300">
                                        <i class="fas fa-check text-[10px]"></i>
                                        <span x-text="marcandoCedula === persona.cedula ? 'Marcando...' : 'Presente'"></span>
                                    </button>
                                    @endcanRoute
                                </li>
                            </template>
                            <li x-show="pendientesFiltrados.length === 0" class="px-4 py-10 text-center text-sm" style="color:var(--text-muted);">
                                <span x-show="(estado.pendientes || []).length === 0">Todos los inscritos ya están marcados como presentes.</span>
                                <span x-show="(estado.pendientes || []).length > 0">No hay coincidencias con «<span x-text="filtro"></span>».</span>
                            </li>
                        </ul>
                    </div>

                    <div x-show="!estado.usa_inscritos || estado.cerrada || tabLista === 'presentes'">
                        <ul class="divide-y" style="border-color:var(--border-color);">
                            <template x-for="persona in presentesFiltrados" :key="persona.id">
                                <li class="flex items-center justify-between gap-3 px-4 py-3"
                                    :class="estado.usa_inscritos && !persona.inscrito ? 'bg-amber-50/70 dark:bg-amber-950/20' : ''">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-bold truncate" style="color:var(--text-main);" x-text="persona.nombre"></p>
                                            <span x-show="estado.usa_inscritos && !persona.inscrito"
                                                class="rounded-md bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                                                Sin inscripción
                                            </span>
                                        </div>
                                        <p class="font-mono text-xs" style="color:var(--text-muted);" x-text="persona.cedula"></p>
                                    </div>
                                    <button type="button" x-show="!estado.cerrada && puedeQuitar" @click="quitar(persona.id, persona.nombre)"
                                        class="w-8 h-8 flex shrink-0 items-center justify-center rounded-lg text-gray-400 hover:bg-rose-100 hover:text-rose-600 dark:hover:bg-rose-950/50 transition-colors"
                                        title="Quitar de presentes">
                                        <i class="fas fa-times text-xs"></i>
                                    </button>
                                </li>
                            </template>
                            <li x-show="presentesFiltrados.length === 0" class="px-4 py-10 text-center text-sm" style="color:var(--text-muted);">
                                <span x-show="estado.presentes.length === 0">Todavía no hay personas marcadas como presentes.</span>
                                <span x-show="estado.presentes.length > 0">No hay coincidencias con «<span x-text="filtro"></span>».</span>
                            </li>
                        </ul>
                        <noscript>
                            <ul class="divide-y">
                                @foreach ($estado['presentes'] as $persona)
                                    <li class="px-4 py-2 text-sm">{{ $persona['nombre'] }} · {{ $persona['cedula'] }}{{ $estado['usa_inscritos'] && ! $persona['inscrito'] ? ' · No inscrito' : '' }}</li>
                                @endforeach
                            </ul>
                        </noscript>
                    </div>
                </div>
            @endif
        </div>

        {{-- Modal: Pegar lista de cédulas --}}
        @if (! $sesion->cerrada_sad)
            @canRoute('admin.deportes.asistencia.store_presentes')
            <div x-show="modalLista" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs" @click.self="modalLista = false">
                <div class="w-full max-w-lg max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-2xl" style="background-color:var(--bg-card);border-color:var(--border-color);">
                    <div class="flex items-center justify-between border-b px-5 py-4" style="border-color:var(--border-color);">
                        <h2 class="text-base font-extrabold" style="color:var(--text-main);">Pegar varias cédulas</h2>
                        <button type="button" @click="modalLista = false" class="p-1" style="color:var(--text-muted);"><i class="fas fa-times"></i></button>
                    </div>
                    <form method="POST" action="{{ route('admin.deportes.asistencia.store_presentes', $sesion->id_sad) }}" @submit.prevent="enviar(lista)" class="p-5 space-y-4">
                        @csrf
                        <div>
                            <label for="lista" class="mb-1.5 block text-xs font-bold" style="color:var(--text-muted);">Una por línea o separadas por coma</label>
                            <textarea id="lista" name="cedulas" rows="6" x-model="lista" class="w-full rounded-xl border px-3 py-2 text-sm font-mono" style="{{ $estiloCampo }}" placeholder="12345678&#10;23456789, 34567890"></textarea>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="modalLista = false" class="rounded-xl border px-4 py-2 text-sm font-bold" style="border-color:var(--border-color);color:var(--text-main);">Cancelar</button>
                            <button type="submit" :disabled="enviando" class="inline-flex items-center gap-2 rounded-xl bg-red-800 px-4 py-2 text-sm font-extrabold text-white hover:bg-red-900">
                                <i class="fas fa-check text-xs"></i> Marcar todas
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @endcanRoute
        @endif

        {{-- Modal: Reabrir asistencia cerrada --}}
        @if ($sesion->cerrada_sad)
            @canRoute('admin.deportes.asistencia.reabrir')
            <div x-show="modalReabrir" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs" @click.self="modalReabrir = false">
                <div class="w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-2xl" style="background-color:var(--bg-card);border-color:var(--border-color);">
                    <div class="flex items-center justify-between border-b px-5 py-4" style="border-color:var(--border-color);">
                        <h2 class="text-base font-extrabold" style="color:var(--text-main);">Reabrir asistencia</h2>
                        <button type="button" @click="modalReabrir = false" class="p-1" style="color:var(--text-muted);"><i class="fas fa-times"></i></button>
                    </div>
                    <form method="POST" action="{{ route('admin.deportes.asistencia.reabrir', $sesion->id_sad) }}" class="p-5 space-y-4">
                        @csrf
                        <p class="text-xs" style="color:var(--text-muted);">La reapertura quedará registrada en la bitácora y los inasistentes volverán a quedar pendientes hasta volver a cerrar.</p>
                        <div>
                            <label for="motivo" class="mb-1 block text-xs font-bold" style="color:var(--text-main);">Motivo (opcional)</label>
                            <input id="motivo" type="text" name="motivo" maxlength="500" class="w-full rounded-xl border px-3 py-2 text-sm" style="{{ $estiloCampo }}" placeholder="Ej. faltó marcar a dos personas">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="modalReabrir = false" class="rounded-xl border px-4 py-2 text-sm font-bold" style="border-color:var(--border-color);color:var(--text-main);">Cancelar</button>
                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-red-800 px-4 py-2 text-sm font-extrabold text-white hover:bg-red-900">
                                <i class="fas fa-lock-open text-xs"></i> Reabrir
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @endcanRoute
        @endif

        {{-- Modal: Confirmar quitar presente --}}
        <div x-show="confirmarQuitarAbierto" x-cloak
            class="fixed inset-0 z-[100] flex items-center justify-center p-4"
            role="dialog" aria-modal="true" aria-labelledby="titulo-confirmar-quitar">
            <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="cancelarQuitar()"></div>
            <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border shadow-2xl"
                style="background-color:var(--bg-card);border-color:var(--border-color);">
                <div class="border-b px-5 py-4" style="border-color:var(--border-color);">
                    <h2 id="titulo-confirmar-quitar" class="text-base font-extrabold" style="color:var(--text-main);">Quitar de presentes</h2>
                </div>
                <div class="px-5 py-4">
                    <p class="text-sm" style="color:var(--text-main);">
                        ¿Deseas quitar a <strong x-text="personaPorQuitar?.nombre"></strong> de la lista de presentes?
                    </p>
                    <p class="mt-1.5 text-xs" style="color:var(--text-muted);" x-show="personaPorQuitar?.id">
                        Cédula: <span class="font-mono font-bold" x-text="estado.presentes.find(p => p.id === personaPorQuitar?.id)?.cedula || ''"></span>
                    </p>
                </div>
                <div class="flex justify-end gap-2 border-t px-5 py-3.5" style="border-color:var(--border-color);">
                    <button type="button" @click="cancelarQuitar()" class="rounded-xl border px-4 py-2 text-sm font-bold" style="border-color:var(--border-color);color:var(--text-main);">Cancelar</button>
                    <button type="button" @click="confirmarQuitar()" class="inline-flex items-center gap-2 rounded-xl bg-red-800 px-4 py-2 text-sm font-extrabold text-white hover:bg-red-900">
                        <i class="fas fa-user-minus text-xs"></i> Quitar
                    </button>
                </div>
            </div>
        </div>

        @include('admin.deportes.partials.confirmar')
        <style>[x-cloak] { display: none !important; }</style>
    </div>
</x-app-layout>
