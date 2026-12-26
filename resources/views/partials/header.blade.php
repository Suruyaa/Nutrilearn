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
                    <div data-tour="akg-selector"
                         class="relative flex items-center gap-2 bg-white border rounded-xl px-3 py-2 shadow-sm w-full sm:w-auto transition-colors duration-200"
                         :class="akgDropdownOpen ? 'border-violet-300 ring-2 ring-violet-500/10' : 'border-slate-200 hover:border-violet-200'"
                         @click.outside="akgDropdownOpen = false"
                         @keydown.escape="akgDropdownOpen = false">
                        <label class="text-xs font-medium text-slate-500 shrink-0">Profil AKG:</label>
                        <button type="button" @click="toggleAkgDropdown()"
                                @keydown.arrow-down.prevent="moveAkgHighlight(1)"
                                @keydown.arrow-up.prevent="moveAkgHighlight(-1)"
                                @keydown.enter.prevent="akgDropdownOpen ? chooseAkgHighlighted() : toggleAkgDropdown()"
                                class="flex items-center gap-1.5 min-w-0 flex-1 text-left text-xs font-semibold text-slate-800 focus:outline-none"
                                aria-haspopup="listbox" :aria-expanded="akgDropdownOpen ? 'true' : 'false'">
                            <span class="truncate" x-text="selectedAkg() ? formatAkgOptionLabel(selectedAkg()) : 'Pilih profil AKG'"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200"
                                 :class="akgDropdownOpen ? 'rotate-180 text-[#6D28D9]' : ''"
                                 fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="akgDropdownOpen" x-cloak x-ref="akgList"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 -translate-y-1.5 scale-[0.985]"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 -translate-y-1 scale-[0.985]"
                             class="absolute left-0 right-0 top-[calc(100%+6px)] z-[60] max-h-80 overflow-y-auto overscroll-contain rounded-2xl border border-violet-200 bg-white p-1.5 shadow-xl shadow-violet-950/15 [scrollbar-width:thin]"
                             role="listbox" aria-label="Profil AKG">
                            <template x-for="(a, idx) in akgList" :key="a.id">
                                <button type="button" @click="selectAkg(a)" @mouseenter="akgHighlightIndex = idx"
                                        :data-akg-index="idx"
                                        class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-left text-xs transition-colors duration-150"
                                        :class="Number(a.id) === Number(selectedAkgId)
                                            ? 'bg-violet-50 text-[#4C0B8C] font-bold'
                                            : (idx === akgHighlightIndex ? 'bg-violet-50/70 text-slate-800 font-semibold' : 'text-slate-600 hover:bg-violet-50/70 hover:text-slate-800')"
                                        role="option" :aria-selected="Number(a.id) === Number(selectedAkgId) ? 'true' : 'false'">
                                    <span class="truncate" x-text="formatAkgOptionLabel(a)"></span>
                                    <svg x-show="Number(a.id) === Number(selectedAkgId)" class="w-3.5 h-3.5 text-[#6D28D9] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="hidden sm:block text-right">
                        <div class="text-xs font-bold text-[#4C0B8C] leading-none">Nutrilearn</div>
                        <div class="text-[11px] text-slate-400 mt-0.5" x-text="clockText"></div>
                    </div>
                </div>
            </header>
