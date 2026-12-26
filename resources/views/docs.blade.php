<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dokumentasi API — Nutrilearn UYM</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Sora:wght@700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --nutri-topbar-height: 60px;
            --nutri-purple-950: #240542;
            --nutri-purple-900: #3A086B;
            --nutri-purple-800: #4C0B8C;
            --nutri-purple-700: #5B21B6;
            --nutri-purple-600: #6D28D9;
            --nutri-purple-500: #7C3AED;
            --nutri-purple-400: #A78BFA;
            --nutri-purple-200: #DDD6FE;
            --nutri-purple-100: #EDE9FE;
            --nutri-purple-50: #F5F3FF;
            --nutri-slate-50: #F8FAFC;
            --nutri-slate-200: #E2E8F0;
            --nutri-slate-500: #64748B;
            --nutri-slate-700: #334155;
            --nutri-ink: #0F172A;
            --nutri-ease: cubic-bezier(0.23, 1, 0.32, 1);
        }
        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            --docs-bg: #FFFFFF;
            --docs-topbar-bg: rgba(255, 255, 255, 0.92);
            --docs-topbar-border: #E7E2F5;
            --docs-ink: var(--nutri-ink);
            --docs-muted: #475569;
            --docs-hover-bg: var(--nutri-purple-50);
            --docs-session-bg: #F8FAFC;
            margin: 0;
            padding: 0;
            overflow: hidden;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--docs-bg);
            color: var(--docs-ink);
            transition: background-color 300ms ease, color 300ms ease;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        body.dark-mode,
        body:has(#nutrilearn-docs .dark-mode) {
            --docs-bg: #0F0A1A;
            --docs-topbar-bg: rgba(19, 12, 33, 0.92);
            --docs-topbar-border: #2A1D40;
            --docs-ink: #F1EBFF;
            --docs-muted: #B9AAD6;
            --docs-hover-bg: rgba(124, 58, 237, 0.18);
            --docs-session-bg: #171025;
        }
        .nutri-topbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            height: var(--nutri-topbar-height);
            padding: 0 20px;
            background: var(--docs-topbar-bg);
            backdrop-filter: blur(18px) saturate(160%);
            border-bottom: 1px solid var(--docs-topbar-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            transition: background-color 300ms ease, border-color 300ms ease, box-shadow 300ms ease;
            box-shadow: 0 10px 30px -24px rgba(76, 11, 140, 0.45);
            animation: nutriSlideDown 480ms var(--nutri-ease) both;
        }
        .nutri-topbar::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: -1px;
            height: 2px;
            background: linear-gradient(90deg, var(--nutri-purple-800) 0%, var(--nutri-purple-600) 42%, var(--nutri-purple-400) 100%);
            transform-origin: left center;
            animation: nutriGrowLine 760ms var(--nutri-ease) 120ms both;
        }
        .nutri-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            min-width: 0;
        }
        .nutri-brand img {
            width: 36px;
            height: 36px;
            object-fit: contain;
            flex: 0 0 auto;
            transition: transform 260ms var(--nutri-ease);
        }
        .nutri-brand:hover img {
            transform: scale(1.06) rotate(-2deg);
        }
        .nutri-brand-title {
            font-family: 'Sora', 'Plus Jakarta Sans', sans-serif;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--nutri-purple-800);
            line-height: 1;
            transition: color 300ms ease;
        }
        body.dark-mode .nutri-brand-title,
        body:has(#nutrilearn-docs .dark-mode) .nutri-brand-title {
            color: var(--nutri-purple-200);
        }
        .nutri-brand-sub {
            font-family: 'DM Sans', 'Inter', sans-serif;
            font-size: 11px;
            font-weight: 500;
            color: var(--docs-muted);
            margin-top: 3px;
            line-height: 1;
            white-space: nowrap;
            transition: color 300ms ease;
        }
        .nutri-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 0 0 auto;
        }
        .nutri-link {
            font-size: 13px;
            font-weight: 600;
            color: var(--docs-muted);
            text-decoration: none;
            padding: 7px 12px;
            border-radius: 10px;
            white-space: nowrap;
            transition: background-color 180ms ease, color 180ms ease, transform 180ms var(--nutri-ease);
        }
        .nutri-link:hover {
            background: var(--docs-hover-bg);
            color: var(--nutri-purple-700);
            transform: translateY(-1px);
        }
        body.dark-mode .nutri-link:hover,
        body:has(#nutrilearn-docs .dark-mode) .nutri-link:hover {
            color: var(--nutri-purple-200);
        }
        .nutri-link:active { transform: scale(0.97); }
        .nutri-btn {
            font-size: 13px;
            font-weight: 600;
            color: #FFFFFF;
            background: linear-gradient(135deg, var(--nutri-purple-600) 0%, var(--nutri-purple-800) 100%);
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 10px;
            white-space: nowrap;
            box-shadow: 0 10px 20px -12px rgba(109, 40, 217, 0.75);
            transition: background-color 180ms ease, box-shadow 200ms ease, transform 180ms var(--nutri-ease), filter 180ms ease;
        }
        .nutri-btn:hover {
            filter: brightness(1.07);
            box-shadow: 0 14px 24px -12px rgba(76, 11, 140, 0.75);
            transform: translateY(-1px);
        }
        .nutri-btn:active { transform: scale(0.97); }
        .nutri-session {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 11px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            border: 1px solid var(--docs-topbar-border);
            background: var(--docs-session-bg);
            color: var(--docs-muted);
            max-width: 260px;
            transition: background-color 200ms ease, border-color 200ms ease, color 200ms ease, transform 200ms var(--nutri-ease);
        }
        .nutri-session span:last-child {
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .nutri-session--active {
            border-color: var(--nutri-purple-200);
            background: var(--nutri-purple-50);
            color: var(--nutri-purple-800);
        }
        body.dark-mode .nutri-session--active,
        body:has(#nutrilearn-docs .dark-mode) .nutri-session--active {
            border-color: #3B2A5C;
            background: #1B112C;
            color: var(--nutri-purple-200);
        }
        .nutri-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #94A3B8;
            flex: 0 0 auto;
            transition: background-color 200ms ease, box-shadow 200ms ease;
        }
        .nutri-session--active .nutri-dot {
            background: #22C55E;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.16);
            animation: nutriPulse 2.4s ease-out infinite;
        }
        .nutri-session--guest:hover {
            border-color: var(--nutri-purple-200);
            color: var(--nutri-purple-700);
            background: var(--nutri-purple-50);
            transform: translateY(-1px);
        }
        body.dark-mode .nutri-session--guest:hover,
        body:has(#nutrilearn-docs .dark-mode) .nutri-session--guest:hover {
            border-color: #3B2A5C;
            color: var(--nutri-purple-200);
            background: #1B112C;
        }
        .nutri-link:focus-visible,
        .nutri-btn:focus-visible,
        .nutri-session:focus-visible,
        .nutri-brand:focus-visible {
            outline: 2px solid var(--nutri-purple-500);
            outline-offset: 2px;
        }
        #nutrilearn-docs {
            position: fixed;
            top: var(--nutri-topbar-height);
            right: 0;
            bottom: 0;
            left: 0;
            overflow-x: hidden;
            overflow-y: auto;
            background: var(--docs-bg);
            overscroll-behavior: contain;
            scroll-behavior: smooth;
            scrollbar-color: #C4B5FD transparent;
            transition: background-color 300ms ease;
            animation: nutriDocsIn 560ms var(--nutri-ease) 60ms both;
        }
        #nutrilearn-docs .scalar-app {
            height: 100%;
        }
        .nutri-noscript {
            position: fixed;
            top: calc(var(--nutri-topbar-height) + 24px);
            left: 50%;
            transform: translateX(-50%);
            max-width: 560px;
            padding: 18px 22px;
            border: 1px solid var(--nutri-purple-200);
            border-radius: 14px;
            background: var(--nutri-purple-50);
            color: var(--nutri-purple-900);
            font-size: 14px;
            line-height: 1.6;
            z-index: 50;
        }
        @keyframes nutriSlideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes nutriGrowLine {
            from { transform: scaleX(0); }
            to { transform: scaleX(1); }
        }
        @keyframes nutriDocsIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes nutriPulse {
            0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.34); }
            70% { box-shadow: 0 0 0 6px rgba(34, 197, 94, 0); }
            100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
        }
        @media (max-width: 860px) {
            .nutri-session { display: none; }
            .nutri-link { padding: 7px 8px; }
        }
        @media (max-width: 640px) {
            .nutri-topbar { padding: 0 12px; gap: 8px; }
            .nutri-brand-sub { display: none; }
            .nutri-actions { gap: 4px; }
            .nutri-link--hide-mobile { display: none; }
            .nutri-btn { padding: 8px 12px; }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .nutri-topbar,
            .nutri-topbar::after,
            #nutrilearn-docs,
            .nutri-session--active .nutri-dot,
            .nutri-brand img,
            .nutri-btn,
            .nutri-link,
            .nutri-session {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>
<body>
    <header class="nutri-topbar" id="nutri-topbar">
        <a href="/" class="nutri-brand">
            <img src="{{ asset('images/prodi_gizi_logo.png') }}" alt="Program Studi Gizi Universitas Yatsi Madani">
            <div>
                <div class="nutri-brand-title">NUTRILEARN</div>
                <div class="nutri-brand-sub">Dokumentasi API Interaktif • Scalar</div>
            </div>
        </a>

        <div class="nutri-actions">
            @auth
                <span class="nutri-session nutri-session--active" title="Tombol Try It memakai sesi login Anda saat ini">
                    <span class="nutri-dot"></span>
                    <span>Sesi aktif · {{ auth()->user()->name }}</span>
                </span>
            @else
                <a href="{{ route('login') }}" class="nutri-session nutri-session--guest" title="Masuk terlebih dahulu agar endpoint ber-sesi dapat diuji">
                    <span class="nutri-dot"></span>
                    <span>Belum masuk</span>
                </a>
            @endauth
            <a href="/" class="nutri-link nutri-link--hide-mobile">Beranda</a>
            <a href="{{ asset('openapi.yaml') }}" download="nutrilearn-openapi.yaml" class="nutri-link">Unduh OpenAPI</a>
            @auth
                <a href="/menu" class="nutri-btn">Buka Aplikasi</a>
            @else
                <a href="{{ route('login') }}" class="nutri-btn">Masuk</a>
            @endauth
        </div>
    </header>

    <main id="nutrilearn-docs"></main>

    <noscript>
        <div class="nutri-noscript">
            JavaScript diperlukan untuk menampilkan dokumentasi interaktif Scalar.
            Anda tetap dapat membaca spesifikasi mentah di
            <a href="{{ asset('openapi.yaml') }}">openapi.yaml</a>.
        </div>
    </noscript>

    <script src="{{ asset('vendor/scalar/scalar.standalone.js') }}"></script>
    <script>
        (() => {
            const topbar = document.getElementById('nutri-topbar');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const syncTopbarHeight = () => {
                if (topbar) {
                    document.documentElement.style.setProperty('--nutri-topbar-height', topbar.offsetHeight + 'px');
                }
            };
            syncTopbarHeight();
            window.addEventListener('resize', syncTopbarHeight);

            // Scalar memakai customFetch untuk memuat spesifikasi sekaligus mengirim request Try It.
            // Request ke origin yang sama otomatis membawa cookie sesi Laravel; tambahkan CSRF token
            // untuk method yang mengubah data agar Try It tidak ditolak 419.
            const nutrilearnFetch = (input, init) => {
                const request = input instanceof Request ? input : new Request(input, init);
                const url = new URL(request.url, window.location.origin);
                const headers = new Headers(request.headers);

                // Browser mengelola Cookie sesi sendiri; jangan kirim cookie dummy dari UI auth Scalar.
                headers.delete('Cookie');

                if (url.origin === window.location.origin && url.pathname.startsWith('/api/')) {
                    headers.set('X-CSRF-TOKEN', csrfToken);
                    headers.set('X-Requested-With', 'XMLHttpRequest');
                    if (!headers.has('Accept')) {
                        headers.set('Accept', 'application/json');
                    }
                }

                return fetch(request, {
                    headers,
                    credentials: 'include',
                });
            };

            if (!window.Scalar) {
                console.error('Scalar API Reference gagal dimuat.');
                return;
            }

            window.nutrilearnDocs = window.Scalar.createApiReference('#nutrilearn-docs', {
                url: @json(asset('openapi.yaml')),
                layout: 'modern',
                theme: 'none',
                proxyUrl: '',
                customFetch: nutrilearnFetch,
                authentication: {
                    preferredSecurityScheme: [['sessionCookie', 'csrfToken']],
                    securitySchemes: {
                        sessionCookie: {
                            value: 'browser-session',
                        },
                        csrfToken: {
                            value: csrfToken,
                        },
                    },
                },
                hideClientButton: true,
                showDeveloperTools: 'never',
                documentDownloadType: 'none',
                hideDarkModeToggle: false,
                defaultOpenFirstTag: true,
                defaultOpenAllTags: false,
                persistAuth: false,
                telemetry: false,
                darkMode: false,
                customCss: `
                    :root, :host {
                        --scalar-font: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
                        --scalar-font-code: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                        --scalar-radius: 7px;
                        --scalar-sidebar-padding: 12px;
                    }
                    .light-mode {
                        --scalar-background-1: #FFFFFF;
                        --scalar-background-2: #F8FAFC;
                        --scalar-background-3: #F1F5F9;
                        --scalar-background-accent: #F5F3FF;
                        --scalar-color-1: #0F172A;
                        --scalar-color-2: #475569;
                        --scalar-color-3: #64748B;
                        --scalar-color-accent: #6D28D9;
                        --scalar-border-color: #E7E2F5;
                        --scalar-button-1: #6D28D9;
                        --scalar-button-1-hover: #5B21B6;
                        --scalar-button-1-color: #FFFFFF;
                        --scalar-link-color: #6D28D9;
                        --scalar-link-color-hover: #4C0B8C;
                        --scalar-color-purple: #6D28D9;
                        --scalar-color-green: #059669;
                        --scalar-color-blue: #2563EB;
                        --scalar-color-orange: #D97706;
                        --scalar-color-red: #E11D48;
                        --scalar-color-query: #0F766E;
                        --scalar-sidebar-background-1: #FBFAFF;
                        --scalar-sidebar-color-1: #0F172A;
                        --scalar-sidebar-color-2: #475569;
                        --scalar-sidebar-border-color: #ECE7F9;
                        --scalar-sidebar-item-hover-background: #F5F3FF;
                        --scalar-sidebar-item-hover-color: #4C0B8C;
                        --scalar-sidebar-item-active-background: #EDE9FE;
                        --scalar-sidebar-color-active: #4C0B8C;
                        --scalar-sidebar-indent-border: #E2E8F0;
                        --scalar-sidebar-indent-border-hover: #C4B5FD;
                        --scalar-sidebar-indent-border-active: #8B5CF6;
                        --scalar-sidebar-search-background: #FFFFFF;
                        --scalar-sidebar-search-color: #64748B;
                        --scalar-sidebar-search-border-color: #E2E8F0;
                        --scalar-scrollbar-color: rgba(109, 40, 217, 0.24);
                        --scalar-scrollbar-color-active: rgba(109, 40, 217, 0.48);
                        --scalar-shadow-1: 0 1px 2px rgba(15, 23, 42, 0.04), 0 4px 16px -8px rgba(76, 11, 140, 0.14);
                        --scalar-shadow-2: 0 18px 40px -18px rgba(76, 11, 140, 0.24), 0 4px 12px -4px rgba(15, 23, 42, 0.08), 0 0 0 0.5px #E7E2F5;
                    }
                    .dark-mode {
                        --scalar-background-1: #0F0A1A;
                        --scalar-background-2: #171025;
                        --scalar-background-3: #221633;
                        --scalar-background-accent: rgba(124, 58, 237, 0.2);
                        --scalar-color-1: #F1EBFF;
                        --scalar-color-2: #B9AAD6;
                        --scalar-color-3: #8B7BA8;
                        --scalar-color-accent: #A78BFA;
                        --scalar-border-color: #2A1D40;
                        --scalar-button-1: #7C3AED;
                        --scalar-button-1-hover: #8B5CF6;
                        --scalar-button-1-color: #FFFFFF;
                        --scalar-link-color: #C4B5FD;
                        --scalar-link-color-hover: #DDD6FE;
                        --scalar-color-purple: #C4B5FD;
                        --scalar-color-green: #34D399;
                        --scalar-color-blue: #60A5FA;
                        --scalar-color-orange: #FBBF24;
                        --scalar-color-red: #FB7185;
                        --scalar-color-query: #5EEAD4;
                        --scalar-sidebar-background-1: #130C21;
                        --scalar-sidebar-color-1: #F1EBFF;
                        --scalar-sidebar-color-2: #B9AAD6;
                        --scalar-sidebar-border-color: #261A3B;
                        --scalar-sidebar-item-hover-background: #1F1432;
                        --scalar-sidebar-item-hover-color: #DDD6FE;
                        --scalar-sidebar-item-active-background: #2A1B45;
                        --scalar-sidebar-color-active: #DDD6FE;
                        --scalar-sidebar-indent-border: #2A1D40;
                        --scalar-sidebar-indent-border-hover: #4C1D95;
                        --scalar-sidebar-indent-border-active: #8B5CF6;
                        --scalar-sidebar-search-background: #1B112C;
                        --scalar-sidebar-search-color: #B9AAD6;
                        --scalar-sidebar-search-border-color: #2A1D40;
                        --scalar-scrollbar-color: rgba(196, 181, 253, 0.28);
                        --scalar-scrollbar-color-active: rgba(196, 181, 253, 0.55);
                        --scalar-shadow-1: 0 1px 2px rgba(0, 0, 0, 0.25), 0 6px 20px -10px rgba(0, 0, 0, 0.55);
                        --scalar-shadow-2: 0 20px 44px -18px rgba(0, 0, 0, 0.7), 0 4px 12px -4px rgba(0, 0, 0, 0.45), 0 0 0 0.5px #2A1D40;
                    }
                    .light-mode ::selection {
                        background: #DDD6FE;
                        color: #240542;
                    }
                    .dark-mode ::selection {
                        background: #4C1D95;
                        color: #F5F3FF;
                    }
                    #nutrilearn-docs .scalar-app {
                        background-color: var(--scalar-background-1);
                        transition: background-color 300ms ease, color 300ms ease;
                    }
                    #nutrilearn-docs .t-doc__sidebar {
                        animation: nutriSidebarIn 480ms var(--nutri-ease) both;
                    }
                    #nutrilearn-docs .scalar-sidebar-items a,
                    #nutrilearn-docs .t-doc__sidebar a {
                        transition: background-color 180ms ease, color 180ms ease, box-shadow 180ms ease, transform 180ms var(--nutri-ease);
                    }
                    #nutrilearn-docs .scalar-sidebar-items a:hover,
                    #nutrilearn-docs .t-doc__sidebar a:hover {
                        transform: translateX(2px);
                    }
                    #nutrilearn-docs .scalar-sidebar-items a:active,
                    #nutrilearn-docs .t-doc__sidebar a:active {
                        transform: scale(0.985);
                    }
                    #nutrilearn-docs .open-api-client-button,
                    #nutrilearn-docs .scalar-button {
                        transition: background-color 180ms ease, color 180ms ease, border-color 180ms ease, box-shadow 180ms ease, transform 180ms var(--nutri-ease), opacity 180ms ease;
                    }
                    #nutrilearn-docs .open-api-client-button:hover,
                    #nutrilearn-docs .scalar-button:hover {
                        transform: translateY(-1px);
                    }
                    #nutrilearn-docs .open-api-client-button:active,
                    #nutrilearn-docs .scalar-button:active {
                        transform: scale(0.98);
                    }
                    #nutrilearn-docs .scalar-card {
                        transition: box-shadow 240ms ease, border-color 240ms ease, background-color 240ms ease;
                    }
                    #nutrilearn-docs .scalar-card:hover {
                        box-shadow: 0 12px 32px -20px rgba(76, 11, 140, 0.28), 0 0 0 0.5px var(--scalar-border-color);
                    }
                    #nutrilearn-docs .scalar-app :focus-visible {
                        outline: 2px solid var(--scalar-color-accent);
                        outline-offset: 2px;
                        border-radius: 6px;
                    }
                    #nutrilearn-docs .custom-scroll {
                        scroll-behavior: smooth;
                    }
                    @keyframes nutriSidebarIn {
                        from { opacity: 0; }
                        to { opacity: 1; }
                    }
                    @media (prefers-reduced-motion: reduce) {
                        #nutrilearn-docs,
                        #nutrilearn-docs *,
                        #nutrilearn-docs *::before,
                        #nutrilearn-docs *::after {
                            animation-duration: 0.001ms !important;
                            animation-iteration-count: 1 !important;
                            scroll-behavior: auto !important;
                            transition-duration: 0.001ms !important;
                        }
                    }
                `,
            });
        })();
    </script>
</body>
</html>
