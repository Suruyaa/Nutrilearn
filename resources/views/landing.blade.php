<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nutrilearn — Aplikasi Gizi Universitas Yatsi Madani</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Sora:wght@700;800&display=swap" rel="stylesheet">
    <style>
        :root { --ease-out: cubic-bezier(0.23, 1, 0.32, 1); }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #FFFFFF;
            color: #0F172A;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
        }
        .font-brand { font-family: 'Sora', 'Plus Jakarta Sans', sans-serif; }
        .font-brand-sub { font-family: 'DM Sans', 'Inter', sans-serif; }
        h1, h2, h3, h4, .font-display {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            text-wrap: balance;
        }
        .uym-green { background-color: #059669; }
        .uym-green-hover:hover { background-color: #047857; }
        .uym-blue { background-color: #2536B8; }
        .uym-blue-hover:hover { background-color: #1E2B96; }
        .topbar-glass {
            background-color: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(18px) saturate(160%);
        }
        .hero-card-depth {
            box-shadow: 0 24px 56px -18px rgba(15, 23, 42, 0.14), 0 4px 12px -4px rgba(15, 23, 42, 0.06);
            transform-style: preserve-3d;
            will-change: transform;
        }
        .btn-press { transition: transform 160ms var(--ease-out), background-color 160ms ease, color 160ms ease, border-color 160ms ease; }
        .btn-press:active { transform: scale(0.97); }
        .bar-fill { transition: width 420ms var(--ease-out); }

        @keyframes heroRise {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .hero-enter { animation: heroRise 420ms var(--ease-out) both; }
        .hero-enter-delay { animation: heroRise 480ms var(--ease-out) 90ms both; }

        @media (prefers-reduced-motion: reduce) {
            .hero-enter, .hero-enter-delay { animation: none !important; }
            .btn-press, .bar-fill { transition: none !important; }
        }
    </style>
</head>
<body class="min-h-screen overflow-x-hidden">

    <!-- Sticky Frosted Topbar (single translucent chrome layer) -->
    <header class="sticky top-0 z-40 topbar-glass border-b border-slate-200/80">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 h-16 flex items-center justify-between gap-4">
            <a href="/" class="flex items-center gap-3 shrink-0">
                <img src="{{ asset('images/uym_logo.png') }}" alt="Universitas Yatsi Madani" class="w-10 h-10 object-contain">
                <div>
                    <div class="font-brand text-lg font-extrabold tracking-tight text-[#059669] leading-none">NUTRILEARN</div>
                    <div class="font-brand-sub text-[11px] font-medium text-slate-600 mt-0.5 leading-none">Aplikasi Gizi Dalam Satu Tempat</div>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-slate-600">
                <a href="#fitur" class="hover:text-slate-900 transition">Fitur</a>
                <a href="#referensi" class="hover:text-slate-900 transition">Referensi Data</a>
                <a href="#berita" class="hover:text-slate-900 transition">Berita Gizi</a>
                <a href="{{ route('docs') }}" class="hover:text-slate-900 transition">Dokumentasi</a>
            </nav>

            <div class="flex items-center gap-2.5">
                @auth
                    <a href="/menu" class="px-4 py-2 uym-green uym-green-hover text-white rounded-xl text-xs sm:text-sm font-semibold btn-press shadow-sm">
                        Buka Aplikasi
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 uym-green uym-green-hover text-white rounded-xl text-xs sm:text-sm font-semibold btn-press shadow-sm">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- HERO: Asymmetric Split with Live Interactive Nutrition Simulator -->
    <section class="max-w-6xl mx-auto px-5 sm:px-8 pt-14 pb-20 lg:pt-20 lg:pb-28">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">

            <!-- Left Editorial Copy -->
            <div class="lg:col-span-6 space-y-6 hero-enter">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-[#047857] text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full uym-green"></span>
                    Program Studi Ilmu Gizi • Universitas Yatsi Madani
                </div>

                <h1 class="font-display text-4xl sm:text-5xl font-extrabold tracking-tight text-slate-900 leading-[1.12]">
                    Analisis gizi presisi untuk praktikum dan diet klinis.
                </h1>

                <p class="text-base text-slate-600 leading-relaxed max-w-xl">
                    Susun menu harian, pindai foto makanan, dan diskusikan kasus gizi dalam satu platform. Seluruh angka nutrisi dihitung langsung dari data resmi TKPI &amp; Panganku Kemenkes RI, DBMP PERSAGI, dan AKG Permenkes 2019.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    @auth
                        <a href="/menu" class="px-6 py-3.5 uym-green uym-green-hover text-white rounded-xl text-sm font-semibold btn-press shadow-sm">
                            Buka Menu Composer
                        </a>
                    @else
                        <a href="{{ route('auth.google') }}" class="px-6 py-3.5 uym-green uym-green-hover text-white rounded-xl text-sm font-semibold flex items-center gap-2.5 btn-press shadow-sm">
                            <span class="w-5 h-5 rounded-full bg-white flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24">
                                    <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                                    <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z"/>
                                    <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 000 10.76l3.98-3.09z"/>
                                    <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                                </svg>
                            </span>
                            Masuk dengan Google Kampus
                        </a>
                    @endauth
                    <a href="#fitur" class="px-5 py-3.5 rounded-xl border border-slate-300 hover:border-slate-400 text-slate-700 hover:text-slate-900 text-sm font-semibold btn-press">
                        Pelajari Fitur
                    </a>
                </div>
            </div>

            <!-- Right Interactive Nutrition Preview Card (Spring 3D Depth) -->
            <div class="lg:col-span-6 hero-enter-delay" style="perspective: 1100px;" x-data="heroDemo()">
                <div data-parallax="4.5" class="bg-white rounded-2xl border border-slate-200/90 hero-card-depth overflow-hidden">
                    <!-- Top Solid Header Strip -->
                    <div class="px-6 py-4 uym-green text-white flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[11px] font-medium text-emerald-100">Simulasi Analisis Menu • AKG 19–29 th</div>
                            <div class="font-display text-base font-bold tracking-tight" x-text="meal().name"></div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-white/15 border border-white/25 text-[11px] font-semibold tabular-nums" x-text="`${meal().kcal} kkal`"></span>
                    </div>

                    <!-- Meal Switcher Tabs -->
                    <div class="px-6 pt-4 flex flex-wrap gap-1.5 border-b border-slate-100 pb-3.5">
                        <template x-for="(m, i) in meals" :key="m.id">
                            <button type="button" @click="selected = i"
                                    :class="selected === i
                                        ? 'uym-blue text-white border-transparent'
                                        : 'bg-slate-100 hover:bg-slate-200/80 text-slate-700 border-transparent'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border btn-press"
                                    x-text="m.short"></button>
                        </template>
                    </div>

                    <!-- Ingredients & Live Nutrient Breakdown -->
                    <div class="p-6 space-y-5">
                        <div class="space-y-2">
                            <template x-for="ing in meal().items" :key="ing.name">
                                <div class="flex items-center justify-between text-xs py-1.5 border-b border-slate-100 last:border-b-0">
                                    <span class="font-medium text-slate-800" x-text="ing.name"></span>
                                    <span class="text-slate-500 tabular-nums" x-text="`${ing.gram} g • ${ing.kcal} kkal`"></span>
                                </div>
                            </template>
                        </div>

                        <!-- Macro & Sodium Progress Bars -->
                        <div class="space-y-3 pt-1">
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="font-medium text-slate-700">Energi (% AKG)</span>
                                    <span class="font-semibold text-slate-900 tabular-nums" x-text="`${meal().kcal} kkal (${meal().akgKcal}%)`"></span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full uym-green rounded-full bar-fill" :style="`width: ${Math.min(100, meal().akgKcal)}%`"></div>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="font-medium text-slate-700">Protein</span>
                                    <span class="font-semibold text-slate-900 tabular-nums" x-text="`${meal().protein} g (${meal().akgProtein}% AKG)`"></span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full uym-blue rounded-full bar-fill" :style="`width: ${Math.min(100, meal().akgProtein)}%`"></div>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="font-medium text-slate-700">Natrium (Batas 1.500 mg)</span>
                                    <span class="font-semibold tabular-nums" :class="meal().naHigh ? 'text-rose-600' : 'text-[#047857]'" x-text="`${meal().sodium} mg (${meal().akgNa}% AKG)`"></span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bar-fill" :class="meal().naHigh ? 'bg-rose-500' : 'uym-green'" :style="`width: ${Math.min(100, meal().akgNa)}%`"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Clinical Evaluation Note -->
                        <div class="p-3.5 rounded-xl text-xs leading-relaxed border"
                             :class="meal().naHigh ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-emerald-50 border-emerald-200 text-emerald-900'"
                             x-text="meal().note"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- DATA FOUNDATION BAND: Solid UYM Blue (#2536B8) -->
    <section id="referensi" class="uym-blue text-white">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 py-14">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-0 lg:divide-x lg:divide-white/20">
                <div class="lg:pr-8">
                    <div class="font-display text-3xl sm:text-4xl font-extrabold tabular-nums">5.294</div>
                    <div class="text-sm font-semibold text-white mt-1.5">Bahan Pangan TKPI</div>
                    <div class="text-xs text-blue-100 mt-0.5">Kementerian Kesehatan RI</div>
                </div>
                <div class="lg:px-8">
                    <div class="font-display text-3xl sm:text-4xl font-extrabold tabular-nums">28</div>
                    <div class="text-sm font-semibold text-white mt-1.5">Parameter Zat Gizi</div>
                    <div class="text-xs text-blue-100 mt-0.5">Makro, mineral, vitamin &amp; BDD%</div>
                </div>
                <div class="lg:px-8">
                    <div class="font-display text-3xl sm:text-4xl font-extrabold tabular-nums">164</div>
                    <div class="text-sm font-semibold text-white mt-1.5">Penukar DBMP</div>
                    <div class="text-xs text-blue-100 mt-0.5">Daftar penukar PERSAGI</div>
                </div>
                <div class="lg:pl-8">
                    <div class="font-display text-3xl sm:text-4xl font-extrabold tabular-nums">26</div>
                    <div class="text-sm font-semibold text-white mt-1.5">Kelompok AKG</div>
                    <div class="text-xs text-blue-100 mt-0.5">Permenkes No. 28 Tahun 2019</div>
                </div>
            </div>
        </div>
    </section>

    <!-- FEATURES: Varied Hierarchy (Flagship Feature + Supporting Two-Column List) -->
    <section id="fitur" class="max-w-6xl mx-auto px-5 sm:px-8 py-20 lg:py-24 space-y-16">
        <div class="max-w-2xl">
            <h2 class="font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">
                Dirancang mengikuti alur kerja praktikum Ilmu Gizi.
            </h2>
            <p class="text-base text-slate-600 mt-3 leading-relaxed">
                Mulai dari penyusunan menu berbasis gramasi hingga pemantauan log mahasiswa — semua terhubung dalam satu ruang kerja.
            </p>
        </div>

        <!-- Flagship Feature Row -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center bg-slate-50 rounded-2xl border border-slate-200/80 p-7 sm:p-10">
            <div class="lg:col-span-6 space-y-4">
                <div class="inline-block px-3 py-1 rounded-lg bg-emerald-100 text-[#047857] text-xs font-semibold">Fitur Utama</div>
                <h3 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                    Menu Composer &amp; Kalkulator % AKG
                </h3>
                <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                    Cari ribuan bahan pangan Indonesia, atur berat gramasi, dan hitung otomatis Berat Dapat Dimakan (BDD%), energi, makronutrien, natrium, kalium, rasio Na:K, serta evaluasi pemenuhan AKG sesuai kelompok umur.
                </p>
                <ul class="space-y-2 text-sm text-slate-700 pt-1">
                    <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full uym-green"></span>Peringatan klinis otomatis untuk bahan tinggi natrium &amp; purin</li>
                    <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full uym-green"></span>Saran penukar makanan segolongan sesuai DBMP PERSAGI</li>
                    <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full uym-green"></span>Simpan langsung ke riwayat log makan harian</li>
                </ul>
            </div>

            <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <span class="text-xs font-semibold text-slate-900">Ringkasan Evaluasi Gizi</span>
                    <span class="text-xs font-semibold text-[#2536B8]">Permenkes 2019</span>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="text-[11px] text-slate-500">Energi</div>
                        <div class="font-display text-lg font-bold text-slate-900 mt-0.5 tabular-nums">645 kkal</div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="text-[11px] text-slate-500">Protein</div>
                        <div class="font-display text-lg font-bold text-[#059669] mt-0.5 tabular-nums">34,2 g</div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="text-[11px] text-slate-500">Rasio Na:K</div>
                        <div class="font-display text-lg font-bold text-[#2536B8] mt-0.5 tabular-nums">0,42</div>
                    </div>
                </div>
                <div class="text-xs text-slate-600 bg-emerald-50/70 border border-emerald-200/70 rounded-xl p-3">
                    Keseimbangan natrium dan kalium berada dalam rentang aman untuk profil dewasa (19–29 tahun).
                </div>
            </div>
        </div>

        <!-- Supporting Features: Clean Typographic 3-Column Strip (no redundant box borders) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-10 pt-2 border-t border-slate-200">
            <div class="pt-6 space-y-2.5">
                <div class="w-10 h-10 rounded-xl uym-green text-white flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <h3 class="font-display text-lg font-bold text-slate-900">Scan Foto Makanan</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Unggah foto hidangan untuk mengidentifikasi komponen bahan makanan, perkiraan porsi URT, lalu koreksi gramasi sebelum dihitung di Menu Composer.
                </p>
            </div>

            <div class="pt-6 space-y-2.5">
                <div class="w-10 h-10 rounded-xl uym-blue text-white flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                </div>
                <h3 class="font-display text-lg font-bold text-slate-900">Asisten Gizi Terfokus</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Tanyakan kandungan nutrisi, prinsip diet klinis (seperti 3J diabetes atau diet rendah garam), hingga penukar makanan berbasis DBMP PERSAGI.
                </p>
            </div>

            <div class="pt-6 space-y-2.5">
                <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
                <h3 class="font-display text-lg font-bold text-slate-900">Rekap Asupan untuk Dosen</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Masuk sekali klik menggunakan akun Google resmi kampus. Dosen Ilmu Gizi dapat memantau rekap log asupan mahasiswa dan meninjau data pangan tersimpan.
                </p>
            </div>
        </div>
    </section>

    <!-- LIVE INDONESIAN NUTRITION NEWS SECTION -->
    <section id="berita" class="bg-slate-50 border-y border-slate-200/80 py-20" x-data="landingNews()">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h2 class="font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
                        Berita &amp; Info Gizi Terkini
                    </h2>
                    <p class="text-sm text-slate-600 mt-1">
                        Pembaruan seputar gizi, pangan, dan kesehatan masyarakat di Indonesia.
                    </p>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    <template x-for="cat in categories" :key="cat.key">
                        <button type="button" @click="selectCategory(cat.key)"
                                :class="activeCategory === cat.key
                                    ? 'uym-blue text-white border-transparent'
                                    : 'bg-white hover:bg-slate-100 text-slate-700 border-slate-200'"
                                class="px-3.5 py-1.5 rounded-full text-xs font-semibold border btn-press"
                                x-text="cat.label"></button>
                    </template>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 transition-opacity duration-200" :class="loading ? 'opacity-50' : 'opacity-100'">
                <template x-for="(item, i) in items.slice(0, 3)" :key="activeCategory + '-' + i">
                    <article class="bg-white rounded-2xl border border-slate-200/80 p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-semibold" :class="item.badgeClass" x-text="item.tag"></span>
                                <span class="text-[11px] text-slate-500 font-medium truncate" x-text="item.source"></span>
                            </div>
                            <h3 class="font-display text-base font-bold text-slate-900 leading-snug" x-text="item.title"></h3>
                            <p class="text-xs text-slate-600 leading-relaxed mt-2.5" x-text="item.summary"></p>
                        </div>

                        <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-500" x-text="item.highlight"></span>
                            <template x-if="item.url">
                                <a :href="item.url" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#047857] hover:underline">
                                    Baca ↗
                                </a>
                            </template>
                        </div>
                    </article>
                </template>
            </div>
        </div>
    </section>

    <!-- FINAL SOLID EMERALD CTA -->
    <section class="max-w-6xl mx-auto px-5 sm:px-8 py-20">
        <div class="uym-green rounded-3xl px-8 py-12 sm:px-14 sm:py-14 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-8">
            <div class="max-w-xl">
                <h2 class="font-display text-2xl sm:text-3xl font-extrabold tracking-tight">
                    Siap mulai analisis gizi hari ini?
                </h2>
                <p class="text-sm sm:text-base text-emerald-50 mt-2 leading-relaxed">
                    Gunakan akun Google resmi Universitas Yatsi Madani untuk langsung mengakses Menu Composer, Scan Foto Makanan, dan Asisten Gizi.
                </p>
            </div>
            <div class="shrink-0">
                @auth
                    <a href="/menu" class="inline-flex items-center justify-center px-6 py-3.5 bg-white hover:bg-emerald-50 text-[#047857] rounded-xl text-sm font-bold btn-press shadow-sm">
                        Buka Aplikasi
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-6 py-3.5 bg-white hover:bg-emerald-50 text-[#047857] rounded-xl text-sm font-bold btn-press shadow-sm">
                        Masuk ke Nutrilearn
                    </a>
                @endauth
            </div>
        </div>
    </section>

    <!-- QUIET FOOTER -->
    <footer class="border-t border-slate-200/80 py-8">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/uym_logo.png') }}" alt="UYM" class="w-6 h-6 object-contain">
                <span class="font-medium text-slate-700">Nutrilearn • Program Studi Ilmu Gizi Universitas Yatsi Madani</span>
            </div>
            <div class="flex items-center gap-5">
                <a href="#fitur" class="hover:text-slate-900">Fitur</a>
                <a href="#referensi" class="hover:text-slate-900">Referensi</a>
                <a href="{{ route('docs') }}" class="hover:text-slate-900">Dokumentasi</a>
                <a href="{{ route('login') }}" class="hover:text-slate-900 font-semibold text-[#059669]">Masuk</a>
            </div>
        </div>
    </footer>

    <script>
        function heroDemo() {
            return {
                selected: 0,
                meals: [
                    {
                        id: 'seimbang',
                        short: 'Nasi & Ayam Bakar',
                        name: 'Nasi Putih, Ayam Bakar & Sayur Asem',
                        kcal: 612,
                        protein: 36.4,
                        sodium: 520,
                        akgKcal: 23,
                        akgProtein: 56,
                        akgNa: 35,
                        naHigh: false,
                        note: 'Komposisi seimbang: protein tinggi (56% AKG) dengan asupan natrium terkendali di bawah 1.500 mg/hari.',
                        items: [
                            { name: 'Nasi putih', gram: 150, kcal: 270 },
                            { name: 'Ayam bakar tanpa kulit', gram: 100, kcal: 195 },
                            { name: 'Sayur asem campur', gram: 150, kcal: 82 },
                            { name: 'Tempe bacem', gram: 50, kcal: 65 },
                        ],
                    },
                    {
                        id: 'gado',
                        short: 'Gado-gado',
                        name: 'Gado-gado Lontong & Telur Rebus',
                        kcal: 548,
                        protein: 22.8,
                        sodium: 680,
                        akgKcal: 21,
                        akgProtein: 35,
                        akgNa: 45,
                        naHigh: false,
                        note: 'Kaya serat dan kalium dari sayuran segar serta protein nabati-hewani dari tahu, tempe, dan telur.',
                        items: [
                            { name: 'Lontong beras', gram: 150, kcal: 198 },
                            { name: 'Sayuran rebus (kangkung, tauge, kol)', gram: 150, kcal: 48 },
                            { name: 'Telur ayam rebus', gram: 55, kcal: 85 },
                            { name: 'Bumbu kacang encer', gram: 60, kcal: 217 },
                        ],
                    },
                    {
                        id: 'sate',
                        short: 'Sate Sapi + Kecap',
                        name: 'Nasi, Sate Sapi Bumbu Kecap & Kerupuk',
                        kcal: 785,
                        protein: 32.1,
                        sodium: 1640,
                        akgKcal: 30,
                        akgProtein: 49,
                        akgNa: 109,
                        naHigh: true,
                        note: 'Peringatan Klinis: Natrium melampaui target harian (109% AKG). Kurangi kecap manis atau tukar kerupuk dengan lalapan segar.',
                        items: [
                            { name: 'Nasi putih', gram: 150, kcal: 270 },
                            { name: 'Sate daging sapi', gram: 100, kcal: 285 },
                            { name: 'Kecap manis & bumbu kacang', gram: 45, kcal: 135 },
                            { name: 'Kerupuk udang goreng', gram: 20, kcal: 95 },
                        ],
                    },
                ],
                meal() {
                    return this.meals[this.selected];
                },
            };
        }

        function landingNews() {
            const initialItems = @json($newsItems);
            return {
                categories: @json($newsCategories),
                activeCategory: 'gizi',
                cache: { gizi: initialItems },
                items: initialItems,
                loading: false,
                async selectCategory(catKey) {
                    if (catKey === this.activeCategory) return;
                    this.activeCategory = catKey;
                    if (this.cache[catKey]) {
                        this.items = this.cache[catKey];
                        return;
                    }
                    this.loading = true;
                    try {
                        const res = await fetch(`/api/news?category=${encodeURIComponent(catKey)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (res.ok) {
                            const data = await res.json();
                            if (Array.isArray(data.items) && data.items.length > 0) {
                                this.cache[catKey] = data.items;
                                if (this.activeCategory === catKey) {
                                    this.items = data.items;
                                }
                            }
                        }
                    } catch (_) {
                    } finally {
                        this.loading = false;
                    }
                },
            };
        }

        (function initHeroParallax() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            document.querySelectorAll('[data-parallax]').forEach((el) => {
                const maxTilt = parseFloat(el.dataset.parallax) || 4.5;
                let rx = 0, ry = 0, trx = 0, try_ = 0, raf = null;

                function step() {
                    rx += (trx - rx) * 0.12;
                    ry += (try_ - ry) * 0.12;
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
