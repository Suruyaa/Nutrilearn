    <script>
        function nutrilearnApp() {
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const initialAkgId = @json($user->akg_standard_id);
            const initialTab = @json($initialTab ?? 'menu');
            const draftKey = 'nutrilearn_menu_draft_u{{ $user->id }}';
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
                calculatingMenu: false,
                myLogs: [],
                loadingLogs: false,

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
                memoryData: { verified_dishes: [], learning_queue: [] },
                loadingMemory: false,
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
                    await this.restoreMenuDraft();
                    this.loadTabData(this.tab);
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

                async saveAkgAndRecalculate() {
                    if (this.selectedAkgId) {
                        await fetch('/api/profile/akg', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            body: JSON.stringify({ akg_standard_id: this.selectedAkgId }),
                        });
                        const prof = this.selectedAkg();
                        if (prof) {
                            this.showToast(`Profil AKG: ${prof.kategori} (${prof.kelompok_umur})`);
                        }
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
                    this.persistMenuDraft();
                    const reqId = ++this.calcRequestId;
                    if (this.menuItems.length === 0) {
                        this.calcResult = null;
                        this.calculatingMenu = false;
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
                    } finally {
                        this.loadingLogs = false;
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
                    this.clearScan();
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
