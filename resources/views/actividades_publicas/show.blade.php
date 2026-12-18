@php
    use App\Models\Bienestar\ActividadBienestar;
    use App\Models\Bienestar\InscripcionActividadBienestar;
    use Carbon\Carbon;
    use Illuminate\Support\Facades\Route;

    $vigente = $actividad->estaActiva() && $actividad->fecha_fin_acb->gte(Carbon::today());
    $admiteAutoinscripcion = $vigente && $actividad->con_inscripcion_acb && !$actividad->esTorneo() && $actividad->bloques->isNotEmpty();
    $admiteExternos = $admiteAutoinscripcion && $actividad->alcance_acb !== ActividadBienestar::ALCANCE_INTERNO;
    $bloquesDisponibles = $actividad->bloques->filter(function ($b) {
        $disp = $b->cuposDisponibles();
        return $disp === null || $disp > 0;
    });
    $modoSolicitado = request('modo');
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $actividad->nombre_acb }} — Bienestar Estudiantil UPTP</title>
    <link rel="icon" type="image/webp" href="{{ asset('img/uptp-logo.webp') }}">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --color-primary: #b71c1c;
            --color-primary-dark: #880e0e;
            --color-primary-soft: #fef2f2;
            --color-dark: #1f2428;
            --color-muted: #5a6268;
            --color-bg: #f6f8fa;
            --color-white: #ffffff;
            --color-border: #e5e7eb;
            --radius: 14px;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.07);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: var(--color-bg);
            color: var(--color-dark);
            line-height: 1.6;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .uptp-topbar {
            background: rgba(255, 255, 255, 0.96);
            border-bottom: 1px solid var(--color-border);
            position: sticky;
            top: 0;
            z-index: 100;
            backdrop-filter: blur(8px);
        }

        .uptp-container {
            max-width: 1120px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .uptp-topbar-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 0;
            flex-wrap: wrap;
        }

        .uptp-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .uptp-brand img {
            width: 46px;
            height: 46px;
            object-fit: contain;
        }

        .uptp-brand-title {
            font-size: 16px;
            font-weight: 800;
            color: var(--color-primary);
            line-height: 1.15;
        }

        .uptp-brand-sub {
            font-size: 12px;
            color: var(--color-muted);
        }

        .uptp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease;
            font-family: inherit;
        }

        .uptp-btn-primary {
            background: var(--color-primary);
            color: #fff;
        }

        .uptp-btn-primary:hover {
            background: var(--color-primary-dark);
        }

        .uptp-btn-outline {
            background: #fff;
            border-color: var(--color-border);
            color: var(--color-dark);
        }

        .uptp-btn-outline:hover {
            border-color: var(--color-primary);
            color: var(--color-primary);
        }

        .uptp-btn-soft {
            background: var(--color-primary-soft);
            border-color: #fecaca;
            color: var(--color-primary-dark);
        }

        .uptp-btn-soft:hover {
            background: #fee2e2;
        }

        .uptp-main {
            padding: 32px 0 64px;
        }

        .uptp-breadcrumb {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--color-muted);
            margin-bottom: 18px;
        }

        .uptp-breadcrumb:hover {
            color: var(--color-primary);
        }

        .uptp-alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .uptp-alert-success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }

        .uptp-alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .uptp-alert ul {
            margin: 6px 0 0 18px;
        }

        .uptp-card {
            background: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 26px;
        }

        .uptp-hero-card {
            border-top: 5px solid var(--color-primary);
            margin-bottom: 24px;
        }

        .uptp-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
        }

        .uptp-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            background: #f3f4f6;
            color: #374151;
        }

        .uptp-pill-red {
            background: var(--color-primary-soft);
            color: var(--color-primary-dark);
        }

        .uptp-pill-green {
            background: #ecfdf5;
            color: #065f46;
        }

        .uptp-pill-amber {
            background: #fffbeb;
            color: #92400e;
        }

        .uptp-title {
            font-size: 28px;
            font-weight: 800;
            color: var(--color-dark);
            line-height: 1.25;
            margin-bottom: 10px;
        }

        .uptp-desc {
            font-size: 15px;
            color: #4b5563;
            margin-bottom: 20px;
            white-space: pre-line;
        }

        .uptp-meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
            padding-top: 18px;
            border-top: 1px solid var(--color-border);
        }

        .uptp-meta-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 13px;
        }

        .uptp-meta-item i {
            color: var(--color-primary);
            margin-top: 3px;
        }

        .uptp-meta-label {
            display: block;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--color-muted);
            font-weight: 700;
        }

        .uptp-two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            align-items: start;
        }

        .uptp-section-title {
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .uptp-section-title i {
            color: var(--color-primary);
        }

        .uptp-bloques-list {
            display: grid;
            gap: 12px;
            margin-bottom: 24px;
        }

        .uptp-bloque-item {
            background: #f9fafb;
            border: 1px solid var(--color-border);
            border-radius: 12px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .uptp-bloque-time {
            font-weight: 800;
            font-size: 15px;
            color: var(--color-dark);
        }

        .uptp-bloque-sub {
            font-size: 13px;
            color: var(--color-muted);
            margin-top: 2px;
        }

        .uptp-field-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .uptp-field {
            margin-bottom: 14px;
        }

        .uptp-field label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #374151;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .uptp-input,
        .uptp-select {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #d1d5db;
            background: #fff;
            font-size: 14px;
            font-family: inherit;
            color: var(--color-dark);
        }

        .uptp-input:focus,
        .uptp-select:focus {
            outline: none;
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px rgba(183, 28, 28, 0.12);
        }

        .uptp-note {
            font-size: 13px;
            color: var(--color-muted);
            margin-bottom: 14px;
        }

        .uptp-highlight {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px rgba(183, 28, 28, 0.12), var(--shadow);
        }

        @media (max-width: 860px) {
            .uptp-two-col {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 560px) {
            .uptp-field-grid {
                grid-template-columns: 1fr;
            }
            .uptp-title {
                font-size: 22px;
            }
        }
    </style>
</head>

<body>
    <header class="uptp-topbar">
        <div class="uptp-container uptp-topbar-inner">
            <a href="{{ url('/') }}" class="uptp-brand">
                <img src="{{ asset('img/uptp-logo.webp') }}" alt="UPTP">
                <div>
                    <div class="uptp-brand-title">Bienestar Estudiantil</div>
                    <div class="uptp-brand-sub">UPTP J.J. Montilla</div>
                </div>
            </a>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="{{ url('/#bienestar-vivo') }}" class="uptp-btn uptp-btn-outline">
                    <i class="fas fa-arrow-left"></i> Volver al inicio
                </a>
                @auth
                    <a href="{{ url('/home') }}" class="uptp-btn uptp-btn-primary">
                        <i class="fas fa-th-large"></i> Ir al Panel
                    </a>
                @else
                    <a href="{{ Route::has('actividades.publicas.acceso_uptp') ? route('actividades.publicas.acceso_uptp', $actividad->id_acb) : url('/login') }}" class="uptp-btn uptp-btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Iniciar Sesión UPTP
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="uptp-main">
        <div class="uptp-container">
            <a href="{{ url('/#bienestar-vivo') }}" class="uptp-breadcrumb">
                <i class="fas fa-chevron-left"></i> Todas las actividades publicadas
            </a>

            @if (session('success'))
                <div class="uptp-alert uptp-alert-success">
                    <i class="fas fa-check-circle" style="margin-top:2px;"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if (session('error'))
                <div class="uptp-alert uptp-alert-error">
                    <i class="fas fa-exclamation-triangle" style="margin-top:2px;"></i>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="uptp-alert uptp-alert-error">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <div>
                        <strong>Revisa los datos ingresados:</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <section class="uptp-card uptp-hero-card">
                <div class="uptp-pills">
                    <span class="uptp-pill uptp-pill-red">
                        <i class="fas fa-layer-group"></i>
                        {{ $actividad->modulo?->nombre_mod ?? 'Bienestar Estudiantil' }}
                    </span>
                    <span class="uptp-pill">
                        <i class="fas fa-tag"></i>
                        {{ $actividad->tipoActividad?->nombre_tab ?? $actividad->tipoLegible() }}
                    </span>
                    @if ($actividad->lapso)
                        <span class="uptp-pill">
                            <i class="fas fa-calendar-check"></i>
                            Lapso {{ $actividad->lapso->codigo_laa }}
                        </span>
                    @endif
                    <span class="uptp-pill {{ $actividad->alcance_acb === ActividadBienestar::ALCANCE_INTERNO ? 'uptp-pill-amber' : 'uptp-pill-green' }}">
                        <i class="fas fa-users"></i>
                        {{ $actividad->alcanceLegible() }}
                    </span>
                </div>

                <h1 class="uptp-title">{{ $actividad->nombre_acb }}</h1>

                @if ($actividad->descripcion_acb)
                    <p class="uptp-desc">{{ $actividad->descripcion_acb }}</p>
                @endif

                <div class="uptp-meta-grid">
                    <div class="uptp-meta-item">
                        <i class="fas fa-calendar-alt"></i>
                        <div>
                            <span class="uptp-meta-label">Programación</span>
                            <strong>{{ $actividad->descripcionCuando() }}</strong>
                        </div>
                    </div>
                    <div class="uptp-meta-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <span class="uptp-meta-label">Sede y ubicación</span>
                            <strong>{{ $actividad->sede?->nombre_sed ?? 'Sede principal' }}</strong>
                            @if ($actividad->lugar_acb)
                                <div style="color:var(--color-muted);">{{ $actividad->lugar_acb }}</div>
                            @endif
                        </div>
                    </div>
                    @if ($actividad->seccionLegible())
                        <div class="uptp-meta-item">
                            <i class="fas fa-graduation-cap"></i>
                            <div>
                                <span class="uptp-meta-label">PNF / Sección</span>
                                <strong>{{ $actividad->seccionLegible() }}</strong>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            <section class="uptp-card" style="margin-bottom: 24px;">
                <h2 class="uptp-section-title">
                    <i class="fas fa-clock"></i> Horarios y cupos disponibles
                </h2>

                @if ($actividad->bloques->isEmpty())
                    <p class="uptp-note" style="margin-bottom:0;">No hay bloques activos publicados para esta actividad en este momento.</p>
                @else
                    <div class="uptp-bloques-list" style="margin-bottom:0;">
                        @foreach ($actividad->bloques as $bloque)
                            @php
                                $disponibles = $bloque->cuposDisponibles();
                                $yaInscrito = isset($bloquesInscritos[$bloque->id_bab]);
                                $detalle = $bloque->detalleDeporte;
                            @endphp
                            <div class="uptp-bloque-item">
                                <div>
                                    <div class="uptp-bloque-time">
                                        {{ $bloque->horas() }}
                                        @if ($bloque->dia_semana_bab && isset(ActividadBienestar::DIAS_LEGIBLES[$bloque->dia_semana_bab]))
                                            · {{ ActividadBienestar::DIAS_LEGIBLES[$bloque->dia_semana_bab] }}
                                        @elseif ($bloque->fecha_especifica_bab)
                                            · {{ $bloque->fecha_especifica_bab->format('d/m/Y') }}
                                        @endif
                                    </div>
                                    <div class="uptp-bloque-sub">
                                        @if ($detalle?->actividadDeportiva)
                                            <span><i class="fas fa-running"></i> {{ $detalle->actividadDeportiva->nombre_acd }}</span>
                                        @endif
                                        @if ($detalle?->espacioDeportivo)
                                            <span> · <i class="fas fa-map-pin"></i> {{ $detalle->espacioDeportivo->nombre_epd }}</span>
                                        @elseif ($actividad->lugar_acb)
                                            <span><i class="fas fa-door-open"></i> {{ $actividad->lugar_acb }}</span>
                                        @endif
                                        @if ($bloque->observaciones_bab)
                                            <div>{{ $bloque->observaciones_bab }}</div>
                                        @endif
                                    </div>
                                </div>

                                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                    @if ($yaInscrito)
                                        <span class="uptp-pill uptp-pill-green">
                                            <i class="fas fa-check-circle"></i> Ya estás inscrito(a)
                                        </span>
                                    @endif

                                    @if ($disponibles === null)
                                        <span class="uptp-pill uptp-pill-green">Cupo abierto</span>
                                    @elseif ($disponibles > 0)
                                        <span class="uptp-pill uptp-pill-green">{{ $disponibles }} cupo(s) disponible(s) de {{ $bloque->cupo_maximo_bab }}</span>
                                    @else
                                        <span class="uptp-pill uptp-pill-red">Cupo agotado</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            @if (!$vigente)
                <div class="uptp-card">
                    <h2 class="uptp-section-title"><i class="fas fa-calendar-times"></i> Actividad finalizada o inactiva</h2>
                    <p class="uptp-note" style="margin-bottom:0;">Esta actividad ya culminó o no admite nuevas inscripciones.</p>
                </div>
            @elseif ($actividad->esTorneo())
                <div class="uptp-card">
                    <h2 class="uptp-section-title"><i class="fas fa-trophy"></i> Participación en Torneo</h2>
                    <p class="uptp-note" style="margin-bottom:0;">La inscripción en torneos deportivos se gestiona por equipos o delegaciones directamente ante la Coordinación de Deportes.</p>
                </div>
            @elseif (!$actividad->con_inscripcion_acb)
                <div class="uptp-card">
                    <h2 class="uptp-section-title"><i class="fas fa-door-open"></i> Acceso libre</h2>
                    <p class="uptp-note" style="margin-bottom:0;">Esta actividad no requiere inscripción previa. Puedes asistir directamente en el horario y lugar indicados.</p>
                </div>
            @else
                <div class="uptp-two-col">
                    <div class="uptp-card {{ $modoSolicitado === 'uptp' ? 'uptp-highlight' : '' }}">
                        <h2 class="uptp-section-title">
                            <i class="fas fa-user-graduate"></i> Estudiantes y Comunidad UPTP
                        </h2>

                        @auth
                            @if ($persona && (int) $persona->status_id === 1)
                                <p class="uptp-note">
                                    Sesión iniciada como <strong>{{ trim(($persona->nombre_per ?? '') . ' ' . ($persona->apellido_per ?? '')) }}</strong>
                                    (C.I. {{ $persona->nacionalidad_per ?? 'V' }}-{{ $persona->cedula_per }}).
                                </p>

                                @if (Route::has('actividades.publicas.autoinscribir'))
                                    <form method="POST" action="{{ route('actividades.publicas.autoinscribir', $actividad->id_acb) }}">
                                        @csrf
                                        <input type="hidden" name="origen" value="{{ InscripcionActividadBienestar::ORIGEN_HOMEPAGE_LOGIN }}">

                                        <div class="uptp-field">
                                            <label for="uptp_bab_id">Selecciona el bloque u horario</label>
                                            <select name="bab_id" id="uptp_bab_id" class="uptp-select" required>
                                                @foreach ($actividad->bloques as $bloque)
                                                    @php
                                                        $disp = $bloque->cuposDisponibles();
                                                        $yaInscrito = isset($bloquesInscritos[$bloque->id_bab]);
                                                    @endphp
                                                    <option value="{{ $bloque->id_bab }}" @disabled($yaInscrito || ($disp !== null && $disp <= 0))>
                                                        {{ $bloque->horas() }}
                                                        @if ($bloque->detalleDeporte?->espacioDeportivo)
                                                            — {{ $bloque->detalleDeporte->espacioDeportivo->nombre_epd }}
                                                        @endif
                                                        @if ($yaInscrito)
                                                            (Ya inscrito)
                                                        @elseif ($disp !== null)
                                                            ({{ $disp }} cupos)
                                                        @endif
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <button type="submit" class="uptp-btn uptp-btn-primary" style="width:100%;" @disabled($bloquesDisponibles->isEmpty())>
                                            <i class="fas fa-check"></i> Confirmar mi inscripción UPTP
                                        </button>
                                    </form>
                                @endif
                            @else
                                <p class="uptp-note" style="margin-bottom:0;">Tu usuario autenticado no tiene una ficha de persona activa vinculada. Comunícate con Bienestar Estudiantil.</p>
                            @endif
                        @else
                            <p class="uptp-note">
                                Si eres estudiante, docente o trabajador de la UPTP J.J. Montilla, inicia sesión con tu cuenta institucional para inscribirte en un clic y evitar duplicar tus datos.
                            </p>
                            <a href="{{ Route::has('actividades.publicas.acceso_uptp') ? route('actividades.publicas.acceso_uptp', $actividad->id_acb) : url('/login') }}" class="uptp-btn uptp-btn-primary" style="width:100%;">
                                <i class="fas fa-sign-in-alt"></i> Iniciar sesión e inscribirme
                            </a>
                        @endauth
                    </div>

                    <div class="uptp-card {{ $modoSolicitado === 'externo' ? 'uptp-highlight' : '' }}">
                        <h2 class="uptp-section-title">
                            <i class="fas fa-id-card"></i> Participantes Externos
                        </h2>

                        @if (!$admiteExternos)
                            <p class="uptp-note" style="margin-bottom:0;">
                                Esta actividad está reservada únicamente para la comunidad universitaria interna de la UPTP.
                            </p>
                        @elseif (Route::has('actividades.publicas.preinscribir'))
                            <p class="uptp-note">
                                ¿Nos visitas de otra institución o de la comunidad? Completa tu solicitud de preinscripción y el equipo coordinador confirmará tu cupo.
                            </p>

                            <form method="POST" action="{{ route('actividades.publicas.preinscribir', $actividad->id_acb) }}">
                                @csrf

                                <div class="uptp-field">
                                    <label for="ext_bab_id">Horario de preferencia</label>
                                    <select name="bab_id" id="ext_bab_id" class="uptp-select" required>
                                        @foreach ($actividad->bloques as $bloque)
                                            @php $disp = $bloque->cuposDisponibles(); @endphp
                                            <option value="{{ $bloque->id_bab }}" @selected((int) old('bab_id') === (int) $bloque->id_bab) @disabled($disp !== null && $disp <= 0)>
                                                {{ $bloque->horas() }}
                                                @if ($bloque->detalleDeporte?->espacioDeportivo)
                                                    — {{ $bloque->detalleDeporte->espacioDeportivo->nombre_epd }}
                                                @endif
                                                @if ($disp !== null)
                                                    ({{ $disp }} cupos)
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="uptp-field-grid">
                                    <div class="uptp-field">
                                        <label for="nacionalidad_pea">Nacionalidad *</label>
                                        <select name="nacionalidad_pea" id="nacionalidad_pea" class="uptp-select" required>
                                            <option value="V" @selected(old('nacionalidad_pea', 'V') === 'V')>V</option>
                                            <option value="E" @selected(old('nacionalidad_pea') === 'E')>E</option>
                                        </select>
                                    </div>
                                    <div class="uptp-field">
                                        <label for="cedula_pea">Cédula / ID *</label>
                                        <input type="text" inputmode="numeric" name="cedula_pea" id="cedula_pea" class="uptp-input" value="{{ old('cedula_pea') }}" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 10)" placeholder="Ej. 25123456" required minlength="6" maxlength="10">
                                    </div>
                                </div>

                                <div class="uptp-field-grid">
                                    <div class="uptp-field">
                                        <label for="primer_nombre_pea">Primer nombre *</label>
                                        <input type="text" name="primer_nombre_pea" id="primer_nombre_pea" class="uptp-input" value="{{ old('primer_nombre_pea') }}" placeholder="Juan" required maxlength="75">
                                    </div>
                                    <div class="uptp-field">
                                        <label for="segundo_nombre_pea">Segundo nombre</label>
                                        <input type="text" name="segundo_nombre_pea" id="segundo_nombre_pea" class="uptp-input" value="{{ old('segundo_nombre_pea') }}" placeholder="Opcional" maxlength="75">
                                    </div>
                                </div>

                                <div class="uptp-field-grid">
                                    <div class="uptp-field">
                                        <label for="primer_apellido_pea">Primer apellido *</label>
                                        <input type="text" name="primer_apellido_pea" id="primer_apellido_pea" class="uptp-input" value="{{ old('primer_apellido_pea') }}" placeholder="Pérez" required maxlength="75">
                                    </div>
                                    <div class="uptp-field">
                                        <label for="segundo_apellido_pea">Segundo apellido</label>
                                        <input type="text" name="segundo_apellido_pea" id="segundo_apellido_pea" class="uptp-input" value="{{ old('segundo_apellido_pea') }}" placeholder="Opcional" maxlength="75">
                                    </div>
                                </div>

                                <div class="uptp-field-grid">
                                    <div class="uptp-field">
                                        <label for="fecha_nacimiento_pea">Fecha de nacimiento *</label>
                                        <input type="date" name="fecha_nacimiento_pea" id="fecha_nacimiento_pea" class="uptp-input" value="{{ old('fecha_nacimiento_pea') }}" min="1915-01-01" max="{{ now()->format('Y-m-d') }}" required>
                                    </div>
                                    <div class="uptp-field">
                                        <label for="genero_pea">Género *</label>
                                        <select name="genero_pea" id="genero_pea" class="uptp-select" required>
                                            <option value="" @selected(old('genero_pea') === null || old('genero_pea') === '')>Seleccione</option>
                                            <option value="MASCULINO" @selected(old('genero_pea') === 'MASCULINO')>Masculino</option>
                                            <option value="FEMENINO" @selected(old('genero_pea') === 'FEMENINO')>Femenino</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="uptp-field-grid">
                                    <div class="uptp-field">
                                        <label for="telefono_pea">Teléfono móvil *</label>
                                        <input type="text" inputmode="numeric" name="telefono_pea" id="telefono_pea" class="uptp-input" value="{{ old('telefono_pea') }}" placeholder="0414-1234567" required maxlength="25">
                                    </div>
                                    <div class="uptp-field">
                                        <label for="correo_pea">Correo electrónico *</label>
                                        <input type="email" name="correo_pea" id="correo_pea" class="uptp-input" value="{{ old('correo_pea') }}" placeholder="usuario@gmail.com" required maxlength="190">
                                    </div>
                                </div>

                                <div class="uptp-field">
                                    <label for="institucion_procedencia_pea">Institución / Comunidad de procedencia</label>
                                    <input type="text" name="institucion_procedencia_pea" id="institucion_procedencia_pea" class="uptp-input" value="{{ old('institucion_procedencia_pea') }}" placeholder="Opcional (ej. UTEQ, UCLA, Comunidad)" maxlength="190">
                                </div>

                                <button type="submit" class="uptp-btn uptp-btn-soft" style="width:100%;" @disabled($bloquesDisponibles->isEmpty())>
                                    <i class="fas fa-paper-plane"></i> Enviar preinscripción externa
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </main>
</body>

</html>
