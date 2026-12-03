<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Nutrilearn — Universitas Yatsi Madani</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Sora:wght@700;800&display=swap" rel="stylesheet">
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
        .uym-blue { background-color: #059669; }
        .uym-blue-hover:hover { background-color: #047857; }
        .uym-text-blue { color: #059669; }
        .nutri-solid-blue { background-color: #2536B8; }

        .sidebar-depth {
            background-color: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(16px) saturate(160%);
            box-shadow: 6px 0 30px -14px rgba(15, 23, 42, 0.09), 1px 0 0 rgba(226, 232, 240, 0.85);
        }
        .user-card-depth {
            box-shadow: 0 14px 28px -12px rgba(5, 150, 105, 0.5), 0 4px 10px -4px rgba(5, 150, 105, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.28);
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
            box-shadow: 0 6px 14px -4px rgba(5, 150, 105, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.25);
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
            background-color: #059669;
            margin-left: 2px;
            vertical-align: text-bottom;
            animation: cursorBlink 0.7s infinite;
        }

        @media (prefers-reduced-motion: reduce) {
            .panel-enter, .chat-bubble-in, .typing-dot, .typing-cursor { animation: none !important; }
            .btn-press, .drawer-transition { transition: none !important; }
        }
    </style>
</head>
<body class="text-slate-800 min-h-screen overflow-x-hidden" x-data="nutrilearnApp()" x-init="init()">

    <div class="min-h-screen flex">

        <!-- Mobile Sidebar Backdrop -->
        <div x-show="sidebarOpen" x-transition.opacity.duration.200ms @click="sidebarOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px] z-40 lg:hidden" style="display: none;"></div>

        <!-- LEFT SIDEBAR (LMS-UYM Base Design + Layered Depth) -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 shrink-0 sidebar-depth flex flex-col drawer-transition">

            <!-- Logo & University Name -->
            <div class="pt-6 pb-4 px-5 flex flex-col items-center text-center relative">
                <button @click="sidebarOpen = false" aria-label="Tutup menu" class="lg:hidden absolute top-4 right-4 p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100">✕</button>
                <img src="{{ asset('images/uym_logo.png') }}" alt="Universitas Yatsi Madani" class="w-16 h-16 object-contain mb-2 drop-shadow-sm">
                <div class="font-brand-sub text-xs font-semibold text-slate-800 tracking-tight">Universitas Yatsi Madani</div>
            </div>

            <!-- Solid Green User Card with Spring 3D Depth Parallax -->
            <div class="px-4 mb-5" style="perspective: 700px;">
                <div data-parallax="7" class="uym-blue user-card-depth rounded-xl p-3 text-white flex items-center gap-3 cursor-default">
                    <div style="transform: translateZ(14px);" class="w-10 h-10 rounded-full bg-white/20 border-2 border-white/60 flex items-center justify-center font-bold text-sm shrink-0">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                    <div style="transform: translateZ(10px);" class="min-w-0 flex-1">
                        <div class="text-xs font-bold uppercase truncate">{{ $user->name }}</div>
                        <div class="text-[11px] text-emerald-50 capitalize">{{ $user->role }}</div>
                    </div>
                </div>
            </div>

            <!-- Vertical Navigation Menu -->
            <nav class="flex-1 px-4 space-y-1.5 overflow-y-auto">
                <button @click="switchTab('menu')" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                        :class="tab === 'menu' ? 'uym-text-blue font-semibold bg-emerald-50/60' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                          :class="tab === 'menu' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    </span>
                    <span>Menu Composer</span>
                </button>

                <button @click="switchTab('scan')" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                        :class="tab === 'scan' ? 'uym-text-blue font-semibold bg-emerald-50/60' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                          :class="tab === 'scan' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    <span>Scan Makanan</span>
                </button>

                <button @click="switchTab('chat')" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                        :class="tab === 'chat' ? 'uym-text-blue font-semibold bg-emerald-50/60' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                          :class="tab === 'chat' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                    </span>
                    <span>Chatbot Gizi</span>
                </button>

                <button @click="switchTab('logs')" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                        :class="tab === 'logs' ? 'uym-text-blue font-semibold bg-emerald-50/60' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                          :class="tab === 'logs' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </span>
                    <span>Riwayat Log</span>
                </button>

                @if($user->canAuditMemory())
                    <div class="pt-3 mt-3 border-t border-slate-100">
                        <div class="px-2 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Dosen & Audit</div>
                        <button @click="switchTab('recap')" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                                :class="tab === 'recap' ? 'uym-text-blue font-semibold bg-emerald-50/60' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                                  :class="tab === 'recap' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            </span>
                            <span>Rekap Mahasiswa</span>
                        </button>

                        <button @click="switchTab('memory')" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                                :class="tab === 'memory' ? 'uym-text-blue font-semibold bg-emerald-50/60' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                                  :class="tab === 'memory' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                            <span>Audit Memori</span>
                        </button>
                    </div>
                @endif

                @if($user->isAdmin())
                    <div class="pt-2">
                        <button @click="switchTab('admin')" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm transition"
                                :class="tab === 'admin' ? 'uym-text-blue font-semibold' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                                  :class="tab === 'admin' ? 'uym-blue text-white shadow-sm' : 'text-slate-500'">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </span>
                            <span>Manajemen Akun</span>
                        </button>
                    </div>
                @endif
            </nav>

            <!-- Bottom Logout -->
            <div class="p-4 border-t border-slate-100">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm font-medium text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition">
                        <span class="w-8 h-8 rounded-lg flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- MAIN WORKSPACE -->
        <div class="flex-1 min-w-0 flex flex-col">

            <!-- Top Greeting Bar (LMS-UYM Style) -->
            <header class="px-5 lg:px-8 pt-6 pb-4 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-xl bg-white border border-slate-200 text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 leading-tight">Hi, {{ $user->name }} 👋</h1>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Selamat Datang di Nutrilearn UYM</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
                    <div class="flex items-center gap-2 bg-white border border-slate-200 rounded-xl px-3 py-2 shadow-sm w-full sm:w-auto">
                        <label class="text-xs font-medium text-slate-500 shrink-0">Profil AKG:</label>
                        <select x-model="selectedAkgId" @change="saveAkgAndRecalculate()" class="text-xs font-semibold text-slate-800 bg-transparent focus:outline-none min-w-0 flex-1 max-w-full truncate">
                            <template x-for="a in akgList" :key="a.id">
                                <option :value="a.id" x-text="`${a.kategori} (${a.kelompok_umur}) - ${a.energi_kkal} kkal`"></option>
                            </template>
                        </select>
                    </div>
                    <div class="hidden sm:block text-right">
                        <div class="text-xs font-bold uym-text-blue leading-none">Nutrilearn</div>
                        <div class="text-[11px] text-slate-400 mt-0.5" x-text="clockText"></div>
                    </div>
                </div>
            </header>

            <main class="px-5 lg:px-8 pb-10 flex-1">

                <!-- TAB 1: MENU COMPOSER -->
                <section x-show="tab === 'menu'" class="space-y-6 panel-enter">
                    <!-- 4 LMS-Style Summary Metric Cards -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 sm:p-4 shadow-sm flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs text-slate-500 font-medium">Energi</div>
                                <div class="text-lg sm:text-xl font-bold text-slate-900 mt-1 truncate" x-text="calcResult ? `${calcResult.totals.energi_kkal}` : '0'"></div>
                                <div class="text-[11px] text-slate-400 truncate" x-text="calcResult?.akg_evaluation ? `${calcResult.akg_evaluation.percentages.energi_kkal}% AKG` : 'kkal'"></div>
                            </div>
                            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-sky-500 text-white flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex items-center justify-between">
                            <div>
                                <div class="text-xs text-slate-500 font-medium">Natrium (Na)</div>
                                <div class="text-xl font-bold text-slate-900 mt-1" x-text="calcResult ? `${calcResult.totals.natrium_mg}` : '0'"></div>
                                <div class="text-[11px] text-rose-500 font-medium" x-text="calcResult?.akg_evaluation ? `${calcResult.akg_evaluation.percentages.natrium_mg}% AKG` : 'mg'"></div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex items-center justify-between">
                            <div>
                                <div class="text-xs text-slate-500 font-medium">Protein</div>
                                <div class="text-xl font-bold text-slate-900 mt-1" x-text="calcResult ? `${calcResult.totals.protein_total_g}g` : '0g'"></div>
                                <div class="text-[11px] text-slate-400" x-text="calcResult ? `L ${calcResult.totals.lemak_g}g • KH ${calcResult.totals.karbohidrat_g}g` : 'Makronutrien'"></div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex items-center justify-between">
                            <div>
                                <div class="text-xs text-slate-500 font-medium">Kalium & Na:K</div>
                                <div class="text-xl font-bold text-slate-900 mt-1" x-text="calcResult ? `${calcResult.totals.kalium_mg}` : '0'"></div>
                                <div class="text-[11px] text-amber-600 font-medium" x-text="calcResult ? `Rasio Na:K ${calcResult.na_k_ratio ?? '-'}` : 'mg'"></div>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-amber-400 text-white flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <div class="lg:col-span-7 space-y-5">
                            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                                <h2 class="font-bold text-slate-900 mb-3">Cari Bahan Makanan</h2>
                                <div class="relative">
                                    <input type="text" x-model="searchQuery" @input.debounce.180ms="searchFoods()" placeholder="Ketik min. 2 huruf, mis. nasi, sate sapi, tempe..." class="w-full border border-slate-200 rounded-xl px-4 py-2.5 pr-10 text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                                    <div x-show="searchingFoods" class="absolute right-3 top-1/2 -translate-y-1/2" style="display: none;">
                                        <svg class="animate-spin h-4 w-4 text-emerald-600" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                                    </div>
                                </div>

                                <div class="mt-3 divide-y divide-slate-100 max-h-64 overflow-y-auto" x-show="searchResults.length > 0">
                                    <template x-for="f in searchResults" :key="f.kode_pangan">
                                        <div class="py-2.5 flex items-center justify-between gap-2 text-sm">
                                            <div class="min-w-0 flex-1">
                                                <div class="font-semibold text-slate-800" x-text="f.nama_pangan"></div>
                                                <div class="text-xs text-slate-500 mt-0.5" x-text="`${f.energi_kkal} kkal • P ${f.protein_total_g}g • L ${f.lemak_g}g • KH ${f.karbohidrat_g}g • Na ${f.natrium_mg}mg`"></div>
                                            </div>
                                            <button @click="addFoodToMenu(f)" class="shrink-0 px-3 py-1.5 uym-blue uym-blue-hover text-white rounded-lg text-xs font-semibold btn-press">+ Tambah</button>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                    <h2 class="font-bold text-slate-900">Daftar Komposisi Menu</h2>
                                    <div class="flex items-center gap-2">
                                        <select x-model="mealType" class="text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 bg-slate-50">
                                            <option value="pagi">Sarapan</option>
                                            <option value="siang">Makan Siang</option>
                                            <option value="malam">Makan Malam</option>
                                            <option value="selingan">Selingan</option>
                                        </select>
                                        <button @click="saveMealLog()" :disabled="menuItems.length === 0" class="px-3.5 py-1.5 uym-blue uym-blue-hover disabled:opacity-40 text-white rounded-lg text-xs font-semibold btn-press">Simpan Log</button>
                                    </div>
                                </div>

                                <template x-if="menuItems.length === 0">
                                    <p class="text-sm text-slate-400 text-center py-8">Belum ada bahan makanan dipilih. Cari bahan di atas atau gunakan fitur Scan Makanan.</p>
                                </template>

                                <div class="space-y-2">
                                    <template x-for="(item, idx) in menuItems" :key="item.uid">
                                        <div class="flex items-center justify-between gap-3 p-3 bg-slate-50 rounded-xl border border-slate-200/70">
                                            <div class="min-w-0">
                                                <div class="text-sm font-semibold text-slate-800 truncate" x-text="item.nama_pangan"></div>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <input type="number" min="1" max="3000" step="5" x-model.number="item.berat_g" @input.debounce.250ms="recalculateMenu()" class="w-20 border border-slate-300 rounded-lg px-2 py-1 text-sm text-right bg-white">
                                                <span class="text-xs text-slate-500">gram</span>
                                                <button @click="removeMenuItem(idx)" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-2 py-1">✕</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-5 space-y-5">
                            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                                <h2 class="font-bold text-slate-900 mb-4">Rincian Zat Gizi Mikro</h2>

                                <template x-if="!calcResult">
                                    <p class="text-sm text-slate-400 py-8 text-center">Tambahkan minimal 1 bahan makanan untuk melihat rincian gizi dan peringatan klinis.</p>
                                </template>

                                <template x-if="calcResult">
                                    <div class="space-y-4">
                                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                                            <div><span class="text-slate-500 block">Serat</span><strong class="text-slate-800" x-text="`${calcResult.totals.serat_g} g`"></strong></div>
                                            <div><span class="text-slate-500 block">Kalsium</span><strong class="text-slate-800" x-text="`${calcResult.totals.kalsium_mg} mg`"></strong></div>
                                            <div><span class="text-slate-500 block">Besi (Fe)</span><strong class="text-slate-800" x-text="`${calcResult.totals.besi_mg} mg`"></strong></div>
                                            <div><span class="text-slate-500 block">Magnesium</span><strong class="text-slate-800" x-text="`${calcResult.totals.magnesium_mg} mg`"></strong></div>
                                            <div><span class="text-slate-500 block">Seng (Zn)</span><strong class="text-slate-800" x-text="`${calcResult.totals.seng_mg} mg`"></strong></div>
                                            <div><span class="text-slate-500 block">Vit C</span><strong class="text-slate-800" x-text="`${calcResult.totals.vit_c_mg} mg`"></strong></div>
                                            <div><span class="text-slate-500 block">Folat</span><strong class="text-slate-800" x-text="`${calcResult.totals.folat_mcg} mcg`"></strong></div>
                                            <div><span class="text-slate-500 block">Vit B12</span><strong class="text-slate-800" x-text="`${calcResult.totals.vit_b12_mcg} mcg`"></strong></div>
                                            <div><span class="text-slate-500 block">Vit A</span><strong class="text-slate-800" x-text="`${calcResult.totals.vit_a_mcg} mcg`"></strong></div>
                                        </div>

                                        <template x-if="calcResult.warnings && calcResult.warnings.length > 0">
                                            <div class="space-y-2">
                                                <div class="text-xs font-bold text-amber-800 uppercase tracking-wide">Peringatan Klinis</div>
                                                <template x-for="w in calcResult.warnings" :key="w">
                                                    <div class="text-xs p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900" x-text="w"></div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- TAB 2: SCAN MAKANAN -->
                <section x-show="tab === 'scan'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 panel-enter" style="display: none;">
                    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
                        <h2 class="font-bold text-slate-900">Scan Foto Makanan</h2>
                        <p class="text-xs text-slate-500">Unggah atau ambil foto makanan untuk mendeteksi bahan penyusun dan menghitung kandungan gizinya.</p>

                        <input type="file" accept="image/*" capture="environment" @change="handleImageSelect($event)" class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">

                        <template x-if="scanPreviewUrl">
                            <img :src="scanPreviewUrl" class="w-full max-h-64 object-cover rounded-xl border border-slate-200">
                        </template>

                        <button @click="submitScan()" :disabled="!scanFile || scanning" class="w-full py-2.5 uym-blue uym-blue-hover disabled:opacity-40 text-white rounded-xl text-sm font-semibold btn-press">
                            <span x-show="!scanning">Analisis Foto</span>
                            <span x-show="scanning">Menganalisis gambar...</span>
                        </button>

                        <template x-if="scanError">
                            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800" x-text="scanError"></div>
                        </template>
                    </div>

                    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
                        <h2 class="font-bold text-slate-900">Konfirmasi Bahan & Porsi</h2>

                        <template x-if="!scanResult">
                            <p class="text-sm text-slate-400 py-10 text-center">Unggah foto makanan di sebelah kiri untuk melihat komponen bahan penyusunnya.</p>
                        </template>

                        <template x-if="scanResult">
                            <div class="space-y-4">
                                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-100">
                                    <div class="font-bold uym-text-blue" x-text="scanResult.dish_name"></div>
                                    <div class="text-xs text-slate-600 mt-0.5" x-text="scanResult.visual_description"></div>
                                    <div class="text-xs text-amber-800 mt-1" x-show="scanResult.hidden_seasoning_notes" x-text="'Catatan bumbu: ' + scanResult.hidden_seasoning_notes"></div>
                                </div>

                                <div class="space-y-2">
                                    <template x-for="(ing, i) in scanResult.ingredients" :key="i">
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <div class="text-sm font-semibold text-slate-800" x-text="ing.detected_name"></div>
                                                <div class="text-xs text-emerald-700" x-text="ing.matched_nama_pangan ? `Cocok: ${ing.matched_nama_pangan}` : 'Belum cocok otomatis'"></div>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <input type="number" x-model.number="ing.estimated_gram" class="w-20 border border-slate-300 rounded-lg px-2 py-1 text-sm text-right bg-white">
                                                <span class="text-xs text-slate-500">g</span>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <button @click="confirmAndSendToMenu()" class="px-4 py-2.5 uym-blue uym-blue-hover text-white rounded-xl text-sm font-semibold btn-press">Konfirmasi & Hitung Gizi</button>
                            </div>
                        </template>
                    </div>
                </section>

                <!-- TAB 3: CHATBOT GIZI (Full-width & Viewport-fitted Layered Depth) -->
                <section x-show="tab === 'chat'" class="w-full panel-enter" style="display: none;">
                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-900/5 overflow-hidden flex flex-col h-[calc(100vh-148px)] min-h-[520px]">
                        <!-- Elevated Chat Header (Solid Green) -->
                        <div class="px-6 py-4 uym-blue text-white flex items-center gap-3 shadow-md shrink-0">
                            <div class="relative w-9 h-9 rounded-2xl bg-white/15 backdrop-blur border border-white/25 flex items-center justify-center shadow-inner">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-300 ring-2 ring-[#059669]"></span>
                            </div>
                            <h2 class="font-bold text-base leading-tight">Asisten Gizi</h2>
                        </div>

                        <!-- Chat Messages Well with Subtle Inset Depth -->
                        <div x-ref="chatScroll" class="flex-1 min-h-0 overflow-y-auto p-6 space-y-4 bg-slate-50/90 shadow-inner">
                            <template x-for="(m, idx) in chatMessages" :key="idx">
                                <div class="flex items-end gap-2.5 chat-bubble-in" :class="m.role === 'user' ? 'justify-end' : 'justify-start'">
                                    <template x-if="m.role === 'assistant'">
                                        <div class="w-8 h-8 rounded-xl uym-blue text-white flex items-center justify-center text-xs font-bold shadow-md shadow-blue-900/20 shrink-0">N</div>
                                    </template>

                                    <div class="max-w-[82%] sm:max-w-xl">
                                        <div :class="m.role === 'user'
                                                ? 'uym-blue text-white rounded-2xl rounded-br-sm shadow-md shadow-blue-900/20'
                                                : 'bg-white text-slate-800 rounded-2xl rounded-bl-sm border border-slate-200/90 shadow-sm'"
                                             class="px-4 py-3 text-sm leading-relaxed">
                                            <span x-html="formatChatText(m.content)"></span><span x-show="m.streaming" class="typing-cursor"></span>
                                        </div>
                                        <template x-if="!m.streaming && m.citations && m.citations.length > 0">
                                            <div class="mt-1.5 flex flex-wrap gap-1.5 chat-bubble-in">
                                                <template x-for="c in m.citations" :key="c">
                                                    <span class="text-[11px] px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600 shadow-2xs" x-text="c"></span>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <!-- Smooth Replying / Typing Indicator -->
                            <div x-show="chatLoading"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 translate-y-1"
                                 class="flex items-end gap-2.5" style="display: none;">
                                <div class="w-8 h-8 rounded-xl uym-blue text-white flex items-center justify-center text-xs font-bold shadow-md shadow-blue-900/20 shrink-0 animate-pulse">N</div>
                                <div class="bg-white border border-emerald-100 ring-1 ring-emerald-500/10 rounded-2xl rounded-bl-sm px-4 py-3 shadow-sm flex items-center gap-3">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-[#059669] typing-dot"></span>
                                        <span class="w-2 h-2 rounded-full bg-[#2536B8] typing-dot"></span>
                                        <span class="w-2 h-2 rounded-full bg-[#059669] typing-dot"></span>
                                    </div>
                                    <span class="text-xs text-slate-500 font-medium">Asisten Gizi sedang mengetik...</span>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Nutrition Prompts + Elevated Input Bar -->
                        <div class="p-4 bg-white border-t border-slate-200/80 space-y-3">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="quickChat('Berapa kandungan natrium dan protein pada sate sapi?')" class="text-xs px-3 py-1.5 rounded-full bg-slate-100 hover:bg-emerald-50 hover:text-emerald-700 text-slate-600 font-medium btn-press border border-transparent hover:border-emerald-200">Natrium sate sapi?</button>
                                <button type="button" @click="quickChat('Apa bahan makanan penukar rendah natrium untuk bihun?')" class="text-xs px-3 py-1.5 rounded-full bg-slate-100 hover:bg-emerald-50 hover:text-emerald-700 text-slate-600 font-medium btn-press border border-transparent hover:border-emerald-200">Penukar rendah natrium</button>
                                <button type="button" @click="quickChat('Berapa batas AKG natrium dan energi harian sesuai profil saya?')" class="text-xs px-3 py-1.5 rounded-full bg-slate-100 hover:bg-emerald-50 hover:text-emerald-700 text-slate-600 font-medium btn-press border border-transparent hover:border-emerald-200">Cek batas AKG saya</button>
                            </div>

                            <form @submit.prevent="sendChat()" class="flex gap-2">
                                <input type="text" x-model="chatInput" placeholder="Tulis pertanyaan seputar gizi..." class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm bg-slate-50 shadow-inner focus:bg-white focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                                <button type="submit" :disabled="chatLoading || !chatInput.trim()" class="px-5 py-3 uym-blue uym-blue-hover disabled:opacity-40 text-white rounded-2xl text-sm font-semibold shadow-md shadow-emerald-900/20 btn-press shrink-0">Kirim</button>
                            </form>
                        </div>
                    </div>
                </section>

                <!-- TAB 4: RIWAYAT LOG -->
                <section x-show="tab === 'logs'" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm panel-enter" style="display: none;">
                    <h2 class="font-bold text-slate-900 mb-4">Riwayat Log Makan Saya</h2>
                    <template x-if="myLogs.length === 0">
                        <p class="text-sm text-slate-400 text-center py-8">Belum ada log makan tersimpan.</p>
                    </template>
                    <div class="space-y-3">
                        <template x-for="log in myLogs" :key="log.id">
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-wrap items-center justify-between gap-2 text-sm">
                                <div>
                                    <div class="font-semibold text-slate-800" x-text="log.dish_name"></div>
                                    <div class="text-xs text-slate-500 capitalize" x-text="`${log.log_date} • ${log.meal_type} • ${log.items.length} bahan`"></div>
                                </div>
                                <div class="text-xs font-semibold uym-text-blue" x-text="`${Math.round(log.items.reduce((s,i)=>s+Number(i.energi_kkal),0))} kkal • Na ${Math.round(log.items.reduce((s,i)=>s+Number(i.natrium_mg),0))} mg`"></div>
                            </div>
                        </template>
                    </div>
                </section>

                @if($user->canAuditMemory())
                <!-- TAB 5: REKAP MAHASISWA -->
                <section x-show="tab === 'recap'" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm" style="display: none;">
                    <h2 class="font-bold text-slate-900 mb-1">Rekap Asupan Mahasiswa Gizi</h2>
                    <p class="text-xs text-slate-500 mb-4">Ringkasan log makan yang dicatat oleh mahasiswa.</p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-y border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3">NIM</th>
                                    <th class="py-2.5 px-3">Nama</th>
                                    <th class="py-2.5 px-3">Jumlah Log</th>
                                    <th class="py-2.5 px-3">Total Energi</th>
                                    <th class="py-2.5 px-3">Total Protein</th>
                                    <th class="py-2.5 px-3">Total Natrium</th>
                                    <th class="py-2.5 px-3">Log Terakhir</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="s in recapStudents" :key="s.id">
                                    <tr>
                                        <td class="py-2.5 px-3 font-mono text-xs" x-text="s.username || '-'"></td>
                                        <td class="py-2.5 px-3 font-semibold text-slate-800" x-text="s.name"></td>
                                        <td class="py-2.5 px-3" x-text="s.total_logs"></td>
                                        <td class="py-2.5 px-3" x-text="`${s.total_energi_kkal} kkal`"></td>
                                        <td class="py-2.5 px-3" x-text="`${s.total_protein_g} g`"></td>
                                        <td class="py-2.5 px-3 text-rose-600 font-medium" x-text="`${s.total_natrium_mg} mg`"></td>
                                        <td class="py-2.5 px-3 text-xs text-slate-500" x-text="s.last_log_date || '-'"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- TAB 6: AUDIT MEMORI -->
                <section x-show="tab === 'memory'" class="space-y-4" style="display: none;">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="font-bold text-slate-900">Audit Makanan Tersimpan</h2>
                            <p class="text-xs text-slate-500">Tinjau atau hapus data makanan hasil konfirmasi pengguna.</p>
                        </div>
                        <button @click="runLearningNow()" class="px-4 py-2 uym-blue uym-blue-hover text-white rounded-xl text-xs font-semibold transition">Proses Antrean</button>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                            <h3 class="font-bold text-sm text-slate-800 mb-3">Hidangan Tersimpan</h3>
                            <template x-if="memoryData.verified_dishes.length === 0">
                                <p class="text-xs text-slate-400 py-6 text-center">Belum ada hidangan tersimpan.</p>
                            </template>
                            <div class="space-y-2">
                                <template x-for="d in memoryData.verified_dishes" :key="d.id">
                                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/70 text-xs flex items-start justify-between gap-2">
                                        <div>
                                            <div class="font-semibold text-slate-800" x-text="`${d.dish_name} (${d.verified_count}x)`"></div>
                                            <div class="text-slate-500 mt-0.5" x-text="d.audit_note"></div>
                                        </div>
                                        <button @click="deleteMemory(d.id)" class="text-rose-600 hover:text-rose-800 font-semibold shrink-0">Hapus</button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                            <h3 class="font-bold text-sm text-slate-800 mb-3">Antrean Pemrosesan</h3>
                            <template x-if="memoryData.learning_queue.length === 0">
                                <p class="text-xs text-slate-400 py-6 text-center">Antrean kosong.</p>
                            </template>
                            <div class="space-y-2">
                                <template x-for="q in memoryData.learning_queue" :key="q.id">
                                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/70 text-xs">
                                        <div class="flex justify-between font-semibold text-slate-800">
                                            <span x-text="q.dish_name"></span>
                                            <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700" x-text="q.status"></span>
                                        </div>
                                        <div class="text-slate-500 mt-1" x-text="q.audit_note || 'Menunggu pemrosesan...'"></div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </section>
                @endif

                @if($user->isAdmin())
                <!-- TAB 7: MANAJEMEN AKUN -->
                <section x-show="tab === 'admin'" class="space-y-5" style="display: none;">
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                        <h2 class="font-bold text-slate-900 mb-1">Daftarkan Email Dosen / Admin</h2>
                        <p class="text-xs text-slate-500 mb-4">Pre-register email kampus agar saat login pertama kali lewat Google langsung mendapatkan peran yang sesuai.</p>
                        <form @submit.prevent="addCampusUser()" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Nama</label>
                                <input type="text" x-model="newUser.name" required placeholder="Nama Dosen" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-600 focus:outline-none">
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Email Kampus</label>
                                <input type="email" x-model="newUser.email" required placeholder="nama@uym.ac.id" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-600 focus:outline-none">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Peran</label>
                                <select x-model="newUser.role" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm bg-slate-50 focus:bg-white">
                                    <option value="dosen">Dosen</option>
                                    <option value="admin">Admin</option>
                                    <option value="mahasiswa">Mahasiswa</option>
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <button type="submit" class="w-full py-2 px-4 uym-blue uym-blue-hover text-white rounded-xl text-sm font-semibold transition">+ Daftarkan Email</button>
                            </div>
                        </form>
                        <template x-if="newUserMsg">
                            <p class="text-xs mt-2" :class="newUserError ? 'text-rose-600' : 'text-emerald-700'" x-text="newUserMsg"></p>
                        </template>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <h2 class="font-bold text-slate-900 mb-1">Manajemen Akun & Pemakaian Harian</h2>
                    <p class="text-xs text-slate-500 mb-4">Kelola peran pengguna (Mahasiswa, Dosen, Admin) dan pantau kuota harian.</p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-y border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3">NIM/NIDN</th>
                                    <th class="py-2.5 px-3">Nama & Email</th>
                                    <th class="py-2.5 px-3">Scan / Chat Hari Ini</th>
                                    <th class="py-2.5 px-3">Peran</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="u in adminUsers" :key="u.id">
                                    <tr>
                                        <td class="py-2.5 px-3 font-mono text-xs" x-text="u.username || '-'"></td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-semibold text-slate-800" x-text="u.name"></div>
                                            <div class="text-xs text-slate-500" x-text="u.email"></div>
                                        </td>
                                        <td class="py-2.5 px-3 text-xs" x-text="`${u.scan_today} scan • ${u.chat_today} chat`"></td>
                                        <td class="py-2.5 px-3">
                                            <select :value="u.role" @change="changeUserRole(u.id, $event.target.value)" class="text-xs border border-slate-300 rounded-lg px-2 py-1 bg-white">
                                                <option value="mahasiswa">Mahasiswa</option>
                                                <option value="dosen">Dosen</option>
                                                <option value="admin">Admin</option>
                                            </select>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    </div>
                </section>
                @endif

            </main>
        </div>
    </div>

    <!-- Sonner-style Smooth Toast (replaces jarring browser alert) -->
    <div x-show="toast.visible"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-3 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-2 scale-95"
         class="fixed bottom-5 right-5 z-50 max-w-sm bg-slate-900 text-white px-4 py-3 rounded-2xl shadow-xl shadow-slate-900/20 border border-slate-700/60 flex items-center gap-3 text-xs font-medium"
         style="display: none;">
        <span class="w-2 h-2 rounded-full shrink-0" :class="toast.type === 'error' ? 'bg-rose-400' : 'bg-emerald-400'"></span>
        <span x-text="toast.message"></span>
    </div>

    <script>
        function nutrilearnApp() {
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const initialAkgId = @json($user->akg_standard_id);
            const initialTab = @json($initialTab ?? 'menu');
            const tabRoutes = {
                menu: '/menu',
                scan: '/scan',
                chat: '/chatbot',
                logs: '/riwayat',
                recap: '/rekap',
                memory: '/audit',
                admin: '/akun',
            };
            const pathToTab = Object.fromEntries(Object.entries(tabRoutes).map(([k, v]) => [v, k]));

            return {
                sidebarOpen: false,
                clockText: '',
                tab: initialTab,
                toast: { visible: false, message: '', type: 'success', timer: null },
                akgList: [],
                selectedAkgId: initialAkgId,
                searchQuery: '',
                searchResults: [],
                searchingFoods: false,
                searchAbortCtrl: null,
                searchCache: {},
                mealType: 'siang',
                menuItems: [],
                calcResult: null,
                calcRequestId: 0,
                myLogs: [],

                scanFile: null,
                scanPreviewUrl: null,
                scanning: false,
                scanError: null,
                scanResult: null,

                chatInput: '',
                chatLoading: false,
                chatMessages: [
                    {
                        role: 'assistant',
                        content: 'Halo, {{ $user->name }}! 👋 Ada yang ingin ditanyakan seputar gizi atau menu hari ini?',
                        citations: [],
                    },
                ],

                recapStudents: [],
                memoryData: { verified_dishes: [], learning_queue: [] },
                adminUsers: [],
                newUser: { name: '', email: '', role: 'dosen' },
                newUserMsg: '',
                newUserError: false,

                async init() {
                    this.updateClock();
                    setInterval(() => this.updateClock(), 1000);

                    window.addEventListener('popstate', () => {
                        const mapped = pathToTab[window.location.pathname] || 'menu';
                        this.switchTab(mapped, false);
                    });

                    const res = await fetch('/api/akg');
                    this.akgList = await res.json();
                    if (!this.selectedAkgId) {
                        const def = this.akgList.find(a => a.kategori === 'Laki-laki' && a.kelompok_umur.includes('19 - 29'));
                        this.selectedAkgId = def ? def.id : (this.akgList[0]?.id ?? null);
                    }
                    this.loadTabData(this.tab);
                },

                switchTab(name, push = true) {
                    this.tab = name;
                    this.sidebarOpen = false;
                    if (push && tabRoutes[name] && window.location.pathname !== tabRoutes[name]) {
                        window.history.pushState({ tab: name }, '', tabRoutes[name]);
                    }
                    this.loadTabData(name);
                },

                loadTabData(name) {
                    if (name === 'logs') this.loadMyLogs();
                    if (name === 'recap') this.loadRecap();
                    if (name === 'memory') this.loadMemory();
                    if (name === 'admin') this.loadAdminUsers();
                },

                updateClock() {
                    const now = new Date();
                    this.clockText = now.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
                        + ', ' + now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
                },

                async saveAkgAndRecalculate() {
                    if (this.selectedAkgId) {
                        await fetch('/api/profile/akg', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            body: JSON.stringify({ akg_standard_id: this.selectedAkgId }),
                        });
                    }
                    await this.recalculateMenu();
                },

                async searchFoods() {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (q.length < 2) {
                        if (this.searchAbortCtrl) this.searchAbortCtrl.abort();
                        this.searchingFoods = false;
                        this.searchResults = [];
                        return;
                    }
                    if (this.searchCache[q]) {
                        this.searchResults = this.searchCache[q];
                        return;
                    }
                    if (this.searchAbortCtrl) this.searchAbortCtrl.abort();
                    this.searchAbortCtrl = new AbortController();
                    this.searchingFoods = true;
                    try {
                        const res = await fetch(`/api/foods/search?q=${encodeURIComponent(q)}`, {
                            signal: this.searchAbortCtrl.signal,
                        });
                        const data = await res.json();
                        this.searchResults = data.tkpi || [];
                        this.searchCache[q] = this.searchResults;
                    } catch (e) {
                        if (e.name !== 'AbortError') console.error(e);
                    } finally {
                        this.searchingFoods = false;
                    }
                },

                addFoodToMenu(f) {
                    this.menuItems.push({
                        uid: Date.now() + Math.random(),
                        kode_pangan: f.kode_pangan,
                        nama_pangan: f.nama_pangan,
                        berat_g: 100,
                    });
                    this.recalculateMenu();
                },

                removeMenuItem(idx) {
                    this.menuItems.splice(idx, 1);
                    this.recalculateMenu();
                },

                async recalculateMenu() {
                    const reqId = ++this.calcRequestId;
                    if (this.menuItems.length === 0) {
                        this.calcResult = null;
                        return;
                    }
                    const res = await fetch('/api/menu/calculate', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({ akg_standard_id: this.selectedAkgId, items: this.menuItems }),
                    });
                    const data = await res.json();
                    if (reqId !== this.calcRequestId) return;
                    this.calcResult = data;
                },

                showToast(message, type = 'success') {
                    clearTimeout(this.toast.timer);
                    this.toast.message = message;
                    this.toast.type = type;
                    this.toast.visible = true;
                    this.toast.timer = setTimeout(() => { this.toast.visible = false; }, 3200);
                },

                async saveMealLog() {
                    const res = await fetch('/api/menu/save', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({
                            meal_type: this.mealType,
                            dish_name: this.menuItems.map(i => i.nama_pangan).slice(0, 2).join(' + '),
                            akg_standard_id: this.selectedAkgId,
                            items: this.menuItems,
                        }),
                    });
                    const data = await res.json();
                    if (data.saved) this.showToast('Log menu berhasil disimpan!');
                },

                async loadMyLogs() {
                    const res = await fetch('/api/menu/logs');
                    this.myLogs = await res.json();
                },

                handleImageSelect(e) {
                    this.scanFile = e.target.files[0] || null;
                    this.scanError = null;
                    this.scanResult = null;
                    if (this.scanFile) this.scanPreviewUrl = URL.createObjectURL(this.scanFile);
                },

                async submitScan() {
                    if (!this.scanFile) return;
                    this.scanning = true;
                    this.scanError = null;
                    const form = new FormData();
                    form.append('image', this.scanFile);
                    try {
                        const res = await fetch('/api/scan', {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            body: form,
                        });
                        const data = await res.json();
                        if (!res.ok || data.error) {
                            this.scanError = data.error || 'Gagal memindai foto.';
                        } else {
                            this.scanResult = data;
                        }
                    } finally {
                        this.scanning = false;
                    }
                },

                async confirmAndSendToMenu() {
                    if (!this.scanResult) return;
                    const validItems = (this.scanResult.ingredients || [])
                        .filter(i => i.matched_kode_pangan)
                        .map(i => ({
                            uid: Date.now() + Math.random(),
                            kode_pangan: i.matched_kode_pangan,
                            nama_pangan: i.matched_nama_pangan,
                            berat_g: i.estimated_gram || 100,
                            urt_label: i.urt || null,
                        }));
                    if (validItems.length === 0) {
                        this.showToast('Tidak ada bahan yang cocok.', 'error');
                        return;
                    }
                    const res = await fetch('/api/scan/confirm', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({
                            dish_name: this.scanResult.dish_name,
                            visual_description: this.scanResult.visual_description,
                            image_path: this.scanResult.image_path,
                            akg_standard_id: this.selectedAkgId,
                            items: validItems,
                        }),
                    });
                    const data = await res.json();
                    this.menuItems = validItems;
                    this.calcResult = data.calculation;
                    this.switchTab('menu');
                },

                formatChatText(text) {
                    if (!text) return '';
                    const escaped = String(text)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;');
                    return escaped
                        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                        .replace(/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/g, '<em>$1</em>')
                        .replace(/^\* (.+)$/gm, '• $1')
                        .replace(/\n/g, '<br>');
                },

                scrollChatToBottom() {
                    this.$nextTick(() => {
                        if (this.$refs.chatScroll) {
                            this.$refs.chatScroll.scrollTo({
                                top: this.$refs.chatScroll.scrollHeight,
                                behavior: 'smooth',
                            });
                        }
                    });
                },

                quickChat(prompt) {
                    this.chatInput = prompt;
                    this.sendChat();
                },

                async revealAssistantReply(fullText, citations) {
                    const msg = { role: 'assistant', content: '', citations: citations || [], streaming: true };
                    this.chatMessages.push(msg);
                    const idx = this.chatMessages.length - 1;
                    const tokens = String(fullText).split(/(\s+)/);
                    const step = tokens.length > 120 ? 4 : 2;
                    for (let i = 0; i < tokens.length; i += step) {
                        this.chatMessages[idx].content += tokens.slice(i, i + step).join('');
                        this.scrollChatToBottom();
                        await new Promise(r => setTimeout(r, 18));
                    }
                    this.chatMessages[idx].streaming = false;
                    this.scrollChatToBottom();
                },

                async sendChat() {
                    const text = this.chatInput.trim();
                    if (!text || this.chatLoading) return;
                    this.chatMessages.push({ role: 'user', content: text, streaming: false });
                    this.chatInput = '';
                    this.chatLoading = true;
                    this.scrollChatToBottom();
                    try {
                        const res = await fetch('/api/chat', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            body: JSON.stringify({ message: text, akg_standard_id: this.selectedAkgId }),
                        });
                        const data = await res.json();
                        this.chatLoading = false;
                        await this.revealAssistantReply(
                            data.reply || data.error || 'Terjadi kesalahan.',
                            data.citations || []
                        );
                    } catch (e) {
                        this.chatLoading = false;
                        this.chatMessages.push({ role: 'assistant', content: 'Gagal terhubung ke server. Silakan coba lagi.', citations: [], streaming: false });
                    }
                },

                async loadRecap() {
                    const res = await fetch('/api/dosen/recap');
                    const data = await res.json();
                    this.recapStudents = data.students || [];
                },

                async loadMemory() {
                    const res = await fetch('/api/memory');
                    this.memoryData = await res.json();
                },

                async deleteMemory(id) {
                    if (!confirm('Hapus hidangan ini dari memori?')) return;
                    await fetch(`/api/memory/${id}`, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                    await this.loadMemory();
                },

                async runLearningNow() {
                    const res = await fetch('/api/memory/process-now', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                    const data = await res.json();
                    this.showToast(data.output || 'Antrean selesai diproses.');
                    await this.loadMemory();
                },

                async loadAdminUsers() {
                    const res = await fetch('/api/admin/users');
                    const data = await res.json();
                    this.adminUsers = data.users || [];
                },

                async addCampusUser() {
                    this.newUserMsg = '';
                    this.newUserError = false;
                    const res = await fetch('/api/admin/users', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify(this.newUser),
                    });
                    const data = await res.json();
                    if (!res.ok || data.error) {
                        this.newUserError = true;
                        this.newUserMsg = data.error || 'Gagal mendaftarkan email.';
                        return;
                    }
                    this.newUserMsg = `Email ${data.user.email} berhasil didaftarkan sebagai ${data.user.role}.`;
                    this.newUser = { name: '', email: '', role: 'dosen' };
                    await this.loadAdminUsers();
                },

                async changeUserRole(id, role) {
                    const res = await fetch(`/api/admin/users/${id}/role`, {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({ role }),
                    });
                    const data = await res.json();
                    if (data.error) {
                        this.showToast(data.error, 'error');
                        await this.loadAdminUsers();
                    } else {
                        this.showToast('Peran pengguna diperbarui.');
                    }
                },
            };
        }

        (function initSpringParallax() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            document.querySelectorAll('[data-parallax]').forEach((el) => {
                const maxTilt = parseFloat(el.dataset.parallax) || 6;
                let rx = 0, ry = 0, trx = 0, try_ = 0, raf = null;

                function step() {
                    rx += (trx - rx) * 0.14;
                    ry += (try_ - ry) * 0.14;
                    el.style.transform = `rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg)`;
                    if (Math.abs(trx - rx) > 0.02 || Math.abs(try_ - ry) > 0.02) {
                        raf = requestAnimationFrame(step);
                    } else {
                        if (trx === 0 && try_ === 0) el.style.transform = '';
                        raf = null;
                    }
                }

                el.addEventListener('pointermove', (e) => {
                    const rect = el.getBoundingClientRect();
                    const nx = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
                    const ny = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
                    trx = -ny * maxTilt;
                    try_ = nx * maxTilt;
                    if (!raf) raf = requestAnimationFrame(step);
                }, { passive: true });

                el.addEventListener('pointerleave', () => {
                    trx = 0;
                    try_ = 0;
                    if (!raf) raf = requestAnimationFrame(step);
                }, { passive: true });
            });
        })();
    </script>
</body>
</html>
