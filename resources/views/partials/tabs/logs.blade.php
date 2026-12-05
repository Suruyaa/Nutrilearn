                <!-- TAB 4: RIWAYAT LOG -->
                <section x-show="tab === 'logs'" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm panel-enter" style="display: none;">
                    <h2 class="font-bold text-slate-900 mb-4">Riwayat Log Makan Saya</h2>
                    <template x-if="myLogs.length === 0">
                        <p class="text-sm text-slate-400 text-center py-8">Belum ada log makan tersimpan.</p>
                    </template>
                    <div class="space-y-3">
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
