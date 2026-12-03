<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Nutrilearn UYM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Sora:wght@700;800&display=swap" rel="stylesheet">
    <style>
        :root { --ease-out: cubic-bezier(0.23, 1, 0.32, 1); }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
        }
        .font-brand {
            font-family: 'Sora', 'Plus Jakarta Sans', sans-serif;
        }
        .font-brand-sub {
            font-family: 'DM Sans', 'Inter', sans-serif;
        }
        .font-display {
            font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            text-wrap: balance;
        }
        .uym-green { background-color: #059669; }
        .uym-green-hover:hover { background-color: #047857; }
        .uym-solid-blue { background-color: #2536B8; }
        .btn-press { transition: transform 160ms var(--ease-out), background-color 160ms ease; }
        .btn-press:active { transform: scale(0.97); }
    </style>
</head>
<body class="min-h-screen grid grid-cols-1 lg:grid-cols-2 bg-white text-slate-900" x-data="{ showAdminLogin: {{ $errors->has('identity') ? 'true' : 'false' }} }">

    <div class="flex flex-col justify-between min-h-screen p-8 sm:p-14 lg:px-16 lg:pt-20 lg:pb-10">
        <div class="max-w-sm w-full mx-auto lg:mx-0">
            <div class="flex items-center gap-4 mb-8">
                <img src="{{ asset('images/uym_logo.png') }}" alt="Universitas Yatsi Madani" class="w-16 h-16 object-contain shrink-0">
                <div>
                    <div class="font-brand text-2xl font-extrabold tracking-tight text-[#059669] leading-none">NUTRILEARN</div>
                    <div class="font-brand-sub text-[13px] font-medium text-slate-600 mt-1.5 leading-snug">Aplikasi Gizi Dalam Satu Tempat</div>
                </div>
            </div>

            <h1 class="font-display text-2xl font-bold tracking-tight text-slate-900 leading-snug">Selamat Datang di Nutrilearn</h1>
            <p class="text-sm text-slate-600 leading-relaxed mt-1.5 mb-7">Masuk menggunakan akun Google resmi Universitas Yatsi Madani.</p>

            @if ($errors->any())
                <div class="mb-5 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-medium text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <a href="{{ route('auth.google') }}" class="w-full py-3 px-4 uym-green uym-green-hover text-white rounded-xl text-sm font-semibold tracking-[-0.01em] flex items-center justify-center gap-3 shadow-sm btn-press focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#059669]">
                <span class="w-6 h-6 rounded-full bg-white flex items-center justify-center">
                    <svg class="w-4 h-4" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                        <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z"/>
                        <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 000 10.76l3.98-3.09z"/>
                        <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                    </svg>
                </span>
                Masuk dengan Google Kampus
            </a>

            <div class="mt-8 pt-4 border-t border-slate-100">
                <button type="button" @click="showAdminLogin = !showAdminLogin" class="text-xs font-medium text-slate-600 hover:text-slate-900 transition focus-visible:outline-none focus-visible:underline">
                    <span x-show="!showAdminLogin">Masuk sebagai Admin / Akun Lokal ▾</span>
                    <span x-show="showAdminLogin">Sembunyikan login lokal ▴</span>
                </button>

                <form x-show="showAdminLogin"
                      x-transition:enter="transition ease-out duration-200"
                      x-transition:enter-start="opacity-0 -translate-y-1"
                      x-transition:enter-end="opacity-100 translate-y-0"
                      x-transition:leave="transition ease-in duration-150"
                      x-transition:leave-start="opacity-100 translate-y-0"
                      x-transition:leave-end="opacity-0 -translate-y-1"
                      method="POST" action="{{ route('login.post') }}" class="space-y-3 mt-4" style="display: none;">
                    @csrf
                    <div>
                        <label for="identity" class="block text-xs font-semibold text-slate-700 mb-1">Email atau Username</label>
                        <input id="identity" type="text" name="identity" value="{{ old('identity') }}" required placeholder="admin@uym.ac.id" class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:ring-[#059669] focus:border-[#059669] focus:outline-none">
                    </div>
                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
                        <input id="password" type="password" name="password" required placeholder="••••••••" class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:ring-[#059669] focus:border-[#059669] focus:outline-none">
                    </div>
                    <button type="submit" class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold tracking-wide btn-press focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-slate-900">
                        Masuk Lokal
                    </button>
                </form>
            </div>
        </div>

        <div class="text-xs font-medium text-slate-500 mt-8">
            Universitas Yatsi Madani • Program Studi Ilmu Gizi
        </div>
    </div>

    <div id="foodFieldPanel"
         class="hidden lg:flex relative overflow-hidden uym-green text-white flex-col items-center justify-center p-12 min-h-screen h-full select-none"
         x-data="nutritionNews()" x-init="start()">

        <canvas id="foodFieldCanvas" class="absolute inset-0 w-full h-full pointer-events-none"></canvas>

        <div id="newsParallaxLayer" class="relative z-10 max-w-lg w-full space-y-5 will-change-transform" style="perspective: 1000px;"
             @mouseenter="paused = true" @mouseleave="paused = false">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full uym-solid-blue text-white text-xs font-semibold tracking-wide mb-2.5 shadow-sm">
                        Berita &amp; Info Gizi
                    </span>
                    <h2 class="font-display text-3xl font-extrabold tracking-tight leading-tight">Wawasan Nutrisi Harian</h2>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" @click="prev()" aria-label="Sebelumnya" class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 flex items-center justify-center text-white text-base btn-press focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">‹</button>
                    <button type="button" @click="next()" aria-label="Berikutnya" class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 flex items-center justify-center text-white text-base btn-press focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">›</button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <template x-for="cat in categories" :key="cat.key">
                    <button type="button" @click="selectCategory(cat.key)"
                            :class="activeCategory === cat.key
                                ? 'uym-solid-blue text-white border-transparent shadow-sm font-semibold'
                                : 'bg-white/15 hover:bg-white/25 text-white border-white/25 font-medium'"
                            class="px-3.5 py-1.5 rounded-full text-xs border transition btn-press focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                            x-text="cat.label"></button>
                </template>
            </div>

            <div id="newsDepthCard" class="bg-white text-slate-800 rounded-2xl overflow-hidden border border-white/90 will-change-transform"
                 style="box-shadow: 0 24px 48px -16px rgba(6, 78, 59, 0.36), 0 8px 18px -6px rgba(6, 78, 59, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.9);">
                <div class="p-7 min-h-[280px] flex flex-col justify-between transition-opacity duration-200"
                     :class="(transitioning || loading) ? 'opacity-40' : 'opacity-100'">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3.5">
                            <span class="px-3 py-1 rounded-lg text-xs font-semibold" :class="current().badgeClass" x-text="current().tag"></span>
                            <span class="text-xs text-slate-500 font-medium" x-text="loading ? 'Memuat…' : current().source"></span>
                        </div>

                        <h3 class="font-display text-xl font-bold tracking-tight text-slate-900 leading-snug" x-text="current().title"></h3>
                        <p class="text-[14.5px] text-slate-600 leading-relaxed mt-3" x-text="current().summary"></p>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2 text-xs font-semibold text-[#2536B8] min-w-0">
                            <span class="w-2 h-2 rounded-full uym-solid-blue shrink-0"></span>
                            <span class="truncate" x-text="current().highlight"></span>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <template x-if="current().url">
                                <a :href="current().url" target="_blank" rel="noopener noreferrer"
                                   class="text-xs font-semibold text-[#047857] hover:text-[#065F46] hover:underline focus-visible:outline-none focus-visible:underline">
                                    Baca ↗
                                </a>
                            </template>
                            <span class="text-xs font-medium text-slate-500 tabular-nums" x-text="`${idx + 1} / ${items.length}`"></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide Indicators with Active Progress Pill -->
            <div class="flex items-center justify-center gap-2">
                <template x-for="(item, i) in items" :key="activeCategory + '-' + i">
                    <button type="button" @click="goTo(i)" :aria-label="`Berita ${i + 1}`"
                            :class="idx === i ? 'w-10 bg-white/30' : 'w-2 bg-white/40 hover:bg-white/70'"
                            class="h-2 rounded-full overflow-hidden transition-all duration-200 relative">
                        <span x-show="idx === i"
                              class="block h-full bg-white rounded-full"
                              :style="`width: ${progress}%`"></span>
                    </button>
                </template>
            </div>
        </div>
    </div>

    <script>
        function nutritionNews() {
            const initialItems = @json($newsItems);
            return {
                categories: @json($newsCategories),
                activeCategory: 'gizi',
                cache: { gizi: initialItems },
                items: initialItems,
                idx: 0,
                loading: false,
                paused: false,
                transitioning: false,
                duration: 6000,
                elapsed: 0,
                progress: 0,
                lastTick: null,
                current() {
                    return this.items[this.idx] || this.items[0];
                },
                async selectCategory(catKey) {
                    if (catKey === this.activeCategory) return;
                    this.activeCategory = catKey;
                    this.elapsed = 0;
                    this.progress = 0;

                    if (this.cache[catKey]) {
                        this.transitioning = true;
                        setTimeout(() => {
                            this.items = this.cache[catKey];
                            this.idx = 0;
                            this.transitioning = false;
                        }, 120);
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
                                    this.idx = 0;
                                }
                            }
                        }
                    } catch (_) {
                        // Keep current items silently on network error
                    } finally {
                        this.loading = false;
                    }
                },
                switchTo(targetIdx) {
                    this.elapsed = 0;
                    this.progress = 0;
                    this.transitioning = true;
                    setTimeout(() => {
                        this.idx = targetIdx;
                        this.transitioning = false;
                    }, 140);
                },
                goTo(i) {
                    if (i === this.idx) {
                        this.elapsed = 0;
                        this.progress = 0;
                        return;
                    }
                    this.switchTo(i);
                },
                next() {
                    this.switchTo((this.idx + 1) % this.items.length);
                },
                prev() {
                    this.switchTo((this.idx - 1 + this.items.length) % this.items.length);
                },
                start() {
                    const tick = (now) => {
                        if (this.lastTick === null) this.lastTick = now;
                        const dt = Math.min(now - this.lastTick, 100);
                        this.lastTick = now;

                        if (!this.paused && !this.transitioning && !this.loading && this.items.length > 1) {
                            this.elapsed += dt;
                            this.progress = Math.min(100, (this.elapsed / this.duration) * 100);
                            if (this.elapsed >= this.duration) {
                                this.next();
                            }
                        }
                        requestAnimationFrame(tick);
                    };
                    requestAnimationFrame(tick);
                },
            };
        }

        // Antigravity-style radial ring particle field — 100% pre-rendered food icons (zero-lag 60fps)
        (function initFoodField() {
            const panel = document.getElementById('foodFieldPanel');
            const canvas = document.getElementById('foodFieldCanvas');
            if (!panel || !canvas) return;
            const ctx = canvas.getContext('2d', { alpha: true });
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Pre-render food icons ONCE to offscreen bitmaps (avoids slow per-frame CPU emoji fillText)
            const foodChars = ['🍎', '🥑', '🥦', '🥕', '🍅', '🍌', '🥚', '🐟', '🍚', '🥗', '🥛', '🍊', '🍇', '🌽', '🍓', '🍗'];
            const sprites = foodChars.map((ch) => {
                const off = document.createElement('canvas');
                off.width = 64;
                off.height = 64;
                const octx = off.getContext('2d');
                octx.font = '40px "Segoe UI Emoji", "Apple Color Emoji", "Noto Color Emoji", sans-serif';
                octx.textAlign = 'center';
                octx.textBaseline = 'middle';
                octx.fillText(ch, 32, 34);
                return off;
            });

            let width = 0, height = 0, dpr = 1;
            const mouse = { x: -9999, y: -9999, tx: -9999, ty: -9999, active: false };
            const particles = [];

            function resize() {
                const rect = panel.getBoundingClientRect();
                width = rect.width;
                height = rect.height;
                dpr = Math.min(window.devicePixelRatio || 1, 1.5);
                canvas.width = Math.floor(width * dpr);
                canvas.height = Math.floor(height * dpr);
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            }

            function seedParticles() {
                particles.length = 0;
                const spacing = 68;
                let idx = 0;
                for (let y = 32; y < height - 10; y += spacing) {
                    for (let x = 32; x < width - 10; x += spacing) {
                        const jx = x + (Math.random() - 0.5) * 30;
                        const jy = y + (Math.random() - 0.5) * 30;
                        particles.push({
                            sprite: sprites[idx % sprites.length],
                            homeX: jx,
                            homeY: jy,
                            x: jx,
                            y: jy,
                            alpha: 0,
                            scale: 0.75,
                            phase: Math.random() * Math.PI * 2,
                            size: 28 + (idx % 3) * 3,
                        });
                        idx++;
                    }
                }
            }

            panel.addEventListener('mousemove', (e) => {
                const rect = panel.getBoundingClientRect();
                mouse.tx = e.clientX - rect.left;
                mouse.ty = e.clientY - rect.top;
                if (!mouse.active) {
                    mouse.x = mouse.tx;
                    mouse.y = mouse.ty;
                }
                mouse.active = true;
            }, { passive: true });

            panel.addEventListener('mouseleave', () => {
                mouse.active = false;
            }, { passive: true });

            const parallaxLayer = document.getElementById('newsParallaxLayer');
            const depthCard = document.getElementById('newsDepthCard');
            let px = 0, py = 0, prx = 0, pry = 0;

            let t = 0;
            function draw() {
                ctx.clearRect(0, 0, width, height);
                t += 0.014;

                if (mouse.active) {
                    mouse.x += (mouse.tx - mouse.x) * 0.18;
                    mouse.y += (mouse.ty - mouse.y) * 0.18;
                }

                // Spring-interpolated layered parallax depth (Apple Design + Emil Design Eng)
                if (!reducedMotion && width > 0 && height > 0) {
                    const nx = mouse.active ? ((mouse.x / width) - 0.5) * 2 : 0;
                    const ny = mouse.active ? ((mouse.y / height) - 0.5) * 2 : 0;
                    px += (-nx * 8 - px) * 0.1;
                    py += (-ny * 6 - py) * 0.1;
                    prx += (ny * 2.4 - prx) * 0.1;
                    pry += (-nx * 2.4 - pry) * 0.1;
                    if (parallaxLayer) {
                        parallaxLayer.style.transform = `translate3d(${px.toFixed(2)}px, ${py.toFixed(2)}px, 0)`;
                    }
                    if (depthCard) {
                        depthCard.style.transform = `rotateX(${prx.toFixed(2)}deg) rotateY(${pry.toFixed(2)}deg)`;
                    }
                }

                const revealRadius = 260;

                for (let i = 0; i < particles.length; i++) {
                    const p = particles[i];
                    let targetAlpha = 0;
                    let targetScale = 0.7;
                    let targetX = p.homeX;
                    let targetY = p.homeY;
                    let tilt = 0;

                    if (!reducedMotion && mouse.active) {
                        const dx = p.homeX - mouse.x;
                        const dy = p.homeY - mouse.y;
                        const dist = Math.hypot(dx, dy) || 0.001;

                        if (dist < revealRadius) {
                            const falloff = 1 - dist / revealRadius;
                            const smooth = falloff * falloff * (3 - 2 * falloff);
                            const push = falloff * 28;
                            targetX = p.homeX + (dx / dist) * push + Math.cos(t + p.phase) * 3;
                            targetY = p.homeY + (dy / dist) * push + Math.sin(t + p.phase) * 3;
                            targetAlpha = smooth * 0.95;
                            targetScale = 0.75 + smooth * 0.7;
                            tilt = (dx / dist) * smooth * 0.25;
                        }
                    }

                    p.x += (targetX - p.x) * 0.16;
                    p.y += (targetY - p.y) * 0.16;
                    p.alpha += (targetAlpha - p.alpha) * 0.15;
                    p.scale += (targetScale - p.scale) * 0.15;

                    if (p.alpha < 0.01) continue;

                    const s = p.size * p.scale;
                    ctx.globalAlpha = p.alpha;
                    if (Math.abs(tilt) > 0.01) {
                        ctx.save();
                        ctx.translate(p.x, p.y);
                        ctx.rotate(tilt);
                        ctx.drawImage(p.sprite, -s * 0.5, -s * 0.5, s, s);
                        ctx.restore();
                    } else {
                        ctx.drawImage(p.sprite, p.x - s * 0.5, p.y - s * 0.5, s, s);
                    }
                }

                ctx.globalAlpha = 1;
                if (!reducedMotion) {
                    requestAnimationFrame(draw);
                }
            }

            resize();
            seedParticles();
            draw();
            window.addEventListener('resize', () => {
                resize();
                seedParticles();
            });
        })();
    </script>
</body>
</html>
