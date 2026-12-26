                <section x-show="tab === 'logs'" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm panel-enter" style="display: none;">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div>
                            <h2 class="font-bold text-slate-900">Riwayat Log Makan Saya</h2>
                            <p x-show="!loadingLogs && myLogs.length > 0" class="text-xs text-slate-500 mt-0.5">
                                Klik log untuk melihat rincian gizi, atau centang log tertentu yang ingin diekspor ke Excel.
                            </p>
                        </div>
                        <div x-show="!loadingLogs && myLogs.length > 0" class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    @click="toggleSelectAllMyLogs()"
                                    class="px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition btn-press"
                                    x-text="allMyLogsSelected() ? 'Batal Pilih Semua' : 'Pilih Semua'"></button>
                            <button type="button"
                                    @click="openMyLogDetail('all')"
                                    class="px-3 py-2 rounded-xl border border-violet-200 bg-violet-50 hover:bg-violet-100 text-[#4C0B8C] text-xs font-semibold transition btn-press">
                                Ringkasan Total
                            </button>
                            <template x-if="selectedMyLogIds.length > 0">
                                <a :href="myLogsExportUrl()"
                                   class="px-4 py-2 rounded-xl uym-blue uym-blue-hover text-white text-xs font-semibold shadow-sm transition btn-press"
                                   x-text="`Ekspor Terpilih (${selectedMyLogIds.length})`"></a>
                            </template>
                            <a href="/api/menu/logs/export-xlsx"
                               :class="selectedMyLogIds.length > 0 ? 'border border-slate-200 bg-white hover:bg-slate-50 text-slate-700' : 'uym-blue uym-blue-hover text-white shadow-sm'"
                               class="px-4 py-2 rounded-xl text-xs font-semibold transition btn-press">
                                Ekspor Semua
                            </a>
                        </div>
                    </div>
                    <template x-if="loadingLogs">
                        <div class="space-y-3 animate-pulse">
                            <template x-for="n in 4" :key="n">
                                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-3">
                                    <div class="space-y-2 flex-1">
                                        <div class="h-3.5 w-1/2 bg-slate-200 rounded"></div>
                                        <div class="h-2.5 w-1/3 bg-slate-200/70 rounded"></div>
                                    </div>
                                    <div class="h-3.5 w-28 bg-slate-200 rounded shrink-0"></div>
                                </div>
                            </template>
                        </div>
                    </template>
                    <template x-if="!loadingLogs && myLogs.length === 0">
                        <p class="text-sm text-slate-400 text-center py-8">Belum ada log makan tersimpan.</p>
                    </template>
                    <div class="space-y-3" x-show="!loadingLogs">
                        <template x-for="log in myLogs" :key="log.id">
                            <div class="p-3.5 rounded-xl border transition flex flex-wrap items-center justify-between gap-3 text-sm"
                                 :class="selectedMyLogIds.includes(log.id) ? 'bg-violet-50/50 border-violet-300' : 'bg-slate-50 border-slate-200/70 hover:border-violet-200 hover:bg-white'">
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <input type="checkbox"
                                           :checked="selectedMyLogIds.includes(log.id)"
                                           @change="toggleMyLogSelection(log.id)"
                                           @click.stop
                                           :aria-label="`Pilih log ${log.dish_name}`"
                                           class="mt-1 h-4 w-4 rounded border-slate-300 text-[#6D28D9] focus:ring-violet-600 cursor-pointer shrink-0">
                                    <button type="button"
                                            @click="openMyLogDetail(log.id)"
                                            class="text-left min-w-0 flex-1 group">
                                        <div class="font-semibold text-slate-800 group-hover:text-[#4C0B8C] transition truncate" x-text="log.dish_name"></div>
                                        <div class="text-xs text-slate-500 capitalize mt-0.5" x-text="`${log.log_date} • ${log.meal_type} • ${log.items.length} bahan`"></div>
                                    </button>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <div class="text-xs font-semibold uym-text-blue tabular-nums mr-1" x-text="`${Math.round(log.items.reduce((s,i)=>s+Number(i.energi_kkal),0))} kkal • Na ${Math.round(log.items.reduce((s,i)=>s+Number(i.natrium_mg),0))} mg`"></div>
                                    <button type="button"
                                            @click="openMyLogDetail(log.id)"
                                            class="px-2.5 py-1.5 rounded-lg border border-violet-200 bg-white hover:bg-violet-50 text-[#4C0B8C] text-xs font-semibold transition btn-press">
                                        Detail
                                    </button>
                                    <a :href="`/api/menu/logs/export-xlsx?log_ids=${log.id}`"
                                       class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold transition btn-press">
                                        Ekspor
                                    </a>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>
