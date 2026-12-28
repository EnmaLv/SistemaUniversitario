@php
    use App\Http\Controllers\ActividadPublicaController;
    use App\Models\Bienestar\ActividadBienestar;
    use App\Models\Bienestar\InscripcionActividadBienestar;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $datosLanding = ActividadPublicaController::datosLanding();
    $actividadesPublicas = $datosLanding['actividadesPublicas'] ?? collect();
    $anunciosPublicos = $datosLanding['anunciosPublicos'] ?? collect();
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Bienestar Estudiantil - UPTP J.J. Montilla</title>
    <meta name="description"
        content="Bienestar Estudiantil UPTP Juan de Jesús Montilla - Acarigua, Portuguesa. Salud, deportes, apoyo académico y programas sociales para estudiantes.">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://unpkg.com/swiper@8/swiper-bundle.min.css">
    <!-- AOS CSS -->
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.1/dist/aos.css">

    <style>
        :root {
            --color-primary: #b71c1c;
            --color-primary-dark: #8b0000;
            --color-secondary: #d32f2f;
            --color-text: #1a1a1a;
            --color-text-light: #64748b;
            --color-bg: #ffffff;
            --color-bg-light: #f8fafc;
            --spacing: 80px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            overflow-x: hidden;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: var(--color-text);
            overflow-x: hidden;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
        }

        .swiper,
        .mySwiper {
            width: 100%;
            max-width: 100%;
            overflow: hidden;
        }

        /* HEADER */
        .site-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            max-width: 100vw;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.08);
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 24px;
            gap: 32px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .logo {
            width: 56px;
            height: 56px;
            object-fit: contain;
        }

        .brand-text h1 {
            font-size: 20px;
            font-weight: 700;
            color: var(--color-primary);
            margin: 0;
            line-height: 1.2;
        }

        .brand-text p {
            margin: 0;
            font-size: 12px;
            opacity: 0.9;
            color: var(--color-text-light);
        }

        .main-nav ul {
            display: flex;
            list-style: none;
            gap: 32px;
        }

        .main-nav a {
            text-decoration: none;
            color: var(--color-text);
            font-weight: 600;
            font-size: 15px;
            transition: color 0.2s ease;
            position: relative;
        }

        .main-nav a::after {
            content: '';
            position: absolute;
            bottom: -4px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--color-primary);
            transition: width 0.3s ease;
        }

        .main-nav a:hover {
            color: var(--color-primary);
        }

        .main-nav a:hover::after {
            width: 100%;
        }

        .header-ctas {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn {
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 2px solid transparent;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%);
            color: white;
            box-shadow: 0 4px 14px rgba(183, 28, 28, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(183, 28, 28, 0.4);
        }

        .btn-outline {
            background: transparent;
            color: var(--color-primary);
            border-color: var(--color-primary);
        }

        .btn-outline:hover {
            background: var(--color-primary);
            color: white;
        }

        .mobile-menu {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--color-primary);
            cursor: pointer;
        }

        /* HERO */
        .hero {
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-size: cover !important;
            background-position: center !important;
            margin-top: 88px;
            overflow: hidden;
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.6);
        }

        .hero-copy-edge {
            position: relative;
            z-index: 2;
            max-width: 700px;
            padding: 40px;
            text-align: center;
        }

        .eyebrow {
            display: inline-block;
            padding: 8px 20px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border-radius: 999px;
            color: white;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 24px;
            letter-spacing: 0.5px;
        }

        .hero-copy-edge h2 {
            font-size: 56px;
            font-weight: 900;
            color: white;
            margin-bottom: 24px;
            line-height: 1.1;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .hero-copy-edge p {
            font-size: 20px;
            color: rgba(255, 255, 255, 0.95);
            margin-bottom: 40px;
            line-height: 1.7;
        }

        .hero-actions {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }

        /* SECTIONS */
        section {
            padding: var(--spacing) 0;
        }

        .section-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .section-header h3 {
            color: var(--color-primary);
            font-size: 16px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 12px;
        }

        .section-header h2 {
            font-size: 42px;
            font-weight: 800;
            color: var(--color-text);
            line-height: 1.2;
        }

        /* FEATURES GRID */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 32px;
        }

        .feature {
            background: white;
            padding: 40px 32px;
            border-radius: 20px;
            border: 2px solid #f1f5f9;
            transition: all 0.3s ease;
            text-align: center;
        }

        .feature:hover {
            border-color: var(--color-primary);
            transform: translateY(-8px);
            box-shadow: 0 16px 40px rgba(183, 28, 28, 0.15);
        }

        .feature .icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 24px;
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            color: white;
            box-shadow: 0 8px 24px rgba(183, 28, 28, 0.25);
        }

        .feature h4 {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 16px;
            color: var(--color-text);
        }

        .feature p {
            color: var(--color-text-light);
            line-height: 1.7;
        }

        /* VISUAL REFERENCE */
        .visual-reference {
            background: var(--color-bg-light);
        }

        .visual-inner {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 80px;
            align-items: center;
        }

        .visual-graphic {
            position: relative;
            height: 500px;
        }

        .rect,
        .circle {
            position: absolute;
            background-size: cover;
            background-position: center;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }

        .rect {
            width: 280px;
            height: 320px;
        }

        .rect.tall {
            width: 240px;
            height: 420px;
            top: 0;
            left: 0;
        }

        .rect:not(.tall) {
            width: 280px;
            height: 320px;
            bottom: 40px;
            right: 0;
        }

        .circle {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            border: 8px solid white;
        }

        .visual-text .section-header {
            text-align: left;
            margin-bottom: 32px;
        }

        .visual-text p {
            font-size: 17px;
            color: var(--color-text-light);
            line-height: 1.8;
            margin-bottom: 32px;
        }

        .text-circles {
            display: flex;
            gap: -20px;
        }

        .text-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            border: 4px solid white;
            object-fit: cover;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .text-circle.c2 {
            margin-left: -20px;
        }

        /* CTA GRID */
        .cta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 32px;
        }

        .cta-card {
            background: white;
            padding: 40px 32px;
            border-radius: 20px;
            border: 2px solid #f1f5f9;
            text-decoration: none;
            color: inherit;
            transition: all 0.3s ease;
            display: block;
        }

        .cta-card:hover {
            border-color: var(--color-primary);
            transform: translateY(-8px);
            box-shadow: 0 16px 40px rgba(183, 28, 28, 0.15);
        }

        .cta-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: white;
            margin-bottom: 24px;
        }

        .cta-card h4 {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--color-text);
        }

        .cta-card p {
            color: var(--color-text-light);
            line-height: 1.7;
        }

        /* TESTIMONIALS */
        .testimonials {
            background: var(--color-bg-light);
        }

        .testimonial-card {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            text-align: center;
        }

        .thumb {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin: 0 auto 24px;
            background-size: cover;
            background-position: center;
            border: 4px solid var(--color-primary);
            box-shadow: 0 8px 24px rgba(183, 28, 28, 0.2);
        }

        blockquote {
            font-size: 18px;
            line-height: 1.8;
            color: var(--color-text);
            font-style: italic;
            margin: 0;
        }

        cite {
            display: block;
            margin-top: 16px;
            font-size: 16px;
            font-weight: 700;
            color: var(--color-primary);
            font-style: normal;
        }

        .swiper-button-next,
        .swiper-button-prev {
            color: var(--color-primary);
        }

        .swiper-pagination-bullet-active {
            background: var(--color-primary);
        }

        /* FOOTER */
        .site-footer {
            background: #1a1a1a;
            color: white;
        }

        .footer-top {
            padding: 60px 0 40px;
        }

        .footer-top-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .footer-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .logo-foot {
            width: 64px;
            height: 64px;
        }

        .footer-brand-text h4 {
            font-size: 20px;
            margin-bottom: 4px;
        }

        .footer-right {
            text-align: right;
        }

        .follow {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 16px;
            letter-spacing: 2px;
        }

        .social-icons {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .social {
            width: 48px;
            height: 48px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            font-size: 20px;
            transition: all 0.3s ease;
        }

        .social:hover {
            background: var(--color-primary);
            transform: translateY(-4px);
        }

        .footer-divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.1);
            margin: 0 24px;
        }

        .footer-mid {
            padding: 40px 0;
        }

        .footer-mid-inner {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
        }

        .footer-mid h5 {
            font-size: 14px;
            letter-spacing: 2px;
            margin-bottom: 20px;
            color: var(--color-primary);
        }

        .footer-mid p {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 12px;
            line-height: 1.7;
        }

        .footer-mid .muted {
            color: rgba(255, 255, 255, 0.5);
        }

        .footer-mid ul {
            list-style: none;
        }

        .footer-mid ul li {
            margin-bottom: 12px;
        }

        .footer-mid ul a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .footer-mid ul a:hover {
            color: var(--color-primary);
        }

        .footer-bottom {
            padding: 24px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .footer-bottom-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
            color: rgba(255, 255, 255, 0.6);
        }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .main-nav {
                display: none;
            }

            .main-nav.is-open {
                display: block;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: #ffffff;
                border-top: 1px solid #e2e8f0;
                box-shadow: 0 14px 30px rgba(0, 0, 0, 0.12);
                padding: 12px 16px 18px;
            }

            .main-nav.is-open ul {
                flex-direction: column;
                gap: 4px;
            }

            .main-nav.is-open a {
                display: block;
                padding: 10px 12px;
                border-radius: 10px;
            }

            .mobile-menu {
                display: block;
            }

            .visual-inner {
                grid-template-columns: 1fr;
                gap: 60px;
            }

            .visual-graphic {
                height: 400px;
            }
        }

        @media (max-width: 768px) {
            :root {
                --spacing: 60px;
            }

            .hero-copy-edge h2 {
                font-size: 36px;
            }

            .hero-copy-edge p {
                font-size: 16px;
            }

            .section-header h2 {
                font-size: 32px;
            }

            .features-grid,
            .cta-grid {
                grid-template-columns: 1fr;
            }

            .footer-top-inner {
                flex-direction: column;
                gap: 32px;
                text-align: center;
            }

            .footer-right {
                text-align: center;
            }

            .social-icons {
                justify-content: center;
            }

            .footer-bottom-inner {
                flex-direction: column;
                gap: 16px;
                text-align: center;
            }

            .header-ctas .btn-outline {
                display: none;
            }
        }

        @media (max-width: 640px) {
            .container {
                padding: 0 16px;
            }

            .header-inner {
                padding: 10px 14px;
                gap: 10px;
            }

            .brand {
                gap: 10px;
                min-width: 0;
            }

            .logo {
                width: 40px;
                height: 40px;
                flex-shrink: 0;
            }

            .brand-text h1 {
                font-size: 15px;
            }

            .brand-text p {
                font-size: 11px;
            }

            .header-ctas {
                gap: 8px;
                flex-shrink: 0;
            }

            .header-ctas .btn {
                padding: 8px 12px;
                font-size: 12px;
                border-radius: 10px;
                white-space: nowrap;
            }

            .mobile-menu {
                width: 38px;
                height: 38px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .hero {
                margin-top: 64px;
                min-height: calc(100svh - 64px);
            }

            .visual-graphic {
                height: 290px;
                width: 100%;
                max-width: 100%;
                overflow: hidden;
            }

            .rect.tall {
                width: 56%;
                height: 250px;
            }

            .rect:not(.tall) {
                width: 56%;
                height: 195px;
                bottom: 20px;
            }

            .circle {
                width: 128px;
                height: 128px;
                border-width: 5px;
            }

            .testimonial-card {
                padding: 24px 18px;
            }

            .feature,
            .cta-card {
                padding: 26px 20px;
            }
        }

        @media (max-width: 480px) {
            .hero-copy-edge {
                padding: 24px;
            }

            .hero-copy-edge h2 {
                font-size: 28px;
            }

            .logo {
                width: 48px;
                height: 48px;
            }

            .brand-text h1 {
                font-size: 16px;
            }
        }

        .uptp-vivo-section {
            padding: 72px 0;
            background: var(--color-bg-light);
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }

        .uptp-vivo-subtitulo {
            font-size: 20px;
            font-weight: 800;
            color: var(--color-text);
            margin: 36px 0 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .uptp-vivo-subtitulo i {
            color: var(--color-primary);
        }

        .uptp-vivo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr));
            gap: 22px;
        }

        .uptp-vivo-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 4px solid var(--color-primary);
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 16px;
        }

        .uptp-vivo-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 10px;
        }

        .uptp-vivo-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            background: #f1f5f9;
            color: #334155;
        }

        .uptp-vivo-pill-red {
            background: #fef2f2;
            color: #991b1b;
        }

        .uptp-vivo-pill-green {
            background: #ecfdf5;
            color: #065f46;
        }

        .uptp-vivo-pill-amber {
            background: #fffbeb;
            color: #92400e;
        }

        .uptp-vivo-title {
            font-size: 18px;
            font-weight: 800;
            color: var(--color-text);
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .uptp-vivo-desc {
            font-size: 14px;
            color: var(--color-text-light);
            margin-bottom: 12px;
        }

        .uptp-vivo-meta {
            display: grid;
            gap: 6px;
            font-size: 13px;
            color: #475569;
            padding-top: 10px;
            border-top: 1px dashed #e2e8f0;
        }

        .uptp-vivo-meta span {
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .uptp-vivo-meta i {
            color: var(--color-primary);
            margin-top: 3px;
            width: 14px;
            text-align: center;
        }

        .uptp-vivo-actions {
            display: grid;
            gap: 8px;
            padding-top: 8px;
        }

        .uptp-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
            transition: all 0.2s ease;
        }

        .uptp-action-primary {
            background: var(--color-primary);
            color: #ffffff;
        }

        .uptp-action-primary:hover {
            background: var(--color-primary-dark);
        }

        .uptp-action-soft {
            background: #fef2f2;
            border-color: #fecaca;
            color: #991b1b;
        }

        .uptp-action-soft:hover {
            background: #fee2e2;
        }

        .uptp-action-ghost {
            background: #ffffff;
            border-color: #cbd5e1;
            color: #334155;
        }

        .uptp-action-ghost:hover {
            border-color: var(--color-primary);
            color: var(--color-primary);
        }

        .uptp-vivo-empty {
            background: #ffffff;
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            padding: 28px;
            text-align: center;
            color: var(--color-text-light);
            font-size: 14px;
        }

        .uptp-anuncio-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
            display: flex;
            flex-direction: column;
        }

        .uptp-anuncio-media {
            width: 100%;
            height: 190px;
            object-fit: cover;
            display: block;
            background: #f1f5f9;
        }

        .uptp-anuncio-banner {
            padding: 24px 20px;
            color: #ffffff;
            min-height: 130px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .uptp-anuncio-body {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 12px;
        }

        .uptp-anuncio-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
        }

        .uptp-alerta {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .uptp-alerta-exito {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }

        .uptp-alerta-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .uptp-alerta ul {
            margin: 6px 0 0 18px;
        }

        .uptp-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.65);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .uptp-modal-backdrop.abierto {
            display: flex;
        }

        .uptp-modal-panel {
            background: #ffffff;
            border-radius: 16px;
            width: 100%;
            max-width: 560px;
            max-height: 90dvh;
            overflow-y: auto;
            box-shadow: 0 24px 50px rgba(0, 0, 0, 0.25);
            padding: 24px;
            position: relative;
        }

        .uptp-modal-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 14px;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 16px;
        }

        .uptp-modal-close {
            background: #f1f5f9;
            border: none;
            width: 34px;
            height: 34px;
            border-radius: 999px;
            cursor: pointer;
            font-size: 16px;
            color: #334155;
        }

        .uptp-modal-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .uptp-modal-field {
            margin-bottom: 12px;
        }

        .uptp-modal-field label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 5px;
        }

        .uptp-modal-input,
        .uptp-modal-select {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            font-size: 14px;
            font-family: inherit;
        }

        @media (max-width: 560px) {
            .uptp-modal-panel {
                padding: 18px;
            }
            .uptp-modal-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <header class="site-header">
        <div class="container header-inner">
            <div class="brand">
                <img src="{{ asset('img/uptp-logo.webp') }}" alt="UPTP" class="logo">
                <div class="brand-text">
                    <h1>Bienestar Estudiantil</h1>
                    <p>UPTP J.J. Montilla</p>
                </div>
            </div>

            <nav class="main-nav" aria-label="Main navigation">
                <ul>
                    <li><a href="#inicio">Inicio</a></li>
                    <li><a href="#programas">Programas</a></li>
                    <li><a href="#sobre-nosotros">Sobre nosotros</a></li>
                    <li><a href="#actividades">Actividades</a></li>
                    <li><a href="#bienestar-vivo">Agenda y Anuncios</a></li>
                    <li><a href="#contactos">Contactos</a></li>
                </ul>
            </nav>

            <div class="header-ctas">
                @auth
                    <a href="{{ url('/home') }}" class="btn btn-primary">Ir al Panel</a>
                @else
                    <a href="/login" class="btn btn-primary">Iniciar Sesión</a>
                    @if (!(isset($hasEmployees) && $hasEmployees))
                        <a href="/register" class="btn btn-outline">Registrarse</a>
                    @endif
                @endauth
                <button class="mobile-menu" id="mobileMenuBtn"><i class="fas fa-bars"></i></button>
            </div>
        </div>
    </header>

    <!-- HERO -->
    <section id="inicio" class="hero" aria-label="Hero"
        style="background-image: url('{{ asset('img/unnamed.webp') }}');">
        <div class="hero-overlay"></div>
        <div class="hero-copy-edge" data-aos="fade-up">
            <small class="eyebrow">Programa de Bienestar Estudiantil</small>
            <h2>Tu bienestar es nuestra prioridad</h2>
            <p>Servicios integrales: apoyo psicológico, salud, deporte, becas y orientación para el éxito académico y
                personal de la comunidad estudiantil UPTP.</p>
            <div class="hero-actions">
                <a href="#sobre-nosotros" class="btn btn-primary">Sobre nosotros</a>
                <a href="#programas" class="btn btn-outline">Programas Académicos</a>
            </div>
        </div>
    </section>

    <!-- PROGRAMAS -->
    <section id="programas" class="how-it-works">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <h3>Cómo funciona</h3>
                <h2>Programas diseñados para cuidar al estudiante</h2>
            </div>

            <div class="features-grid">
                <div class="feature" data-aos="fade-up" data-aos-delay="50">
                    <div class="icon"><i class="fas fa-user-md"></i></div>
                    <h4>Apoyo Psicológico</h4>
                    <p>Atención profesional, confidencial y accesible para manejar estrés y mejorar tu bienestar salud.
                    </p>
                </div>
                <div class="feature" data-aos="fade-up" data-aos-delay="100">
                    <div class="icon"><i class="fas fa-heartbeat"></i></div>
                    <h4>Salud y Nutrición</h4>
                    <p>Programas de prevención, charlas y seguimiento nutricional para una vida estudiantil saludable.
                    </p>
                </div>
                <div class="feature" data-aos="fade-up" data-aos-delay="150">
                    <div class="icon"><i class="fas fa-futbol"></i></div>
                    <h4>Deporte y Recreación</h4>
                    <p>Actividades deportivas, ligas internas y talleres para integrar salud física y socialización.</p>
                </div>
                <div class="feature" data-aos="fade-up" data-aos-delay="200">
                    <div class="icon"><i class="fas fa-hands-helping"></i></div>
                    <h4>Becas y Apoyo Social</h4>
                    <p>Orientación y postulación a becas, ayudas económicas y servicios de apoyo social.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- SOBRE NOSOTROS -->
    <section id="sobre-nosotros" class="visual-reference" data-aos="fade-up">
        <div class="container visual-inner">
            <div class="visual-graphic">
                <div class="rect tall" style="background-image:url('{{ asset('img/foto4b.webp') }}')"></div>
                <div class="rect" style="background-image:url('{{ asset('img/foto5b.webp') }}')"></div>
                <div class="circle overlap" style="background-image:url('{{ asset('img/foto1b.webp') }}')"></div>
            </div>

            <div class="visual-text">
                <div class="section-header small">
                    <h3>Sobre nosotros</h3>
                    <h2>Unidad de Bienestar Estudiantil — UPTP J.J. Montilla</h2>
                </div>
                <p>La Unidad de Bienestar Estudiantil acompaña a la comunidad de la UPTP Juan de Jesús Montilla con
                    servicios de apoyo psicológico, salud, actividades deportivas, programas de becas y asesoría
                    socioacadémica. Nuestro objetivo es promover el desarrollo integral y la calidad de vida de los
                    estudiantes.</p>
                <div class="text-circles">
                    <img src="{{ asset('img/foto2b.webp') }}" alt="Equipo UPTP" class="text-circle c1">
                    <img src="{{ asset('img/foto3b.webp') }}" alt="Actividades" class="text-circle c2">
                </div>
            </div>
        </div>
    </section>

    <!-- ACTIVIDADES -->
    <section id="actividades" class="ctas">
        <div class="container" data-aos="fade-up">
            <div class="section-header">
                <h3>Actividades</h3>
                <h2>Lo que hacemos por la comunidad estudiantil</h2>
            </div>

            <div class="cta-grid">
                <a class="cta-card" href="#sobre-nosotros">
                    <div class="cta-icon"><i class="fas fa-brain"></i></div>
                    <h4>Talleres de Salud salud</h4>
                    <p>Sesiones grupales e individuales, charlas y talleres prácticos para promover el bienestar
                        emocional y la resiliencia estudiantil.</p>
                </a>

                <a class="cta-card" href="#actividades">
                    <div class="cta-icon"><i class="fas fa-basketball-ball"></i></div>
                    <h4>Deporte y Recreación</h4>
                    <p>Ligas internas, entrenamientos y actividades recreativas para fomentar la salud física, trabajo
                        en equipo y convivencia.</p>
                </a>

                <a class="cta-card" href="#programas">
                    <div class="cta-icon"><i class="fas fa-hand-holding-usd"></i></div>
                    <h4>Programas de Apoyo y Becas</h4>
                    <p>Orientación para postular a becas, ayudas económicas y programas sociales que facilitan la
                        permanencia y el éxito académico.</p>
                </a>
            </div>
        </div>
    </section>

    <!-- ACTIVIDADES Y ANUNCIOS EN VIVO -->
    <section id="bienestar-vivo" class="uptp-vivo-section">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <h3>Agenda Abierta</h3>
                <h2>Próximas Actividades, Talleres y Anuncios de Bienestar</h2>
            </div>

            @if (session('success'))
                <div class="uptp-alerta uptp-alerta-exito">
                    <i class="fas fa-check-circle" style="margin-top:2px;"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if (session('error'))
                <div class="uptp-alerta uptp-alerta-error">
                    <i class="fas fa-exclamation-triangle" style="margin-top:2px;"></i>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="uptp-alerta uptp-alerta-error">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <div>
                        <strong>No se pudo completar la solicitud:</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <h3 class="uptp-vivo-subtitulo">
                <i class="fas fa-calendar-check"></i> Eventos, Talleres y Jornadas Publicadas
            </h3>

            @if ($actividadesPublicas->isEmpty())
                <div class="uptp-vivo-empty">
                    <i class="fas fa-calendar-alt" style="font-size:24px; color:var(--color-primary); margin-bottom:8px; display:block;"></i>
                    No hay actividades publicadas para el público en este momento. Consulta periódicamente o ingresa con tu cuenta universitaria.
                </div>
            @else
                <div class="uptp-vivo-grid">
                    @foreach ($actividadesPublicas as $act)
                        @php
                            $primerBloque = $act->bloques->first();
                            $espacioLabel = $act->lugar_acb ?: $primerBloque?->detalleDeporte?->espacioDeportivo?->nombre_epd;
                            $bloquesParaJs = $act->bloques->map(function ($b) {
                                $disp = $b->cuposDisponibles();
                                $etiqueta = $b->horas();
                                if ($b->detalleDeporte?->espacioDeportivo) {
                                    $etiqueta .= ' · ' . $b->detalleDeporte->espacioDeportivo->nombre_epd;
                                }
                                if ($disp !== null) {
                                    $etiqueta .= ' (' . $disp . ' cupos)';
                                }
                                return [
                                    'id' => $b->id_bab,
                                    'etiqueta' => $etiqueta,
                                    'disponible' => $disp === null || $disp > 0,
                                ];
                            })->values();
                            $yaInscritoEnAlguno = $act->bloques->contains(fn ($b) => (bool) $b->getAttribute('usuario_ya_inscrito'));
                            $urlPreinscribir = Route::has('actividades.publicas.preinscribir')
                                ? route('actividades.publicas.preinscribir', $act->id_acb)
                                : '#';
                        @endphp

                        <article class="uptp-vivo-card">
                            <div>
                                <div class="uptp-vivo-pills">
                                    <span class="uptp-vivo-pill uptp-vivo-pill-red">
                                        <i class="fas fa-layer-group"></i> {{ $act->modulo?->nombre_mod ?? 'Bienestar' }}
                                    </span>
                                    <span class="uptp-vivo-pill">
                                        {{ $act->tipoActividad?->nombre_tab ?? $act->tipoLegible() }}
                                    </span>
                                    @if ($act->alcance_acb === ActividadBienestar::ALCANCE_INTERNO)
                                        <span class="uptp-vivo-pill uptp-vivo-pill-amber">Solo UPTP</span>
                                    @else
                                        <span class="uptp-vivo-pill uptp-vivo-pill-green">Comunidad y Externos</span>
                                    @endif
                                </div>

                                <h4 class="uptp-vivo-title">{{ $act->nombre_acb }}</h4>

                                @if ($act->descripcion_acb)
                                    <p class="uptp-vivo-desc">{{ Str::limit($act->descripcion_acb, 120) }}</p>
                                @endif

                                <div class="uptp-vivo-meta">
                                    <span><i class="fas fa-calendar-day"></i> {{ $act->descripcionCuando() }}</span>
                                    @if ($primerBloque)
                                        <span>
                                            <i class="fas fa-clock"></i>
                                            {{ $primerBloque->horas() }}
                                            @if ($act->bloques->count() > 1)
                                                (+{{ $act->bloques->count() - 1 }} horario(s))
                                            @endif
                                        </span>
                                    @endif
                                    <span>
                                        <i class="fas fa-map-marker-alt"></i>
                                        {{ $act->sede?->nombre_sed ?? 'UPTP' }}{{ $espacioLabel ? ' — ' . $espacioLabel : '' }}
                                    </span>
                                    @if ($primerBloque)
                                        @php $disp = $primerBloque->cuposDisponibles(); @endphp
                                        <span>
                                            <i class="fas fa-users"></i>
                                            @if ($disp === null)
                                                Cupo abierto
                                            @elseif ($disp > 0)
                                                {{ $disp }} cupo(s) disponible(s)
                                            @else
                                                Cupos agotados en el primer horario
                                            @endif
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="uptp-vivo-actions">
                                @if ($act->con_inscripcion_acb && !$act->esTorneo())
                                    @auth
                                        @if ($yaInscritoEnAlguno)
                                            <div class="uptp-vivo-pill uptp-vivo-pill-green" style="justify-content:center; padding:10px 12px; border-radius:10px;">
                                                <i class="fas fa-check-circle"></i> Ya estás inscrito(a)
                                            </div>
                                        @elseif (Route::has('actividades.publicas.autoinscribir'))
                                            <form method="POST" action="{{ route('actividades.publicas.autoinscribir', $act->id_acb) }}" style="display:grid; gap:6px;">
                                                @csrf
                                                <input type="hidden" name="origen" value="{{ InscripcionActividadBienestar::ORIGEN_HOMEPAGE_LOGIN }}">
                                                @if ($act->bloques->count() === 1)
                                                    <input type="hidden" name="bab_id" value="{{ $primerBloque->id_bab }}">
                                                @else
                                                    <select name="bab_id" class="uptp-modal-select" required>
                                                        @foreach ($act->bloques as $b)
                                                            <option value="{{ $b->id_bab }}">{{ $b->horas() }}</option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                                <button type="submit" class="uptp-action-btn uptp-action-primary">
                                                    <i class="fas fa-check"></i> Inscribirme (Estudiante UPTP)
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <a href="{{ Route::has('actividades.publicas.acceso_uptp') ? route('actividades.publicas.acceso_uptp', $act->id_acb) : url('/login') }}" class="uptp-action-btn uptp-action-primary">
                                            <i class="fas fa-user-graduate"></i> Soy estudiante / comunidad UPTP (Iniciar sesión e inscribirme)
                                        </a>
                                    @endauth

                                    @if ($act->alcance_acb !== ActividadBienestar::ALCANCE_INTERNO && Route::has('actividades.publicas.preinscribir'))
                                        <button type="button"
                                            class="uptp-action-btn uptp-action-soft js-abrir-preinscripcion"
                                            data-actividad-id="{{ $act->id_acb }}"
                                            data-actividad-nombre="{{ $act->nombre_acb }}"
                                            data-preinscribir-url="{{ $urlPreinscribir }}"
                                            data-bloques='@json($bloquesParaJs)'>
                                            <i class="fas fa-id-card"></i> Soy participante externo (Preinscribirme)
                                        </button>
                                    @endif
                                @endif

                                @if (Route::has('actividades.publicas.show'))
                                    <a href="{{ route('actividades.publicas.show', $act->id_acb) }}" class="uptp-action-btn uptp-action-ghost">
                                        <i class="fas fa-eye"></i> Ver detalles y horarios
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <h3 class="uptp-vivo-subtitulo">
                <i class="fas fa-bullhorn"></i> Anuncios de Psicología y Bienestar
            </h3>

            @if ($anunciosPublicos->isEmpty())
                <div class="uptp-vivo-empty">
                    <i class="fas fa-bullhorn" style="font-size:24px; color:var(--color-primary); margin-bottom:8px; display:block;"></i>
                    No hay anuncios públicos activos en este momento.
                </div>
            @else
                <div class="uptp-vivo-grid">
                    @foreach ($anunciosPublicos as $pub)
                        @php
                            $autorNombre = $pub->psicologo?->persona
                                ? trim(($pub->psicologo->persona->nombre_per ?? '') . ' ' . ($pub->psicologo->persona->apellido_per ?? ''))
                                : 'Equipo de Psicología';
                            $mediaUrl = Route::has('actividades.publicas.anuncio_media')
                                ? route('actividades.publicas.anuncio_media', $pub->id)
                                : null;
                        @endphp

                        <article class="uptp-anuncio-card">
                            @if ($pub->tipo === 'imagen' && !empty($pub->media_path) && $mediaUrl)
                                <img src="{{ $mediaUrl }}" alt="{{ $pub->titulo ?? 'Anuncio de Bienestar' }}" class="uptp-anuncio-media">
                            @elseif ($pub->tipo === 'color')
                                <div class="uptp-anuncio-banner" style="background: {{ e($pub->color_fondo ?: '#b71c1c') }};">
                                    <div style="font-size:11px; text-transform:uppercase; letter-spacing:0.06em; opacity:0.9; margin-bottom:4px;">Comunicado</div>
                                    <h4 style="font-size:18px; font-weight:800; line-height:1.3;">{{ $pub->titulo ?: 'Anuncio de Bienestar' }}</h4>
                                </div>
                            @endif

                            <div class="uptp-anuncio-body">
                                <div>
                                    @if ($pub->tipo !== 'color' && !empty($pub->titulo))
                                        <h4 class="uptp-vivo-title" style="margin-bottom:8px;">{{ $pub->titulo }}</h4>
                                    @endif

                                    @if (!empty($pub->contenido))
                                        <p class="uptp-vivo-desc" style="margin-bottom:0; white-space:pre-line;">{{ Str::limit($pub->contenido, 240) }}</p>
                                    @endif
                                </div>

                                <div class="uptp-anuncio-footer">
                                    <span><i class="fas fa-user-md" style="color:var(--color-primary);"></i> {{ $autorNombre }}</span>
                                    <span>{{ $pub->created_at?->format('d/m/Y') }}</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <div id="modalPreinscripcionExterna" class="uptp-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalPreinscripcionTitulo">
        <div class="uptp-modal-panel">
            <div class="uptp-modal-header">
                <div>
                    <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--color-primary); letter-spacing:0.05em;">Preinscripción Externa</div>
                    <h3 id="modalPreinscripcionTitulo" style="font-size:20px; font-weight:800; margin-top:2px;">Participante Externo</h3>
                    <p id="modalPreinscripcionSub" style="font-size:13px; color:#64748b; margin-top:2px;"></p>
                </div>
                <button type="button" id="btnCerrarModalPreinscripcion" class="uptp-modal-close" aria-label="Cerrar">&times;</button>
            </div>

            <form id="formPreinscripcionExterna" method="POST" action="{{ old('preinscripcion_action_url', '#') }}">
                @csrf
                <input type="hidden" name="acb_id_modal" id="modal_acb_id_modal" value="{{ old('acb_id_modal') }}">
                <input type="hidden" name="preinscripcion_action_url" id="modal_preinscripcion_action_url" value="{{ old('preinscripcion_action_url') }}">

                <div class="uptp-modal-field">
                    <label for="modal_bab_id">Horario de preferencia *</label>
                    <select name="bab_id" id="modal_bab_id" class="uptp-modal-select" required></select>
                </div>

                <div class="uptp-modal-grid">
                    <div class="uptp-modal-field">
                        <label for="modal_nacionalidad_pea">Nacionalidad *</label>
                        <select name="nacionalidad_pea" id="modal_nacionalidad_pea" class="uptp-modal-select" required>
                            <option value="V" @selected(old('nacionalidad_pea', 'V') === 'V')>V</option>
                            <option value="E" @selected(old('nacionalidad_pea') === 'E')>E</option>
                        </select>
                    </div>
                    <div class="uptp-modal-field">
                        <label for="modal_cedula_pea">Cédula / ID *</label>
                        <input type="text" inputmode="numeric" name="cedula_pea" id="modal_cedula_pea" class="uptp-modal-input" value="{{ old('cedula_pea') }}" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 10)" placeholder="Ej. 25123456" required minlength="6" maxlength="10">
                    </div>
                </div>

                <div class="uptp-modal-grid">
                    <div class="uptp-modal-field">
                        <label for="modal_primer_nombre_pea">Primer nombre *</label>
                        <input type="text" name="primer_nombre_pea" id="modal_primer_nombre_pea" class="uptp-modal-input" value="{{ old('primer_nombre_pea') }}" placeholder="Juan" required maxlength="75">
                    </div>
                    <div class="uptp-modal-field">
                        <label for="modal_segundo_nombre_pea">Segundo nombre</label>
                        <input type="text" name="segundo_nombre_pea" id="modal_segundo_nombre_pea" class="uptp-modal-input" value="{{ old('segundo_nombre_pea') }}" placeholder="Opcional" maxlength="75">
                    </div>
                </div>

                <div class="uptp-modal-grid">
                    <div class="uptp-modal-field">
                        <label for="modal_primer_apellido_pea">Primer apellido *</label>
                        <input type="text" name="primer_apellido_pea" id="modal_primer_apellido_pea" class="uptp-modal-input" value="{{ old('primer_apellido_pea') }}" placeholder="Pérez" required maxlength="75">
                    </div>
                    <div class="uptp-modal-field">
                        <label for="modal_segundo_apellido_pea">Segundo apellido</label>
                        <input type="text" name="segundo_apellido_pea" id="modal_segundo_apellido_pea" class="uptp-modal-input" value="{{ old('segundo_apellido_pea') }}" placeholder="Opcional" maxlength="75">
                    </div>
                </div>

                <div class="uptp-modal-grid">
                    <div class="uptp-modal-field">
                        <label for="modal_fecha_nacimiento_pea">Fecha de nacimiento *</label>
                        <input type="date" name="fecha_nacimiento_pea" id="modal_fecha_nacimiento_pea" class="uptp-modal-input" value="{{ old('fecha_nacimiento_pea') }}" min="1915-01-01" max="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="uptp-modal-field">
                        <label for="modal_genero_pea">Género *</label>
                        <select name="genero_pea" id="modal_genero_pea" class="uptp-modal-select" required>
                            <option value="" @selected(old('genero_pea') === null || old('genero_pea') === '')>Seleccione</option>
                            <option value="MASCULINO" @selected(old('genero_pea') === 'MASCULINO')>Masculino</option>
                            <option value="FEMENINO" @selected(old('genero_pea') === 'FEMENINO')>Femenino</option>
                        </select>
                    </div>
                </div>

                <div class="uptp-modal-grid">
                    <div class="uptp-modal-field">
                        <label for="modal_telefono_pea">Teléfono móvil *</label>
                        <input type="text" inputmode="numeric" name="telefono_pea" id="modal_telefono_pea" class="uptp-modal-input" value="{{ old('telefono_pea') }}" placeholder="0414-1234567" required maxlength="25">
                    </div>
                    <div class="uptp-modal-field">
                        <label for="modal_correo_pea">Correo electrónico *</label>
                        <input type="email" name="correo_pea" id="modal_correo_pea" class="uptp-modal-input" value="{{ old('correo_pea') }}" placeholder="usuario@gmail.com" required maxlength="190">
                    </div>
                </div>

                <div class="uptp-modal-field">
                    <label for="modal_institucion_pea">Institución / Comunidad de procedencia</label>
                    <input type="text" name="institucion_procedencia_pea" id="modal_institucion_pea" class="uptp-modal-input" value="{{ old('institucion_procedencia_pea') }}" maxlength="190" placeholder="Opcional (ej. UTEQ, UCLA, Comunidad)">
                </div>

                <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:8px;">
                    <button type="button" id="btnCancelarModalPreinscripcion" class="uptp-action-btn uptp-action-ghost" style="width:auto;">Cancelar</button>
                    <button type="submit" class="uptp-action-btn uptp-action-primary" style="width:auto;">
                        <i class="fas fa-paper-plane"></i> Enviar preinscripción
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- TESTIMONIOS -->
    <section class="testimonials" data-aos="fade-up">
        <div class="container">
            <div class="section-header">
                <h3>Testimonios</h3>
                <h2>Historias reales de estudiantes</h2>
            </div>

            <div class="swiper mySwiper">
                <div class="swiper-wrapper">
                    <div class="swiper-slide">
                        <div class="testimonial-card">
                            <div class="thumb" style="background-image:url('{{ asset('img/estudiante.webp') }}')">
                            </div>
                            <blockquote>
                                "El apoyo psicológico me ayudó a manejar la ansiedad y mejorar mi rendimiento
                                académico."
                                <cite>- José R.</cite>
                            </blockquote>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="testimonial-card">
                            <div class="thumb" style="background-image:url('{{ asset('img/estudiante2.webp') }}')">
                            </div>
                            <blockquote>
                                "Las actividades deportivas me conectaron con compañeros y mejoraron mi salud."
                                <cite>- María P.</cite>
                            </blockquote>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="testimonial-card">
                            <div class="thumb" style="background-image:url('{{ asset('img/estudiante3.webp') }}')">
                            </div>
                            <blockquote>
                                "Gracias a la orientación pude postular a una beca que cambió mi situación."
                                <cite>- Carmen L.</cite>
                            </blockquote>
                        </div>
                    </div>
                </div>
                <div class="swiper-button-next"></div>
                <div class="swiper-button-prev"></div>
                <div class="swiper-pagination"></div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer id="contactos" class="site-footer">
        <div class="footer-top">
            <div class="container footer-top-inner">
                <div class="footer-left">
                    <img src="{{ asset('img/uptp-logo.webp') }}" alt="UPTP" class="logo-foot">
                    <div class="footer-brand-text">
                        <h4>Bienestar Estudiantil</h4>
                        <p class="muted">UPTP J.J. Montilla</p>
                    </div>
                </div>
                <div class="footer-right">
                    <div class="follow">SÍGUENOS</div>
                    <div class="social-icons">
                        <a href="https://www.instagram.com/bienestaruptp/" target="_blank" rel="noopener"
                            aria-label="Instagram" class="social">
                            <i class="fab fa-instagram"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-divider" role="presentation"></div>

        <div class="footer-mid">
            <div class="container footer-mid-inner">
                <div class="col locations">
                    <h5>SEDE PRINCIPAL</h5>
                    <p>Diagonal a la Cruz Roja<br>Sector Bellas Artes<br>Acarigua, Portuguesa</p>
                    <p class="muted">Tel: 0414-9548887</p>
                </div>

                <div class="col links">
                    <h5>ENLACES RÁPIDOS</h5>
                    <ul>
                        <li><a href="#inicio">Inicio</a></li>
                        <li><a href="#programas">Programas</a></li>
                        <li><a href="#sobre-nosotros">Sobre nosotros</a></li>
                        <li><a href="#actividades">Actividades</a></li>
                    </ul>
                </div>

                <div class="col contact">
                    <h5>CONTACTO</h5>
                    <p><i class="fas fa-envelope"
                            style="margin-right: 8px; color: var(--color-primary);"></i>info@uptp.edu.ve</p>
                    <p><i class="fas fa-phone"
                            style="margin-right: 8px; color: var(--color-primary);"></i>0414-9548887</p>
                    <p class="muted">Horario de atención:<br>Lunes a Viernes<br>8:00 AM - 4:00 PM</p>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="container footer-bottom-inner">
                <div class="left">
                    © <span id="currentYear"></span> Bienestar Estudiantil UPTP — Unidad de Sistemas
                </div>
                <div class="right">
                    <a href="#" style="color: inherit; text-decoration: none;">Privacidad y Seguridad</a>
                    &nbsp;|&nbsp;
                    <a href="#" style="color: inherit; text-decoration: none;">Términos y Condiciones</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://unpkg.com/swiper@8/swiper-bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Año dinámico
        document.getElementById('currentYear').textContent = new Date().getFullYear();

        // Inicializar AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Inicializar Swiper
        const swiper = new Swiper('.mySwiper', {
            slidesPerView: 1,
            spaceBetween: 30,
            loop: true,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            breakpoints: {
                640: {
                    slidesPerView: 1,
                },
                768: {
                    slidesPerView: 2,
                },
                1024: {
                    slidesPerView: 3,
                }
            }
        });

        // Header scroll effect
        let lastScroll = 0;
        const header = document.querySelector('.site-header');

        window.addEventListener('scroll', () => {
            const currentScroll = window.pageYOffset;

            if (currentScroll > 100) {
                header.style.boxShadow = '0 4px 30px rgba(0, 0, 0, 0.12)';
            } else {
                header.style.boxShadow = '0 2px 20px rgba(0, 0, 0, 0.08)';
            }

            lastScroll = currentScroll;
        });

        // Mobile menu desplegable real
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mainNav = document.querySelector('.main-nav');

        if (mobileMenuBtn && mainNav) {
            const setMenuState = (open) => {
                mainNav.classList.toggle('is-open', open);
                const icon = mobileMenuBtn.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-bars', !open);
                    icon.classList.toggle('fa-times', open);
                }
                mobileMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            };

            mobileMenuBtn.setAttribute('aria-expanded', 'false');
            mobileMenuBtn.setAttribute('aria-label', 'Abrir menú de navegación');

            mobileMenuBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                setMenuState(!mainNav.classList.contains('is-open'));
            });

            mainNav.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => setMenuState(false));
            });

            document.addEventListener('click', (e) => {
                if (mainNav.classList.contains('is-open') && !header.contains(e.target)) {
                    setMenuState(false);
                }
            });
        }

        // Smooth scroll para los enlaces internos
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    const headerOffset = 88;
                    const elementPosition = target.getBoundingClientRect().top;
                    const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

                    window.scrollTo({
                        top: offsetPosition,
                        behavior: 'smooth'
                    });
                }
            });
        });

        (function () {
            const modal = document.getElementById('modalPreinscripcionExterna');
            const form = document.getElementById('formPreinscripcionExterna');
            const tituloEl = document.getElementById('modalPreinscripcionSub');
            const selectBloque = document.getElementById('modal_bab_id');
            const inputActId = document.getElementById('modal_acb_id_modal');
            const inputUrl = document.getElementById('modal_preinscripcion_action_url');
            const btnCerrar = document.getElementById('btnCerrarModalPreinscripcion');
            const btnCancelar = document.getElementById('btnCancelarModalPreinscripcion');

            function abrirModal(actId, nombre, actionUrl, bloques, selectedBabId) {
                if (!modal || !form || !selectBloque) {
                    return;
                }
                form.action = actionUrl;
                tituloEl.textContent = nombre;
                if (inputActId) inputActId.value = actId;
                if (inputUrl) inputUrl.value = actionUrl;

                selectBloque.innerHTML = '';
                (bloques || []).forEach(function (b) {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.etiqueta;
                    if (!b.disponible) {
                        opt.disabled = true;
                        opt.textContent += ' - Sin cupo';
                    }
                    if (selectedBabId && String(selectedBabId) === String(b.id)) {
                        opt.selected = true;
                    }
                    selectBloque.appendChild(opt);
                });

                modal.classList.add('abierto');
            }

            function cerrarModal() {
                if (modal) {
                    modal.classList.remove('abierto');
                }
            }

            document.querySelectorAll('.js-abrir-preinscripcion').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    let bloques = [];
                    try {
                        bloques = JSON.parse(btn.dataset.bloques || '[]');
                    } catch (e) {
                        bloques = [];
                    }
                    abrirModal(
                        btn.dataset.actividadId,
                        btn.dataset.actividadNombre,
                        btn.dataset.preinscribirUrl,
                        bloques,
                        null
                    );
                });
            });

            if (btnCerrar) btnCerrar.addEventListener('click', cerrarModal);
            if (btnCancelar) btnCancelar.addEventListener('click', cerrarModal);
            if (modal) {
                modal.addEventListener('click', function (e) {
                    if (e.target === modal) cerrarModal();
                });
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') cerrarModal();
            });

            @if (session('success') || session('error') || $errors->any())
                const secVivo = document.getElementById('bienestar-vivo');
                if (secVivo) {
                    secVivo.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            @endif

            @if ($errors->any() && old('acb_id_modal'))
                const btnPrevio = document.querySelector('.js-abrir-preinscripcion[data-actividad-id="{{ (int) old('acb_id_modal') }}"]');
                if (btnPrevio) {
                    let bloquesPrevios = [];
                    try {
                        bloquesPrevios = JSON.parse(btnPrevio.dataset.bloques || '[]');
                    } catch (e) {
                        bloquesPrevios = [];
                    }
                    abrirModal(
                        btnPrevio.dataset.actividadId,
                        btnPrevio.dataset.actividadNombre,
                        btnPrevio.dataset.preinscribirUrl,
                        bloquesPrevios,
                        @json(old('bab_id'))
                    );
                }
            @endif
        })();
    </script>
</body>

</html>
