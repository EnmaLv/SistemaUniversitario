<x-app-layout>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <style>
        .leaflet-stop-number {
            background-color: #991b1b;
            color: #fff;
            font-weight: bold;
            font-size: 11px;
            border-radius: 50%;
            width: 26px;
            height: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #fff;
            box-shadow: 0 2px 6px rgba(0,0,0,0.3);
        }
    </style>

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                            {{ $busViaje->ruta->nombre_rtr ?? 'Ruta N/A' }}
                        </h1>
                        <span id="badgeEstado" data-estado="{{ $busViaje->estado_viaje_vjt }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider
                            {{ match ($busViaje->estado_viaje_vjt) {
                                'programado' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
                                'en_curso' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
                                'finalizado' => 'bg-gray-100 text-gray-600 dark:bg-gray-500/10 dark:text-gray-400',
                                'cancelado' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400',
                                default => 'bg-gray-100 text-gray-600',
                            } }}">
                            <span id="badgeEstadoDot"
                                class="w-1.5 h-1.5 rounded-full {{ $busViaje->estado_viaje_vjt === 'en_curso' ? 'bg-emerald-500 animate-pulse' : 'bg-current' }}"></span>
                            <span id="badgeEstadoTexto">{{ ucfirst(str_replace('_', ' ', $busViaje->estado_viaje_vjt)) }}</span>
                        </span>
                        @if ($busViaje->hubo_desvio_vjt)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-orange-100 text-orange-700 dark:bg-orange-500/10 dark:text-orange-400">
                                <i class="fas fa-exclamation-triangle"></i> Desvío reportado
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        ID Firebase: <code class="font-bold text-red-700 dark:text-red-400">{{ $busViaje->firebase_id_vjt }}</code>
                        &middot; Turno: <span class="font-bold capitalize">{{ $busViaje->turno_vjt }}</span>
                    </p>
                    @if ($busViaje->hubo_desvio_vjt && $busViaje->motivo_desvio_vjt)
                        <p class="mt-1 text-xs text-orange-600 dark:text-orange-400">
                            <i class="fas fa-comment-dots mr-1"></i> Motivo reportado por el conductor: "{{ $busViaje->motivo_desvio_vjt }}"
                        </p>
                    @endif
                </div>
                <a href="{{ route('admin.transporte.maestros.bus_viajes.index') }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                    style="border-color: var(--border-color); color: var(--text-main);">
                    <i class="fas fa-arrow-left text-[10px]"></i> Volver
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border shadow-sm p-4">
                    <span class="text-[11px] font-black uppercase tracking-wider text-gray-400">Pasajeros a bordo</span>
                    <div class="flex items-center justify-between mt-1">
                        <h3 id="metricPasajeros" class="text-2xl font-extrabold" style="color: var(--text-main);">
                            {{ $busViaje->total_pasajeros_vjt ?? 0 }}
                        </h3>
                        <i class="fas fa-users text-red-700/60 dark:text-red-400/60 text-xl"></i>
                    </div>
                </div>

                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border shadow-sm p-4">
                    <span class="text-[11px] font-black uppercase tracking-wider text-gray-400">Estado del viaje</span>
                    <div class="flex items-center justify-between mt-1">
                        <h3 id="metricEstadoTexto" class="text-lg font-extrabold" style="color: var(--text-main);">
                            {{ ucfirst(str_replace('_', ' ', $busViaje->estado_viaje_vjt)) }}
                        </h3>
                        <i class="fas fa-route text-red-700/60 dark:text-red-400/60 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2">
                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                        class="rounded-2xl border shadow-sm overflow-hidden mb-4">
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                            style="border-bottom: 1px solid var(--border-color);">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-map-marked-alt text-red-700 dark:text-red-400"></i>
                                <span class="font-bold text-sm" style="color: var(--text-main);">Geolocalización GPS</span>
                            </div>
                            <small id="lastUpdated" class="text-xs font-semibold text-gray-400">
                                <i class="fas fa-sync-alt fa-spin mr-1"></i> Esperando señal GPS...
                            </small>
                        </div>
                        <div id="mapaGPS" class="h-64 sm:h-80 lg:h-96 w-full rounded-none" style="z-index:1; background:#e5e7eb;"></div>
                        <div class="px-4 py-2 flex flex-wrap items-center gap-4 text-[11px] font-semibold text-gray-400"
                            style="border-top: 1px solid var(--border-color);">
                            <span class="inline-flex items-center gap-1.5"><span class="inline-block w-5 h-1 rounded-full" style="background:#2563eb;"></span> Ruta de referencia</span>
                            <span class="inline-flex items-center gap-1.5"><span class="inline-block w-5 h-1 rounded-full" style="background:#f97316;"></span> Desvíos</span>
                            <span class="inline-flex items-center gap-1.5"><span class="inline-block w-5 h-1 rounded-full" style="background:#22c55e;"></span> Recorrido en vivo</span>
                        </div>
                    </div>

                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                        class="rounded-2xl border shadow-sm p-4">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-history text-red-700 dark:text-red-400"></i>
                                <span class="font-bold text-sm" style="color: var(--text-main);">Reconstrucción del recorrido</span>
                            </div>
                            <span id="playbackPuntos" class="text-[11px] font-bold text-gray-400"></span>
                        </div>

                        <div class="flex items-center gap-3">
                            <button id="btnPlayback" type="button"
                                class="w-10 h-10 flex items-center justify-center rounded-xl bg-red-800 hover:bg-red-900 text-white transition-all shrink-0">
                                <i id="iconPlayback" class="fas fa-play text-sm"></i>
                            </button>
                            <input id="sliderPlayback" type="range" min="0" max="0" value="0"
                                class="w-full accent-red-700" disabled>
                        </div>
                        <p id="playbackVacio" class="text-xs text-gray-400 mt-2 hidden">
                            Aún no hay puntos GPS registrados para reconstruir este viaje.
                        </p>
                    </div>
                </div>

                <div class="lg:col-span-1">
                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                        class="rounded-2xl border shadow-sm p-4 mb-4">
                        <h3 class="text-sm font-bold mb-3" style="color: var(--text-main);">
                            <i class="fas fa-route text-red-700 dark:text-red-400 mr-1"></i> Ruta de referencia
                        </h3>
                        <div class="rounded-xl p-3 text-xs space-y-2"
                            style="background-color: rgba(0,0,0,0.02); border: 1px solid var(--border-color);">
                            <div class="flex justify-between">
                                <span class="text-gray-400 font-semibold">Versión vigente:</span>
                                <span class="font-bold" style="color: var(--text-main);">{{ $versionReferencia ?? 'Sin trazado' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-400 font-semibold">Puntos recibidos:</span>
                                <span class="font-bold" style="color: var(--text-main);">{{ (int) $busViaje->puntos_recibidos_vjt }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-400 font-semibold">Tramos de desvío:</span>
                                <span class="font-bold" style="color: var(--text-main);">{{ count($tramosDesvio) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-400 font-semibold">Velocidad máx. / prom.:</span>
                                <span class="font-bold" style="color: var(--text-main);">
                                    {{ number_format((float) $busViaje->velocidad_max_vjt, 1) }} / {{ number_format((float) $busViaje->velocidad_promedio_vjt, 1) }} km/h
                                </span>
                            </div>
                        </div>
                        @if ($busViaje->estado_viaje_vjt === 'finalizado')
                            @canRoute('admin.transporte.maestros.bus_viajes.marcar_referencia')
                            <form id="formMarcarReferencia" method="POST"
                                action="{{ route('admin.transporte.maestros.bus_viajes.marcar_referencia', $busViaje) }}" class="mt-3">
                                @csrf
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-red-800 hover:bg-red-900 text-white rounded-xl font-extrabold text-xs transition-all">
                                    <i class="fas fa-flag"></i> Marcar como ruta de referencia
                                </button>
                            </form>
                            @endcanRoute
                        @endif
                    </div>

                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                        class="rounded-2xl border shadow-sm p-4 mb-4">
                        <h3 class="text-sm font-bold mb-3" style="color: var(--text-main);">
                            <i class="fas fa-user-shield text-red-700 dark:text-red-400 mr-1"></i> Asignación de unidad
                        </h3>

                        <div class="flex items-center gap-3 mb-3 p-3 rounded-xl"
                            style="background-color: rgba(0,0,0,0.02); border: 1px solid var(--border-color);">
                            <div class="w-11 h-11 rounded-full bg-gray-100 dark:bg-white/5 flex items-center justify-center text-gray-400 shrink-0">
                                <i class="fas fa-user-tie"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="font-bold text-sm truncate" style="color: var(--text-main);">
                                    {{ $busViaje->conductor->persona->nombres_per ?? 'Sin Asignar' }}
                                    {{ $busViaje->conductor->persona->apellidos_per ?? '' }}
                                </div>
                                <small class="text-xs text-gray-400">
                                    C.I: {{ $busViaje->conductor->persona->cedula_per ?? 'N/A' }}
                                </small>
                            </div>
                        </div>

                        <div class="rounded-xl p-3 text-xs space-y-2"
                            style="background-color: rgba(0,0,0,0.02); border: 1px solid var(--border-color);">
                            <div class="flex justify-between">
                                <span class="text-gray-400 font-semibold">Placa:</span>
                                <span class="font-bold" style="color: var(--text-main);">{{ $busViaje->vehiculo->placa_vtr ?? 'N/A' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-400 font-semibold">Combustible:</span>
                                <span class="font-bold" style="color: var(--text-main);">{{ $busViaje->vehiculo->tipoCombustible->nombre_tcb ?? 'N/A' }}</span>
                            </div>
                        </div>
                    </div>

                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                        class="rounded-2xl border shadow-sm p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-bold" style="color: var(--text-main);">
                                <i class="fas fa-map-pin text-red-700 dark:text-red-400 mr-1"></i> Paradas de la ruta
                            </h3>
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-white/5 text-gray-500">
                                {{ $busViaje->ruta->paradas->count() }}
                            </span>
                        </div>
                        <div class="max-h-[260px] overflow-y-auto space-y-3 pr-1">
                            @forelse($busViaje->ruta->paradas as $index => $parada)
                                <div class="flex items-start gap-3">
                                    <div class="w-6 h-6 rounded-full bg-red-50 dark:bg-red-500/10 border-2 border-red-700 text-red-700 dark:text-red-400 text-[11px] font-bold flex items-center justify-center shrink-0">
                                        {{ $index + 1 }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-xs truncate" style="color: var(--text-main);">
                                            {{ $parada->nombre_ptr }}
                                        </div>
                                        @if ($parada->lat_ptr && $parada->lng_ptr)
                                            <small class="text-[11px] text-gray-400">
                                                {{ number_format((float) $parada->lat_ptr, 4) }}, {{ number_format((float) $parada->lng_ptr, 4) }}
                                            </small>
                                        @else
                                            <small class="text-[11px] font-bold text-rose-500">
                                                <i class="fas fa-exclamation-circle mr-1"></i> Sin coordenadas
                                            </small>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-gray-400 text-center py-3">Sin paradas intermedias.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <script>
    (function () {
        const viajeId = "{{ $busViaje->id_vjt }}";
        const gpsLogsUrl = "{{ route('admin.transporte.maestros.bus_viajes.gps-logs', $busViaje) }}";
        let estadoActual = "{{ $busViaje->estado_viaje_vjt }}";

        let currentBusLat = 9.5468743;
        let currentBusLng = -69.1926348;

        const map = L.map('mapaGPS').setView([currentBusLat, currentBusLng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        setTimeout(() => map.invalidateSize(), 200);
        window.addEventListener('resize', () => map.invalidateSize());

        const busIcon = L.divIcon({
            className: 'bus-live-icon',
            html: `<img src="/img/Moove_Bus.svg" style="width:68px;height:68px;">`,
            iconSize: [68, 68],
            iconAnchor: [34, 34],
            popupAnchor: [0, -34]
        });

        let busMarker = L.marker([currentBusLat, currentBusLng], { icon: busIcon })
            .addTo(map)
            .bindPopup(`<b>{{ $busViaje->vehiculo->placa_vtr ?? 'Unidad' }}</b><br>Esperando señal GPS...`);

        @php($paradasData = ($busViaje->ruta?->paradas ?? collect())->map(fn ($parada) => ['id' => $parada->id_ptr, 'nombre' => $parada->nombre_ptr, 'lat' => $parada->lat_ptr, 'lng' => $parada->lng_ptr])->values())
        const paradasData = @json($paradasData);
        const trazadoReferencia = @json($trazadoReferencia);
        const tramosDesvio = @json($tramosDesvio);
        const routePoints = [];

        if (trazadoReferencia.length >= 2) {
            const referenciaPolyline = L.polyline(trazadoReferencia, { color: '#2563eb', weight: 5, opacity: 0.7 }).addTo(map);
            map.fitBounds(referenciaPolyline.getBounds(), { padding: [50, 50] });
        }

        tramosDesvio.forEach((tramo, idx) => {
            const etiqueta = `<b>Desvío ${idx + 1}</b><br>${tramo.length} punto(s) fuera de la ruta`;
            if (tramo.length >= 2) {
                L.polyline(tramo, { color: '#f97316', weight: 5, opacity: 0.95 }).addTo(map).bindPopup(etiqueta);
            } else if (tramo.length === 1) {
                L.circleMarker(tramo[0], { radius: 6, color: '#f97316', fillColor: '#f97316', fillOpacity: 0.9 }).addTo(map).bindPopup(etiqueta);
            }
        });

        if (Array.isArray(paradasData) && paradasData.length > 0) {
            paradasData.forEach((parada, idx) => {
                const lat = parseFloat(parada.lat);
                const lng = parseFloat(parada.lng);
                if (!isNaN(lat) && !isNaN(lng) && lat !== 0 && lng !== 0) {
                    routePoints.push([lat, lng]);
                    const stopNumberIcon = L.divIcon({
                        className: 'leaflet-stop-number-container',
                        html: `<div class="leaflet-stop-number">${idx + 1}</div>`,
                        iconSize: [26, 26],
                        iconAnchor: [13, 13]
                    });
                    L.marker([lat, lng], { icon: stopNumberIcon })
                        .addTo(map)
                        .bindPopup(`<b>Parada ${idx + 1}: ${parada.nombre}</b>`);
                }
            });

            if (routePoints.length >= 2 && trazadoReferencia.length < 2) {
                const osrmCoords = routePoints.map(p => `${p[1]},${p[0]}`).join(';');
                fetch(`https://router.project-osrm.org/route/v1/driving/${osrmCoords}?overview=full&geometries=geojson`)
                    .then(r => r.json())
                    .then(data => {
                        if (data.routes && data.routes.length > 0) {
                            const latLngs = data.routes[0].geometry.coordinates.map(c => [c[1], c[0]]);
                            const plannedPolyline = L.polyline(latLngs, { color: '#b91c1c', weight: 5, opacity: 0.6 }).addTo(map);
                            map.fitBounds(plannedPolyline.getBounds(), { padding: [50, 50] });
                            setTimeout(() => map.invalidateSize(), 50);
                        }
                    })
                    .catch(err => console.error('Error trazando ruta OSRM:', err));
            }
        }

        function actualizarBadgeEstado(nuevoEstado) {
            if (nuevoEstado === estadoActual) return;
            estadoActual = nuevoEstado;

            const badge = document.getElementById('badgeEstado');
            const dot = document.getElementById('badgeEstadoDot');
            const texto = document.getElementById('badgeEstadoTexto');
            const metricTexto = document.getElementById('metricEstadoTexto');

            const estilos = {
                programado: 'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
                en_curso:   'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
                finalizado: 'bg-gray-100 text-gray-600 dark:bg-gray-500/10 dark:text-gray-400',
                cancelado:  'bg-rose-100 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400',
            };

            badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider ' + (estilos[nuevoEstado] || 'bg-gray-100 text-gray-600');
            dot.className = nuevoEstado === 'en_curso' ? 'w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse' : 'w-1.5 h-1.5 rounded-full bg-current';

            const textoLegible = nuevoEstado.charAt(0).toUpperCase() + nuevoEstado.slice(1).replace('_', ' ');
            texto.textContent = textoLegible;
            metricTexto.textContent = textoLegible;

            if (nuevoEstado === 'finalizado' || nuevoEstado === 'cancelado') {
                document.getElementById('lastUpdated').innerHTML =
                    `<span class="text-gray-400 font-bold"><i class="fas fa-flag-checkered mr-1"></i> Viaje ${nuevoEstado === 'finalizado' ? 'concluido' : 'cancelado'}</span>`;
                clearInterval(pollingInterval);
                map.removeLayer(busMarker);
                cargarHistorico();
            }
        }

        let liveTrail = [];
        let livePolyline = null;

        function actualizarPosicionGPS(lat, lng, velocidad, fechaRegistro) {
            busMarker.setLatLng([lat, lng]);

            const esNuevoPunto = currentBusLat !== lat || currentBusLng !== lng;
            currentBusLat = lat;
            currentBusLng = lng;

            if (esNuevoPunto) {
                liveTrail.push([lat, lng]);
                if (!livePolyline) {
                    livePolyline = L.polyline(liveTrail, { color: '#22c55e', weight: 4, opacity: 0.85 }).addTo(map);
                } else {
                    livePolyline.setLatLngs(liveTrail);
                }
                map.panTo([lat, lng]);
            }

            busMarker.getPopup().setContent(`
                <div class="text-center">
                    <strong class="text-red-700">{{ $busViaje->vehiculo->placa_vtr ?? 'Autobús' }}</strong><br>
                    Velocidad: <b>${parseFloat(velocidad).toFixed(1)} km/h</b>
                </div>
            `);

            if (estadoActual !== 'en_curso') return;

            const statusElement = document.getElementById('lastUpdated');
            if (fechaRegistro) {
                const ultimaTransmision = new Date(fechaRegistro);
                const segundosDiferencia = Math.floor((new Date() - ultimaTransmision) / 1000);
                if (segundosDiferencia > 60) {
                    statusElement.innerHTML = `<span class="text-rose-500 font-bold"><i class="fas fa-exclamation-triangle mr-1"></i> Sin señal (última: ${ultimaTransmision.toLocaleTimeString()})</span>`;
                    return;
                }
            }
            statusElement.innerHTML = `<span class="text-emerald-500 font-bold"><i class="fas fa-check-circle mr-1"></i> Transmitiendo en vivo (${new Date().toLocaleTimeString()})</span>`;
        }

        let pollingInterval;
        function consultarGPS() {
            fetch(@json(route('admin.transporte.maestros.bus_viajes.posicion', $busViaje)), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) return;

                if (data.estado) actualizarBadgeEstado(data.estado);

                if (data.latitud && data.longitud) {
                    actualizarPosicionGPS(data.latitud, data.longitud, data.velocidad, data.fecha_registro);
                }
                if (data.pasajeros !== undefined) {
                    document.getElementById('metricPasajeros').innerText = data.pasajeros;
                }
            })
            .catch(err => console.error('Error al consultar GPS:', err));
        }

        if (estadoActual === 'en_curso' || estadoActual === 'programado') {
            pollingInterval = setInterval(consultarGPS, 3000);
            consultarGPS();
        } else {
            document.getElementById('lastUpdated').innerHTML =
                `<span class="text-gray-400 font-bold"><i class="fas fa-flag-checkered mr-1"></i> Viaje ${estadoActual === 'finalizado' ? 'concluido' : 'cancelado'}</span>`;
            map.removeLayer(busMarker);
        }

        let logs = [];
        let playbackMarker = null;
        let playbackTimer = null;
        let playbackIndex = 0;
        const slider = document.getElementById('sliderPlayback');
        const btnPlayback = document.getElementById('btnPlayback');
        const iconPlayback = document.getElementById('iconPlayback');

        function cargarHistorico() {
            fetch(gpsLogsUrl, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => {
                    if (!res.success || !Array.isArray(res.data) || res.data.length === 0) {
                        document.getElementById('playbackVacio').classList.remove('hidden');
                        btnPlayback.disabled = true;
                        btnPlayback.classList.add('opacity-40', 'cursor-not-allowed');
                        return;
                    }

                    logs = res.data;
                    slider.max = logs.length - 1;
                    slider.disabled = false;
                    document.getElementById('playbackPuntos').textContent = `${logs.length} puntos registrados`;

                    const latLngs = logs.map(l => [parseFloat(l.lat), parseFloat(l.lng)]);
                    const recorrido = logs.filter(l => !l.desvio).map(l => [parseFloat(l.lat), parseFloat(l.lng)]);
                    if (recorrido.length >= 2) {
                        L.polyline(recorrido, { color: '#b91c1c', weight: 4, opacity: 0.5, dashArray: '6,6' }).addTo(map);
                    }

                    if (playbackMarker) map.removeLayer(playbackMarker);
                    playbackMarker = L.marker(latLngs[0], { icon: busIcon }).addTo(map);
                })
                .catch(err => console.error('Error cargando histórico GPS:', err));
        }

        if (estadoActual === 'finalizado' || estadoActual === 'cancelado') {
            cargarHistorico();
        }

        function irAPunto(idx) {
            if (!logs[idx] || !playbackMarker) return;
            const punto = [parseFloat(logs[idx].lat), parseFloat(logs[idx].lng)];
            playbackMarker.setLatLng(punto);
            playbackMarker.bindPopup(`
                <div class="text-center">
                    <b>${new Date(logs[idx].created_at).toLocaleTimeString()}</b><br>
                    ${parseFloat(logs[idx].velocidad || 0).toFixed(1)} km/h
                </div>
            `);
            slider.value = idx;
        }

        slider.addEventListener('input', () => {
            clearInterval(playbackTimer);
            iconPlayback.className = 'fas fa-play text-sm';
            playbackIndex = parseInt(slider.value, 10);
            irAPunto(playbackIndex);
        });

        btnPlayback.addEventListener('click', () => {
            if (logs.length === 0) return;

            if (playbackTimer) {
                clearInterval(playbackTimer);
                playbackTimer = null;
                iconPlayback.className = 'fas fa-play text-sm';
                return;
            }

            if (playbackIndex >= logs.length - 1) playbackIndex = 0;
            iconPlayback.className = 'fas fa-pause text-sm';

            playbackTimer = setInterval(() => {
                if (playbackIndex >= logs.length - 1) {
                    clearInterval(playbackTimer);
                    playbackTimer = null;
                    iconPlayback.className = 'fas fa-play text-sm';
                    return;
                }
                playbackIndex++;
                irAPunto(playbackIndex);
            }, 200);
        });

        const formReferencia = document.getElementById('formMarcarReferencia');
        if (formReferencia) {
            formReferencia.addEventListener('submit', (evento) => {
                evento.preventDefault();
                const mensaje = 'El recorrido de este viaje reemplazará la ruta de referencia vigente (se crea una versión nueva).';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: '¿Marcar como ruta de referencia?',
                        text: mensaje,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#991b1b',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Sí, marcar',
                        cancelButtonText: 'Cancelar',
                        customClass: {
                            popup: 'rounded-2xl dark:bg-gray-800 dark:text-white',
                            confirmButton: 'rounded-xl',
                            cancelButton: 'rounded-xl'
                        }
                    }).then((resultado) => {
                        if (resultado.isConfirmed) formReferencia.submit();
                    });
                } else if (confirm(mensaje)) {
                    formReferencia.submit();
                }
            });
        }
    })();
    </script>
</x-app-layout>
