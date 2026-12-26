                <section x-show="tab === 'scan'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 panel-enter" style="display: none;">
                    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
                        <h2 class="font-bold text-slate-900">Scan Foto Makanan</h2>

                        <!-- Separate inputs prevent mobile browsers from forcing the camera picker. -->
                        <input x-ref="galleryInput" type="file" accept="image/*" @change="handleImageSelect($event)" class="hidden">
                        <input x-ref="cameraInput" type="file" accept="image/*" capture="environment" @change="handleImageSelect($event)" class="hidden">

                        <div class="grid grid-cols-2 gap-2.5">
                            <button type="button" @click="$refs.galleryInput.click()"
                                    class="py-2.5 px-3 rounded-xl border border-violet-200 bg-violet-50 hover:bg-violet-100 text-[#4C0B8C] text-xs font-semibold flex items-center justify-center gap-2 btn-press">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Pilih Galeri</span>
                            </button>
                            <button type="button" @click="$refs.cameraInput.click()"
                                    class="py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold flex items-center justify-center gap-2 btn-press">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span>Buka Kamera</span>
                            </button>
                        </div>

                        <template x-if="scanPreviewUrl">
                            <div class="relative">
                                <img :src="scanPreviewUrl" class="w-full max-h-64 object-cover rounded-xl border border-slate-200">
                                <button type="button" @click="clearScan()" :disabled="scanning"
                                        class="absolute top-2.5 right-2.5 px-2.5 py-1 rounded-lg bg-slate-900/75 hover:bg-slate-900 text-white text-[11px] font-semibold backdrop-blur-sm btn-press">
                                    Hapus Foto
                                </button>
                            </div>
                        </template>

                        <button @click="submitScan()" :disabled="!scanFile || scanning" class="w-full py-2.5 uym-blue uym-blue-hover disabled:opacity-40 text-white rounded-xl text-sm font-semibold btn-press">
                            <span x-show="!scanning">Analisis Foto</span>
                            <span x-show="scanning">Menganalisis gambar...</span>
                        </button>

                        <template x-if="scanError">
                            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800" x-text="scanError"></div>
                        </template>
                    </div>

                    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
                        <h2 class="font-bold text-slate-900">Konfirmasi Bahan & Porsi</h2>

                        <template x-if="scanning">
                            <div class="space-y-4 animate-pulse">
                                <div class="p-4 rounded-xl bg-violet-50/70 border border-violet-100 space-y-2">
                                    <div class="h-4 w-1/2 bg-violet-200/80 rounded-md"></div>
                                    <div class="h-3 w-4/5 bg-violet-200/50 rounded-md"></div>
                                </div>
                                <div class="space-y-2.5">
                                    <template x-for="n in 4" :key="n">
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-3">
                                            <div class="space-y-1.5 flex-1">
                                                <div class="h-3.5 w-1/2 bg-slate-200 rounded"></div>
                                                <div class="h-2.5 w-1/3 bg-slate-200/70 rounded"></div>
                                            </div>
                                            <div class="h-8 w-20 bg-slate-200 rounded-lg shrink-0"></div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="!scanning && !scanResult">
                            <p class="text-sm text-slate-400 py-10 text-center">Belum ada foto.</p>
                        </template>

                        <template x-if="!scanning && scanResult">
                            <div class="space-y-4">
                                <div class="p-3.5 rounded-xl bg-violet-50 border border-violet-100">
                                    <div class="font-bold text-[#4C0B8C]" x-text="scanResult.dish_name"></div>
                                    <div class="text-xs text-slate-600 mt-0.5" x-text="scanResult.visual_description"></div>
                                    <div class="text-xs text-amber-800 mt-1" x-show="scanResult.hidden_seasoning_notes" x-text="'Catatan bumbu: ' + scanResult.hidden_seasoning_notes"></div>
                                </div>

                                <div class="space-y-2">
                                    <template x-for="(ing, i) in scanResult.ingredients" :key="i">
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-wrap items-center justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="text-sm font-semibold text-slate-800" x-text="ing.detected_name"></div>
                                                <template x-if="ing.candidates && ing.candidates.length > 1">
                                                    <div class="mt-1 flex items-center gap-1.5">
                                                        <span class="text-xs text-emerald-700 font-medium shrink-0">Cocok:</span>
                                                        <select :value="ing.matched_kode_pangan || ''"
                                                                @change="selectScanCandidate(ing, $event.target.value)"
                                                                class="text-xs text-emerald-800 font-medium bg-white border border-emerald-200 rounded-lg px-2 py-1 max-w-full focus:outline-none focus:ring-2 focus:ring-violet-600">
                                                            <template x-for="cand in ing.candidates" :key="cand.kode_pangan">
                                                                <option :value="cand.kode_pangan"
                                                                        :selected="cand.kode_pangan === ing.matched_kode_pangan"
                                                                        x-text="`${cand.nama_pangan} (${Math.round(cand.energi_kkal)} kkal)`"></option>
                                                            </template>
                                                        </select>
                                                    </div>
                                                </template>
                                                <template x-if="!ing.candidates || ing.candidates.length <= 1">
                                                    <div class="text-xs text-emerald-700" x-text="ing.matched_nama_pangan ? `Cocok: ${ing.matched_nama_pangan}` : 'Belum cocok otomatis'"></div>
                                                </template>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <input type="number" x-model.number="ing.estimated_gram" class="w-20 border border-slate-300 rounded-lg px-2 py-1 text-sm text-right bg-white">
                                                <span class="text-xs text-slate-500">g</span>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <button @click="confirmAndSendToMenu()" class="px-4 py-2.5 uym-blue uym-blue-hover text-white rounded-xl text-sm font-semibold btn-press">Konfirmasi & Hitung Gizi</button>
                            </div>
                        </template>
                    </div>
                </section>
