<div x-show="menuStep === 'imt'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 panel-enter">
    <form @submit.prevent="saveAnthropometryAndContinue()" data-tour="imt-form" class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm flex flex-col justify-between space-y-6">
        <div class="space-y-5">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">Input Data Tubuh</h2>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-2">Jenis Kelamin</label>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" @click="antroForm.jenis_kelamin = 'L'; syncAkgFromDemographics(); syncImtAnimatedMetrics()"
                            :class="antroForm.jenis_kelamin === 'L' ? 'border-2 border-[#6D28D9] bg-violet-50 text-[#5B21B6]' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            class="py-3 px-4 rounded-xl text-sm font-bold transition btn-press">
                        Laki-laki
                    </button>
                    <button type="button" @click="antroForm.jenis_kelamin = 'P'; syncAkgFromDemographics(); syncImtAnimatedMetrics()"
                            :class="antroForm.jenis_kelamin === 'P' ? 'border-2 border-[#6D28D9] bg-violet-50 text-[#5B21B6]' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            class="py-3 px-4 rounded-xl text-sm font-bold transition btn-press">
                        Perempuan
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4" :class="isBalitaForm() ? 'sm:grid-cols-4' : 'sm:grid-cols-3'">
                <div>
                    <label for="antroUmur" class="block text-xs font-semibold text-slate-700 mb-1.5">Umur (tahun)</label>
                    <input id="antroUmur" type="number" min="0" max="120" step="1" required
                           x-model.number="antroForm.umur_tahun" @input="onUmurTahunChanged()"
                           placeholder="21"
                           class="w-full border border-slate-200 rounded-xl px-4 py-3 text-base font-bold bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-600 tabular-nums">
                </div>
                <div x-show="isBalitaForm()">
                    <label for="antroUmurBulan" class="block text-xs font-semibold text-slate-700 mb-1.5">Umur (bulan)</label>
                    <input id="antroUmurBulan" type="number" min="0" max="59" step="1" :required="isBalitaForm()"
                           x-model.number="antroForm.umur_bulan" @input="onUmurBulanChanged()"
                           placeholder="mis. 18"
                           class="w-full border border-slate-200 rounded-xl px-4 py-3 text-base font-bold bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-600 tabular-nums">
                </div>
                <div>
                    <label for="antroBb" class="block text-xs font-semibold text-slate-700 mb-1.5">Berat Badan (kg)</label>
                    <input id="antroBb" type="number" min="2" max="250" step="0.1" required
                           x-model.number="antroForm.berat_badan_kg" @input="syncImtAnimatedMetrics()"
                           placeholder="60"
                           class="w-full border border-slate-200 rounded-xl px-4 py-3 text-base font-bold bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-600 tabular-nums">
                </div>
                <div>
                    <label for="antroTb" class="block text-xs font-semibold text-slate-700 mb-1.5" x-text="heightLabel()">Tinggi Badan (cm)</label>
                    <input id="antroTb" type="number" min="45" max="230" step="0.1" required
                           x-model.number="antroForm.tinggi_badan_cm" @input="syncImtAnimatedMetrics()"
                           placeholder="168"
                           class="w-full border border-slate-200 rounded-xl px-4 py-3 text-base font-bold bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-600 tabular-nums">
                </div>
            </div>

            <p x-show="isBalitaForm()" class="text-[11px] text-slate-500 -mt-2">
                Untuk anak di bawah 5 tahun, umur bulan dipakai untuk z-score (0–59); umur tahun terisi otomatis dan bisa disesuaikan lewat bulan.
            </p>

            <div x-show="showWaistField()">
                <label for="antroLp" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Lingkar Pinggang (cm) <span class="text-slate-400 font-normal">(opsional)</span>
                </label>
                <input id="antroLp" type="number" min="30" max="220" step="0.1"
                       x-model="antroForm.lingkar_pinggang_cm" @input="syncImtAnimatedMetrics()"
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

    <div data-tour="imt-preview" class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-5">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900"
                x-text="isBalitaForm() ? 'Status Gizi Balita' : 'Hasil Analisis IMT'">Hasil Analisis IMT</h3>
        </div>

        <template x-if="!liveImtPreview().valid">
            <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-6 text-center space-y-1.5">
                <div class="text-sm font-semibold text-slate-700">Masukkan umur, berat badan, dan tinggi badan</div>
            </div>
        </template>

        <template x-if="liveImtPreview().valid">
            <div class="space-y-4">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <template x-if="liveImtPreview().klasifikasiBalitaBerlaku">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="text-xs text-slate-500 font-medium">Status Gizi Balita</div>
                                    <div class="text-2xl font-extrabold text-slate-900 mt-1" x-text="liveImtPreview().kategori"></div>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-bold text-right"
                                      :class="imtBadgeClass(liveImtPreview().tone)"
                                      x-text="`${liveImtPreview().statusBalita.label_bb_tb} (z ${formatZ(liveImtPreview().statusBalita.bb_tb.z_score)})`"></span>
                            </div>

                            <div class="mt-4">
                                <div class="text-[11px] font-semibold text-slate-600 mb-1.5">Status Gizi Anak</div>
                                <div class="relative pt-2.5">
                                    <svg class="absolute top-0 -translate-x-1/2 w-2.5 h-1.5 text-slate-800 transition-all duration-500 ease-out"
                                         viewBox="0 0 10 6" fill="currentColor" aria-hidden="true"
                                         :style="`left: ${((Math.min(5, Math.max(0, liveImtPreview().kategoriKode - 12)) + 0.5) * (100 / 6))}%`">
                                        <path d="M0 0h10L5 6z"/>
                                    </svg>
                                    <div class="grid grid-cols-6 h-2 rounded-full overflow-hidden gap-0.5">
                                        <div class="bg-rose-600"></div>
                                        <div class="bg-sky-400"></div>
                                        <div class="bg-[#059669]"></div>
                                        <div class="bg-amber-400"></div>
                                        <div class="bg-orange-500"></div>
                                        <div class="bg-rose-600"></div>
                                    </div>
                                </div>
                                <div class="flex justify-between text-[10px] text-slate-400 mt-1.5 gap-1">
                                    <span>Buruk</span>
                                    <span>Kurang</span>
                                    <span class="font-bold text-[#059669]">Baik</span>
                                    <span>Risiko Lebih</span>
                                    <span>Lebih</span>
                                    <span>Obesitas</span>
                                </div>
                            </div>

                            <div class="mt-3 pt-2 border-t border-slate-200/80 divide-y divide-slate-200/60 text-xs">
                                <div class="py-2 flex items-center justify-between gap-2">
                                    <span class="text-slate-500 font-medium">BB/U</span>
                                    <strong class="text-slate-800 text-right"
                                            x-text="`${liveImtPreview().statusBalita.bb_u.kategori} (z ${formatZ(liveImtPreview().statusBalita.bb_u.z_score)})`"></strong>
                                </div>
                                <div class="py-2 flex items-center justify-between gap-2">
                                    <span class="text-slate-500 font-medium" x-text="liveImtPreview().statusBalita.label_tb_u"></span>
                                    <strong class="text-slate-800 text-right"
                                            x-text="`${liveImtPreview().statusBalita.tb_u.kategori} (z ${formatZ(liveImtPreview().statusBalita.tb_u.z_score)})`"></strong>
                                </div>
                                <div class="py-2 flex items-center justify-between gap-2">
                                    <span class="text-slate-500 font-medium" x-text="liveImtPreview().statusBalita.label_bb_tb"></span>
                                    <strong class="text-slate-800 text-right"
                                            x-text="`${liveImtPreview().statusBalita.bb_tb.kategori} (z ${formatZ(liveImtPreview().statusBalita.bb_tb.z_score)})`"></strong>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template x-if="isBalitaForm() && !liveImtPreview().klasifikasiBalitaBerlaku">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="text-xs text-slate-500 font-medium">Status Gizi Balita</div>
                                    <div class="text-2xl font-extrabold text-slate-900 mt-1">Perlu Penilaian</div>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-bold text-right"
                                      :class="imtBadgeClass(liveImtPreview().tone)"
                                      x-text="liveImtPreview().risiko"></span>
                            </div>
                            <p class="mt-3 text-xs leading-relaxed text-slate-600">
                                Data belum bisa dinilai karena berat atau panjang badan berada di luar rentang acuan WHO 2006 untuk usia ini. Periksa kembali umur, berat, dan panjang badan.
                            </p>
                        </div>
                    </template>

                    <template x-if="!liveImtPreview().klasifikasiBalitaBerlaku && !isBalitaForm()">
                        <div>
                            <div class="flex items-end justify-between gap-2">
                                <div>
                                    <div class="text-xs text-slate-500 font-medium">Indeks Massa Tubuh</div>
                                    <div class="text-3xl font-extrabold text-slate-900 mt-1 tabular-nums">
                                        <span x-text="imtAnim.imt.toFixed(2)"></span>
                                        <span class="text-xs font-semibold text-slate-500">kg/m²</span>
                                    </div>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-bold text-right"
                                      :class="imtBadgeClass(liveImtPreview().tone)"
                                      x-text="liveImtPreview().metodeKlasifikasi === 'imt_u_who_2007'
                                          ? `${liveImtPreview().kategori} (z ${formatZ(liveImtPreview().imtZScore)})`
                                          : liveImtPreview().kategori"></span>
                            </div>

                            <template x-if="liveImtPreview().klasifikasiDewasaBerlaku">
                                <div class="mt-4">
                                    <div class="relative pt-2.5">
                                        <svg class="absolute top-0 -translate-x-1/2 w-2.5 h-1.5 text-slate-800 transition-all duration-500 ease-out"
                                             viewBox="0 0 10 6" fill="currentColor" aria-hidden="true"
                                             :style="`left: ${((Math.min(4, Math.max(0, liveImtPreview().kategoriKode - 1)) + 0.5) * 20)}%`">
                                            <path d="M0 0h10L5 6z"/>
                                        </svg>
                                        <div class="grid grid-cols-5 h-2 rounded-full overflow-hidden gap-0.5">
                                            <div class="bg-sky-400"></div>
                                            <div class="bg-[#059669]"></div>
                                            <div class="bg-amber-400"></div>
                                            <div class="bg-orange-500"></div>
                                            <div class="bg-rose-600"></div>
                                        </div>
                                    </div>
                                    <div class="flex justify-between text-[11px] text-slate-400 mt-1.5 tabular-nums">
                                        <span>&lt;18,5</span>
                                        <span class="font-bold text-[#059669]">18,5-22,9</span>
                                        <span>23-24,9</span>
                                        <span>25-29,9</span>
                                        <span>&ge;30</span>
                                    </div>
                                </div>
                            </template>

                            <template x-if="liveImtPreview().metodeKlasifikasi === 'imt_u_who_2007'">
                                <div class="mt-4">
                                    <div class="text-[11px] font-semibold text-slate-600 mb-1.5">Status Gizi Anak</div>
                                    <div class="relative pt-2.5">
                                        <svg class="absolute top-0 -translate-x-1/2 w-2.5 h-1.5 text-slate-800 transition-all duration-500 ease-out"
                                             viewBox="0 0 10 6" fill="currentColor" aria-hidden="true"
                                             :style="`left: ${((Math.min(4, Math.max(0, liveImtPreview().kategoriKode - 7)) + 0.5) * 20)}%`">
                                            <path d="M0 0h10L5 6z"/>
                                        </svg>
                                        <div class="grid grid-cols-5 h-2 rounded-full overflow-hidden gap-0.5">
                                            <div class="bg-rose-600"></div>
                                            <div class="bg-sky-400"></div>
                                            <div class="bg-[#059669]"></div>
                                            <div class="bg-amber-400"></div>
                                            <div class="bg-rose-600"></div>
                                        </div>
                                    </div>
                                    <div class="flex justify-between text-[11px] text-slate-400 mt-1.5">
                                        <span>Buruk</span>
                                        <span>Kurang</span>
                                        <span class="font-bold text-[#059669]">Baik</span>
                                        <span>Lebih</span>
                                        <span>Obesitas</span>
                                    </div>
                                </div>
                            </template>

                            <template x-if="liveImtPreview().klasifikasiDewasaBerlaku">
                                <div class="mt-3 pt-3 border-t border-slate-200/80 flex items-center justify-between gap-2 text-xs">
                                    <span class="text-slate-500">Risiko Penyakit</span>
                                    <strong class="text-slate-800 text-right" x-text="liveImtPreview().risiko"></strong>
                                </div>
                            </template>

                            <template x-if="liveImtPreview().klasifikasiDewasaBerlaku && liveImtPreview().lp !== null">
                                <div class="mt-1.5 flex items-center justify-between gap-2 text-xs tabular-nums">
                                    <span class="text-slate-500">Lingkar Pinggang</span>
                                    <strong :class="liveImtPreview().obesitasSentral ? 'text-rose-600' : 'text-emerald-700'"
                                            x-text="liveImtPreview().obesitasSentral
                                                ? `${liveImtPreview().lp} cm • Obesitas Sentral`
                                                : `${liveImtPreview().lp} cm • Normal`"></strong>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <template x-if="liveImtPreview().catatanUsia">
                    <div class="rounded-xl border p-3 text-xs leading-relaxed"
                         :class="liveImtPreview().kelompokUmur === 'lansia'
                             ? 'border-amber-200 bg-amber-50 text-amber-800'
                             : 'border-slate-200 bg-white text-slate-600'"
                         x-text="liveImtPreview().catatanUsia"></div>
                </template>

                <div class="grid grid-cols-2 gap-3 text-xs tabular-nums">
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-white">
                        <div class="text-slate-500" x-text="liveImtPreview().refLabel"></div>
                        <div class="text-base font-extrabold text-slate-900 mt-0.5" x-text="`${imtAnim.refWeight.toFixed(1)} kg`"></div>
                    </div>
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-white">
                        <div class="text-slate-500">Faktor Kebutuhan</div>
                        <div class="text-base font-extrabold text-[#4C0B8C] mt-0.5" x-text="`${imtAnim.factor.toFixed(2)}×`"></div>
                    </div>
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-white col-span-2 flex justify-between items-center gap-2">
                        <span class="text-slate-500">Profil AKG</span>
                        <strong class="text-slate-900 text-right" x-text="liveImtPreview().akgLabel"></strong>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 overflow-hidden text-xs tabular-nums">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 font-bold text-slate-700">
                        <span>Kebutuhan Gizi Harian</span>
                    </div>
                    <div class="divide-y divide-slate-100 px-4">
                        <div class="py-2 flex justify-between">
                            <span class="text-slate-600">Energi</span>
                            <strong class="text-slate-900" x-text="`${Math.round(imtAnim.energi)} kkal`"></strong>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="text-slate-600">Protein</span>
                            <strong class="text-slate-900" x-text="`${imtAnim.protein.toFixed(1)} g`"></strong>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="text-slate-600">Lemak</span>
                            <strong class="text-slate-900" x-text="`${imtAnim.lemak.toFixed(1)} g`"></strong>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="text-slate-600">Karbohidrat</span>
                            <strong class="text-slate-900" x-text="`${imtAnim.karbo.toFixed(1)} g`"></strong>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="text-slate-600">Natrium</span>
                            <strong class="text-slate-900" x-text="`${Math.round(imtAnim.natrium)} mg`"></strong>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border overflow-hidden text-xs tabular-nums"
                     :class="liveImtPreview().indikasiTerapi ? 'border-violet-200' : 'border-slate-200'">
                    <div class="px-4 py-2.5 border-b flex items-center justify-between gap-2"
                         :class="liveImtPreview().indikasiTerapi ? 'bg-violet-50 border-violet-200 text-[#4C0B8C]' : 'bg-slate-50 border-slate-200 text-slate-700'">
                        <span class="font-bold">Target Turun Berat Badan</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                              :class="liveImtPreview().indikasiTerapi ? 'bg-violet-100 text-[#4C0B8C]' : 'bg-slate-200 text-slate-600'"
                              x-text="!liveImtPreview().klasifikasiDewasaBerlaku
                                  ? 'Tidak berlaku'
                                  : (liveImtPreview().indikasiTerapi ? 'Perlu terapi' : 'Tidak perlu')"></span>
                    </div>

                    <div class="px-4 py-3 space-y-2.5 bg-white">
                        <template x-if="!liveImtPreview().indikasiTerapi">
                            <p class="text-slate-700 leading-relaxed" x-text="liveImtPreview().alasanTerapi"></p>
                        </template>
                        <template x-if="liveImtPreview().indikasiTerapi">
                            <div class="space-y-2.5">
                                <div class="grid grid-cols-2 gap-2">
                                    <div class="p-2.5 rounded-lg bg-violet-50/60 border border-violet-100">
                                        <div class="text-[10px] text-slate-500">Target Energi</div>
                                        <div class="font-extrabold text-slate-900 mt-0.5" x-text="`± ${Math.round(imtAnim.targetEnergi)} kkal`"></div>
                                    </div>
                                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                                        <div class="text-[10px] text-slate-500">Kurang Kalori</div>
                                        <div class="font-extrabold text-slate-900 mt-0.5">± 500 kkal</div>
                                    </div>
                                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                                        <div class="text-[10px] text-slate-500">Lemak Maksimal</div>
                                        <div class="font-extrabold text-slate-900 mt-0.5">&lt;30% kalori</div>
                                    </div>
                                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                                        <div class="text-[10px] text-slate-500">Target 6 Bulan</div>
                                        <div class="font-extrabold text-slate-900 mt-0.5">5–10% BB</div>
                                        <div class="text-[10px] text-slate-500"
                                             x-text="`± ${imtAnim.targetMin.toFixed(1)}–${imtAnim.targetMax.toFixed(1)} kg • 0,5–1 kg/minggu`"></div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
