                <section x-show="tab === 'feedback'" class="space-y-6 panel-enter" style="display: none;">
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <button type="button"
                                @click="feedbackFilterCategory = feedbackFilterCategory === 'tambah' ? 'all' : 'tambah'"
                                :class="feedbackFilterCategory === 'tambah' ? 'ring-2 ring-emerald-500 border-emerald-300 bg-emerald-50/40' : 'border-slate-200/80 bg-white hover:border-emerald-200'"
                                class="text-left rounded-2xl border p-4 shadow-sm transition btn-press">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-emerald-700">Perlu Ditambahkan</span>
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                            </div>
                            <div class="text-2xl font-extrabold text-slate-900 mt-1.5 tabular-nums" x-text="feedbackCounts.tambah ?? 0"></div>
                            <div class="text-[11px] text-slate-500 mt-0.5">Usulan fitur / data baru</div>
                        </button>

                        <button type="button"
                                @click="feedbackFilterCategory = feedbackFilterCategory === 'sesuaikan' ? 'all' : 'sesuaikan'"
                                :class="feedbackFilterCategory === 'sesuaikan' ? 'ring-2 ring-amber-500 border-amber-300 bg-amber-50/40' : 'border-slate-200/80 bg-white hover:border-amber-200'"
                                class="text-left rounded-2xl border p-4 shadow-sm transition btn-press">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-amber-700">Perlu Disesuaikan</span>
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                            </div>
                            <div class="text-2xl font-extrabold text-slate-900 mt-1.5 tabular-nums" x-text="feedbackCounts.sesuaikan ?? 0"></div>
                            <div class="text-[11px] text-slate-500 mt-0.5">Perbaikan alur / tampilan</div>
                        </button>

                        <button type="button"
                                @click="feedbackFilterCategory = feedbackFilterCategory === 'hilangkan' ? 'all' : 'hilangkan'"
                                :class="feedbackFilterCategory === 'hilangkan' ? 'ring-2 ring-rose-500 border-rose-300 bg-rose-50/40' : 'border-slate-200/80 bg-white hover:border-rose-200'"
                                class="text-left rounded-2xl border p-4 shadow-sm transition btn-press">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-rose-700">Perlu Dihilangkan</span>
                                <span class="w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0"></span>
                            </div>
                            <div class="text-2xl font-extrabold text-slate-900 mt-1.5 tabular-nums" x-text="feedbackCounts.hilangkan ?? 0"></div>
                            <div class="text-[11px] text-slate-500 mt-0.5">Bagian kurang relevan</div>
                        </button>

                        <button type="button"
                                @click="feedbackFilterCategory = feedbackFilterCategory === 'bug' ? 'all' : 'bug'"
                                :class="feedbackFilterCategory === 'bug' ? 'ring-2 ring-sky-500 border-sky-300 bg-sky-50/40' : 'border-slate-200/80 bg-white hover:border-sky-200'"
                                class="text-left rounded-2xl border p-4 shadow-sm transition btn-press">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-sky-700">Kendala / Bug</span>
                                <span class="w-2.5 h-2.5 rounded-full bg-sky-500 shrink-0"></span>
                            </div>
                            <div class="text-2xl font-extrabold text-slate-900 mt-1.5 tabular-nums" x-text="feedbackCounts.bug ?? 0"></div>
                            <div class="text-[11px] text-slate-500 mt-0.5">Error atau data tidak tepat</div>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <form @submit.prevent="submitFeedback()"
                              class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4 self-start">
                            <div>
                                <h2 class="font-bold text-slate-900">Tulis Saran &amp; Masukan</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Bantu kami tahu apa yang perlu ditambahkan, disesuaikan, atau dihilangkan.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-2">Jenis Masukan</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <button type="button" @click="feedbackForm.category = 'tambah'"
                                            :class="feedbackForm.category === 'tambah' ? 'border-2 border-emerald-600 bg-emerald-50 text-emerald-800' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                            class="py-2 px-3 rounded-xl text-xs font-bold transition btn-press text-left">
                                        + Ditambahkan
                                    </button>
                                    <button type="button" @click="feedbackForm.category = 'sesuaikan'"
                                            :class="feedbackForm.category === 'sesuaikan' ? 'border-2 border-amber-500 bg-amber-50 text-amber-800' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                            class="py-2 px-3 rounded-xl text-xs font-bold transition btn-press text-left">
                                        ~ Disesuaikan
                                    </button>
                                    <button type="button" @click="feedbackForm.category = 'hilangkan'"
                                            :class="feedbackForm.category === 'hilangkan' ? 'border-2 border-rose-500 bg-rose-50 text-rose-800' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                            class="py-2 px-3 rounded-xl text-xs font-bold transition btn-press text-left">
                                        - Dihilangkan
                                    </button>
                                    <button type="button" @click="feedbackForm.category = 'bug'"
                                            :class="feedbackForm.category === 'bug' ? 'border-2 border-sky-500 bg-sky-50 text-sky-800' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                            class="py-2 px-3 rounded-xl text-xs font-bold transition btn-press text-left">
                                        ! Kendala / Bug
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label for="fbFeatureArea" class="block text-xs font-semibold text-slate-700 mb-1">Bagian / Fitur Terkait</label>
                                <select id="fbFeatureArea" x-model="feedbackForm.feature_area"
                                        class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-600">
                                    <option value="Input Data Tubuh (IMT)">Input Data Tubuh (IMT)</option>
                                    <option value="Menu Composer">Menu Composer</option>
                                    <option value="Scan Makanan AI">Scan Makanan AI</option>
                                    <option value="Chatbot Gizi">Chatbot Gizi</option>
                                    <option value="Riwayat Log & Ekspor Excel">Riwayat Log &amp; Ekspor Excel</option>
                                    <option value="Rekap Mahasiswa">Rekap Mahasiswa</option>
                                    <option value="Tampilan / Umum">Tampilan / Umum</option>
                                </select>
                            </div>

                            <div>
                                <label for="fbTitle" class="block text-xs font-semibold text-slate-700 mb-1">Ringkasan Saran</label>
                                <input id="fbTitle" type="text" required minlength="3" maxlength="150"
                                       x-model="feedbackForm.title"
                                       placeholder="Mis. Tambah pilihan porsi URT saat scan foto"
                                       class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-600">
                            </div>

                            <div>
                                <label for="fbMessage" class="block text-xs font-semibold text-slate-700 mb-1">Detail Masukan</label>
                                <textarea id="fbMessage" rows="4" required minlength="5" maxlength="2000"
                                          x-model="feedbackForm.message"
                                          placeholder="Jelaskan detail apa yang sebaiknya ditambahkan, disesuaikan, atau dihilangkan..."
                                          class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-600 resize-y"></textarea>
                            </div>

                            <template x-if="feedbackError">
                                <div class="text-xs p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-medium" x-text="feedbackError"></div>
                            </template>

                            <button type="submit" :disabled="submittingFeedback"
                                    class="w-full py-2.5 uym-blue uym-blue-hover disabled:opacity-40 text-white rounded-xl text-sm font-semibold shadow-sm transition btn-press">
                                <span x-text="submittingFeedback ? 'Mengirim...' : 'Kirim ke Kotak Saran'"></span>
                            </button>
                        </form>

                        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 class="font-bold text-slate-900"
                                        x-text="feedbackCanManage ? 'Daftar Semua Masukan Pengguna' : 'Riwayat Saran Saya'"></h2>
                                    <p class="text-xs text-slate-500 mt-0.5"
                                       x-text="`Menampilkan ${filteredFeedback().length} dari ${feedbackList.length} masukan`"></p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <select x-model="feedbackFilterCategory"
                                            class="text-xs border border-slate-200 rounded-xl px-3 py-1.5 bg-slate-50 font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-violet-600">
                                        <option value="all">Semua Kategori</option>
                                        <option value="tambah">Ditambahkan</option>
                                        <option value="sesuaikan">Disesuaikan</option>
                                        <option value="hilangkan">Dihilangkan</option>
                                        <option value="bug">Kendala / Bug</option>
                                    </select>
                                    <select x-model="feedbackFilterStatus"
                                            class="text-xs border border-slate-200 rounded-xl px-3 py-1.5 bg-slate-50 font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-violet-600">
                                        <option value="all">Semua Status</option>
                                        <option value="baru">Baru</option>
                                        <option value="ditinjau">Ditinjau</option>
                                        <option value="selesai">Selesai</option>
                                        <option value="ditolak">Ditolak</option>
                                    </select>
                                </div>
                            </div>

                            <template x-if="loadingFeedback">
                                <div class="space-y-3 animate-pulse">
                                    <template x-for="n in 3" :key="'fb-sk-' + n">
                                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-2">
                                            <div class="h-3.5 w-1/3 bg-slate-200 rounded"></div>
                                            <div class="h-3 w-4/5 bg-slate-200/70 rounded"></div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <template x-if="!loadingFeedback && filteredFeedback().length === 0">
                                <div class="text-center py-10 border border-dashed border-slate-200 rounded-xl bg-slate-50/50">
                                    <p class="text-sm font-semibold text-slate-500">Belum ada masukan pada filter ini.</p>
                                </div>
                            </template>

                            <div class="space-y-3" x-show="!loadingFeedback && filteredFeedback().length > 0">
                                <template x-for="item in filteredFeedback()" :key="item.id">
                                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                                        <div class="flex flex-wrap items-start justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                                                      :class="feedbackCategoryMeta(item.category).badge"
                                                      x-text="feedbackCategoryMeta(item.category).label"></span>
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-white border border-slate-200 text-slate-600"
                                                      x-text="item.feature_area"></span>
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                                                      :class="feedbackStatusMeta(item.status).badge"
                                                      x-text="feedbackStatusMeta(item.status).label"></span>
                                            </div>
                                            <div class="flex items-center gap-2 text-[11px] text-slate-400">
                                                <span x-text="item.created_at"></span>
                                                <button type="button" x-show="item.can_delete" @click="deleteFeedback(item.id)"
                                                        class="text-rose-500 hover:text-rose-700 font-semibold">Hapus</button>
                                            </div>
                                        </div>

                                        <div>
                                            <h3 class="text-sm font-bold text-slate-900" x-text="item.title"></h3>
                                            <p class="text-xs text-slate-700 mt-1 whitespace-pre-line leading-relaxed" x-text="item.message"></p>
                                        </div>

                                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] text-slate-500">
                                            <span x-text="`Oleh: ${item.author_name}${item.author_username ? ' (' + item.author_username + ')' : ''} • ${item.author_role}`" class="capitalize"></span>
                                        </div>

                                        <template x-if="!feedbackCanManage && item.admin_note">
                                            <div class="p-2.5 rounded-lg bg-violet-50 border border-violet-100 text-xs text-[#4C0B8C]">
                                                <span class="font-bold">Catatan Tim:</span>
                                                <span x-text="item.admin_note"></span>
                                            </div>
                                        </template>

                                        <template x-if="feedbackCanManage">
                                            <div class="pt-2.5 mt-2 border-t border-slate-200/80 flex flex-wrap items-center gap-2">
                                                <select x-model="item._editStatus"
                                                        class="text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 bg-white font-semibold text-slate-700">
                                                    <option value="baru">Baru</option>
                                                    <option value="ditinjau">Ditinjau</option>
                                                    <option value="selesai">Selesai</option>
                                                    <option value="ditolak">Ditolak</option>
                                                </select>
                                                <input type="text" x-model="item._editNote" maxlength="500"
                                                       placeholder="Catatan tindak lanjut (opsional)..."
                                                       class="flex-1 min-w-[160px] text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-violet-600">
                                                <button type="button" @click="updateFeedbackStatus(item)"
                                                        class="px-3 py-1.5 rounded-lg nutri-solid-blue hover:opacity-90 text-white text-xs font-semibold btn-press">
                                                    Simpan Status
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </section>
