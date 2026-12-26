<div x-show="showStudentDetailModal"
     @keydown.escape.window="showStudentDetailModal = false"
     @click.self="showStudentDetailModal = false"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4"
     style="display: none;">

    <div x-show="showStudentDetailModal"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-2"
         class="w-full max-w-4xl bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden flex flex-col max-h-[90dvh]">

        <div class="px-6 py-4 bg-[#6D28D9] text-white flex items-center justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 class="font-display text-base font-bold leading-tight truncate"
                        x-text="studentDetail?.student?.name || 'Detail Asupan Mahasiswa'"></h3>
                    <span x-show="studentDetail?.student?.username"
                          class="px-2 py-0.5 rounded-lg bg-white/15 text-[11px] font-mono font-semibold text-white"
                          x-text="studentDetail?.student?.username"></span>
                </div>
                <p class="text-xs text-purple-200 mt-0.5"
                   x-text="activeRecapSummary()?.akg_evaluation?.label
                       ? `Profil AKG: ${activeRecapSummary().akg_evaluation.label} • ${studentDetail?.logs?.length ?? 0} Log Makan • 28 Zat Gizi`
                       : 'Rincian Makanan & 28 Zat Gizi • TKPI & AKG Permenkes 2019'"></p>
            </div>
            <button type="button" @click="showStudentDetailModal = false" aria-label="Tutup"
                    class="w-8 h-8 rounded-xl bg-white/15 hover:bg-white/25 text-white text-sm font-bold flex items-center justify-center shrink-0 btn-press">
                ✕
            </button>
        </div>

        <div x-show="!loadingStudentDetail && studentDetail && studentDetail.logs.length > 0"
             class="px-6 py-3 bg-slate-50 border-b border-slate-200/80 flex items-center gap-2 overflow-x-auto shrink-0">
            <button type="button"
                    @click="selectedRecapLogId = 'all'"
                    :class="selectedRecapLogId === 'all' ? 'uym-blue text-white border-transparent shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                    class="px-3 py-1.5 rounded-xl border text-xs font-semibold whitespace-nowrap transition btn-press">
                Total Semua Log (<span x-text="studentDetail?.logs?.length ?? 0"></span>)
            </button>
            <template x-for="log in (studentDetail?.logs || [])" :key="log.id">
                <button type="button"
                        @click="selectedRecapLogId = log.id"
                        :class="selectedRecapLogId === log.id ? 'nutri-solid-blue text-white border-transparent shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                        class="px-3 py-1.5 rounded-xl border text-xs font-semibold whitespace-nowrap transition btn-press">
                    <span class="capitalize" x-text="`${log.log_date} • ${log.meal_type}`"></span>
                    <span class="opacity-80" x-text="` — ${log.dish_name}`"></span>
                </button>
            </template>
        </div>

        <div x-show="loadingStudentDetail" class="p-6 space-y-5 animate-pulse bg-white overflow-y-auto">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <template x-for="n in 4" :key="'sd-sk-' + n">
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-2">
                        <div class="h-3 w-16 bg-slate-200 rounded"></div>
                        <div class="h-6 w-24 bg-slate-200 rounded"></div>
                        <div class="h-1.5 w-full bg-slate-200 rounded-full"></div>
                    </div>
                </template>
            </div>
            <div class="space-y-2">
                <div class="h-4 w-40 bg-slate-200 rounded"></div>
                <div class="h-24 w-full bg-slate-100 rounded-xl"></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="h-48 bg-slate-100 rounded-xl"></div>
                <div class="h-48 bg-slate-100 rounded-xl"></div>
            </div>
        </div>

        <div x-show="!loadingStudentDetail && studentDetail && studentDetail.logs.length === 0"
             class="p-10 text-center bg-white">
            <p class="text-sm font-semibold text-slate-700">Belum ada log makan yang dicatat.</p>
        </div>

        <template x-if="!loadingStudentDetail && studentDetail && studentDetail.logs.length > 0 && activeRecapSummary()">
            <div class="p-6 overflow-y-auto space-y-6 text-xs tabular-nums bg-white">

                <template x-if="studentDetail.anthropometry?.has_profile">
                    <div class="space-y-2">
                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs">
                                <span class="font-bold text-slate-800" x-text="`${studentDetail.anthropometry.jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki'}, ${formatUsia(studentDetail.anthropometry)}`"></span>
                                <span class="text-slate-600" x-text="`BB ${studentDetail.anthropometry.berat_badan_kg} kg • TB ${studentDetail.anthropometry.tinggi_badan_cm} cm`"></span>
                                <template x-if="studentDetail.anthropometry.lingkar_pinggang_cm && studentDetail.anthropometry.umur_kelompok !== 'anak'">
                                    <span :class="studentDetail.anthropometry.obesitas_sentral ? 'text-rose-600 font-semibold' : 'text-slate-600'"
                                          x-text="`LP ${studentDetail.anthropometry.lingkar_pinggang_cm} cm${studentDetail.anthropometry.obesitas_sentral ? ' (Obesitas Sentral)' : ''}`"></span>
                                </template>
                                <template x-if="studentDetail.anthropometry.bbi_kg !== null && studentDetail.anthropometry.bbi_kg !== undefined">
                                    <span class="text-slate-600" x-text="`BB ideal ${studentDetail.anthropometry.bbi_kg} kg`"></span>
                                </template>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold shrink-0"
                                  :class="imtBadgeClass(studentDetail.anthropometry.imt_badge_tone)"
                                  x-text="studentDetail.anthropometry.metode_klasifikasi === 'who_2006_balita' && studentDetail.anthropometry.status_balita
                                      ? `${studentDetail.anthropometry.status_balita.label_bb_tb} ${studentDetail.anthropometry.imt_kategori} (z ${formatZ(studentDetail.anthropometry.status_balita.bb_tb.z_score)})`
                                      : `IMT ${Number(studentDetail.anthropometry.imt).toFixed(2)} • ${studentDetail.anthropometry.imt_kategori}${studentDetail.anthropometry.imt_z_score !== null && studentDetail.anthropometry.imt_z_score !== undefined ? ` (z ${formatZ(studentDetail.anthropometry.imt_z_score)})` : ''}`"></span>
                        </div>
                        <template x-if="studentDetail.anthropometry.klasifikasi_balita_berlaku && studentDetail.anthropometry.status_balita">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <div class="rounded-xl border border-slate-200 bg-white p-3">
                                    <div class="text-[10px] font-semibold text-slate-500">BB/U</div>
                                    <div class="mt-0.5 font-bold text-slate-800"
                                         x-text="`${studentDetail.anthropometry.status_balita.bb_u.kategori} (z ${formatZ(studentDetail.anthropometry.status_balita.bb_u.z_score)})`"></div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-white p-3">
                                    <div class="text-[10px] font-semibold text-slate-500" x-text="studentDetail.anthropometry.status_balita.label_tb_u"></div>
                                    <div class="mt-0.5 font-bold text-slate-800"
                                         x-text="`${studentDetail.anthropometry.status_balita.tb_u.kategori} (z ${formatZ(studentDetail.anthropometry.status_balita.tb_u.z_score)})`"></div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-white p-3">
                                    <div class="text-[10px] font-semibold text-slate-500" x-text="studentDetail.anthropometry.status_balita.label_bb_tb"></div>
                                    <div class="mt-0.5 font-bold text-slate-800"
                                         x-text="`${studentDetail.anthropometry.status_balita.bb_tb.kategori} (z ${formatZ(studentDetail.anthropometry.status_balita.bb_tb.z_score)})`"></div>
                                </div>
                            </div>
                        </template>
                        <template x-if="studentDetail.anthropometry.catatan_usia">
                            <div class="rounded-xl border p-3 text-xs"
                                 :class="studentDetail.anthropometry.umur_kelompok === 'lansia'
                                     ? 'border-amber-200 bg-amber-50 text-amber-800'
                                     : 'border-slate-200 bg-white text-slate-600'"
                                 x-text="studentDetail.anthropometry.catatan_usia"></div>
                        </template>
                        <template x-if="studentDetail.anthropometry.target_terapi?.berlaku">
                            <div class="rounded-xl border border-violet-200 bg-violet-50/60 p-3 text-[11px] text-slate-700 leading-relaxed flex flex-wrap gap-x-4 gap-y-1">
                                <span class="font-bold text-[#4C0B8C]">Target Turun Berat Badan:</span>
                                <span x-text="`± ${Math.round(studentDetail.anthropometry.target_terapi.estimasi_energi_kkal ?? 0)} kkal/hari`"></span>
                                <span>Lemak &lt;30%</span>
                                <span>Turun 5–10% BB dalam 6 bulan</span>
                            </div>
                        </template>
                    </div>
                </template>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="rounded-2xl border border-slate-200/80 p-3.5 bg-slate-50/60">
                        <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500">
                            <span>Energi</span>
                            <span class="text-[#0284C7]" x-text="`${activeRecapSummary().akg_evaluation?.percentages?.energi_kkal ?? 0}% AKG`"></span>
                        </div>
                        <div class="mt-1 text-lg font-extrabold text-slate-900" x-text="`${activeRecapSummary().totals.energi_kkal} kkal`"></div>
                        <div class="text-[11px] text-slate-500" x-text="`Target: ${activeRecapSummary().akg_evaluation?.targets?.energi_kkal ?? '-'} kkal`"></div>
                        <div class="mt-2 h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                            <div class="h-full rounded-full bg-[#0284C7] transition-all duration-300"
                                 :style="`width: ${Math.min(100, Number(activeRecapSummary().akg_evaluation?.percentages?.energi_kkal || 0))}%`"></div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 p-3.5 bg-slate-50/60">
                        <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500">
                            <span>Natrium</span>
                            <span :style="`color: ${natriumTone(Number(activeRecapSummary().akg_evaluation?.percentages?.natrium_mg || 0)).text}`"
                                  :title="natriumTone(Number(activeRecapSummary().akg_evaluation?.percentages?.natrium_mg || 0)).label"
                                  x-text="`${activeRecapSummary().akg_evaluation?.percentages?.natrium_mg ?? 0}% AKG`"></span>
                        </div>
                        <div class="mt-1 text-lg font-extrabold"
                             :style="`color: ${natriumTone(Number(activeRecapSummary().akg_evaluation?.percentages?.natrium_mg || 0)).text}`"
                             x-text="`${activeRecapSummary().totals.natrium_mg} mg`"></div>
                        <div class="text-[11px] text-slate-400" x-text="`Batas: ${activeRecapSummary().akg_evaluation?.targets?.natrium_mg ?? '-'} mg`"></div>
                        <div class="mt-2 h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-300"
                                 :style="`width: ${Math.min(100, Number(activeRecapSummary().akg_evaluation?.percentages?.natrium_mg || 0))}%; background-color: ${natriumTone(Number(activeRecapSummary().akg_evaluation?.percentages?.natrium_mg || 0)).color}`"></div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 p-3.5 bg-slate-50/60">
                        <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500">
                            <span>Protein</span>
                            <span class="text-[#10B981]" x-text="`${activeRecapSummary().akg_evaluation?.percentages?.protein_total_g ?? 0}% AKG`"></span>
                        </div>
                        <div class="mt-1 text-lg font-extrabold text-slate-900" x-text="`${activeRecapSummary().totals.protein_total_g} g`"></div>
                        <div class="text-[11px] text-slate-500" x-text="`Target: ${activeRecapSummary().akg_evaluation?.targets?.protein_total_g ?? '-'} g`"></div>
                        <div class="mt-2 h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                            <div class="h-full rounded-full bg-[#10B981] transition-all duration-300"
                                 :style="`width: ${Math.min(100, Number(activeRecapSummary().akg_evaluation?.percentages?.protein_total_g || 0))}%`"></div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 p-3.5 bg-slate-50/60">
                        <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500">
                            <span>Kalium</span>
                            <span class="text-[#F59E0B]" x-text="`${activeRecapSummary().akg_evaluation?.percentages?.kalium_mg ?? 0}% AKG`"></span>
                        </div>
                        <div class="mt-1 text-lg font-extrabold text-slate-900" x-text="`${activeRecapSummary().totals.kalium_mg} mg`"></div>
                        <div class="text-[11px] text-slate-500" x-text="`Target: ${activeRecapSummary().akg_evaluation?.targets?.kalium_mg ?? '-'} mg`"></div>
                        <div class="mt-2 h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                            <div class="h-full rounded-full bg-[#F59E0B] transition-all duration-300"
                                 :style="`width: ${Math.min(100, Number(activeRecapSummary().akg_evaluation?.percentages?.kalium_mg || 0))}%`"></div>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <div class="text-xs font-bold text-slate-800 uppercase tracking-wide">Daftar Makanan &amp; Bahan Dikonsumsi</div>
                        <span class="text-[11px] text-slate-500" x-text="`${activeRecapItems().length} bahan pangan`"></span>
                    </div>
                    <div class="border border-slate-200/80 rounded-xl overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                                    <tr>
                                        <th class="py-2.5 px-3">Bahan Makanan</th>
                                        <th class="py-2.5 px-3">Waktu</th>
                                        <th class="py-2.5 px-3 text-right">Berat</th>
                                        <th class="py-2.5 px-3 text-right">Energi</th>
                                        <th class="py-2.5 px-3 text-right">Protein</th>
                                        <th class="py-2.5 px-3 text-right">Lemak</th>
                                        <th class="py-2.5 px-3 text-right">Karbo</th>
                                        <th class="py-2.5 px-3 text-right">Natrium</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <template x-for="item in activeRecapItems()" :key="item.uid">
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="py-2.5 px-3">
                                                <div class="font-semibold text-slate-800" x-text="item.nama_pangan"></div>
                                                <div x-show="item.urt_label" class="text-[11px] text-slate-400" x-text="item.urt_label"></div>
                                            </td>
                                            <td class="py-2.5 px-3 text-[11px] text-slate-500 whitespace-nowrap">
                                                <span class="capitalize font-medium text-slate-700" x-text="item.meal_type"></span>
                                                <span class="block text-[10px] text-slate-400" x-text="item.log_date"></span>
                                            </td>
                                            <td class="py-2.5 px-3 text-right font-medium text-slate-700 whitespace-nowrap" x-text="`${item.berat_g} g`"></td>
                                            <td class="py-2.5 px-3 text-right font-semibold text-slate-900 whitespace-nowrap" x-text="`${item.energi_kkal} kkal`"></td>
                                            <td class="py-2.5 px-3 text-right text-slate-700 whitespace-nowrap" x-text="`${item.protein_g} g`"></td>
                                            <td class="py-2.5 px-3 text-right text-slate-700 whitespace-nowrap" x-text="`${item.lemak_g} g`"></td>
                                            <td class="py-2.5 px-3 text-right text-slate-700 whitespace-nowrap" x-text="`${item.karbohidrat_g} g`"></td>
                                            <td class="py-2.5 px-3 text-right font-medium whitespace-nowrap"
                                                :class="Number(item.natrium_mg) > 500 ? 'text-rose-600' : 'text-slate-700'"
                                                x-text="`${item.natrium_mg} mg`"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="text-xs font-bold text-[#6D28D9] uppercase tracking-wide mb-2">Proporsi Energi Makronutrien</div>
                    <div class="border border-slate-200/80 rounded-xl p-4 bg-slate-50/50 space-y-3">
                        <div class="flex h-3 w-full rounded-full overflow-hidden gap-0.5 bg-slate-200/80">
                            <div class="bg-[#F97316]" :style="`width: ${activeRecapSummary().macro_energy_percent?.karbohidrat_pct ?? 0}%`"></div>
                            <div class="bg-[#10B981]" :style="`width: ${activeRecapSummary().macro_energy_percent?.protein_pct ?? 0}%`"></div>
                            <div class="bg-[#EAB308]" :style="`width: ${activeRecapSummary().macro_energy_percent?.lemak_pct ?? 0}%`"></div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="bg-white rounded-xl border border-slate-200/80 p-3 flex items-center justify-between gap-2">
                                <div>
                                    <div class="text-slate-500">Karbohidrat</div>
                                    <div class="text-sm font-extrabold text-[#1E293B]" x-text="`${activeRecapSummary().macro_energy_percent?.karbohidrat_pct ?? 0}%`"></div>
                                    <div class="text-[11px] text-slate-400" x-text="`${activeRecapSummary().totals.karbohidrat_g} g • 55-65%`"></div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                                      :class="macroBadgeClass(activeRecapSummary().macro_balance?.karbohidrat?.tone)"
                                      x-text="activeRecapSummary().macro_balance?.karbohidrat?.status || '-'"></span>
                            </div>
                            <div class="bg-white rounded-xl border border-slate-200/80 p-3 flex items-center justify-between gap-2">
                                <div>
                                    <div class="text-slate-500">Protein</div>
                                    <div class="text-sm font-extrabold text-[#1E293B]" x-text="`${activeRecapSummary().macro_energy_percent?.protein_pct ?? 0}%`"></div>
                                    <div class="text-[11px] text-slate-400" x-text="`${activeRecapSummary().totals.protein_total_g} g • 10-15%`"></div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                                      :class="macroBadgeClass(activeRecapSummary().macro_balance?.protein?.tone)"
                                      x-text="activeRecapSummary().macro_balance?.protein?.status || '-'"></span>
                            </div>
                            <div class="bg-white rounded-xl border border-slate-200/80 p-3 flex items-center justify-between gap-2">
                                <div>
                                    <div class="text-slate-500">Lemak</div>
                                    <div class="text-sm font-extrabold text-[#1E293B]" x-text="`${activeRecapSummary().macro_energy_percent?.lemak_pct ?? 0}%`"></div>
                                    <div class="text-[11px] text-slate-400" x-text="`${activeRecapSummary().totals.lemak_g} g • 20-&lt;30%`"></div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                                      :class="macroBadgeClass(activeRecapSummary().macro_balance?.lemak?.tone)"
                                      x-text="activeRecapSummary().macro_balance?.lemak?.status || '-'"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="text-xs font-bold text-[#6D28D9] uppercase tracking-wide mb-2">Rincian Zat Gizi Mikro Utama (% AKG)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 border border-slate-200/80 rounded-xl p-4 bg-slate-50/50">
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-slate-600 font-medium">Serat Pangan</span>
                                <span class="font-bold text-slate-900">
                                    <span x-text="`${activeRecapSummary().totals.serat_g} g`"></span>
                                    <span class="text-[#6D28D9] font-semibold" x-text="` (${activeRecapSummary().akg_evaluation?.percentages?.serat_g ?? 0}%)`"></span>
                                </span>
                            </div>
                            <div class="h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                <div class="h-full uym-blue rounded-full transition-all duration-300"
                                     :style="`width: ${Math.min(100, Number(activeRecapSummary().akg_evaluation?.percentages?.serat_g || 0))}%`"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-slate-600 font-medium">Kalsium (Ca)</span>
                                <span class="font-bold text-slate-900">
                                    <span x-text="`${activeRecapSummary().totals.kalsium_mg} mg`"></span>
                                    <span class="text-[#6D28D9] font-semibold" x-text="` (${activeRecapSummary().akg_evaluation?.percentages?.kalsium_mg ?? 0}%)`"></span>
                                </span>
                            </div>
                            <div class="h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                <div class="h-full uym-blue rounded-full transition-all duration-300"
                                     :style="`width: ${Math.min(100, Number(activeRecapSummary().akg_evaluation?.percentages?.kalsium_mg || 0))}%`"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-slate-600 font-medium">Zat Besi (Fe)</span>
                                <span class="font-bold text-slate-900">
                                    <span x-text="`${activeRecapSummary().totals.besi_mg} mg`"></span>
                                    <span class="text-[#6D28D9] font-semibold" x-text="` (${activeRecapSummary().akg_evaluation?.percentages?.besi_mg ?? 0}%)`"></span>
                                </span>
                            </div>
                            <div class="h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                <div class="h-full uym-blue rounded-full transition-all duration-300"
                                     :style="`width: ${Math.min(100, Number(activeRecapSummary().akg_evaluation?.percentages?.besi_mg || 0))}%`"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-slate-600 font-medium">Vitamin C</span>
                                <span class="font-bold text-slate-900">
                                    <span x-text="`${activeRecapSummary().totals.vit_c_mg} mg`"></span>
                                    <span class="text-[#6D28D9] font-semibold" x-text="` (${activeRecapSummary().akg_evaluation?.percentages?.vit_c_mg ?? 0}%)`"></span>
                                </span>
                            </div>
                            <div class="h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                <div class="h-full uym-blue rounded-full transition-all duration-300"
                                     :style="`width: ${Math.min(100, Number(activeRecapSummary().akg_evaluation?.percentages?.vit_c_mg || 0))}%`"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="text-xs font-bold text-[#6D28D9] uppercase tracking-wide mb-2">Energi &amp; Makronutrien</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 divide-y divide-slate-100 border border-slate-200/80 rounded-xl px-4 py-1 bg-slate-50/50">
                        <div class="py-2 flex justify-between gap-2">
                            <span class="text-slate-600">Energi</span>
                            <strong class="text-slate-900" x-text="`${activeRecapSummary().totals.energi_kkal} kkal`"></strong>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <span class="text-slate-600">Air (Water)</span>
                            <strong class="text-slate-900" x-text="`${activeRecapSummary().totals.air_g} g`"></strong>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <span class="text-slate-600">Protein <span class="text-[#1E293B] font-semibold" x-text="`(${activeRecapSummary().macro_energy_percent?.protein_pct ?? 0}%)`"></span></span>
                            <strong class="text-slate-900" x-text="`${activeRecapSummary().totals.protein_total_g} g`"></strong>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <span class="text-slate-600">Protein Hewani / Nabati</span>
                            <strong class="text-slate-900" x-text="`${activeRecapSummary().totals.protein_hewani_g} g / ${activeRecapSummary().totals.protein_nabati_g} g`"></strong>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <span class="text-slate-600">Lemak <span class="text-[#CA8A04] font-semibold" x-text="`(${activeRecapSummary().macro_energy_percent?.lemak_pct ?? 0}%)`"></span></span>
                            <strong class="text-slate-900" x-text="`${activeRecapSummary().totals.lemak_g} g`"></strong>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <span class="text-slate-600">Karbohidrat <span class="text-[#1E293B] font-semibold" x-text="`(${activeRecapSummary().macro_energy_percent?.karbohidrat_pct ?? 0}%)`"></span></span>
                            <strong class="text-slate-900" x-text="`${activeRecapSummary().totals.karbohidrat_g} g`"></strong>
                        </div>
                        <div class="py-2 flex justify-between gap-2 sm:col-span-2">
                            <span class="text-slate-600">Serat Pangan (Dietary Fiber)</span>
                            <strong class="text-slate-900" x-text="`${activeRecapSummary().totals.serat_g} g`"></strong>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <div class="text-xs font-bold text-[#6D28D9] uppercase tracking-wide mb-2">Mineral</div>
                        <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl px-4 py-1 bg-slate-50/50">
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Natrium (Na)</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.natrium_mg} mg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Kalium (K)</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.kalium_mg} mg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Rasio Na : K</span><strong class="text-slate-900" x-text="activeRecapSummary().na_k_ratio ?? '-'"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Kalsium (Ca)</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.kalsium_mg} mg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Fosfor (P)</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.fosfor_mg} mg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Magnesium (Mg)</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.magnesium_mg} mg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Besi (Fe)</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.besi_mg} mg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Seng (Zn)</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.seng_mg} mg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Tembaga (Cu)</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.tembaga_mg} mg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Selenium (Se)</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.selenium_mcg} mcg`"></strong></div>
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-bold text-[#6D28D9] uppercase tracking-wide mb-2">Vitamin &amp; Karoten</div>
                        <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl px-4 py-1 bg-slate-50/50">
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin A</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.vit_a_mcg} mcg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Karoten Total</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.karoten_total_mcg ?? 0} mcg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin B1 (Thiamin)</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.thiamin_b1_mg} mg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin B2 (Riboflavin)</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.riboflavin_b2_mg} mg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin B3 (Niasin)</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.niasin_b3_mg} mg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Folat Total</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.folat_mcg} mcg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin B12</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.vit_b12_mcg} mcg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin C</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.vit_c_mg} mg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin D</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.vit_d_mcg} mcg`"></strong></div>
                            <div class="py-2 flex justify-between"><span class="text-slate-600">Vitamin E / K</span><strong class="text-slate-900" x-text="`${activeRecapSummary().totals.vit_e_mg} mg / ${activeRecapSummary().totals.vit_k_mcg} mcg`"></strong></div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2">
                <button type="button"
                        x-show="!loadingStudentDetail && studentDetail && studentDetail.logs.length > 0"
                        @click="copyStudentRecapDetail()"
                        class="px-3.5 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold btn-press">
                    Salin Ringkasan
                </button>
                <a x-show="!loadingStudentDetail && studentDetail && studentDetail.logs.length > 0"
                   :href="detailModalExportUrl()"
                   class="px-3.5 py-2 rounded-xl nutri-solid-blue hover:opacity-90 text-white text-xs font-semibold btn-press"
                   x-text="selectedRecapLogId === 'all' ? 'Ekspor Semua Log' : 'Ekspor Log Ini'">
                    Ekspor Excel
                </a>
            </div>
            <button type="button" @click="showStudentDetailModal = false"
                    class="ml-auto px-4 py-2 uym-blue uym-blue-hover text-white rounded-xl text-xs font-semibold btn-press">
                Tutup
            </button>
        </div>
    </div>
</div>
