<!-- MODAL: DATA LENGKAP (28 ZAT GIZI — GAYA TOTAL ANALYSIS NUTRISURVEY) -->
<div x-show="showFullNutritionModal && calcResult"
     @keydown.escape.window="showFullNutritionModal = false"
     @click.self="showFullNutritionModal = false"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4"
     style="display: none;">

    <div x-show="showFullNutritionModal && calcResult"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-2"
         class="w-full max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden flex flex-col max-h-[88dvh]">

        <!-- Solid Emerald Header -->
        <div class="px-6 py-4 uym-blue text-white flex items-center justify-between gap-3 shrink-0">
            <div>
                <h3 class="font-display text-base font-bold leading-tight">Total Analisis Gizi Lengkap</h3>
                <p class="text-xs text-emerald-50 mt-0.5" x-text="selectedAkg() ? `Profil AKG: ${selectedAkg().kategori} (${selectedAkg().kelompok_umur}) • 28 Zat Gizi` : '28 Zat Gizi • TKPI'"></p>
            </div>
            <button type="button" @click="showFullNutritionModal = false" aria-label="Tutup"
                    class="w-8 h-8 rounded-xl bg-white/15 hover:bg-white/25 text-white text-sm font-bold flex items-center justify-center btn-press">
                ✕
            </button>
        </div>

        <!-- Scrollable White Body -->
        <template x-if="calcResult">
        <div class="p-6 overflow-y-auto space-y-5 text-xs tabular-nums bg-white">
            <!-- Section 1: Energi & Makronutrien -->
            <div>
                <div class="text-xs font-bold text-[#059669] uppercase tracking-wide mb-2">Energi &amp; Makronutrien</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 divide-y divide-slate-100 border border-slate-200/80 rounded-xl px-4 py-1 bg-slate-50/50">
                    <div class="py-2 flex justify-between gap-2">
                        <span class="text-slate-600">Energi</span>
                        <strong class="text-slate-900" x-text="`${calcResult.totals.energi_kkal} kkal`"></strong>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <span class="text-slate-600">Air (Water)</span>
                        <strong class="text-slate-900" x-text="`${calcResult.totals.air_g} g`"></strong>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <span class="text-slate-600">Protein <span class="text-[#059669] font-semibold" x-text="`(${calcResult.macro_energy_percent?.protein_pct ?? 0}%)`"></span></span>
                        <strong class="text-slate-900" x-text="`${calcResult.totals.protein_total_g} g`"></strong>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <span class="text-slate-600">Protein Hewani / Nabati</span>
                        <strong class="text-slate-900" x-text="`${calcResult.totals.protein_hewani_g} g / ${calcResult.totals.protein_nabati_g} g`"></strong>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <span class="text-slate-600">Lemak <span class="text-[#2536B8] font-semibold" x-text="`(${calcResult.macro_energy_percent?.lemak_pct ?? 0}%)`"></span></span>
                        <strong class="text-slate-900" x-text="`${calcResult.totals.lemak_g} g`"></strong>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <span class="text-slate-600">Karbohidrat <span class="text-amber-600 font-semibold" x-text="`(${calcResult.macro_energy_percent?.karbohidrat_pct ?? 0}%)`"></span></span>
                        <strong class="text-slate-900" x-text="`${calcResult.totals.karbohidrat_g} g`"></strong>
                    </div>
                    <div class="py-2 flex justify-between gap-2 sm:col-span-2">
                        <span class="text-slate-600">Serat Pangan (Dietary Fiber)</span>
                        <strong class="text-slate-900" x-text="`${calcResult.totals.serat_g} g`"></strong>
                    </div>
                </div>
            </div>

            <!-- Section 2 & 3: Mineral & Vitamin -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <div class="text-xs font-bold text-[#2536B8] uppercase tracking-wide mb-2">Mineral</div>
                    <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl px-4 py-1 bg-slate-50/50">
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Natrium (Na)</span><strong class="text-slate-900" x-text="`${calcResult.totals.natrium_mg} mg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Kalium (K)</span><strong class="text-slate-900" x-text="`${calcResult.totals.kalium_mg} mg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Rasio Na : K</span><strong class="text-[#2536B8]" x-text="calcResult.na_k_ratio ?? '-'"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Kalsium (Ca)</span><strong class="text-slate-900" x-text="`${calcResult.totals.kalsium_mg} mg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Fosfor (P)</span><strong class="text-slate-900" x-text="`${calcResult.totals.fosfor_mg} mg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Magnesium (Mg)</span><strong class="text-slate-900" x-text="`${calcResult.totals.magnesium_mg} mg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Besi (Fe)</span><strong class="text-slate-900" x-text="`${calcResult.totals.besi_mg} mg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Seng (Zn)</span><strong class="text-slate-900" x-text="`${calcResult.totals.seng_mg} mg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Tembaga (Cu)</span><strong class="text-slate-900" x-text="`${calcResult.totals.tembaga_mg} mg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Selenium (Se)</span><strong class="text-slate-900" x-text="`${calcResult.totals.selenium_mcg} mcg`"></strong></div>
                    </div>
                </div>

                <div>
                    <div class="text-xs font-bold text-[#059669] uppercase tracking-wide mb-2">Vitamin &amp; Karoten</div>
                    <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl px-4 py-1 bg-slate-50/50">
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin A</span><strong class="text-slate-900" x-text="`${calcResult.totals.vit_a_mcg} mcg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Karoten Total</span><strong class="text-slate-900" x-text="`${calcResult.totals.karoten_total_mcg ?? 0} mcg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin B1 (Thiamin)</span><strong class="text-slate-900" x-text="`${calcResult.totals.thiamin_b1_mg} mg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin B2 (Riboflavin)</span><strong class="text-slate-900" x-text="`${calcResult.totals.riboflavin_b2_mg} mg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin B3 (Niasin)</span><strong class="text-slate-900" x-text="`${calcResult.totals.niasin_b3_mg} mg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Folat Total</span><strong class="text-slate-900" x-text="`${calcResult.totals.folat_mcg} mcg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin B12</span><strong class="text-slate-900" x-text="`${calcResult.totals.vit_b12_mcg} mcg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin C</span><strong class="text-slate-900" x-text="`${calcResult.totals.vit_c_mg} mg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin D</span><strong class="text-slate-900" x-text="`${calcResult.totals.vit_d_mcg} mcg`"></strong></div>
                        <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin E / K</span><strong class="text-slate-900" x-text="`${calcResult.totals.vit_e_mg} mg / ${calcResult.totals.vit_k_mcg} mcg`"></strong></div>
                    </div>
                </div>
            </div>
        </div>
        </template>

        <!-- Clean White Footer -->
        <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex items-center justify-between gap-3 shrink-0">
            <button type="button" @click="copyFullNutrition()"
                    class="px-3.5 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold btn-press">
                Salin Ringkasan
            </button>
            <button type="button" @click="showFullNutritionModal = false"
                    class="px-4 py-2 uym-blue uym-blue-hover text-white rounded-xl text-xs font-semibold btn-press">
                Tutup
            </button>
        </div>
    </div>
</div>
