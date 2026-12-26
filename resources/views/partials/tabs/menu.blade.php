                <section x-show="tab === 'menu'" class="space-y-6 panel-enter">
                    @include('partials.tabs.menu-imt-step')

                    <div x-show="menuStep === 'compose'" class="space-y-6" style="display: none;">
                    <div data-tour="compose-metrics" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 sm:p-4 shadow-sm flex flex-col justify-between gap-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs text-slate-500 font-medium">Energi</div>
                                    <div class="text-lg sm:text-xl font-bold text-slate-900 mt-1 truncate tabular-nums" x-text="Math.round(anim.energi)"></div>
                                    <div class="text-[11px] text-slate-500 truncate tabular-nums"
                                         x-text="anim.tEnergi > 0 ? `/ ${Math.round(anim.tEnergi)} kkal (${anim.pEnergi.toFixed(1)}%)` : 'kkal'"></div>
                                </div>
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[#0284C7] text-white flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                </div>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-[#0284C7] rounded-full" :style="`width: ${Math.min(100, anim.pEnergi)}%`"></div>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 sm:p-4 shadow-sm flex flex-col justify-between gap-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs text-slate-500 font-medium">Natrium (Na)</div>
                                    <div class="text-lg sm:text-xl font-bold text-slate-900 mt-1 truncate tabular-nums" x-text="Math.round(anim.natrium)"></div>
                                    <div class="text-[11px] font-medium truncate tabular-nums"
                                         :style="`color: ${natriumState().text}`"
                                         :title="natriumState().label"
                                         x-text="anim.tNatrium > 0 ? `/ ${Math.round(anim.tNatrium)} mg (${anim.pNatrium.toFixed(1)}%)` : 'mg'"></div>
                                </div>
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl text-white flex items-center justify-center shrink-0 transition-colors duration-200"
                                     :style="`background-color: ${natriumState().color}`"
                                     :title="natriumState().label">
                                    <svg x-show="natriumState().key === 'safe'" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                                    </svg>
                                    <svg x-show="natriumState().key !== 'safe'" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.007M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                    </svg>
                                </div>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full transition-colors duration-200"
                                     :style="`width: ${Math.min(100, anim.pNatrium)}%; background-color: ${natriumState().color}`"></div>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 sm:p-4 shadow-sm flex flex-col justify-between gap-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs text-slate-500 font-medium">Protein</div>
                                    <div class="text-lg sm:text-xl font-bold text-slate-900 mt-1 truncate tabular-nums" x-text="`${anim.protein.toFixed(1).replace(/\.0$/, '')}g`"></div>
                                    <div class="text-[11px] text-slate-500 truncate tabular-nums"
                                         x-text="anim.tProtein > 0 ? `/ ${Math.round(anim.tProtein)} g (${anim.pProtein.toFixed(1)}%)` : 'Makronutrien'"></div>
                                </div>
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[#10B981] text-white flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-[#10B981] rounded-full" :style="`width: ${Math.min(100, anim.pProtein)}%`"></div>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 sm:p-4 shadow-sm flex flex-col justify-between gap-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs text-slate-500 font-medium">Kalium &amp; Na:K</div>
                                    <div class="text-lg sm:text-xl font-bold text-slate-900 mt-1 truncate tabular-nums" x-text="Math.round(anim.kalium)"></div>
                                    <div class="text-[11px] text-amber-700 font-medium truncate tabular-nums"
                                         x-text="calcResult ? `Na:K ${calcResult.na_k_ratio ?? '-'} • ${anim.pKalium.toFixed(1)}% AKG` : (anim.tKalium > 0 ? `/ ${Math.round(anim.tKalium)} mg AKG` : 'mg')"></div>
                                </div>
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[#F59E0B] text-white flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                                </div>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-[#F59E0B] rounded-full" :style="`width: ${Math.min(100, anim.pKalium)}%`"></div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <div class="lg:col-span-7 space-y-5">
                            <div data-tour="compose-search" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                                <h2 class="font-bold text-slate-900 mb-3">Cari Bahan Makanan</h2>
                                <div class="relative">
                                    <input type="text" x-model="searchQuery" @input.debounce.180ms="searchFoods()" placeholder="Ketik min. 2 huruf, mis. nasi, sate sapi, tempe..." class="w-full border border-slate-200 rounded-xl px-4 py-2.5 pr-10 text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-violet-600 focus:outline-none">
                                    <div x-show="searchingFoods" class="absolute right-3 top-1/2 -translate-y-1/2" style="display: none;">
                                        <svg class="animate-spin h-4 w-4 text-violet-600" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                                    </div>
                                </div>

                                <div class="mt-3 space-y-2.5 animate-pulse" x-show="searchingFoods && searchResults.length === 0" style="display: none;">
                                    <template x-for="n in 3" :key="n">
                                        <div class="py-2 flex items-center justify-between gap-3">
                                            <div class="space-y-1.5 flex-1">
                                                <div class="h-3.5 w-2/3 bg-slate-200 rounded-md"></div>
                                                <div class="h-2.5 w-1/2 bg-slate-100 rounded-md"></div>
                                            </div>
                                            <div class="h-7 w-16 bg-slate-200 rounded-lg shrink-0"></div>
                                        </div>
                                    </template>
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

                            <div data-tour="compose-list" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                    <h2 class="font-bold text-slate-900">Daftar Komposisi Menu</h2>
                                    <div class="flex items-center gap-2">
                                        <select x-model="mealType" @change="persistMenuDraft()" class="text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 bg-slate-50">
                                            <option value="pagi">Sarapan</option>
                                            <option value="siang">Makan Siang</option>
                                            <option value="malam">Makan Malam</option>
                                            <option value="selingan">Selingan</option>
                                        </select>
                                        <button type="button" x-show="menuItems.length > 0" @click="clearMenuDraft()" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50 text-xs font-medium btn-press" style="display: none;">Bersihkan</button>
                                        <button @click="saveMealLog()" :disabled="menuItems.length === 0" class="px-3.5 py-1.5 uym-blue uym-blue-hover disabled:opacity-40 text-white rounded-lg text-xs font-semibold btn-press">Simpan Log</button>
                                    </div>
                                </div>

                                <template x-if="menuItems.length === 0">
                                    <p class="text-sm text-slate-400 text-center py-8">Belum ada bahan makanan dipilih.</p>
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

                        <div data-tour="compose-analysis" class="lg:col-span-5 space-y-5">
                            <template x-if="calcResult">
                                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
                                    <div>
                                        <h2 class="font-bold text-slate-900">Proporsi Energi Makronutrien</h2>
                                    </div>

                                    <div>
                                        <div class="flex h-3 w-full rounded-full overflow-hidden gap-0.5 bg-slate-100">
                                            <div class="bg-[#F97316] transition-all duration-300" :style="`width: ${calcResult.macro_energy_percent?.karbohidrat_pct ?? 0}%`"></div>
                                            <div class="bg-[#10B981] transition-all duration-300" :style="`width: ${calcResult.macro_energy_percent?.protein_pct ?? 0}%`"></div>
                                            <div class="bg-[#EAB308] transition-all duration-300" :style="`width: ${calcResult.macro_energy_percent?.lemak_pct ?? 0}%`"></div>
                                        </div>
                                        <div class="flex flex-wrap gap-3 text-[11px] text-[#1E293B] mt-2 font-medium tabular-nums">
                                            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#F97316]"></span><span x-text="`Karbo ${calcResult.macro_energy_percent?.karbohidrat_pct ?? 0}%`"></span></span>
                                            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></span><span x-text="`Protein ${calcResult.macro_energy_percent?.protein_pct ?? 0}%`"></span></span>
                                            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#EAB308]"></span><span x-text="`Lemak ${calcResult.macro_energy_percent?.lemak_pct ?? 0}%`"></span></span>
                                        </div>
                                    </div>

                                    <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl px-3.5 text-xs tabular-nums bg-slate-50/50">
                                        <div class="py-2.5 flex items-center justify-between gap-2">
                                            <div>
                                                <div class="font-bold text-slate-800">Karbohidrat <span class="text-[#1E293B]" x-text="`${calcResult.macro_energy_percent?.karbohidrat_pct ?? 0}%`"></span></div>
                                                <div class="text-[11px] text-slate-500" x-text="`${calcResult.totals.karbohidrat_g} g • ${calcResult.akg_evaluation?.percentages?.karbohidrat_g ?? 0}% AKG`"></div>
                                            </div>
                                            <span class="px-2.5 py-0.5 rounded-full font-bold text-[11px] shrink-0"
                                                  :class="macroBadgeClass(calcResult.macro_balance?.karbohidrat?.tone)"
                                                  x-text="calcResult.macro_balance?.karbohidrat?.status || '-'"></span>
                                        </div>
                                        <div class="py-2.5 flex items-center justify-between gap-2">
                                            <div>
                                                <div class="font-bold text-slate-800">Protein <span class="text-[#1E293B]" x-text="`${calcResult.macro_energy_percent?.protein_pct ?? 0}%`"></span></div>
                                                <div class="text-[11px] text-slate-500" x-text="`${calcResult.totals.protein_total_g} g • ${calcResult.akg_evaluation?.percentages?.protein_total_g ?? 0}% AKG`"></div>
                                            </div>
                                            <span class="px-2.5 py-0.5 rounded-full font-bold text-[11px] shrink-0"
                                                  :class="macroBadgeClass(calcResult.macro_balance?.protein?.tone)"
                                                  x-text="calcResult.macro_balance?.protein?.status || '-'"></span>
                                        </div>
                                        <div class="py-2.5 flex items-center justify-between gap-2">
                                            <div>
                                                <div class="font-bold text-slate-800">Lemak <span class="text-[#1E293B]" x-text="`${calcResult.macro_energy_percent?.lemak_pct ?? 0}%`"></span></div>
                                                <div class="text-[11px] text-slate-500" x-text="`${calcResult.totals.lemak_g} g • ${calcResult.akg_evaluation?.percentages?.lemak_g ?? 0}% AKG`"></div>
                                            </div>
                                            <span class="px-2.5 py-0.5 rounded-full font-bold text-[11px] shrink-0"
                                                  :class="macroBadgeClass(calcResult.macro_balance?.lemak?.tone)"
                                                  x-text="calcResult.macro_balance?.lemak?.status || '-'"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                    <h2 class="font-bold text-slate-900">Rincian Zat Gizi Mikro</h2>
                                    <div class="flex items-center gap-2">
                                        <template x-if="selectedAkg()">
                                            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-violet-50 text-[#4C0B8C]" x-text="effectiveAkgLabel()"></span>
                                        </template>
                                        <button type="button" x-show="calcResult" @click="showFullNutritionModal = true"
                                                class="text-[11px] font-semibold px-2.5 py-1 rounded-lg nutri-solid-blue hover:opacity-90 text-white btn-press"
                                                style="display: none;">
                                            Data Lengkap
                                        </button>
                                    </div>
                                </div>

                                <template x-if="!calcResult && calculatingMenu">
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 bg-slate-50 p-3.5 rounded-xl border border-slate-200/70 animate-pulse">
                                        <template x-for="n in 9" :key="n">
                                            <div class="space-y-1.5 py-1">
                                                <div class="h-2.5 w-14 bg-slate-200 rounded"></div>
                                                <div class="h-3.5 w-16 bg-slate-200 rounded"></div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="!calcResult && !calculatingMenu">
                                    <div class="space-y-3">
                                        <template x-if="selectedAkg()">
                                            <div class="grid grid-cols-2 gap-2.5 text-xs bg-slate-50 p-3.5 rounded-xl border border-slate-200/70 tabular-nums">
                                                <div><span class="text-slate-500 block">Serat</span><strong class="text-slate-800" x-text="`${effectiveAkgTargets().serat} g`"></strong></div>
                                                <div><span class="text-slate-500 block">Kalsium</span><strong class="text-slate-800" x-text="`${effectiveAkgTargets().kalsium} mg`"></strong></div>
                                                <div><span class="text-slate-500 block">Besi (Fe)</span><strong class="text-slate-800" x-text="`${effectiveAkgTargets().besi} mg`"></strong></div>
                                                <div><span class="text-slate-500 block">Vitamin C</span><strong class="text-slate-800" x-text="`${effectiveAkgTargets().vitC} mg`"></strong></div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="calcResult">
                                    <div class="space-y-4">
                                        <div class="space-y-2.5 bg-slate-50 p-3.5 rounded-xl border border-slate-200/70 text-xs tabular-nums">
                                            <div>
                                                <div class="flex justify-between mb-1">
                                                    <span class="text-slate-600 font-medium">Serat</span>
                                                    <span class="font-semibold text-slate-800" x-text="`${anim.serat.toFixed(1)} g (${anim.pSerat.toFixed(1)}% AKG)`"></span>
                                                </div>
                                                <div class="w-full h-1.5 rounded-full bg-slate-200/80 overflow-hidden">
                                                    <div class="h-full uym-blue rounded-full" :style="`width: ${Math.min(100, anim.pSerat)}%`"></div>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="flex justify-between mb-1">
                                                    <span class="text-slate-600 font-medium">Kalsium</span>
                                                    <span class="font-semibold text-slate-800" x-text="`${Math.round(anim.kalsium)} mg (${anim.pKalsium.toFixed(1)}% AKG)`"></span>
                                                </div>
                                                <div class="w-full h-1.5 rounded-full bg-slate-200/80 overflow-hidden">
                                                    <div class="h-full uym-blue rounded-full" :style="`width: ${Math.min(100, anim.pKalsium)}%`"></div>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="flex justify-between mb-1">
                                                    <span class="text-slate-600 font-medium">Besi (Fe)</span>
                                                    <span class="font-semibold text-slate-800" x-text="`${anim.besi.toFixed(1)} mg (${anim.pBesi.toFixed(1)}% AKG)`"></span>
                                                </div>
                                                <div class="w-full h-1.5 rounded-full bg-slate-200/80 overflow-hidden">
                                                    <div class="h-full uym-blue rounded-full" :style="`width: ${Math.min(100, anim.pBesi)}%`"></div>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="flex justify-between mb-1">
                                                    <span class="text-slate-600 font-medium">Vitamin C</span>
                                                    <span class="font-semibold text-slate-800" x-text="`${anim.vitC.toFixed(1)} mg (${anim.pVitC.toFixed(1)}% AKG)`"></span>
                                                </div>
                                                <div class="w-full h-1.5 rounded-full bg-slate-200/80 overflow-hidden">
                                                    <div class="h-full uym-blue rounded-full" :style="`width: ${Math.min(100, anim.pVitC)}%`"></div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs bg-slate-50 p-3.5 rounded-xl border border-slate-200/70 tabular-nums">
                                            <div><span class="text-slate-500 block">Magnesium</span><strong class="text-slate-800" x-text="`${calcResult.totals.magnesium_mg} mg`"></strong></div>
                                            <div><span class="text-slate-500 block">Seng (Zn)</span><strong class="text-slate-800" x-text="`${calcResult.totals.seng_mg} mg`"></strong></div>
                                            <div><span class="text-slate-500 block">Folat</span><strong class="text-slate-800" x-text="`${calcResult.totals.folat_mcg} mcg`"></strong></div>
                                            <div><span class="text-slate-500 block">Vit B12</span><strong class="text-slate-800" x-text="`${calcResult.totals.vit_b12_mcg} mcg`"></strong></div>
                                            <div><span class="text-slate-500 block">Vit A</span><strong class="text-slate-800" x-text="`${calcResult.totals.vit_a_mcg} mcg`"></strong></div>
                                            <div><span class="text-slate-500 block">Lemak / KH</span><strong class="text-slate-800" x-text="`${calcResult.totals.lemak_g}g / ${calcResult.totals.karbohidrat_g}g`"></strong></div>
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
                    </div>
                </section>
