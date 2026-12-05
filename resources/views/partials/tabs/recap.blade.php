                <!-- TAB 5: REKAP MAHASISWA -->
                <section x-show="tab === 'recap'" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm" style="display: none;">
                    <h2 class="font-bold text-slate-900 mb-1">Rekap Asupan Mahasiswa Gizi</h2>
                    <p class="text-xs text-slate-500 mb-4">Ringkasan log makan yang dicatat oleh mahasiswa.</p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-y border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3">NIM</th>
                                    <th class="py-2.5 px-3">Nama</th>
                                    <th class="py-2.5 px-3">Jumlah Log</th>
                                    <th class="py-2.5 px-3">Total Energi</th>
                                    <th class="py-2.5 px-3">Total Protein</th>
                                    <th class="py-2.5 px-3">Total Natrium</th>
                                    <th class="py-2.5 px-3">Log Terakhir</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="s in recapStudents" :key="s.id">
                                    <tr>
                                        <td class="py-2.5 px-3 font-mono text-xs" x-text="s.username || '-'"></td>
                                        <td class="py-2.5 px-3 font-semibold text-slate-800" x-text="s.name"></td>
                                        <td class="py-2.5 px-3" x-text="s.total_logs"></td>
                                        <td class="py-2.5 px-3" x-text="`${s.total_energi_kkal} kkal`"></td>
                                        <td class="py-2.5 px-3" x-text="`${s.total_protein_g} g`"></td>
                                        <td class="py-2.5 px-3 text-rose-600 font-medium" x-text="`${s.total_natrium_mg} mg`"></td>
                                        <td class="py-2.5 px-3 text-xs text-slate-500" x-text="s.last_log_date || '-'"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </section>
