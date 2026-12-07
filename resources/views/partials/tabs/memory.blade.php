                <!-- TAB 6: AUDIT MEMORI -->
                <section x-show="tab === 'memory'" class="space-y-4" style="display: none;">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="font-bold text-slate-900">Audit Makanan Tersimpan</h2>
                            <p class="text-xs text-slate-500">Tinjau atau hapus data makanan hasil konfirmasi pengguna.</p>
                        </div>
                        <button @click="runLearningNow()" class="px-4 py-2 uym-blue uym-blue-hover text-white rounded-xl text-xs font-semibold transition">Proses Antrean</button>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                            <h3 class="font-bold text-sm text-slate-800 mb-3">Hidangan Tersimpan</h3>
                            <template x-if="loadingMemory">
                                <div class="space-y-2 animate-pulse">
                                    <template x-for="n in 3" :key="n">
                                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/70 space-y-1.5">
                                            <div class="h-3.5 w-1/2 bg-slate-200 rounded"></div>
                                            <div class="h-2.5 w-3/4 bg-slate-200/70 rounded"></div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <template x-if="!loadingMemory && memoryData.verified_dishes.length === 0">
                                <p class="text-xs text-slate-400 py-6 text-center">Belum ada hidangan tersimpan.</p>
                            </template>
                            <div class="space-y-2" x-show="!loadingMemory">
                                <template x-for="d in memoryData.verified_dishes" :key="d.id">
                                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/70 text-xs flex items-start justify-between gap-2">
                                        <div>
                                            <div class="font-semibold text-slate-800" x-text="`${d.dish_name} (${d.verified_count}x)`"></div>
                                            <div class="text-slate-500 mt-0.5" x-text="d.audit_note"></div>
                                        </div>
                                        <button @click="deleteMemory(d.id)" class="text-rose-600 hover:text-rose-800 font-semibold shrink-0">Hapus</button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <div class="flex items-center gap-2">
                                    <h3 class="font-bold text-sm text-slate-800">Antrean Pemrosesan</h3>
                                    <span x-show="!loadingMemory && memoryData.learning_queue.length > 0"
                                          class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-semibold tabular-nums"
                                          x-text="memoryData.learning_queue.length"></span>
                                </div>
                                <button type="button"
                                        x-show="!loadingMemory && memoryData.learning_queue.length > 0"
                                        @click="clearMemoryQueue()"
                                        class="text-xs font-semibold text-rose-600 hover:text-rose-800 px-2.5 py-1 rounded-lg hover:bg-rose-50 transition btn-press">
                                    Hapus Semua Log
                                </button>
                            </div>
                            <template x-if="loadingMemory">
                                <div class="space-y-2 animate-pulse">
                                    <template x-for="n in 3" :key="n">
                                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/70 space-y-1.5">
                                            <div class="h-3.5 w-2/5 bg-slate-200 rounded"></div>
                                            <div class="h-2.5 w-2/3 bg-slate-200/70 rounded"></div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <template x-if="!loadingMemory && memoryData.learning_queue.length === 0">
                                <p class="text-xs text-slate-400 py-6 text-center">Antrean kosong.</p>
                            </template>
                            <div class="space-y-2" x-show="!loadingMemory">
                                <template x-for="q in memoryData.learning_queue" :key="q.id">
                                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/70 text-xs">
                                        <div class="flex items-center justify-between gap-2 font-semibold text-slate-800">
                                            <span class="truncate" x-text="q.dish_name"></span>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700" x-text="q.status"></span>
                                                <button type="button" @click="deleteQueueItem(q.id)" class="text-rose-600 hover:text-rose-800 font-semibold transition">Hapus</button>
                                            </div>
                                        </div>
                                        <div class="text-slate-500 mt-1" x-text="q.audit_note || 'Menunggu pemrosesan...'"></div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </section>
