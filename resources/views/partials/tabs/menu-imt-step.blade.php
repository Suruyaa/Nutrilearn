<div x-show="menuStep === 'imt'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 panel-enter">
    <form @submit.prevent="saveAnthropometryAndContinue()" class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm flex flex-col justify-between space-y-6">
        <div class="space-y-5">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">Input Indeks Massa Tubuh (IMT)</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Lengkapi data antropometri terlebih dahulu sebelum menyusun menu.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-2">Jenis Kelamin</label>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" @click="antroForm.jenis_kelamin = 'L'; syncAkgFromDemographics()"
                            :class="antroForm.jenis_kelamin === 'L' ? 'border-2 border-[#6D28D9] bg-violet-50 text-[#5B21B6]' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            class="py-3 px-4 rounded-xl text-sm font-bold transition btn-press">
                        Laki-laki
                    </button>
                    <button type="button" @click="antroForm.jenis_kelamin = 'P'; syncAkgFromDemographics()"
                            :class="antroForm.jenis_kelamin === 'P' ? 'border-2 border-[#6D28D9] bg-violet-50 text-[#5B21B6]' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            class="py-3 px-4 rounded-xl text-sm font-bold transition btn-press">
                        Perempuan
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="antroUmur" class="block text-xs font-semibold text-slate-700 mb-1.5">Umur (tahun)</label>
                    <input id="antroUmur" type="number" min="1" max="120" required
                           x-model.number="antroForm.umur_tahun" @input="syncAkgFromDemographics()"
                           placeholder="21"
                           class="w-full border border-slate-200 rounded-xl px-4 py-3 text-base font-bold bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-600 tabular-nums">
                </div>
                <div>
                    <label for="antroBb" class="block text-xs font-semibold text-slate-700 mb-1.5">Berat Badan (kg)</label>
                    <input id="antroBb" type="number" min="5" max="250" step="0.1" required
                           x-model.number="antroForm.berat_badan_kg"
                           placeholder="60"
                           class="w-full border border-slate-200 rounded-xl px-4 py-3 text-base font-bold bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-600 tabular-nums">
                </div>
                <div>
                    <label for="antroTb" class="block text-xs font-semibold text-slate-700 mb-1.5">Tinggi Badan (cm)</label>
                    <input id="antroTb" type="number" min="50" max="230" step="0.1" required
                           x-model.number="antroForm.tinggi_badan_cm"
                           placeholder="168"
                           class="w-full border border-slate-200 rounded-xl px-4 py-3 text-base font-bold bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-600 tabular-nums">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="antroLp" class="block text-xs font-semibold text-slate-700">
                        Lingkar Pinggang (cm) <span class="text-slate-400 font-normal">(opsional)</span>
                    </label>
                    <span class="text-[11px] text-slate-400" x-text="antroForm.jenis_kelamin === 'P' ? 'Batas obesitas sentral: >80 cm' : 'Batas obesitas sentral: >90 cm'"></span>
                </div>
                <input id="antroLp" type="number" min="30" max="220" step="0.1"
                       x-model="antroForm.lingkar_pinggang_cm"
                       placeholder="Kosongkan jika belum diukur, mis. 82"
                       class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-semibold bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-600 tabular-nums">
            </div>

            <template x-if="antroError">
                <div class="text-xs p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-medium" x-text="antroError"></div>
            </template>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end">
            <button type="submit" :disabled="savingAnthropometry || !liveImtPreview().valid"
                    class="w-full sm:w-auto px-6 py-3 rounded-xl uym-blue uym-blue-hover disabled:opacity-40 text-white text-sm font-bold shadow-sm transition btn-press">
                <span x-text="savingAnthropometry ? 'Menyimpan...' : 'Simpan & Lanjut ke Input Makanan'"></span>
            </button>
        </div>
    </form>

    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-5">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">Hasil Analisis IMT</h3>
        </div>

        <template x-if="!liveImtPreview().valid">
            <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-6 text-center space-y-1.5">
                <div class="text-sm font-semibold text-slate-700">Masukkan umur, berat badan, dan tinggi badan</div>
                <p class="text-xs text-slate-500">Hasil IMT, berat badan ideal, dan target gizi harian akan dihitung otomatis di sini.</p>
            </div>
        </template>

        <template x-if="liveImtPreview().valid">
            <div class="space-y-4">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-end justify-between gap-2">
                        <div>
                            <div class="text-xs text-slate-500 font-medium">Indeks Massa Tubuh</div>
                            <div class="text-3xl font-extrabold text-slate-900 mt-1 tabular-nums">
                                <span x-text="liveImtPreview().imt.toFixed(2)"></span>
                                <span class="text-xs font-semibold text-slate-500">kg/m²</span>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold"
                              :class="imtBadgeClass(liveImtPreview().tone)"
                              x-text="liveImtPreview().kategori"></span>
                    </div>

                    <div class="mt-4">
                        <div class="grid grid-cols-5 h-2 rounded-full overflow-hidden gap-0.5">
                            <div class="bg-sky-400"></div>
                            <div class="bg-[#059669]"></div>
                            <div class="bg-amber-400"></div>
                            <div class="bg-orange-500"></div>
                            <div class="bg-rose-600"></div>
                        </div>
                        <div class="flex justify-between text-[11px] text-slate-400 mt-1.5 tabular-nums">
                            <span>&lt;18,5</span>
                            <span class="font-bold text-[#059669]">18,5-22,9</span>
                            <span>23-24,9</span>
                            <span>25-29,9</span>
                            <span>&ge;30</span>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-t border-slate-200/80 flex items-center justify-between gap-2 text-xs">
                        <span class="text-slate-500">Risiko Komorbid</span>
                        <strong class="text-slate-800 text-right" x-text="liveImtPreview().risiko"></strong>
                    </div>

                    <template x-if="liveImtPreview().lp !== null">
                        <div class="mt-1.5 flex items-center justify-between gap-2 text-xs tabular-nums">
                            <span class="text-slate-500">Lingkar Pinggang</span>
                            <strong :class="liveImtPreview().obesitasSentral ? 'text-rose-600' : 'text-emerald-700'"
                                    x-text="liveImtPreview().obesitasSentral
                                        ? `${liveImtPreview().lp} cm • Obesitas Sentral`
                                        : `${liveImtPreview().lp} cm • Normal`"></strong>
                        </div>
                    </template>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs tabular-nums">
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-white">
                        <div class="text-slate-500" x-text="liveImtPreview().refLabel"></div>
                        <div class="text-base font-extrabold text-slate-900 mt-0.5" x-text="`${liveImtPreview().refWeight.toFixed(1)} kg`"></div>
                    </div>
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-white">
                        <div class="text-slate-500">Faktor Koreksi AKG</div>
                        <div class="text-base font-extrabold text-[#4C0B8C] mt-0.5" x-text="`${liveImtPreview().factor.toFixed(2)}×`"></div>
                    </div>
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-white col-span-2 flex justify-between items-center gap-2">
                        <span class="text-slate-500">Profil AKG Aktif</span>
                        <strong class="text-slate-900 text-right" x-text="liveImtPreview().akgLabel"></strong>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 overflow-hidden text-xs tabular-nums">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 font-bold text-slate-700 flex justify-between">
                        <span>Target Harian Individu</span>
                        <span class="text-[#6D28D9]">Tabel &rarr; Terkoreksi</span>
                    </div>
                    <div class="divide-y divide-slate-100 px-4">
                        <div class="py-2 flex justify-between">
                            <span class="text-slate-600">Energi</span>
                            <strong class="text-slate-900" x-text="`${Math.round(liveImtPreview().base.energi)} → ${Math.round(liveImtPreview().targets.energi)} kkal`"></strong>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="text-slate-600">Protein</span>
                            <strong class="text-slate-900" x-text="`${liveImtPreview().base.protein} → ${liveImtPreview().targets.protein} g`"></strong>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="text-slate-600">Lemak</span>
                            <strong class="text-slate-900" x-text="`${liveImtPreview().base.lemak} → ${liveImtPreview().targets.lemak} g`"></strong>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="text-slate-600">Karbohidrat</span>
                            <strong class="text-slate-900" x-text="`${liveImtPreview().base.karbo} → ${liveImtPreview().targets.karbo} g`"></strong>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="text-slate-600">Natrium (Batas Aman)</span>
                            <strong class="text-slate-900" x-text="`${Math.round(liveImtPreview().targets.natrium)} mg`"></strong>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
