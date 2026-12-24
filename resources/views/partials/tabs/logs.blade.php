                <section x-show="tab === 'logs'" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm panel-enter" style="display: none;">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div>
                            <h2 class="font-bold text-slate-900">Riwayat Log Makan Saya</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Catatan asupan harian yang tersimpan dari Menu Composer dan Scan Makanan.</p>
                        </div>
                        <a x-show="!loadingLogs && myLogs.length > 0"
                           href="/api/menu/logs/export-xlsx"
                           class="px-4 py-2 rounded-xl uym-blue uym-blue-hover text-white text-xs font-semibold shadow-sm transition btn-press">
                            Ekspor Excel
                        </a>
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
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-wrap items-center justify-between gap-2 text-sm">
                                <div>
                                    <div class="font-semibold text-slate-800" x-text="log.dish_name"></div>
                                    <div class="text-xs text-slate-500 capitalize" x-text="`${log.log_date} • ${log.meal_type} • ${log.items.length} bahan`"></div>
                                </div>
                                <div class="text-xs font-semibold uym-text-blue" x-text="`${Math.round(log.items.reduce((s,i)=>s+Number(i.energi_kkal),0))} kkal • Na ${Math.round(log.items.reduce((s,i)=>s+Number(i.natrium_mg),0))} mg`"></div>
                            </div>
                        </template>
                    </div>
                </section>
