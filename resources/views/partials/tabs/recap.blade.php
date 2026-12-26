                <section x-show="tab === 'recap'" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm" style="display: none;">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div>
                            <h2 class="font-bold text-slate-900">Rekap Asupan Mahasiswa Gizi</h2>
                        </div>
                        <a href="/api/dosen/recap/export-xlsx"
                           class="px-4 py-2 rounded-xl uym-blue uym-blue-hover text-white text-xs font-semibold shadow-sm transition btn-press">
                            Ekspor Excel
                        </a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-y border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3">NIM</th>
                                    <th class="py-2.5 px-3">Nama</th>
                                    <th class="py-2.5 px-3">Status Gizi</th>
                                    <th class="py-2.5 px-3">Jumlah Log</th>
                                    <th class="py-2.5 px-3">Total Energi</th>
                                    <th class="py-2.5 px-3">Total Protein</th>
                                    <th class="py-2.5 px-3">Total Natrium</th>
                                    <th class="py-2.5 px-3">Log Terakhir</th>
                                    <th class="py-2.5 px-3 text-right">Detail Gizi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100" x-show="loadingRecap" style="display: none;">
                                <template x-for="n in 4" :key="'recap-sk-' + n">
                                    <tr class="animate-pulse">
                                        <td class="py-3 px-3"><div class="h-3 w-16 bg-slate-200 rounded"></div></td>
                                        <td class="py-3 px-3"><div class="h-3.5 w-32 bg-slate-200 rounded"></div></td>
                                        <td class="py-3 px-3"><div class="h-5 w-24 bg-slate-200 rounded-full"></div></td>
                                        <td class="py-3 px-3"><div class="h-3 w-8 bg-slate-200 rounded"></div></td>
                                        <td class="py-3 px-3"><div class="h-3 w-16 bg-slate-200 rounded"></div></td>
                                        <td class="py-3 px-3"><div class="h-3 w-12 bg-slate-200 rounded"></div></td>
                                        <td class="py-3 px-3"><div class="h-3 w-14 bg-slate-200 rounded"></div></td>
                                        <td class="py-3 px-3"><div class="h-3 w-20 bg-slate-200 rounded"></div></td>
                                        <td class="py-3 px-3"><div class="h-6 w-20 bg-slate-200 rounded-lg ml-auto"></div></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tbody class="divide-y divide-slate-100" x-show="!loadingRecap">
                                <template x-for="s in recapStudents" :key="s.id">
                                    <tr>
                                        <td class="py-2.5 px-3 font-mono text-xs" x-text="s.username || '-'"></td>
                                        <td class="py-2.5 px-3 font-semibold text-slate-800" x-text="s.name"></td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <template x-if="s.imt !== null && s.imt !== undefined">
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold tabular-nums"
                                                      :class="imtBadgeClass(s.imt_badge_tone)"
                                                      x-text="s.metode_klasifikasi === 'who_2006_balita'
                                                          ? `Balita • ${s.imt_kategori}`
                                                          : (s.metode_klasifikasi === 'imt_u_who_2007'
                                                              ? `IMT/U • ${s.imt_kategori}`
                                                              : `${Number(s.imt).toFixed(2)} • ${s.imt_kategori}`)"></span>
                                            </template>
                                            <template x-if="s.imt === null || s.imt === undefined">
                                                <span class="text-xs text-slate-400">-</span>
                                            </template>
                                        </td>
                                        <td class="py-2.5 px-3" x-text="s.total_logs"></td>
                                        <td class="py-2.5 px-3" x-text="`${s.total_energi_kkal} kkal`"></td>
                                        <td class="py-2.5 px-3" x-text="`${s.total_protein_g} g`"></td>
                                        <td class="py-2.5 px-3 font-medium" :class="Number(s.total_natrium_mg) > 1500 ? 'text-rose-600' : 'text-slate-700'" x-text="`${s.total_natrium_mg} mg`"></td>
                                        <td class="py-2.5 px-3 text-xs text-slate-500" x-text="s.last_log_date || '-'"></td>
                                        <td class="py-2.5 px-3 text-right">
                                            <button type="button"
                                                    @click="openStudentRecapDetail(s)"
                                                    :disabled="Number(s.total_logs) === 0"
                                                    :class="Number(s.total_logs) > 0
                                                        ? 'uym-blue uym-blue-hover text-white shadow-sm'
                                                        : 'bg-slate-100 text-slate-400 cursor-not-allowed'"
                                                    class="px-3 py-1.5 rounded-xl text-xs font-semibold transition btn-press whitespace-nowrap">
                                                <span x-text="Number(s.total_logs) > 0 ? 'Lihat Gizi' : 'Belum Ada Log'"></span>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </section>
