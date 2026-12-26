<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Nutrilearn — Universitas Yatsi Madani</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Sora:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/driverjs/driver.css') }}?v={{ filemtime(public_path('vendor/driverjs/driver.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/nutrilearn-tour.css') }}?v={{ filemtime(public_path('css/nutrilearn-tour.css')) }}">
    <style>
        :root {
            --ease-out: cubic-bezier(0.23, 1, 0.32, 1);
            --ease-in-out: cubic-bezier(0.77, 0, 0.175, 1);
            --ease-drawer: cubic-bezier(0.32, 0.72, 0, 1);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #F8FAFC;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
        }
        h1, h2, h3, h4, .font-display {
            font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            letter-spacing: -0.015em;
            text-wrap: balance;
        }
        .font-brand { font-family: 'Sora', 'Plus Jakarta Sans', sans-serif; }
        .font-brand-sub { font-family: 'DM Sans', 'Inter', sans-serif; }
        .uym-blue { background-color: #6D28D9; }
        .uym-blue-hover:hover { background-color: #5B21B6; }
        .uym-text-blue { color: #6D28D9; }
        .nutri-solid-blue { background-color: #4C0B8C; }

        .sidebar-depth {
            background-color: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(16px) saturate(160%);
            box-shadow: 6px 0 30px -14px rgba(15, 23, 42, 0.09), 1px 0 0 rgba(226, 232, 240, 0.85);
        }
        .user-card-depth {
            box-shadow: 0 14px 28px -12px rgba(76, 11, 140, 0.45), 0 4px 10px -4px rgba(76, 11, 140, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.28);
            transform-style: preserve-3d;
            will-change: transform;
        }
        .nav-item-depth {
            transition: transform 160ms var(--ease-out), background-color 150ms ease, color 150ms ease;
        }
        .nav-item-depth:hover {
            transform: translateX(2px);
        }
        .nav-item-depth:active {
            transform: scale(0.98);
        }
        .nav-icon-active {
            box-shadow: 0 6px 14px -4px rgba(109, 40, 217, 0.42), inset 0 1px 0 rgba(255, 255, 255, 0.25);
        }
        .depth-surface {
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 8px 24px -12px rgba(15, 23, 42, 0.08);
            transition: transform 220ms var(--ease-out), box-shadow 220ms var(--ease-out);
        }
        .depth-surface:hover {
            box-shadow: 0 2px 4px rgba(15, 23, 42, 0.05), 0 14px 32px -14px rgba(15, 23, 42, 0.12);
        }

        .btn-press {
            transition: transform 160ms var(--ease-out), background-color 160ms ease, color 160ms ease, border-color 160ms ease, opacity 160ms ease;
        }
        .btn-press:active:not(:disabled) {
            transform: scale(0.97);
        }

        .drawer-transition {
            transition: transform 280ms var(--ease-drawer);
        }

        @keyframes panelEnter {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .panel-enter {
            animation: panelEnter 200ms var(--ease-out) both;
        }

        @keyframes chatBubbleIn {
            from { opacity: 0; transform: translateY(8px) scale(0.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .chat-bubble-in {
            animation: chatBubbleIn 220ms var(--ease-out) both;
        }

        @keyframes typingWave {
            0%, 60%, 100% { transform: translateY(0) scale(0.85); opacity: 0.4; }
            30% { transform: translateY(-4px) scale(1.08); opacity: 1; }
        }
        .typing-dot {
            animation: typingWave 1.15s infinite cubic-bezier(0.4, 0, 0.2, 1);
        }
        .typing-dot:nth-child(2) { animation-delay: 0.15s; }
        .typing-dot:nth-child(3) { animation-delay: 0.30s; }

        @keyframes cursorBlink {
            0%, 49% { opacity: 1; }
            50%, 100% { opacity: 0; }
        }
        .typing-cursor {
            display: inline-block;
            width: 2px;
            height: 1em;
            background-color: #6D28D9;
            margin-left: 2px;
            vertical-align: text-bottom;
            animation: cursorBlink 0.7s infinite;
        }

        [x-cloak] { display: none !important; }

        @media (prefers-reduced-motion: reduce) {
            .panel-enter, .chat-bubble-in, .typing-dot, .typing-cursor { animation: none !important; }
            .btn-press, .drawer-transition { transition: none !important; }
        }
    </style>
</head>
<body class="text-slate-800 min-h-screen overflow-x-hidden" x-data="nutrilearnApp()" x-init="init()">

    <div class="min-h-screen flex">

        @include('partials.sidebar')

        <div class="flex-1 min-w-0 flex flex-col">

            @include('partials.header')

            <main class="px-5 lg:px-8 pb-10 space-y-6">
                @include('partials.tabs.menu')
                @include('partials.tabs.scan')
                @include('partials.tabs.chat')
                @include('partials.tabs.logs')
                @include('partials.tabs.feedback')

                @if($user->canAuditMemory())
                    @include('partials.tabs.recap')
                    @include('partials.tabs.memory')
                @endif

                @if($user->isAdmin())
                    @include('partials.tabs.admin')
                @endif
            </main>
        </div>
    </div>

    <div x-show="toast.visible"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-3 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-2 scale-95"
         class="fixed bottom-5 right-5 z-50 max-w-sm bg-white text-slate-800 px-4 py-3 rounded-2xl shadow-lg shadow-slate-900/10 border border-slate-200/90 flex items-center gap-3 text-xs font-semibold"
         style="display: none;">
        <span class="w-2.5 h-2.5 rounded-full shrink-0" :class="toast.type === 'error' ? 'bg-rose-500' : 'bg-[#6D28D9]'"></span>
        <span x-text="toast.message"></span>
    </div>

    @include('partials.modals.full-nutrition')
    @include('partials.modals.student-recap-detail')
    @php
        $resolvedTourConfig = $tourConfig ?? [
            'skipGuidedTour' => false,
            'autoStartIntro' => false,
            'autoStartCompose' => false,
            'role' => $user->role,
        ];
    @endphp
    <script>
        window.__NUTRILEARN_TOUR_CONFIG__ = @json($resolvedTourConfig);
    </script>
    <script src="{{ asset('vendor/driverjs/driver.js.iife.js') }}?v={{ filemtime(public_path('vendor/driverjs/driver.js.iife.js')) }}"></script>
    <script src="{{ asset('js/nutrilearn-tour.js') }}?v={{ filemtime(public_path('js/nutrilearn-tour.js')) }}"></script>
    <script src="{{ asset('js/imt-preview.js') }}?v={{ filemtime(public_path('js/imt-preview.js')) }}"></script>
    @include('partials.scripts')
</body>
</html>
