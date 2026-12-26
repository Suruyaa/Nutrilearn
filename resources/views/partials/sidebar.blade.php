        <div x-show="sidebarOpen" x-transition.opacity.duration.200ms @click="sidebarOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px] z-40 lg:hidden" style="display: none;"></div>

        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky inset-y-0 lg:top-0 left-0 z-50 h-[100dvh] lg:h-screen w-64 shrink-0 sidebar-depth flex flex-col drawer-transition">

            <div class="pt-5 pb-3 lg:pt-6 lg:pb-4 px-5 flex flex-col items-center text-center relative shrink-0">
                <button @click="sidebarOpen = false" aria-label="Tutup menu" class="lg:hidden absolute top-4 right-4 p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100">✕</button>
                <img src="{{ asset('images/prodi_gizi_logo.png') }}" alt="Program Studi Gizi Universitas Yatsi Madani" class="w-16 h-16 lg:w-[72px] lg:h-[72px] object-contain mb-1.5 drop-shadow-sm">
                <div class="font-brand text-sm font-extrabold tracking-tight text-[#4C0B8C] leading-none">NUTRILEARN</div>
                <div class="font-brand-sub text-[11px] font-medium text-slate-600 mt-1 leading-none">Prodi Gizi UYM</div>
            </div>

            <div class="px-4 mb-4 shrink-0" style="perspective: 700px;">
                <div data-parallax="7" data-tour="profile" class="nutri-solid-blue user-card-depth rounded-xl p-3 text-white flex items-center gap-3 cursor-default">
                    <div style="transform: translateZ(14px);" class="w-10 h-10 rounded-full bg-white/20 border-2 border-white/60 flex items-center justify-center font-bold text-sm shrink-0">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                    <div style="transform: translateZ(10px);" class="min-w-0 flex-1">
                        <div class="text-xs font-bold uppercase truncate">{{ $user->name }}</div>
                        <div class="text-[11px] text-purple-200 capitalize">{{ $user->role }}</div>
                    </div>
                </div>
            </div>

            <nav class="flex-1 min-h-0 px-4 space-y-1 overflow-y-auto overscroll-contain">
                <div data-tour="nav-core" class="space-y-1">
                <button @click="switchTab('menu')" data-tour="nav-menu" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                        :class="tab === 'menu' ? 'uym-text-blue font-semibold bg-violet-50/70' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                          :class="tab === 'menu' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    </span>
                    <span>Menu Composer</span>
                </button>

                <button @click="switchTab('scan')" data-tour="nav-scan" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                        :class="tab === 'scan' ? 'uym-text-blue font-semibold bg-violet-50/70' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                          :class="tab === 'scan' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    <span>Scan Makanan</span>
                </button>

                <button @click="switchTab('chat')" data-tour="nav-chat" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                        :class="tab === 'chat' ? 'uym-text-blue font-semibold bg-violet-50/70' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                          :class="tab === 'chat' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                    </span>
                    <span>Chatbot Gizi</span>
                </button>

                <button @click="switchTab('logs')" data-tour="nav-logs" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                        :class="tab === 'logs' ? 'uym-text-blue font-semibold bg-violet-50/70' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                          :class="tab === 'logs' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </span>
                    <span>Riwayat Log</span>
                </button>

                <button @click="switchTab('feedback')" data-tour="nav-feedback" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                        :class="tab === 'feedback' ? 'uym-text-blue font-semibold bg-violet-50/70' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                          :class="tab === 'feedback' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                    </span>
                    <span>Kotak Saran</span>
                </button>
                </div>

                @if($user->canAuditMemory())
                    <div data-tour="nav-dosen" class="pt-3 mt-3 border-t border-slate-100">
                        <div class="px-2 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Dosen & Audit</div>
                        <button @click="switchTab('recap')" data-tour="nav-recap" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                                :class="tab === 'recap' ? 'uym-text-blue font-semibold bg-violet-50/70' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                                  :class="tab === 'recap' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            </span>
                            <span>Rekap Mahasiswa</span>
                        </button>

                        <button @click="switchTab('memory')" data-tour="nav-memory" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm nav-item-depth"
                                :class="tab === 'memory' ? 'uym-text-blue font-semibold bg-violet-50/70' : 'text-slate-600 hover:bg-slate-50 font-medium'">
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
                        <button @click="switchTab('admin')" data-tour="nav-admin" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm transition"
                                :class="tab === 'admin' ? 'uym-text-blue font-semibold bg-violet-50/70' : 'text-slate-600 hover:bg-slate-50 font-medium'">
                            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition"
                                  :class="tab === 'admin' ? 'uym-blue text-white nav-icon-active' : 'text-slate-500'">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </span>
                            <span>Manajemen Akun</span>
                        </button>
                    </div>
                @endif
            </nav>

            <div class="px-4 pt-3 pb-[max(0.85rem,env(safe-area-inset-bottom))] border-t border-slate-100 shrink-0 bg-white/95">
                <button type="button" @click="startTour(true)" data-tour="replay-tour"
                        class="w-full flex items-center gap-3 px-2 py-2 mb-1 rounded-xl text-sm font-medium text-slate-600 hover:text-[#4C0B8C] hover:bg-violet-50 transition nav-item-depth">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center bg-violet-50 text-[#6D28D9] shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <span>Panduan Penggunaan</span>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-2 py-2 rounded-xl text-sm font-medium text-slate-600 hover:text-rose-600 hover:bg-rose-50 transition">
                        <span class="w-8 h-8 rounded-lg flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>
