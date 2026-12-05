                <!-- TAB 3: CHATBOT GIZI (Full-width & Viewport-fitted Layered Depth) -->
                <section x-show="tab === 'chat'" class="w-full panel-enter" style="display: none;">
                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-900/5 overflow-hidden flex flex-col h-[calc(100vh-148px)] min-h-[520px]">
                        <!-- Elevated Chat Header (Solid Green) -->
                        <div class="px-6 py-4 uym-blue text-white flex items-center gap-3 shadow-md shrink-0">
                            <div class="relative w-9 h-9 rounded-2xl bg-white/15 backdrop-blur border border-white/25 flex items-center justify-center shadow-inner">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-300 ring-2 ring-[#059669]"></span>
                            </div>
                            <h2 class="font-bold text-base leading-tight">Asisten Gizi</h2>
                        </div>

                        <!-- Chat Messages Well with Subtle Inset Depth -->
                        <div x-ref="chatScroll" class="flex-1 min-h-0 overflow-y-auto p-6 space-y-4 bg-slate-50/90 shadow-inner">
                            <template x-for="(m, idx) in chatMessages" :key="idx">
                                <div class="flex items-end gap-2.5 chat-bubble-in" :class="m.role === 'user' ? 'justify-end' : 'justify-start'">
                                    <template x-if="m.role === 'assistant'">
                                        <div class="w-8 h-8 rounded-xl uym-blue text-white flex items-center justify-center text-xs font-bold shadow-md shadow-blue-900/20 shrink-0">N</div>
                                    </template>

                                    <div class="max-w-[82%] sm:max-w-xl">
                                        <div :class="m.role === 'user'
                                                ? 'uym-blue text-white rounded-2xl rounded-br-sm shadow-md shadow-blue-900/20'
                                                : 'bg-white text-slate-800 rounded-2xl rounded-bl-sm border border-slate-200/90 shadow-sm'"
                                             class="px-4 py-3 text-sm leading-relaxed">
                                            <span x-html="formatChatText(m.content)"></span><span x-show="m.streaming" class="typing-cursor"></span>
                                        </div>
                                        <template x-if="!m.streaming && m.citations && m.citations.length > 0">
                                            <div class="mt-1.5 flex flex-wrap gap-1.5 chat-bubble-in">
                                                <template x-for="c in m.citations" :key="c">
                                                    <span class="text-[11px] px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600 shadow-2xs" x-text="c"></span>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <!-- Smooth Replying / Typing Indicator -->
                            <div x-show="chatLoading"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 translate-y-1"
                                 class="flex items-end gap-2.5" style="display: none;">
                                <div class="w-8 h-8 rounded-xl uym-blue text-white flex items-center justify-center text-xs font-bold shadow-md shadow-blue-900/20 shrink-0 animate-pulse">N</div>
                                <div class="bg-white border border-emerald-100 ring-1 ring-emerald-500/10 rounded-2xl rounded-bl-sm px-4 py-3 shadow-sm flex items-center gap-3">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-[#059669] typing-dot"></span>
                                        <span class="w-2 h-2 rounded-full bg-[#2536B8] typing-dot"></span>
                                        <span class="w-2 h-2 rounded-full bg-[#059669] typing-dot"></span>
                                    </div>
                                    <span class="text-xs text-slate-500 font-medium">Asisten Gizi sedang mengetik...</span>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Nutrition Prompts + Elevated Input Bar -->
                        <div class="p-4 bg-white border-t border-slate-200/80 space-y-3">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="quickChat('Berapa kandungan natrium dan protein pada sate sapi?')" class="text-xs px-3 py-1.5 rounded-full bg-slate-100 hover:bg-emerald-50 hover:text-emerald-700 text-slate-600 font-medium btn-press border border-transparent hover:border-emerald-200">Natrium sate sapi?</button>
                                <button type="button" @click="quickChat('Apa bahan makanan penukar rendah natrium untuk bihun?')" class="text-xs px-3 py-1.5 rounded-full bg-slate-100 hover:bg-emerald-50 hover:text-emerald-700 text-slate-600 font-medium btn-press border border-transparent hover:border-emerald-200">Penukar rendah natrium</button>
                                <button type="button" @click="quickChat('Berapa batas AKG natrium dan energi harian sesuai profil saya?')" class="text-xs px-3 py-1.5 rounded-full bg-slate-100 hover:bg-emerald-50 hover:text-emerald-700 text-slate-600 font-medium btn-press border border-transparent hover:border-emerald-200">Cek batas AKG saya</button>
                            </div>

                            <form @submit.prevent="sendChat()" class="flex gap-2">
                                <input type="text" x-model="chatInput" placeholder="Tulis pertanyaan seputar gizi..." class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm bg-slate-50 shadow-inner focus:bg-white focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                                <button type="submit" :disabled="chatLoading || !chatInput.trim()" class="px-5 py-3 uym-blue uym-blue-hover disabled:opacity-40 text-white rounded-2xl text-sm font-semibold shadow-md shadow-emerald-900/20 btn-press shrink-0">Kirim</button>
                            </form>
                        </div>
                    </div>
                </section>
