@php
    $moduloActivo = session('modulo_activo', 'general');
    $esPsicologia = false;
    $primaryColorHex = '#dc2626';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-modulo="{{ $moduloActivo }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="pusher-app-key" content="{{ config('broadcasting.connections.pusher.key') }}">
    <meta name="pusher-app-cluster" content="{{ config('broadcasting.connections.pusher.options.cluster') }}">

    <title>{{ config('app.name', 'Bienestar Estudiantil') }}</title>

    <script>
        (function() {
            const getStoredTheme = () => localStorage.getItem('theme');
            const getSystemTheme = () => window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';

            let theme = getStoredTheme() || 'auto';
            const appliedTheme = theme === 'auto' ? getSystemTheme() : theme;

            if (appliedTheme === 'dark') {
                document.documentElement.classList.add('dark');
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                document.documentElement.setAttribute('data-theme', 'light');
            }
            document.documentElement.setAttribute('data-user-theme', theme);

            let sidebarOpen = localStorage.getItem('sidebarOpen');
            if (sidebarOpen === null) sidebarOpen = 'true';
            document.documentElement.classList.add(sidebarOpen === 'true' ? 'sidebar-expanded' : 'sidebar-collapsed');
        })();
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireScriptConfig
    @stack('styles')
    @stack('css')
    @hasSection('css')
        @yield('css')
    @endif
    @yield('js')

    <style>
        :root {
            --color-primary: #dc2626;
            --color-primary-alpha: rgba(220, 38, 38, 0.25);
            --header-sidebar-bg: #352728;
            --header-sidebar-border: #5c2028;
            --header-sidebar-text: #ffffff;
            --sidebar-active-bg: #623739;
            --bg-body: #f8fafc;
            --bg-card: #ffffff;
            --border-color: #e2e8f0;
            --text-main: #0f172a;
            --input-bg: #ffffff;
            --input-border: #cbd5e1;

            --trans-default: all 0.2s ease;
        }

        /* Variables de CKEditor para el Modo Oscuro */
        .dark {
            /* Color de fondo del área de texto y paneles */
            --ck-color-base-background: #1f2937;
            /* Color del texto */
            --ck-color-base-text: #f3f4f6;
            /* Color de los bordes generales */
            --ck-color-base-border: #374151;

            /* Barra de herramientas (Toolbar) */
            --ck-color-toolbar-background: #111827;
            --ck-color-toolbar-border: #374151;

            /* Botones de la barra de herramientas */
            --ck-color-button-default-background: transparent;
            --ck-color-button-default-hover-background: #374151;
            --ck-color-button-default-active-background: #4b5563;
            --ck-color-button-on-background: #374151;
            --ck-color-button-on-color: #ffffff;

            /* Menús desplegables (Listas) */
            --ck-color-list-background: #1f2937;
            --ck-color-list-button-hover-background: #374151;

            /* Paneles emergentes (como el de insertar enlace) */
            --ck-color-panel-background: #1f2937;
            --ck-color-panel-border: #374151;
        }

        .dark .ck-placeholder::before {
            color: #9ca3af !important;
        }

        html.dark {
            --header-sidebar-bg: #352728;
            --header-sidebar-border: #5c2028;
            --sidebar-active-bg: #623739;

            --bg-body: #0d0708;
            --bg-card: #160c0e;
            --border-color: #271418;
            --text-main: #f8fafc;
            --input-bg: #160c0e;
            --input-border: #271418;
        }

        body {
            background-color: var(--bg-body) !important;
            color: var(--text-main) !important;
        }

        #top-navbar,
        #main-sidebar,
        nav.top-navbar {
            background-color: var(--header-sidebar-bg) !important;
            border-color: var(--header-sidebar-border) !important;
            color: var(--header-sidebar-text) !important;
        }

        #main-sidebar nav a,
        #main-sidebar nav button {
            background-color: transparent !important;
            color: rgba(255, 255, 255, 0.9) !important;
            border-radius: 0.5rem !important;
            margin-bottom: 0.15rem;
            padding: 0.5rem 0.75rem !important;
        }

        #main-sidebar nav a:hover,
        #main-sidebar nav button:hover,
        #main-sidebar nav a.active,
        #main-sidebar nav button.active,
        #main-sidebar .sidebar-item-active {
            background-color: var(--sidebar-active-bg) !important;
            color: #ffffff !important;
            font-weight: 600 !important;
        }

        #main-sidebar nav a svg,
        #main-sidebar nav button svg {
            color: #ffffff !important;
        }

        * {
            transition: var(--trans-default);
        }

        .no-transition,
        .preload,
        .preload * {
            transition: none !important;
        }

        .invisible-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .invisible-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        input:not([type="radio"]):not([type="checkbox"]):not([type="file"]),
        select,
        textarea {
            background-color: var(--input-bg) !important;
            border-color: var(--input-border) !important;
            color: var(--text-main) !important;
        }

        /*
         * Native select menus use the browser's colors for their options
         * unless both the control and its options are themed explicitly.
         */
        select {
            color-scheme: light;
        }

        select option,
        select optgroup {
            background-color: var(--input-bg) !important;
            color: var(--text-main) !important;
        }

        select option:checked,
        select option:hover {
            background-color: var(--color-primary) !important;
            color: #ffffff !important;
        }

        html.dark select {
            color-scheme: dark;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: var(--color-primary) !important;
            outline: none;
            box-shadow: 0 0 0 2px var(--color-primary-alpha) !important;
        }

        /* Inputs Deshabilitados (Disabled) */
        input:not([type="radio"]):not([type="checkbox"]):not([type="file"]):disabled,
        select:disabled,
        textarea:disabled {
            background-color: #f1f5f9 !important;
            /* gray-100 */
            border-color: #e2e8f0 !important;
            /* gray-200 */
            color: #94a3b8 !important;
            /* gray-400 */
            cursor: not-allowed !important;
            opacity: 0.75 !important;
        }

        html.dark input:not([type="radio"]):not([type="checkbox"]):not([type="file"]):disabled,
        html.dark select:disabled,
        html.dark textarea:disabled {
            background-color: #12090b !important;
            /* fondo oscuro opaco */
            border-color: #271418 !important;
            /* borde oscuro */
            color: #4b5563 !important;
            /* gris oscuro / slate-500 */
            cursor: not-allowed !important;
            opacity: 0.75 !important;
        }

        /* Sidebar Colapsable (solo escritorio lg+) */
        @media (min-width: 1024px) {
            html.sidebar-collapsed #main-sidebar {
                width: 4rem !important;
            }

            html.sidebar-expanded #main-sidebar {
                width: 16rem !important;
            }
        }

        .swal2-toast-custom {
            background: var(--bg-card) !important;
            color: var(--text-main) !important;
            border: 1px solid var(--border-color) !important;
            border-radius: 1rem !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
            padding: 0.85rem 1.25rem !important;
        }

        .swal2-toast-custom .swal2-title {
            color: var(--text-main) !important;
            font-weight: 700 !important;
            font-size: 0.95rem !important;
        }

        .swal2-toast-custom .swal2-html-container {
            color: var(--text-main) !important;
            opacity: 0.85;
            font-size: 0.85rem !important;
        }

        .swal2-popup-custom {
            background: var(--bg-card) !important;
            color: var(--text-main) !important;
            border: 1px solid var(--border-color) !important;
            border-radius: 1.5rem !important;
            padding: 1.5rem !important;
        }

        .swal2-popup-custom .swal2-title {
            color: var(--text-main) !important;
            font-weight: 800 !important;
        }

        .swal2-popup-custom .swal2-html-container {
            color: var(--text-main) !important;
            opacity: 0.9;
        }

        /* SweetAlert2 must follow the active application theme, including
         * alerts that are created directly with Swal.fire(). */
        .swal2-popup {
            background: var(--bg-card) !important;
            color: var(--text-main) !important;
            border: 1px solid var(--border-color) !important;
        }

        .swal2-title,
        .swal2-html-container,
        .swal2-content,
        .swal2-validation-message {
            color: var(--text-main) !important;
        }

        .swal2-html-container,
        .swal2-content {
            opacity: 0.9;
        }

        .swal2-input,
        .swal2-textarea,
        .swal2-select {
            background: var(--input-bg) !important;
            color: var(--text-main) !important;
            border-color: var(--input-border) !important;
        }

        html.dark .swal2-deny,
        html.dark .swal2-cancel {
            color: #ffffff !important;
        }

        html.dark .swal2-popup {
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.45) !important;
        }

        .swal2-confirm {
            background-color: var(--color-primary) !important;
            color: #ffffff !important;
        }

        .swal2-confirm:hover {
            background-color: var(--color-btn-hover, #b91c1c) !important;
        }

        /* Legacy admin views must inherit the active Tailwind theme. */
        html.dark main .rd-card,
        html.dark main .rd-card-header,
        html.dark main .rd-card-body,
        html.dark main .rd-card-footer,
        html.dark main .rd-card-search,
        html.dark main .rd-card-list,
        html.dark main .rd-card-desayuno {
            background-color: var(--bg-card) !important;
            border-color: var(--border-color) !important;
            color: var(--text-main) !important;
        }

        html.dark main .rd-card h1,
        html.dark main .rd-card h2,
        html.dark main .rd-card h3,
        html.dark main .rd-card h4,
        html.dark main .rd-card p,
        html.dark main .rd-card small,
        html.dark main .rd-card label,
        html.dark main .rd-card td,
        html.dark main .rd-card th,
        html.dark main .rd-card span {
            color: var(--text-main) !important;
        }

        html.dark main [style*="background: #ffffff"],
        html.dark main [style*="background:#ffffff"],
        html.dark main [style*="background: #fff"],
        html.dark main [style*="background:#fff"] {
            background-color: var(--bg-card) !important;
            border-color: var(--border-color) !important;
        }

        html.dark main [style*="color: #0f172a"],
        html.dark main [style*="color:#0f172a"],
        html.dark main [style*="color: #374151"],
        html.dark main [style*="color:#374151"] {
            color: var(--text-main) !important;
        }

        /* Normalize older Tailwind utility palettes across all modules. */
        html.dark main [class~="bg-white"],
        html.dark main [class~="dark:bg-slate-900"],
        html.dark main [class~="dark:bg-slate-800"],
        html.dark main [class~="dark:bg-slate-800/80"] {
            background-color: var(--bg-card) !important;
        }

        html.dark main [class~="bg-slate-50"],
        html.dark main [class~="dark:bg-slate-700"],
        html.dark main [class~="dark:bg-gray-800"] {
            background-color: var(--input-bg) !important;
        }

        html.dark main [class~="border-slate-200"],
        html.dark main [class~="dark:border-slate-700"],
        html.dark main [class~="dark:border-slate-800"] {
            border-color: var(--border-color) !important;
        }

        html.dark main [class~="text-slate-900"],
        html.dark main [class~="text-slate-700"],
        html.dark main [class~="text-slate-600"],
        html.dark main [class~="dark:text-slate-100"],
        html.dark main [class~="dark:text-slate-200"],
        html.dark main [class~="dark:text-slate-300"] {
            color: var(--text-main) !important;
        }

        html.dark main [class~="hover:text-sky-600"]:hover,
        html.dark main [class~="hover:border-sky-300"]:hover {
            color: var(--color-primary) !important;
            border-color: var(--color-primary) !important;
        }

        /* Keep status labels readable after the general card text reset. */
        html.dark main .rd-badge-success,
        html.dark main [class~="bg-emerald-100"] {
            background-color: #064e3b !important;
            border-color: #10b981 !important;
            color: #a7f3d0 !important;
        }

        html.dark main .rd-badge-danger,
        html.dark main [class~="bg-red-100"] {
            background-color: #7f1d1d !important;
            border-color: #ef4444 !important;
            color: #fecaca !important;
        }

        html.dark main .rd-badge-success span,
        html.dark main [class~="bg-emerald-100"] span {
            color: inherit !important;
        }

        /* =========================================================
         * Adaptación Móvil Global (360px - 430px) y Tablas → Tarjetas
         * ========================================================= */
        main h1 {
            text-wrap: balance;
            word-break: break-word;
        }

        @media (pointer: coarse) {
            main button:not(.no-touch-min):not(.mobile-more-btn),
            main a.btn,
            main input:not([type="radio"]):not([type="checkbox"]):not([type="hidden"]):not([type="file"]),
            main select {
                min-height: 2.5rem;
            }
        }

        @media (max-width: 639.98px) {
            main input:not([type="radio"]):not([type="checkbox"]):not([type="hidden"]):not([type="file"]),
            main select,
            main textarea,
            .fixed input:not([type="radio"]):not([type="checkbox"]):not([type="hidden"]):not([type="file"]),
            .fixed select,
            .fixed textarea {
                font-size: max(16px, 0.875rem);
            }
        }

        @media (min-width: 768px) {
            .mobile-more-cell,
            .mobile-more-btn {
                display: none !important;
            }
        }

        @media (max-width: 767.98px) {
            div.fixed.inset-0:not(.swal2-container) {
                padding-left: 0.75rem;
                padding-right: 0.75rem;
                padding-bottom: max(0.75rem, env(safe-area-inset-bottom));
            }

            div.fixed.inset-0:not(.swal2-container) > div:not(.fixed):not(.absolute),
            div.fixed.inset-0:not(.swal2-container) > form {
                max-height: 90dvh !important;
                overflow-y: auto !important;
                -webkit-overflow-scrolling: touch;
            }

            table.mobile-cards-enabled {
                display: block !important;
                width: 100% !important;
                min-width: 0 !important;
                border-collapse: separate !important;
            }

            table.mobile-cards-enabled > thead {
                display: none !important;
            }

            table.mobile-cards-enabled > tbody {
                display: flex !important;
                flex-direction: column !important;
                gap: 0.75rem !important;
                width: 100% !important;
            }

            table.mobile-cards-enabled > tbody > tr:not(.mobile-card-empty) {
                display: grid !important;
                grid-template-columns: auto minmax(0, 1fr) auto !important;
                align-items: start !important;
                gap: 0.375rem 0.5rem !important;
                width: 100% !important;
                box-sizing: border-box !important;
                background-color: var(--bg-card, #ffffff) !important;
                border: 1px solid var(--border-color, #e2e8f0) !important;
                border-radius: 0.875rem !important;
                padding: 0.875rem !important;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05) !important;
            }

            table.mobile-cards-enabled > tbody > tr:not(.mobile-card-empty) > td {
                width: auto !important;
                max-width: 100% !important;
                min-width: 0 !important;
                white-space: normal !important;
                word-break: normal !important;
                overflow-wrap: break-word !important;
                border: none !important;
            }

            table.mobile-cards-enabled > tbody > tr > td[data-mobile-role="index"] {
                grid-column: 1;
                grid-row: 1;
                order: 1;
                padding: 0.15rem 0.45rem !important;
                font-size: 0.7rem !important;
                font-weight: 700 !important;
                line-height: 1.3 !important;
                border-radius: 0.375rem !important;
                background-color: rgba(148, 163, 184, 0.16) !important;
                color: #475569 !important;
                align-self: center !important;
            }

            html.dark table.mobile-cards-enabled > tbody > tr > td[data-mobile-role="index"] {
                background-color: rgba(255, 255, 255, 0.08) !important;
                color: #cbd5e1 !important;
            }

            table.mobile-cards-enabled > tbody > tr > td[data-mobile-role="title"] {
                grid-column: 2;
                grid-row: 1;
                order: 2;
                padding: 0 !important;
                font-weight: 700 !important;
                font-size: 0.9375rem !important;
                line-height: 1.35 !important;
                text-align: left !important;
                align-self: center !important;
            }

            table.mobile-cards-enabled > tbody > tr[data-has-index="0"][data-has-status="1"] > td[data-mobile-role="title"] {
                grid-column: 1 / 3;
            }

            table.mobile-cards-enabled > tbody > tr[data-has-index="1"][data-has-status="0"] > td[data-mobile-role="title"] {
                grid-column: 2 / -1;
            }

            table.mobile-cards-enabled > tbody > tr[data-has-index="0"][data-has-status="0"] > td[data-mobile-role="title"] {
                grid-column: 1 / -1;
            }

            table.mobile-cards-enabled > tbody > tr > td[data-mobile-role="status"] {
                grid-column: 3;
                grid-row: 1;
                order: 3;
                justify-self: end !important;
                align-self: center !important;
                padding: 0 !important;
            }

            table.mobile-cards-enabled > tbody > tr > td[data-mobile-role="field"] {
                grid-column: 1 / -1;
                order: 10;
                display: flex !important;
                justify-content: space-between !important;
                align-items: baseline !important;
                gap: 0.75rem !important;
                padding: 0.4rem 0 !important;
                border-top: 1px solid var(--border-color, #e2e8f0) !important;
                font-size: 0.8125rem !important;
                text-align: right !important;
            }

            table.mobile-cards-enabled > tbody > tr > td[data-mobile-role="field"]::before {
                content: attr(data-mobile-label);
                font-size: 0.6875rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.03em;
                color: #64748b;
                text-align: left;
                flex-shrink: 0;
                white-space: nowrap;
                word-break: normal;
                max-width: 55%;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            html.dark table.mobile-cards-enabled > tbody > tr > td[data-mobile-role="field"]::before {
                color: #94a3b8;
            }

            table.mobile-cards-enabled > tbody > tr > td[data-mobile-extra="1"] {
                display: none !important;
            }

            table.mobile-cards-enabled > tbody > tr.mobile-card-expanded > td[data-mobile-extra="1"] {
                display: flex !important;
                order: 20;
                border-top: 1px dashed var(--border-color, #e2e8f0) !important;
            }

            table.mobile-cards-enabled > tbody > tr > td.mobile-more-cell {
                grid-column: 1 / -1;
                order: 25;
                display: block !important;
                padding: 0.35rem 0 0 0 !important;
            }

            .mobile-more-btn {
                width: 100%;
                min-height: 38px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 0.375rem;
                padding: 0.4rem 0.75rem;
                border-radius: 0.625rem;
                border: 1px dashed var(--border-color, #cbd5e1);
                background-color: var(--input-bg, #f8fafc);
                color: #991b1b;
                font-size: 0.75rem;
                font-weight: 700;
                cursor: pointer;
                transition: background-color 0.15s ease, border-color 0.15s ease;
            }

            .mobile-more-btn:active {
                background-color: rgba(153, 27, 27, 0.08);
            }

            html.dark .mobile-more-btn {
                background-color: rgba(255, 255, 255, 0.03);
                border-color: rgba(255, 255, 255, 0.14);
                color: #fca5a5;
            }

            table.mobile-cards-enabled > tbody > tr > td[data-mobile-role="actions"] {
                grid-column: 1 / -1;
                order: 30;
                display: flex !important;
                justify-content: flex-end !important;
                align-items: center !important;
                flex-wrap: wrap !important;
                gap: 0.5rem !important;
                padding: 0.625rem 0 0 0 !important;
                margin-top: 0.2rem !important;
                border-top: 1px solid var(--border-color, #e2e8f0) !important;
            }

            table.mobile-cards-enabled > tbody > tr.mobile-card-empty {
                display: block !important;
                width: 100% !important;
                background-color: var(--bg-card, #ffffff) !important;
                border: 1px solid var(--border-color, #e2e8f0) !important;
                border-radius: 0.875rem !important;
                padding: 1.5rem 1rem !important;
                text-align: center !important;
            }

            table.mobile-cards-enabled > tbody > tr.mobile-card-empty > td {
                display: block !important;
                width: 100% !important;
                padding: 0 !important;
                text-align: center !important;
                border: none !important;
            }
        }
    </style>
</head>

<body
    class="preload font-sans antialiased overflow-hidden bg-gray-100 dark:bg-gray-900 text-gray-800 dark:text-gray-200">
    <div class="w-full flex flex-col overflow-hidden" style="height: 100dvh;"
        @toggle-chat.window="window.location.href = '{{ route('chat.index') }}'"
        @keydown.escape.window="mobileSidebarOpen = false"
        x-data="{
            isChatOpen: false,
            open: false,
            mobileSidebarOpen: false,
            sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false'
        }" x-init="$watch('sidebarOpen', val => {
            localStorage.setItem('sidebarOpen', val);
            if (val) {
                document.documentElement.classList.remove('sidebar-collapsed');
                document.documentElement.classList.add('sidebar-expanded');
            } else {
                document.documentElement.classList.remove('sidebar-expanded');
                document.documentElement.classList.add('sidebar-collapsed');
            }
        });
        $watch('mobileSidebarOpen', val => {
            if (val && window.innerWidth < 1024) {
                sidebarOpen = true;
            }
        });">

        <header
            class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 shadow-sm z-40 flex-shrink-0 relative">
            @include('layouts.navigation')
        </header>

        <div class="flex flex-1 overflow-hidden relative" style="min-height: 0;">
            @include('layouts.sidebar')

            <main class="flex-1 {{ request()->routeIs('chat.*') ? 'flex flex-col overflow-hidden p-0' : 'overflow-y-auto overflow-x-hidden invisible-scrollbar p-3 sm:p-5 lg:p-6 pb-8 scroll-smooth' }}">
                @hasSection('content_header')
                    <div class="max-w-7xl mx-auto">
                        @yield('content_header')
                    </div>
                @endif

                @isset($header)
                    <div class="max-w-7xl mx-auto mb-6">
                        {{ $header }}
                    </div>
                @endisset

                @if (isset($slot))
                    {{ $slot }}
                @else
                    @yield('content')
                @endif
            </main>
        </div>
    </div>

    @include('components.aviso-inactividad')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const primaryColor = '{{ $primaryColorHex }}';

            window.Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 4000,
                timerProgressBar: true,
                customClass: {
                    popup: 'swal2-toast-custom'
                },
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer);
                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                }
            });

            window.AppModal = {
                show: function(title, text, options = {}) {
                    const isDark = document.documentElement.classList.contains('dark');
                    return Swal.fire({
                        title: title || 'Aviso',
                        html: text || '',
                        icon: options.icon || 'info',
                        showCancelButton: options.type !== 'alert',
                        confirmButtonText: options.confirmText || 'Aceptar',
                        cancelButtonText: options.cancelText || 'Cancelar',
                        confirmButtonColor: primaryColor,
                        cancelButtonColor: isDark ? '#374151' : '#e5e7eb',
                        customClass: {
                            popup: 'swal2-popup-custom',
                            cancelButton: 'text-slate-700 dark:text-gray-200 font-bold rounded-xl px-5 py-2.5',
                            confirmButton: 'text-white font-bold rounded-xl px-5 py-2.5'
                        },
                        buttonsStyling: true
                    }).then((result) => result.isConfirmed);
                },
                confirm: function(title, text) {
                    return this.show(title, text, {
                        type: 'confirm',
                        icon: 'warning'
                    });
                },
                alert: function(title, text) {
                    return this.show(title, text, {
                        type: 'alert',
                        icon: 'info'
                    });
                }
            };

            @if (session('success'))
                window.Toast.fire({
                    icon: 'success',
                    title: '¡Operación Exitosa!',
                    text: @json(session('success'))
                });
            @endif

            @if (session('error'))
                window.Toast.fire({
                    icon: 'error',
                    title: 'Atención',
                    text: @json(session('error'))
                });
            @endif

            @if (session('info'))
                window.Toast.fire({
                    icon: 'info',
                    title: 'Información',
                    text: @json(session('info'))
                });
            @endif

            @if ($errors->any())
                window.Toast.fire({
                    icon: 'error',
                    title: 'Error de Validación',
                    text: @json($errors->first())
                });
            @endif
        });

        window.addEventListener('load', () => setTimeout(() => document.body.classList.remove('preload'), 150));

        (function() {
            const EXCLUDE_SELECTOR = '.no-mobile-cards, [data-no-mobile-cards], #hoja-documento-preview, .hoja-preview-word, .fc, [data-calendar], .calendar-grid';
            const INDEX_RE = /^(#|n°|nº|no\.?|id)$/i;
            const STATUS_RE = /(estado|estatus|condici[oó]n|vigencia)/i;
            const ACTIONS_RE = /(acciones|acci[oó]n|opciones)/i;
            const TITLE_RE = /(nombre|paciente|estudiante|beneficiario|producto|proveedor|receta|t[ií]tulo|actividad|torneo|placa|unidad|ruta|beneficio|jornada|concepto|c[oó]digo|usuario|rol|sede|categor[ií]a|descripci[oó]n|asunto|materia|curso|servicio|personal|docente|m[eé]dico|especialidad)/i;

            function shouldSkipTable(table) {
                if (!table || table.matches(EXCLUDE_SELECTOR)) return true;
                if (table.closest(EXCLUDE_SELECTOR)) return true;
                if (table.parentElement && table.parentElement.closest('table')) return true;
                const thead = table.querySelector(':scope > thead');
                const tbody = table.querySelector(':scope > tbody');
                if (!thead || !tbody) return true;
                const ths = thead.querySelectorAll('tr:last-child th');
                if (!ths || ths.length < 2) return true;
                return false;
            }

            function classifyHeaders(ths) {
                const labels = Array.from(ths).map(th => (th.textContent || '').replace(/\s+/g, ' ').trim());
                let indexCol = -1;
                let statusCol = -1;
                let actionsCol = -1;
                let titleCol = -1;

                labels.forEach((label, idx) => {
                    if (indexCol === -1 && INDEX_RE.test(label)) {
                        indexCol = idx;
                    } else if (actionsCol === -1 && ACTIONS_RE.test(label)) {
                        actionsCol = idx;
                    } else if (statusCol === -1 && STATUS_RE.test(label)) {
                        statusCol = idx;
                    }
                });

                labels.forEach((label, idx) => {
                    if (titleCol !== -1) return;
                    if (idx === indexCol || idx === statusCol || idx === actionsCol) return;
                    if (TITLE_RE.test(label)) {
                        titleCol = idx;
                    }
                });

                if (titleCol === -1) {
                    for (let idx = 0; idx < labels.length; idx++) {
                        if (idx !== indexCol && idx !== statusCol && idx !== actionsCol) {
                            titleCol = idx;
                            break;
                        }
                    }
                }

                return { labels, indexCol, statusCol, actionsCol, titleCol };
            }

            function enhanceTable(table) {
                if (shouldSkipTable(table)) return;

                const thead = table.querySelector(':scope > thead');
                const tbody = table.querySelector(':scope > tbody');
                const ths = thead.querySelectorAll('tr:last-child th');
                const meta = classifyHeaders(ths);

                table.classList.add('mobile-cards-enabled');

                const rows = tbody.querySelectorAll(':scope > tr');
                rows.forEach(tr => {
                    const tds = Array.from(tr.children).filter(el => el.tagName === 'TD' && el.dataset.mobileInjected !== '1');
                    if (tds.length === 0) return;

                    if (tds.length === 1 && parseInt(tds[0].getAttribute('colspan') || '1', 10) > 1) {
                        tr.classList.add('mobile-card-empty');
                        const existingMore = tr.querySelector(':scope > td.mobile-more-cell');
                        if (existingMore) existingMore.remove();
                        return;
                    }

                    tr.classList.remove('mobile-card-empty');

                    let rowActionsCol = meta.actionsCol;
                    if (rowActionsCol === -1) {
                        tds.forEach((td, idx) => {
                            if (rowActionsCol === -1 && td.querySelector('.acciones-wrap')) {
                                rowActionsCol = idx;
                            }
                        });
                    }

                    let hasIndex = false;
                    let hasStatus = false;
                    let fieldOrder = 0;
                    let extraCount = 0;

                    tds.forEach((td, idx) => {
                        td.removeAttribute('data-mobile-extra');
                        const label = meta.labels[idx] || '';

                        if (idx === meta.indexCol) {
                            td.setAttribute('data-mobile-role', 'index');
                            hasIndex = true;
                        } else if (idx === meta.titleCol) {
                            td.setAttribute('data-mobile-role', 'title');
                        } else if (idx === meta.statusCol) {
                            td.setAttribute('data-mobile-role', 'status');
                            hasStatus = true;
                        } else if (idx === rowActionsCol) {
                            td.setAttribute('data-mobile-role', 'actions');
                            td.classList.add('card-actions-footer');
                        } else {
                            td.setAttribute('data-mobile-role', 'field');
                            td.setAttribute('data-mobile-label', label);
                            if (fieldOrder < 2) {
                                td.setAttribute('data-mobile-extra', '0');
                            } else {
                                td.setAttribute('data-mobile-extra', '1');
                                extraCount++;
                            }
                            fieldOrder++;
                        }
                    });

                    tr.setAttribute('data-has-index', hasIndex ? '1' : '0');
                    tr.setAttribute('data-has-status', hasStatus ? '1' : '0');

                    let moreCell = tr.querySelector(':scope > td.mobile-more-cell');
                    if (extraCount > 0) {
                        const labelMore = extraCount === 1
                            ? 'Ver 1 detalle más \u25BE'
                            : 'Ver ' + extraCount + ' detalles más \u25BE';
                        const labelLess = 'Ocultar detalles \u25B4';

                        if (!moreCell) {
                            moreCell = document.createElement('td');
                            moreCell.className = 'mobile-more-cell';
                            moreCell.dataset.mobileInjected = '1';

                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'mobile-more-btn';
                            btn.setAttribute('aria-expanded', 'false');
                            btn.textContent = labelMore;

                            btn.addEventListener('click', function(e) {
                                e.preventDefault();
                                e.stopPropagation();
                                const expanded = tr.classList.toggle('mobile-card-expanded');
                                btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                                btn.textContent = expanded ? labelLess : labelMore;
                            });

                            moreCell.appendChild(btn);
                            tr.appendChild(moreCell);
                        } else {
                            const btn = moreCell.querySelector('.mobile-more-btn');
                            if (btn) {
                                const expanded = tr.classList.contains('mobile-card-expanded');
                                btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                                btn.textContent = expanded ? labelLess : labelMore;
                            }
                        }
                    } else if (moreCell) {
                        moreCell.remove();
                    }
                });
            }

            let rafId = null;
            function scheduleEnhance() {
                if (rafId !== null) return;
                rafId = requestAnimationFrame(() => {
                    rafId = null;
                    const mainEl = document.querySelector('main');
                    if (!mainEl) return;
                    mainEl.querySelectorAll('table').forEach(enhanceTable);
                });
            }

            function initMobileTables() {
                scheduleEnhance();

                const mainEl = document.querySelector('main');
                if (mainEl && !mainEl.dataset.mobileTableObserver) {
                    mainEl.dataset.mobileTableObserver = '1';
                    const observer = new MutationObserver((mutations) => {
                        for (let i = 0; i < mutations.length; i++) {
                            const m = mutations[i];
                            if (m.type === 'childList' && (m.addedNodes.length > 0 || m.removedNodes.length > 0)) {
                                const target = m.target;
                                if (target && target.classList && target.classList.contains('mobile-more-cell')) {
                                    continue;
                                }
                                scheduleEnhance();
                                break;
                            }
                        }
                    });
                    observer.observe(mainEl, { childList: true, subtree: true });
                }
            }

            document.addEventListener('DOMContentLoaded', initMobileTables);
            document.addEventListener('livewire:navigated', initMobileTables);
            document.addEventListener('livewire:init', () => {
                if (window.Livewire && typeof window.Livewire.hook === 'function') {
                    window.Livewire.hook('morph.updated', () => scheduleEnhance());
                }
            });
        })();
    </script>

    @stack('scripts')
    @stack('js')
    @yield('scripts')


</body>

</html>
