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
