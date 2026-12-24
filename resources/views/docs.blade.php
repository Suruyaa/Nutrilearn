<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumentasi API — Nutrilearn UYM</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Sora:wght@700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #FFFFFF;
            color: #0F172A;
            -webkit-font-smoothing: antialiased;
        }
        .nutri-topbar {
            position: sticky;
            top: 0;
            z-index: 100;
            height: 60px;
            padding: 0 24px;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(16px) saturate(160%);
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .nutri-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        .nutri-brand img {
            width: 36px;
            height: 36px;
            object-fit: contain;
        }
        .nutri-brand-title {
            font-family: 'Sora', 'Plus Jakarta Sans', sans-serif;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #4C0B8C;
            line-height: 1;
        }
        .nutri-brand-sub {
            font-family: 'DM Sans', 'Inter', sans-serif;
            font-size: 11px;
            font-weight: 500;
            color: #475569;
            margin-top: 3px;
            line-height: 1;
        }
        .nutri-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .nutri-link {
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            text-decoration: none;
            padding: 7px 12px;
            border-radius: 10px;
            transition: background-color 150ms ease, color 150ms ease;
        }
        .nutri-link:hover {
            background: #F1F5F9;
            color: #0F172A;
        }
        .nutri-btn {
            font-size: 13px;
            font-weight: 600;
            color: #FFFFFF;
            background: #6D28D9;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 10px;
            transition: background-color 150ms ease;
        }
        .nutri-btn:hover {
            background: #5B21B6;
        }
        :root {
            --color-primary-500: #6D28D9;
            --color-primary-600: #5B21B6;
            --color-primary-100: #EDE9FE;
            --link-text-color: #6D28D9;
            --link-hover-text-color: #4C0B8C;
            --font-family-base: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            --font-family-headings: 'Plus Jakarta Sans', 'Inter', sans-serif;
        }
        #redoc-container {
            min-height: calc(100vh - 60px);
        }
    </style>
</head>
<body>
    <header class="nutri-topbar">
        <a href="/" class="nutri-brand">
            <img src="{{ asset('images/prodi_gizi_logo.png') }}" alt="Program Studi Gizi Universitas Yatsi Madani">
            <div>
                <div class="nutri-brand-title">NUTRILEARN</div>
                <div class="nutri-brand-sub">Dokumentasi API • Redoc</div>
            </div>
        </a>

        <div class="nutri-actions">
            <a href="/" class="nutri-link">Beranda</a>
            <a href="{{ asset('openapi.yaml') }}" download="nutrilearn-openapi.yaml" class="nutri-link">Unduh OpenAPI</a>
            @auth
                <a href="/menu" class="nutri-btn">Buka Aplikasi</a>
            @else
                <a href="{{ route('login') }}" class="nutri-btn">Masuk</a>
            @endauth
        </div>
    </header>

    <div id="redoc-container">
        <redoc spec-url="{{ asset('openapi.yaml') }}"></redoc>
    </div>

    <script type="module" src="{{ asset('vendor/redoc/redoc.standalone.js') }}"></script>
</body>
</html>
