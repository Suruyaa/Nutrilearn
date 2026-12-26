            <header class="px-5 lg:px-8 pt-6 pb-4 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = true" data-tour="mobile-menu-btn" class="lg:hidden p-2 rounded-xl bg-white border border-slate-200 text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 leading-tight">Hi, {{ $user->name }} 👋</h1>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Selamat Datang di Nutrilearn UYM</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
                    <button type="button" @click="startTour(true)" data-testid="btn-start-tour"
                            class="flex items-center gap-1.5 bg-white border border-slate-200 hover:border-violet-300 hover:bg-violet-50/50 rounded-xl px-3 py-2 shadow-sm text-xs font-semibold text-[#4C0B8C] transition btn-press shrink-0">
                        <svg class="w-3.5 h-3.5 shrink-0 text-[#6D28D9]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Panduan</span>
                    </button>
                    <button type="button" @click="openImtStep()" data-tour="imt-button"
                            class="flex items-center gap-2 bg-white border border-slate-200 hover:border-violet-300 hover:bg-violet-50/50 rounded-xl px-3 py-2 shadow-sm text-xs font-semibold text-slate-800 transition btn-press shrink-0">
                        <span class="w-2 h-2 rounded-full shrink-0" :class="anthropometry?.has_profile ? imtDotClass(anthropometry.imt_badge_tone) : 'bg-slate-300'"></span>
                        <span class="tabular-nums" x-text="!anthropometry?.has_profile ? 'Atur Data Tubuh' : (anthropometry.metode_klasifikasi === 'who_2006_balita' ? `Balita • ${anthropometry.imt_kategori}` : (anthropometry.metode_klasifikasi === 'imt_u_who_2007' ? `IMT/U • ${anthropometry.imt_kategori}` : `IMT ${Number(anthropometry.imt).toFixed(2)} • ${anthropometry.imt_kategori}`))"></span>
                    </button>
                    <div data-tour="akg-selector" class="flex items-center gap-2 bg-white border border-slate-200 rounded-xl px-3 py-2 shadow-sm w-full sm:w-auto">
                        <label class="text-xs font-medium text-slate-500 shrink-0">Profil AKG:</label>
                        <select x-model="selectedAkgId" @change="saveAkgAndRecalculate()" class="text-xs font-semibold text-slate-800 bg-transparent focus:outline-none min-w-0 flex-1 max-w-full truncate">
                            <template x-for="a in akgList" :key="a.id">
                                <option :value="a.id" x-text="`${a.kategori} (${a.kelompok_umur}) - ${a.energi_kkal} kkal`"></option>
                            </template>
                        </select>
                    </div>
                    <div class="hidden sm:block text-right">
                        <div class="text-xs font-bold text-[#4C0B8C] leading-none">Nutrilearn</div>
                        <div class="text-[11px] text-slate-400 mt-0.5" x-text="clockText"></div>
                    </div>
                </div>
            </header>
