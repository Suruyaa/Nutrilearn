    <script>
        // Redirect to /login on 401 (24h idle expiry or login from another device).
        (function installSessionGuard() {
            const origFetch = window.fetch.bind(window);
            let redirecting = false;
            window.fetch = async (...args) => {
                const res = await origFetch(...args);
                if (res.status === 401 && !redirecting) {
                    const url = typeof args[0] === 'string' ? args[0] : (args[0]?.url || '');
                    if (url.startsWith('/api/')) {
                        redirecting = true;
                        window.location.href = '/login';
                    }
                }
                return res;
            };
        })();

        function nutrilearnApp() {
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const initialAkgId = @json($user->akg_standard_id);
            const initialTab = @json($initialTab ?? 'menu');
            const initialAnthropometry = @json($initialAnthropometry ?? null);
            const tourConfig = window.__NUTRILEARN_TOUR_CONFIG__ || { skipGuidedTour: false, autoStartIntro: false, autoStartCompose: false };
            const shouldAutoStartTour = Boolean(tourConfig.autoStartIntro);
            const shouldAutoStartComposeTour = Boolean(tourConfig.autoStartCompose);
            const draftKey = 'nutrilearn_menu_draft_u{{ $user->id }}';
            const tabRoutes = {
                menu: '/menu',
                scan: '/scan',
                chat: '/chatbot',
                logs: '/riwayat',
                feedback: '/saran',
                recap: '/rekap',
                memory: '/audit',
                admin: '/akun',
            };
            const pathToTab = Object.fromEntries(Object.entries(tabRoutes).map(([k, v]) => [v, k]));

            return {
                sidebarOpen: false,
                clockText: '',
                tab: initialTab,
                shouldAutoStartTour,
                shouldAutoStartComposeTour,
                onboardingCompleted: !shouldAutoStartTour,
                composeTourCompleted: !shouldAutoStartComposeTour,
                toast: { visible: false, message: '', type: 'success', timer: null },
                akgList: [],
                selectedAkgId: initialAkgId,
                akgDropdownOpen: false,
                akgHighlightIndex: 0,
                menuStep: 'imt',
                imtConfirmedThisSession: false,
                anthropometry: initialAnthropometry || { has_profile: false, correction_factor: 1.0 },
                antroForm: {
                    jenis_kelamin: initialAnthropometry?.jenis_kelamin || 'L',
                    umur_tahun: initialAnthropometry?.umur_tahun ?? '',
                    umur_bulan: initialAnthropometry?.umur_bulan ?? '',
                    berat_badan_kg: initialAnthropometry?.berat_badan_kg ?? '',
                    tinggi_badan_cm: initialAnthropometry?.tinggi_badan_cm ?? '',
                    lingkar_pinggang_cm: initialAnthropometry?.lingkar_pinggang_cm ?? '',
                },
                savingAnthropometry: false,
                antroError: '',
                searchQuery: '',
                searchResults: [],
                searchingFoods: false,
                searchAbortCtrl: null,
                searchCache: {},
                mealType: 'siang',
                menuItems: [],
                calcResult: null,
                showFullNutritionModal: false,
                calcRequestId: 0,
                calculatingMenu: false,
                animRaf: null,
                anim: {
                    energi: 0, natrium: 0, protein: 0, kalium: 0,
                    tEnergi: 0, tNatrium: 0, tProtein: 0, tKalium: 0,
                    pEnergi: 0, pNatrium: 0, pProtein: 0, pKalium: 0,
                    serat: 0, kalsium: 0, besi: 0, vitC: 0,
                    pSerat: 0, pKalsium: 0, pBesi: 0, pVitC: 0,
                },
                imtAnimRaf: null,
                imtAnim: {
                    imt: 0, refWeight: 0, factor: 1,
                    energi: 0, protein: 0, lemak: 0, karbo: 0, natrium: 0,
                    targetEnergi: 0, targetMin: 0, targetMax: 0,
                },
                myLogs: [],
                loadingLogs: false,
                selectedMyLogIds: [],
                detailModalMode: 'dosen',

                feedbackList: [],
                feedbackCounts: { total: 0, tambah: 0, sesuaikan: 0, hilangkan: 0, bug: 0, baru: 0 },
                feedbackCanManage: @json($user->canAuditMemory()),
                loadingFeedback: false,
                submittingFeedback: false,
                feedbackError: '',
                feedbackFilterCategory: 'all',
                feedbackFilterStatus: 'all',
                feedbackForm: {
                    category: 'tambah',
                    feature_area: 'Menu Composer',
                    title: '',
                    message: '',
                },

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
                loadingRecap: false,
                showStudentDetailModal: false,
                loadingStudentDetail: false,
                studentDetail: null,
                selectedRecapLogId: 'all',
                memoryData: { verified_dishes: [], learning_queue: [] },
                loadingMemory: false,
                currentUserId: @json($user->id),
                adminUsers: [],
                loadingAdminUsers: false,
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
                    this.syncAnimatedMetrics(true);
                    this.syncImtAnimatedMetrics(true);
                    await this.restoreMenuDraft();
                    this.loadTabData(this.tab);

                    this.maybeStartIntroTour();
                },

                maybeStartIntroTour() {
                    if (!this.shouldAutoStartTour || this.onboardingCompleted) return;
                    setTimeout(() => {
                        if (!this.shouldAutoStartTour || this.onboardingCompleted) return;
                        this.startTour(false, 'intro');
                    }, 600);
                },

                maybeStartComposeTour() {
                    if (!this.shouldAutoStartComposeTour || this.composeTourCompleted) return;
                    setTimeout(() => {
                        if (this.tab !== 'menu' || this.menuStep !== 'compose') return;
                        if (!this.shouldAutoStartComposeTour || this.composeTourCompleted) return;
                        this.startTour(false, 'compose');
                    }, 350);
                },

                startTour(manual = false, explicitScope = null) {
                    if (!window.NutrilearnTour) return;
                    const scope = explicitScope || (this.tab === 'menu' && this.menuStep === 'compose' ? 'compose' : 'intro');
                    if (manual && scope === 'intro' && this.tab !== 'menu') {
                        this.switchTab('menu');
                    }
                    this.$nextTick(() => {
                        window.NutrilearnTour.start(scope, {
                            force: manual,
                            onComplete: (doneScope) => this.markTourCompleted(doneScope),
                        });
                    });
                },

                async markTourCompleted(scope = 'intro') {
                    const normalized = scope === 'compose' ? 'compose' : 'intro';
                    if (normalized === 'intro' && this.onboardingCompleted) return;
                    if (normalized === 'compose' && this.composeTourCompleted) return;

                    if (normalized === 'intro') {
                        this.onboardingCompleted = true;
                        this.shouldAutoStartTour = false;
                    } else {
                        this.composeTourCompleted = true;
                        this.shouldAutoStartComposeTour = false;
                    }

                    try {
                        await fetch('/api/profile/tour-status', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            body: JSON.stringify({ scope: normalized }),
                        });
                    } catch (_) {
                        // Abaikan error jaringan agar tidak mengganggu UI.
                    }
                },

                syncAnimatedMetrics(instant = false) {
                    const akg = this.selectedAkg();
                    const evalTargets = this.calcResult?.akg_evaluation?.targets || null;
                    const factor = Number(this.anthropometry?.correction_factor || 1.0);
                    const baseNa = akg ? Number(akg.natrium_mg || 0) : 0;
                    const t = this.calcResult?.totals || null;
                    const p = this.calcResult?.akg_evaluation?.percentages || null;

                    const target = {
                        energi: t ? Number(t.energi_kkal || 0) : 0,
                        natrium: t ? Number(t.natrium_mg || 0) : 0,
                        protein: t ? Number(t.protein_total_g || 0) : 0,
                        kalium: t ? Number(t.kalium_mg || 0) : 0,
                        tEnergi: evalTargets ? Number(evalTargets.energi_kkal || 0) : this.effectiveAkgTargets().energi,
                        tNatrium: evalTargets ? Number(evalTargets.natrium_mg || 0) : this.effectiveAkgTargets().natrium,
                        tProtein: evalTargets ? Number(evalTargets.protein_total_g || 0) : this.effectiveAkgTargets().protein,
                        tKalium: evalTargets ? Number(evalTargets.kalium_mg || 0) : this.effectiveAkgTargets().kalium,
                        pEnergi: p ? Number(p.energi_kkal || 0) : 0,
                        pNatrium: p ? Number(p.natrium_mg || 0) : 0,
                        pProtein: p ? Number(p.protein_total_g || 0) : 0,
                        pKalium: p ? Number(p.kalium_mg || 0) : 0,
                        serat: t ? Number(t.serat_g || 0) : 0,
                        kalsium: t ? Number(t.kalsium_mg || 0) : 0,
                        besi: t ? Number(t.besi_mg || 0) : 0,
                        vitC: t ? Number(t.vit_c_mg || 0) : 0,
                        pSerat: p ? Number(p.serat_g || 0) : 0,
                        pKalsium: p ? Number(p.kalsium_mg || 0) : 0,
                        pBesi: p ? Number(p.besi_mg || 0) : 0,
                        pVitC: p ? Number(p.vit_c_mg || 0) : 0,
                    };

                    if (this.animRaf) cancelAnimationFrame(this.animRaf);
                    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    if (instant || reduced) {
                        Object.assign(this.anim, target);
                        return;
                    }

                    const start = { ...this.anim };
                    const keys = Object.keys(target);
                    const duration = 420;
                    const t0 = performance.now();

                    const step = (now) => {
                        const raw = Math.min(1, (now - t0) / duration);
                        const eased = 1 - Math.pow(1 - raw, 3);
                        for (let i = 0; i < keys.length; i++) {
                            const k = keys[i];
                            this.anim[k] = start[k] + (target[k] - start[k]) * eased;
                        }
                        if (raw < 1) {
                            this.animRaf = requestAnimationFrame(step);
                        } else {
                            Object.assign(this.anim, target);
                            this.animRaf = null;
                        }
                    };
                    this.animRaf = requestAnimationFrame(step);
                },

                syncImtAnimatedMetrics(instant = false) {
                    const p = this.liveImtPreview();
                    const target = p.valid ? {
                        imt: Number(p.imt || 0),
                        refWeight: Number(p.refWeight || 0),
                        factor: Number(p.factor || 1),
                        energi: Number(p.targets?.energi || 0),
                        protein: Number(p.targets?.protein || 0),
                        lemak: Number(p.targets?.lemak || 0),
                        karbo: Number(p.targets?.karbo || 0),
                        natrium: Number(p.targets?.natrium || 0),
                        targetEnergi: Number(p.targetTerapiEnergi || 0),
                        targetMin: Number(p.targetTurunKg?.min || 0),
                        targetMax: Number(p.targetTurunKg?.max || 0),
                    } : {
                        imt: 0, refWeight: 0, factor: 1,
                        energi: 0, protein: 0, lemak: 0, karbo: 0, natrium: 0,
                        targetEnergi: 0, targetMin: 0, targetMax: 0,
                    };

                    if (this.imtAnimRaf) cancelAnimationFrame(this.imtAnimRaf);
                    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    if (instant || reduced) {
                        Object.assign(this.imtAnim, target);
                        return;
                    }

                    const start = { ...this.imtAnim };
                    const keys = Object.keys(target);
                    if (keys.every(k => Math.abs(target[k] - start[k]) < 0.0001)) {
                        Object.assign(this.imtAnim, target);
                        return;
                    }

                    const duration = 380;
                    const t0 = performance.now();
                    const step = (now) => {
                        const raw = Math.min(1, (now - t0) / duration);
                        const eased = 1 - Math.pow(1 - raw, 3);
                        for (let i = 0; i < keys.length; i++) {
                            const k = keys[i];
                            this.imtAnim[k] = start[k] + (target[k] - start[k]) * eased;
                        }
                        if (raw < 1) {
                            this.imtAnimRaf = requestAnimationFrame(step);
                        } else {
                            Object.assign(this.imtAnim, target);
                            this.imtAnimRaf = null;
                        }
                    };
                    this.imtAnimRaf = requestAnimationFrame(step);
                },

                persistMenuDraft() {
                    try {
                        if (this.menuItems.length === 0) {
                            localStorage.removeItem(draftKey);
                            return;
                        }
                        localStorage.setItem(draftKey, JSON.stringify({
                            mealType: this.mealType,
                            menuItems: this.menuItems,
                        }));
                    } catch (_) {}
                },

                async restoreMenuDraft() {
                    try {
                        const raw = localStorage.getItem(draftKey);
                        if (!raw) return;
                        const parsed = JSON.parse(raw);
                        if (parsed && ['pagi', 'siang', 'malam', 'selingan'].includes(parsed.mealType)) {
                            this.mealType = parsed.mealType;
                        }
                        if (parsed && Array.isArray(parsed.menuItems) && parsed.menuItems.length > 0) {
                            this.menuItems = parsed.menuItems
                                .filter(i => i && i.kode_pangan && i.nama_pangan)
                                .map(i => ({
                                    uid: i.uid || (Date.now() + Math.random()),
                                    kode_pangan: String(i.kode_pangan),
                                    nama_pangan: String(i.nama_pangan),
                                    berat_g: Number(i.berat_g) > 0 ? Number(i.berat_g) : 100,
                                    urt_label: i.urt_label || null,
                                }));
                            if (this.menuItems.length > 0) {
                                await this.recalculateMenu();
                            }
                        }
                    } catch (_) {}
                },

                clearMenuDraft() {
                    this.menuItems = [];
                    this.calcResult = null;
                    this.calcRequestId++;
                    this.syncAnimatedMetrics();
                    try { localStorage.removeItem(draftKey); } catch (_) {}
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
                    if (name === 'feedback') this.loadFeedback();
                    if (name === 'recap') this.loadRecap();
                    if (name === 'memory') this.loadMemory();
                    if (name === 'admin') this.loadAdminUsers();
                },

                updateClock() {
                    const now = new Date();
                    this.clockText = now.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
                        + ', ' + now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
                },

                selectedAkg() {
                    return this.akgList.find(a => Number(a.id) === Number(this.selectedAkgId)) || null;
                },

                akgConditionOf(akg) {
                    const kat = String(akg?.kategori || '').toLowerCase();
                    if (kat.includes('hamil')) return 'hamil';
                    if (kat.includes('menyusui')) return 'menyusui';
                    return null;
                },

                resolveBaseWomanAkg() {
                    const raw = this.antroForm.umur_tahun;
                    const umur = (raw !== '' && raw !== null && raw !== undefined && !Number.isNaN(Number(raw)))
                        ? Number(raw)
                        : 25;
                    let group = '19 - 29 tahun';
                    if (umur >= 10 && umur <= 12) group = '10 - 12 tahun';
                    else if (umur >= 13 && umur <= 15) group = '13 - 15 tahun';
                    else if (umur >= 16 && umur <= 18) group = '16 - 18 tahun';
                    else if (umur >= 19 && umur <= 29) group = '19 - 29 tahun';
                    else if (umur >= 30 && umur <= 49) group = '30 - 49 tahun';
                    else if (umur >= 50 && umur <= 64) group = '50 - 64 tahun';
                    else if (umur >= 65 && umur <= 80) group = '65 - 80 tahun';
                    else if (umur > 80) group = '80+ tahun';

                    return this.akgList.find(a => a.kategori === 'Perempuan' && a.kelompok_umur === group)
                        || this.akgList.find(a => a.kategori === 'Perempuan' && a.kelompok_umur === '19 - 29 tahun')
                        || null;
                },

                formatAkgOptionLabel(a) {
                    const cond = this.akgConditionOf(a);
                    if (cond === 'hamil' || cond === 'menyusui') {
                        const title = cond === 'hamil' ? 'Hamil' : 'Menyusui';
                        const base = this.resolveBaseWomanAkg();
                        const addE = Math.round(Number(a.energi_kkal || 0));
                        const totalE = base ? Math.round(Number(base.energi_kkal || 0) + addE) : addE;
                        return base
                            ? `${title} (${a.kelompok_umur}) — ${totalE} kkal (+${addE})`
                            : `${title} (${a.kelompok_umur}) (+${addE} kkal)`;
                    }
                    return `${a.kategori} (${a.kelompok_umur}) - ${Math.round(Number(a.energi_kkal || 0))} kkal`;
                },

                effectiveAkgLabel() {
                    const akg = this.selectedAkg();
                    if (!akg) return '-';
                    const cond = this.akgConditionOf(akg);
                    if (cond) {
                        const base = this.resolveBaseWomanAkg();
                        const title = cond === 'hamil' ? 'Hamil' : 'Menyusui';
                        return base
                            ? `${base.kategori} (${base.kelompok_umur}) + ${title} (${akg.kelompok_umur})`
                            : `${title} (${akg.kelompok_umur})`;
                    }
                    return `${akg.kategori} • ${akg.kelompok_umur}`;
                },

                effectiveAkgTargets() {
                    const akg = this.selectedAkg();
                    if (!akg) {
                        return { energi: 0, protein: 0, serat: 0, natrium: 0, kalium: 0, kalsium: 0, besi: 0, vitC: 0 };
                    }
                    const cond = this.akgConditionOf(akg);
                    const base = cond ? (this.resolveBaseWomanAkg() || akg) : akg;
                    const add = (cond && base !== akg) ? akg : null;
                    const factor = Number(this.anthropometry?.correction_factor || 1.0);
                    return {
                        energi: Math.round((Number(base.energi_kkal || 0) * factor) + Number(add?.energi_kkal || 0)),
                        protein: Math.round(((Number(base.protein_g || 0) * factor) + Number(add?.protein_g || 0)) * 10) / 10,
                        serat: Math.round(((Number(base.serat_g || 0) * factor) + Number(add?.serat_g || 0)) * 10) / 10,
                        natrium: Math.round(Number(base.natrium_mg || 0) + Number(add?.natrium_mg || 0)),
                        kalium: Math.round(Number(base.kalium_mg || 0) + Number(add?.kalium_mg || 0)),
                        kalsium: Math.round(Number(base.kalsium_mg || 0) + Number(add?.kalsium_mg || 0)),
                        besi: Math.round((Number(base.besi_mg || 0) + Number(add?.besi_mg || 0)) * 10) / 10,
                        vitC: Math.round((Number(base.vit_c_mg || 0) + Number(add?.vit_c_mg || 0)) * 10) / 10,
                    };
                },

                toggleAkgDropdown() {
                    this.akgDropdownOpen = !this.akgDropdownOpen;
                    if (!this.akgDropdownOpen) return;
                    const index = this.akgList.findIndex(a => Number(a.id) === Number(this.selectedAkgId));
                    this.akgHighlightIndex = index >= 0 ? index : 0;
                    this.scrollAkgHighlightIntoView();
                },

                moveAkgHighlight(step) {
                    if (!this.akgDropdownOpen) {
                        this.toggleAkgDropdown();
                        return;
                    }
                    const total = this.akgList.length;
                    if (total === 0) return;
                    this.akgHighlightIndex = (this.akgHighlightIndex + step + total) % total;
                    this.scrollAkgHighlightIntoView();
                },

                scrollAkgHighlightIntoView() {
                    this.$nextTick(() => {
                        const option = this.$refs.akgList?.querySelector(`[data-akg-index="${this.akgHighlightIndex}"]`);
                        option?.scrollIntoView({ block: 'nearest' });
                    });
                },

                chooseAkgHighlighted() {
                    const item = this.akgList[this.akgHighlightIndex];
                    if (item) this.selectAkg(item);
                },

                selectAkg(item) {
                    this.akgDropdownOpen = false;
                    if (!item || Number(item.id) === Number(this.selectedAkgId)) return;
                    this.selectedAkgId = item.id;
                    this.saveAkgAndRecalculate();
                },

                imtBadgeClass(tone) {
                    const map = {
                        sky: 'bg-sky-100 text-sky-800',
                        emerald: 'bg-emerald-100 text-emerald-800',
                        amber: 'bg-amber-100 text-amber-800',
                        orange: 'bg-orange-100 text-orange-800',
                        rose: 'bg-rose-100 text-rose-800',
                    };
                    return map[tone] || 'bg-slate-100 text-slate-700';
                },

                imtDotClass(tone) {
                    const map = {
                        sky: 'bg-sky-500',
                        emerald: 'bg-[#059669]',
                        amber: 'bg-amber-500',
                        orange: 'bg-orange-500',
                        rose: 'bg-rose-600',
                    };
                    return map[tone] || 'bg-slate-400';
                },

                natriumTone(percent) {
                    const value = Number(percent || 0);
                    if (value >= 100) return { key: 'over', color: '#EF4444', text: '#DC2626', label: 'Melebihi Batas' };
                    if (value >= 75) return { key: 'near', color: '#F59E0B', text: '#B45309', label: 'Mendekati Batas' };
                    return { key: 'safe', color: '#64748B', text: '#64748B', label: 'Aman' };
                },

                natriumState() {
                    return this.natriumTone(this.anim?.pNatrium ?? 0);
                },

                macroBadgeClass(tone) {
                    const map = {
                        sky: 'bg-[#EFF6FF] text-[#2563EB]',
                        emerald: 'bg-[#ECFDF5] text-[#059669]',
                        amber: 'bg-[#FEF2F2] text-[#DC2626]',
                        rose: 'bg-[#FEF2F2] text-[#DC2626]',
                    };
                    return map[tone] || 'bg-slate-100 text-slate-600';
                },

                openImtStep() {
                    this.menuStep = 'imt';
                    this.antroError = '';
                    if (this.tab !== 'menu') {
                        this.switchTab('menu');
                    }
                },

                isBalitaForm() {
                    const raw = this.antroForm.umur_tahun;
                    if (raw === '' || raw === null || raw === undefined) return false;
                    const umur = Number(raw);
                    return !Number.isNaN(umur) && umur >= 0 && umur < 5;
                },

                showWaistField() {
                    if (this.akgConditionOf(this.selectedAkg()) === 'hamil') return false;
                    const raw = this.antroForm.umur_tahun;
                    if (raw === '' || raw === null || raw === undefined) return true;
                    const umur = Number(raw);
                    return Number.isNaN(umur) || umur >= 18;
                },

                heightLabel() {
                    const raw = this.antroForm.umur_bulan;
                    const hasMonth = raw !== '' && raw !== null && raw !== undefined && !Number.isNaN(Number(raw));
                    return this.isBalitaForm() && hasMonth && Number(raw) < 24
                        ? 'Panjang Badan (cm)'
                        : 'Tinggi Badan (cm)';
                },

                formatZ(value) {
                    if (value === null || value === undefined || value === '') return '-';
                    const n = Number(value);
                    if (Number.isNaN(n)) return '-';
                    return `${n >= 0 ? '+' : ''}${n.toFixed(2).replace('.', ',')}`;
                },

                formatUsia(antro) {
                    if (!antro) return '-';
                    if (antro.metode_klasifikasi === 'who_2006_balita' && antro.umur_bulan !== null && antro.umur_bulan !== undefined) {
                        return `${antro.umur_bulan} bln`;
                    }
                    return `${antro.umur_tahun ?? '-'} thn`;
                },

                onUmurTahunChanged() {
                    if (!this.isBalitaForm()) {
                        this.antroForm.umur_bulan = '';
                    } else {
                        const year = Number(this.antroForm.umur_tahun);
                        const raw = this.antroForm.umur_bulan;
                        const hasMonth = raw !== '' && raw !== null && raw !== undefined && !Number.isNaN(Number(raw));
                        const month = hasMonth ? Number(raw) : null;
                        if (year >= 0 && year < 5 && (month === null || Math.floor(month / 12) !== year)) {
                            this.antroForm.umur_bulan = year * 12;
                        }
                    }
                    this.syncAkgFromDemographics();
                    this.syncImtAnimatedMetrics();
                },

                onUmurBulanChanged() {
                    const raw = this.antroForm.umur_bulan;
                    const hasMonth = raw !== '' && raw !== null && raw !== undefined && !Number.isNaN(Number(raw));
                    if (this.isBalitaForm() && hasMonth) {
                        const bulan = Number(raw);
                        if (bulan >= 0 && bulan <= 59) {
                            this.antroForm.umur_tahun = Math.floor(bulan / 12);
                        }
                    }
                    this.syncAkgFromDemographics();
                    this.syncImtAnimatedMetrics();
                },

                syncAkgFromDemographics() {
                    // Jangan menimpa pilihan Hamil/Menyusui bila user masih memilih Perempuan dewasa.
                    const currentAkg = this.selectedAkg();
                    if (this.antroForm.jenis_kelamin === 'P' && this.akgConditionOf(currentAkg) !== null) {
                        const rawU = Number(this.antroForm.umur_tahun);
                        if (!Number.isNaN(rawU) && rawU >= 13) return;
                    }

                    const yearRaw = this.antroForm.umur_tahun;
                    const hasYear = yearRaw !== null && yearRaw !== undefined && String(yearRaw).trim() !== '';
                    if (!hasYear || this.akgList.length === 0) return;
                    const umur = Number(yearRaw);
                    if (Number.isNaN(umur) || umur < 0) return;

                    const monthRaw = this.antroForm.umur_bulan;
                    const hasMonth = monthRaw !== null && monthRaw !== undefined && String(monthRaw).trim() !== '';
                    const bulan = hasMonth ? Number(monthRaw) : null;

                    let kategori = this.antroForm.jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki';
                    let group = '19 - 29 tahun';

                    if (umur < 5) {
                        if (bulan === null || Number.isNaN(bulan) || bulan < 0 || bulan > 59) return;
                        kategori = 'Bayi / Anak';
                        if (bulan <= 5) {
                            group = '0 - 5 bulan';
                        } else if (bulan <= 11) {
                            group = '6 - 11 bulan';
                        } else if (bulan <= 47) {
                            group = '1 - 3 tahun';
                        } else {
                            group = '4 - 6 tahun';
                        }
                    } else if (umur <= 9) {
                        kategori = 'Bayi / Anak';
                        group = umur <= 6 ? '4 - 6 tahun' : '7 - 9 tahun';
                    } else if (umur <= 12) {
                        group = '10 - 12 tahun';
                    } else if (umur <= 15) {
                        group = '13 - 15 tahun';
                    } else if (umur <= 18) {
                        group = '16 - 18 tahun';
                    } else if (umur <= 29) {
                        group = '19 - 29 tahun';
                    } else if (umur <= 49) {
                        group = '30 - 49 tahun';
                    } else if (umur <= 64) {
                        group = '50 - 64 tahun';
                    } else if (umur <= 80) {
                        group = '65 - 80 tahun';
                    } else {
                        group = '80+ tahun';
                    }

                    const match = this.akgList.find(a => a.kategori === kategori && a.kelompok_umur === group);
                    if (match) {
                        this.selectedAkgId = match.id;
                    }
                },

                liveImtPreview() {
                    return window.computeImtPreview({
                        jenis_kelamin: this.antroForm.jenis_kelamin,
                        umur_tahun: this.antroForm.umur_tahun,
                        umur_bulan: this.antroForm.umur_bulan,
                        berat_badan_kg: this.antroForm.berat_badan_kg,
                        tinggi_badan_cm: this.antroForm.tinggi_badan_cm,
                        lingkar_pinggang_cm: this.antroForm.lingkar_pinggang_cm,
                    }, this.selectedAkg(), this.resolveBaseWomanAkg());
                },

                async saveAnthropometryAndContinue() {
                    this.antroError = '';
                    const preview = this.liveImtPreview();
                    const isBalita = this.isBalitaForm();
                    const monthRaw = String(this.antroForm.umur_bulan ?? '').trim();
                    if (!preview.valid) {
                        this.antroError = isBalita && monthRaw === ''
                            ? 'Umur dalam bulan wajib diisi untuk anak di bawah 5 tahun.'
                            : 'Lengkapi umur, berat badan, dan tinggi badan yang valid.';
                        return;
                    }

                    this.savingAnthropometry = true;
                    try {
                        const lpRaw = String(this.antroForm.lingkar_pinggang_cm ?? '').trim();
                        const res = await fetch('/api/profile/anthropometry', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            body: JSON.stringify({
                                jenis_kelamin: this.antroForm.jenis_kelamin,
                                umur_tahun: Number(this.antroForm.umur_tahun),
                                umur_bulan: isBalita ? Number(this.antroForm.umur_bulan) : null,
                                berat_badan_kg: Number(this.antroForm.berat_badan_kg),
                                tinggi_badan_cm: Number(this.antroForm.tinggi_badan_cm),
                                lingkar_pinggang_cm: this.showWaistField() && lpRaw !== '' ? Number(lpRaw) : null,
                                akg_standard_id: this.selectedAkgId || null,
                            }),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            this.antroError = data.message || 'Gagal menyimpan data tubuh.';
                            return;
                        }
                        this.anthropometry = data.anthropometry;
                        if (data.anthropometry?.umur_tahun !== null && data.anthropometry?.umur_tahun !== undefined) {
                            this.antroForm.umur_tahun = data.anthropometry.umur_tahun;
                        }
                        if (data.anthropometry?.umur_bulan !== null && data.anthropometry?.umur_bulan !== undefined) {
                            this.antroForm.umur_bulan = data.anthropometry.umur_bulan;
                        } else if (!isBalita) {
                            this.antroForm.umur_bulan = '';
                        }
                        if (data.akg_standard_id) {
                            this.selectedAkgId = data.akg_standard_id;
                        }
                        this.imtConfirmedThisSession = true;
                        this.menuStep = 'compose';
                        if (this.menuItems.length > 0) {
                            await this.recalculateMenu();
                        } else {
                            this.syncAnimatedMetrics();
                        }
                        this.maybeStartComposeTour();
                        const saved = this.anthropometry;
                        if (saved.metode_klasifikasi === 'who_2006_balita' && saved.status_balita?.bb_tb) {
                            const label = saved.status_balita.label_bb_tb || 'BB/TB';
                            this.showToast(`Status gizi ${label} ${saved.imt_kategori} (z ${this.formatZ(saved.status_balita.bb_tb.z_score)}) tersimpan.`);
                        } else if (saved.metode_klasifikasi === 'imt_u_who_2007') {
                            this.showToast(`IMT/U ${saved.imt_kategori} (z ${this.formatZ(saved.imt_z_score)}) tersimpan.`);
                        } else {
                            this.showToast(`IMT ${Number(saved.imt).toFixed(2)} (${saved.imt_kategori}) tersimpan.`);
                        }
                    } catch (_) {
                        this.antroError = 'Gagal terhubung ke server. Silakan coba lagi.';
                    } finally {
                        this.savingAnthropometry = false;
                    }
                },

                async saveAkgAndRecalculate() {
                    // Jika memilih profil Hamil / Menyusui, otomatis sinkronkan jenis kelamin ke Perempuan.
                    if (this.akgConditionOf(this.selectedAkg()) !== null) {
                        this.antroForm.jenis_kelamin = 'P';
                    }
                    this.syncAnimatedMetrics();
                    this.syncImtAnimatedMetrics();
                    if (this.selectedAkgId) {
                        const res = await fetch('/api/profile/akg', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            body: JSON.stringify({ akg_standard_id: this.selectedAkgId }),
                        });
                        if (res.ok) {
                            const data = await res.json();
                            if (data.anthropometry) {
                                this.anthropometry = data.anthropometry;
                            }
                        }
                        const prof = this.selectedAkg();
                        if (prof) {
                            this.showToast(`Profil AKG: ${prof.kategori} (${prof.kelompok_umur})`);
                        }
                    }
                    await this.recalculateMenu();
                    this.syncAnimatedMetrics();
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
                    this.persistMenuDraft();
                    const reqId = ++this.calcRequestId;
                    if (this.menuItems.length === 0) {
                        this.calcResult = null;
                        this.calculatingMenu = false;
                        this.syncAnimatedMetrics();
                        return;
                    }
                    this.calculatingMenu = true;
                    try {
                        const res = await fetch('/api/menu/calculate', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            body: JSON.stringify({ akg_standard_id: this.selectedAkgId, items: this.menuItems }),
                        });
                        const data = await res.json();
                        if (reqId !== this.calcRequestId) return;
                        this.calcResult = data;
                        this.syncAnimatedMetrics();
                    } finally {
                        if (reqId === this.calcRequestId) this.calculatingMenu = false;
                    }
                },

                showToast(message, type = 'success') {
                    clearTimeout(this.toast.timer);
                    this.toast.message = message;
                    this.toast.type = type;
                    this.toast.visible = true;
                    this.toast.timer = setTimeout(() => { this.toast.visible = false; }, 3200);
                },

                async copyFullNutrition() {
                    if (!this.calcResult) return;
                    const t = this.calcResult.totals;
                    const m = this.calcResult.macro_energy_percent || {};
                    const prof = this.selectedAkg();
                    const text = [
                        `Total Analisis Gizi — Nutrilearn UYM`,
                        prof ? `Profil AKG: ${prof.kategori} (${prof.kelompok_umur})` : '',
                        `Energi: ${t.energi_kkal} kkal | Air: ${t.air_g} g`,
                        `Protein: ${t.protein_total_g} g (${m.protein_pct ?? 0}%) | Lemak: ${t.lemak_g} g (${m.lemak_pct ?? 0}%) | Karbohidrat: ${t.karbohidrat_g} g (${m.karbohidrat_pct ?? 0}%)`,
                        `Serat: ${t.serat_g} g`,
                        `Natrium: ${t.natrium_mg} mg | Kalium: ${t.kalium_mg} mg | Rasio Na:K: ${this.calcResult.na_k_ratio ?? '-'}`,
                        `Kalsium: ${t.kalsium_mg} mg | Fosfor: ${t.fosfor_mg} mg | Magnesium: ${t.magnesium_mg} mg | Besi: ${t.besi_mg} mg | Seng: ${t.seng_mg} mg | Tembaga: ${t.tembaga_mg} mg | Selenium: ${t.selenium_mcg} mcg`,
                        `Vit A: ${t.vit_a_mcg} mcg | Karoten: ${t.karoten_total_mcg ?? 0} mcg | B1: ${t.thiamin_b1_mg} mg | B2: ${t.riboflavin_b2_mg} mg | B3: ${t.niasin_b3_mg} mg | Folat: ${t.folat_mcg} mcg | B12: ${t.vit_b12_mcg} mcg | Vit C: ${t.vit_c_mg} mg | Vit D: ${t.vit_d_mcg} mcg | Vit E: ${t.vit_e_mg} mg | Vit K: ${t.vit_k_mcg} mcg`,
                    ].filter(Boolean).join('\n');
                    try {
                        await navigator.clipboard.writeText(text);
                        this.showToast('Ringkasan 28 zat gizi berhasil disalin!');
                    } catch (_) {
                        this.showToast('Gagal menyalin ke clipboard.', 'error');
                    }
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
                    this.loadingLogs = true;
                    try {
                        const res = await fetch('/api/menu/logs');
                        this.myLogs = await res.json();
                        const validIds = new Set(this.myLogs.map(l => l.id));
                        this.selectedMyLogIds = this.selectedMyLogIds.filter(id => validIds.has(id));
                    } finally {
                        this.loadingLogs = false;
                    }
                },

                toggleMyLogSelection(logId) {
                    if (this.selectedMyLogIds.includes(logId)) {
                        this.selectedMyLogIds = this.selectedMyLogIds.filter(id => id !== logId);
                    } else {
                        this.selectedMyLogIds = [...this.selectedMyLogIds, logId];
                    }
                },

                allMyLogsSelected() {
                    return this.myLogs.length > 0 && this.selectedMyLogIds.length === this.myLogs.length;
                },

                toggleSelectAllMyLogs() {
                    if (this.allMyLogsSelected()) {
                        this.selectedMyLogIds = [];
                    } else {
                        this.selectedMyLogIds = this.myLogs.map(l => l.id);
                    }
                },

                myLogsExportUrl() {
                    if (this.selectedMyLogIds.length === 0) {
                        return '/api/menu/logs/export-xlsx';
                    }
                    return `/api/menu/logs/export-xlsx?log_ids=${this.selectedMyLogIds.join(',')}`;
                },

                detailModalExportUrl() {
                    if (this.detailModalMode === 'self') {
                        return this.selectedRecapLogId === 'all'
                            ? '/api/menu/logs/export-xlsx'
                            : `/api/menu/logs/export-xlsx?log_ids=${this.selectedRecapLogId}`;
                    }
                    const sid = this.studentDetail?.student?.id;
                    if (!sid) return '#';
                    return this.selectedRecapLogId === 'all'
                        ? `/api/dosen/recap/${sid}/export-xlsx`
                        : `/api/dosen/recap/${sid}/export-xlsx?log_ids=${this.selectedRecapLogId}`;
                },

                async openMyLogDetail(initialLogId = 'all') {
                    if (!this.myLogs || this.myLogs.length === 0) return;
                    this.detailModalMode = 'self';
                    this.showStudentDetailModal = true;
                    this.loadingStudentDetail = true;
                    this.studentDetail = { student: { name: @json($user->name), username: @json($user->username) }, overall: null, logs: [] };
                    this.selectedRecapLogId = initialLogId;
                    try {
                        const res = await fetch('/api/menu/logs/detail', {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) {
                            this.showStudentDetailModal = false;
                            this.showToast('Gagal memuat detail log makan.', 'error');
                            return;
                        }
                        this.studentDetail = await res.json();
                        if (initialLogId !== 'all' && !(this.studentDetail.logs || []).some(l => l.id === initialLogId)) {
                            this.selectedRecapLogId = 'all';
                        }
                    } catch (_) {
                        this.showStudentDetailModal = false;
                        this.showToast('Gagal terhubung ke server.', 'error');
                    } finally {
                        this.loadingStudentDetail = false;
                    }
                },

                selectScanCandidate(ing, kodePangan) {
                    const found = (ing.candidates || []).find(c => c.kode_pangan === kodePangan);
                    if (found) {
                        ing.matched_kode_pangan = found.kode_pangan;
                        ing.matched_nama_pangan = found.nama_pangan;
                    }
                },

                feedbackCategoryMeta(category) {
                    const map = {
                        tambah: { label: '+ Ditambahkan', badge: 'bg-emerald-100 text-emerald-800' },
                        sesuaikan: { label: '~ Disesuaikan', badge: 'bg-amber-100 text-amber-800' },
                        hilangkan: { label: '- Dihilangkan', badge: 'bg-rose-100 text-rose-800' },
                        bug: { label: '! Kendala / Bug', badge: 'bg-sky-100 text-sky-800' },
                    };
                    return map[category] || { label: category || 'Lainnya', badge: 'bg-slate-100 text-slate-700' };
                },

                feedbackStatusMeta(status) {
                    const map = {
                        baru: { label: 'Baru', badge: 'bg-violet-100 text-[#4C0B8C]' },
                        ditinjau: { label: 'Ditinjau', badge: 'bg-amber-100 text-amber-800' },
                        selesai: { label: 'Selesai', badge: 'bg-emerald-100 text-emerald-800' },
                        ditolak: { label: 'Ditolak', badge: 'bg-slate-200 text-slate-600' },
                    };
                    return map[status] || { label: status || '-', badge: 'bg-slate-100 text-slate-600' };
                },

                filteredFeedback() {
                    return (this.feedbackList || []).filter(item => {
                        const okCat = this.feedbackFilterCategory === 'all' || item.category === this.feedbackFilterCategory;
                        const okSt = this.feedbackFilterStatus === 'all' || item.status === this.feedbackFilterStatus;
                        return okCat && okSt;
                    });
                },

                async loadFeedback() {
                    this.loadingFeedback = true;
                    try {
                        const res = await fetch('/api/feedback', { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        this.feedbackCanManage = Boolean(data.can_manage);
                        this.feedbackCounts = data.counts || { total: 0, tambah: 0, sesuaikan: 0, hilangkan: 0, bug: 0, baru: 0 };
                        this.feedbackList = (data.items || []).map(item => ({
                            ...item,
                            _editStatus: item.status,
                            _editNote: item.admin_note || '',
                        }));
                    } finally {
                        this.loadingFeedback = false;
                    }
                },

                async submitFeedback() {
                    this.feedbackError = '';
                    if (!this.feedbackForm.title.trim() || !this.feedbackForm.message.trim()) {
                        this.feedbackError = 'Lengkapi ringkasan dan detail masukan terlebih dahulu.';
                        return;
                    }
                    this.submittingFeedback = true;
                    try {
                        const res = await fetch('/api/feedback', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            body: JSON.stringify(this.feedbackForm),
                        });
                        const data = await res.json();
                        if (!res.ok || data.error) {
                            this.feedbackError = data.message || data.error || 'Gagal mengirim masukan.';
                            return;
                        }
                        this.feedbackForm.title = '';
                        this.feedbackForm.message = '';
                        this.showToast('Masukan berhasil dikirim ke Kotak Saran!');
                        await this.loadFeedback();
                    } catch (_) {
                        this.feedbackError = 'Gagal terhubung ke server. Silakan coba lagi.';
                    } finally {
                        this.submittingFeedback = false;
                    }
                },

                async updateFeedbackStatus(item) {
                    const res = await fetch(`/api/feedback/${item.id}`, {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({
                            status: item._editStatus,
                            admin_note: item._editNote,
                        }),
                    });
                    if (res.ok) {
                        this.showToast('Status masukan berhasil diperbarui.');
                        await this.loadFeedback();
                    } else {
                        this.showToast('Gagal memperbarui status masukan.', 'error');
                    }
                },

                async deleteFeedback(id) {
                    if (!confirm('Hapus masukan ini dari Kotak Saran?')) return;
                    const res = await fetch(`/api/feedback/${id}`, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                    if (res.ok) {
                        this.showToast('Masukan berhasil dihapus.');
                        await this.loadFeedback();
                    } else {
                        this.showToast('Gagal menghapus masukan.', 'error');
                    }
                },

                clearScan() {
                    if (this.scanPreviewUrl) {
                        URL.revokeObjectURL(this.scanPreviewUrl);
                    }
                    this.scanFile = null;
                    this.scanPreviewUrl = null;
                    this.scanResult = null;
                    this.scanError = null;
                    if (this.$refs.galleryInput) this.$refs.galleryInput.value = '';
                    if (this.$refs.cameraInput) this.$refs.cameraInput.value = '';
                },

                handleImageSelect(e) {
                    const file = e.target.files && e.target.files[0] ? e.target.files[0] : null;
                    e.target.value = '';
                    if (!file) return;
                    if (this.scanPreviewUrl) {
                        URL.revokeObjectURL(this.scanPreviewUrl);
                    }
                    this.scanFile = file;
                    this.scanError = null;
                    this.scanResult = null;
                    this.scanPreviewUrl = URL.createObjectURL(file);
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
                    this.persistMenuDraft();
                    this.syncAnimatedMetrics();
                    this.clearScan();
                    this.menuStep = this.imtConfirmedThisSession ? 'compose' : 'imt';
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
                    this.loadingRecap = true;
                    try {
                        const res = await fetch('/api/dosen/recap');
                        const data = await res.json();
                        this.recapStudents = data.students || [];
                    } finally {
                        this.loadingRecap = false;
                    }
                },

                async openStudentRecapDetail(student) {
                    if (!student || Number(student.total_logs) === 0) return;
                    this.detailModalMode = 'dosen';
                    this.showStudentDetailModal = true;
                    this.loadingStudentDetail = true;
                    this.studentDetail = { student, overall: null, logs: [] };
                    this.selectedRecapLogId = 'all';
                    try {
                        const res = await fetch(`/api/dosen/recap/${student.id}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) {
                            this.showStudentDetailModal = false;
                            this.showToast('Gagal memuat detail gizi mahasiswa.', 'error');
                            return;
                        }
                        this.studentDetail = await res.json();
                    } catch (_) {
                        this.showStudentDetailModal = false;
                        this.showToast('Gagal terhubung ke server.', 'error');
                    } finally {
                        this.loadingStudentDetail = false;
                    }
                },

                activeRecapSummary() {
                    if (!this.studentDetail) return null;
                    if (this.selectedRecapLogId === 'all') {
                        return this.studentDetail.overall || null;
                    }
                    const found = (this.studentDetail.logs || []).find(l => l.id === this.selectedRecapLogId);
                    return found ? found.summary : (this.studentDetail.overall || null);
                },

                activeRecapItems() {
                    if (!this.studentDetail || !Array.isArray(this.studentDetail.logs)) return [];
                    const logs = this.selectedRecapLogId === 'all'
                        ? this.studentDetail.logs
                        : this.studentDetail.logs.filter(l => l.id === this.selectedRecapLogId);

                    const rows = [];
                    for (const log of logs) {
                        for (const item of (log.items || [])) {
                            rows.push({
                                ...item,
                                uid: `${log.id}-${item.id}`,
                                log_date: log.log_date,
                                meal_type: log.meal_type,
                                dish_name: log.dish_name,
                            });
                        }
                    }
                    return rows;
                },

                async copyStudentRecapDetail() {
                    const summary = this.activeRecapSummary();
                    if (!this.studentDetail || !summary) return;
                    const s = this.studentDetail.student;
                    const t = summary.totals;
                    const m = summary.macro_energy_percent || {};
                    const itemsText = this.activeRecapItems()
                        .map(i => `- ${i.nama_pangan} (${i.berat_g} g, ${i.log_date} ${i.meal_type}): ${i.energi_kkal} kkal, P ${i.protein_g} g, Na ${i.natrium_mg} mg`)
                        .join('\n');

                    const text = [
                        `Rekap Gizi Mahasiswa — Nutrilearn UYM`,
                        `Mahasiswa: ${s.name} (${s.username || s.email})`,
                        summary.akg_evaluation?.label ? `Profil AKG: ${summary.akg_evaluation.label}` : '',
                        `Daftar Makanan:\n${itemsText}`,
                        `Energi: ${t.energi_kkal} kkal | Air: ${t.air_g} g`,
                        `Protein: ${t.protein_total_g} g (${m.protein_pct ?? 0}%) | Lemak: ${t.lemak_g} g (${m.lemak_pct ?? 0}%) | Karbohidrat: ${t.karbohidrat_g} g (${m.karbohidrat_pct ?? 0}%) | Serat: ${t.serat_g} g`,
                        `Natrium: ${t.natrium_mg} mg | Kalium: ${t.kalium_mg} mg | Rasio Na:K: ${summary.na_k_ratio ?? '-'}`,
                        `Kalsium: ${t.kalsium_mg} mg | Fosfor: ${t.fosfor_mg} mg | Magnesium: ${t.magnesium_mg} mg | Besi: ${t.besi_mg} mg | Seng: ${t.seng_mg} mg | Tembaga: ${t.tembaga_mg} mg | Selenium: ${t.selenium_mcg} mcg`,
                        `Vit A: ${t.vit_a_mcg} mcg | Karoten: ${t.karoten_total_mcg ?? 0} mcg | B1: ${t.thiamin_b1_mg} mg | B2: ${t.riboflavin_b2_mg} mg | B3: ${t.niasin_b3_mg} mg | Folat: ${t.folat_mcg} mcg | B12: ${t.vit_b12_mcg} mcg | Vit C: ${t.vit_c_mg} mg | Vit D: ${t.vit_d_mcg} mcg | Vit E: ${t.vit_e_mg} mg | Vit K: ${t.vit_k_mcg} mcg`,
                    ].filter(Boolean).join('\n');

                    try {
                        await navigator.clipboard.writeText(text);
                        this.showToast('Ringkasan gizi mahasiswa berhasil disalin!');
                    } catch (_) {
                        this.showToast('Gagal menyalin ke clipboard.', 'error');
                    }
                },

                async loadMemory() {
                    this.loadingMemory = true;
                    try {
                        const res = await fetch('/api/memory');
                        this.memoryData = await res.json();
                    } finally {
                        this.loadingMemory = false;
                    }
                },

                async deleteMemory(id) {
                    if (!confirm('Hapus hidangan ini dari memori?')) return;
                    const res = await fetch(`/api/memory/${id}`, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                    if (res.ok) {
                        this.showToast('Hidangan tersimpan berhasil dihapus.');
                    }
                    await this.loadMemory();
                },

                async deleteQueueItem(id) {
                    if (!confirm('Hapus log antrean pemrosesan ini?')) return;
                    const res = await fetch(`/api/memory/queue/${id}`, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                    if (res.ok) {
                        this.memoryData.learning_queue = (this.memoryData.learning_queue || []).filter(q => q.id !== id);
                        this.showToast('Log antrean berhasil dihapus.');
                    } else {
                        this.showToast('Gagal menghapus log antrean.', 'error');
                    }
                },

                async clearMemoryQueue() {
                    const total = (this.memoryData.learning_queue || []).length;
                    if (total === 0) return;
                    if (!confirm(`Hapus semua (${total}) log pada Antrean Pemrosesan?`)) return;
                    const res = await fetch('/api/memory/queue', {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                    if (res.ok) {
                        this.memoryData.learning_queue = [];
                        this.showToast('Semua log antrean berhasil dibersihkan.');
                    } else {
                        this.showToast('Gagal membersihkan antrean.', 'error');
                    }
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
                    this.loadingAdminUsers = true;
                    try {
                        const res = await fetch('/api/admin/users');
                        const data = await res.json();
                        this.adminUsers = data.users || [];
                    } finally {
                        this.loadingAdminUsers = false;
                    }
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

                async deleteCampusUser(u) {
                    if (!confirm(`Hapus akun ${u.name} (${u.email}) beserta seluruh log makannya?`)) return;
                    const res = await fetch(`/api/admin/users/${u.id}`, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                    const data = await res.json();
                    if (!res.ok || data.error) {
                        this.showToast(data.error || 'Gagal menghapus akun.', 'error');
                        return;
                    }
                    this.adminUsers = this.adminUsers.filter(item => item.id !== u.id);
                    this.showToast(`Akun ${u.email} berhasil dihapus.`);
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
