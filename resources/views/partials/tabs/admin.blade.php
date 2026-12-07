                <!-- TAB 7: MANAJEMEN AKUN -->
                <section x-show="tab === 'admin'" class="space-y-5" style="display: none;">
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                        <h2 class="font-bold text-slate-900 mb-1">Daftarkan Email Dosen / Admin</h2>
                        <p class="text-xs text-slate-500 mb-4">Pre-register email kampus agar saat login pertama kali lewat Google langsung mendapatkan peran yang sesuai.</p>
                        <form @submit.prevent="addCampusUser()" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Nama</label>
                                <input type="text" x-model="newUser.name" required placeholder="Nama Dosen" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-600 focus:outline-none">
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Email Kampus</label>
                                <input type="email" x-model="newUser.email" required placeholder="nama@uym.ac.id" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-600 focus:outline-none">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Peran</label>
                                <select x-model="newUser.role" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm bg-slate-50 focus:bg-white">
                                    <option value="dosen">Dosen</option>
                                    <option value="admin">Admin</option>
                                    <option value="mahasiswa">Mahasiswa</option>
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <button type="submit" class="w-full py-2 px-4 uym-blue uym-blue-hover text-white rounded-xl text-sm font-semibold transition">+ Daftarkan Email</button>
                            </div>
                        </form>
                        <template x-if="newUserMsg">
                            <p class="text-xs mt-2" :class="newUserError ? 'text-rose-600' : 'text-emerald-700'" x-text="newUserMsg"></p>
                        </template>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <h2 class="font-bold text-slate-900 mb-1">Manajemen Akun & Pemakaian Harian</h2>
                    <p class="text-xs text-slate-500 mb-4">Kelola peran pengguna (Mahasiswa, Dosen, Admin) dan pantau kuota harian.</p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-y border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3">NIM/NIDN</th>
                                    <th class="py-2.5 px-3">Nama & Email</th>
                                    <th class="py-2.5 px-3">Scan / Chat Hari Ini</th>
                                    <th class="py-2.5 px-3">Peran</th>
                                    <th class="py-2.5 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100" x-show="loadingAdminUsers" style="display: none;">
                                <template x-for="n in 4" :key="'admin-sk-' + n">
                                    <tr class="animate-pulse">
                                        <td class="py-3 px-3"><div class="h-3 w-16 bg-slate-200 rounded"></div></td>
                                        <td class="py-3 px-3 space-y-1.5">
                                            <div class="h-3.5 w-32 bg-slate-200 rounded"></div>
                                            <div class="h-2.5 w-44 bg-slate-100 rounded"></div>
                                        </td>
                                        <td class="py-3 px-3"><div class="h-3 w-24 bg-slate-200 rounded"></div></td>
                                        <td class="py-3 px-3"><div class="h-7 w-24 bg-slate-200 rounded-lg"></div></td>
                                        <td class="py-3 px-3"><div class="h-7 w-14 bg-slate-200 rounded-lg ml-auto"></div></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tbody class="divide-y divide-slate-100" x-show="!loadingAdminUsers">
                                <template x-for="u in adminUsers" :key="u.id">
                                    <tr>
                                        <td class="py-2.5 px-3 font-mono text-xs" x-text="u.username || '-'"></td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-semibold text-slate-800" x-text="u.name"></div>
                                            <div class="text-xs text-slate-500" x-text="u.email"></div>
                                        </td>
                                        <td class="py-2.5 px-3 text-xs" x-text="`${u.scan_today} scan • ${u.chat_today} chat`"></td>
                                        <td class="py-2.5 px-3">
                                            <select :value="u.role" @change="changeUserRole(u.id, $event.target.value)" class="text-xs border border-slate-300 rounded-lg px-2 py-1 bg-white">
                                                <option value="mahasiswa">Mahasiswa</option>
                                                <option value="dosen">Dosen</option>
                                                <option value="admin">Admin</option>
                                            </select>
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <template x-if="u.id === currentUserId">
                                                <span class="text-[11px] text-slate-400 font-medium">Akun Anda</span>
                                            </template>
                                            <template x-if="u.id !== currentUserId">
                                                <button type="button" @click="deleteCampusUser(u)"
                                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 border border-transparent hover:border-rose-200 btn-press">
                                                    Hapus
                                                </button>
                                            </template>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    </div>
                </section>
