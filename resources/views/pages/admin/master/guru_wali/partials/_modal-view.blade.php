<!-- Modal Lihat Daftar Siswa Bimbingan (Guru Wali) -->
<div x-cloak x-show="viewModal" @keydown.escape.window="viewModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-3 sm:p-5">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="viewModal = false"></div>
    <div class="relative z-10 flex max-h-[88vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
        <!-- Header -->
        <div class="flex items-start justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Daftar Siswa Bimbingan</h3>
                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-bold text-brand-700 border border-brand-200 dark:bg-brand-500/15 dark:text-brand-300 dark:border-brand-500/30"
                          x-text="assignedStudents.length + ' Siswa'"></span>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Guru Wali: <strong class="text-brand-600 dark:text-brand-400" x-text="guruNama"></strong>
                    <span class="mx-1">&bull;</span>
                    <span>NIP/NUPTK: <span class="font-medium text-gray-700 dark:text-gray-300" x-text="guruNip || '-'"></span></span>
                </p>
            </div>
            <button type="button" @click="viewModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>

        <!-- Search Filter -->
        <div class="border-b border-gray-100 bg-gray-50/60 px-5 py-3 dark:border-gray-800 dark:bg-white/[0.02]">
            <div class="relative">
                <input type="text" x-model="viewSearch" placeholder="Cari nama siswa, NISN/NIPD, atau kelas..."
                    class="h-9 w-full rounded-xl border border-gray-300 bg-white ps-9 pe-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                <span class="absolute inset-y-0 start-3 flex items-center text-gray-400">
                    <x-svg.search class="size-3.5" />
                </span>
            </div>
        </div>

        <!-- Student List Table -->
        <div class="flex-1 overflow-y-auto custom-scrollbar">
            <div x-show="viewLoading" class="py-12 text-center text-xs text-gray-400">
                Memuat daftar siswa bimbingan...
            </div>

            <div x-show="!viewLoading && filteredAssigned().length === 0" class="py-12 px-5 text-center">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-200"
                   x-text="assignedStudents.length === 0 ? 'Belum Ada Siswa Bimbingan' : 'Tidak Ada Siswa yang Cocok'"></p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                   x-text="assignedStudents.length === 0 ? 'Klik tombol Atur Anak Wali di bawah untuk menugaskan siswa kepada guru ini.' : 'Coba ubah kata kunci pencarian Anda.'"></p>
            </div>

            <table x-show="!viewLoading && filteredAssigned().length > 0" class="w-full text-start border-collapse">
                <thead class="sticky top-0 z-1 bg-gray-50/95 dark:bg-gray-900/95 border-b border-gray-100 dark:border-gray-800">
                    <tr class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-2.5 text-start w-12">No</th>
                        <th class="px-4 py-2.5 text-start">Nama Siswa</th>
                        <th class="px-4 py-2.5 text-start">NISN / NIPD</th>
                        <th class="px-4 py-2.5 text-center w-14">JK</th>
                        <th class="px-4 py-2.5 text-start">Kelas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs dark:divide-gray-800">
                    <template x-for="(st, idx) in filteredAssigned()" :key="st.id">
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-2.5 text-gray-500 dark:text-gray-400 font-medium" x-text="idx + 1"></td>
                            <td class="px-4 py-2.5 font-semibold text-gray-800 dark:text-white/90" x-text="st.nama"></td>
                            <td class="px-4 py-2.5 text-gray-600 dark:text-gray-400">
                                <span x-text="st.nisn || '-'"></span>
                                <span class="text-gray-400 mx-1">/</span>
                                <span x-text="st.nipd || '-'"></span>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="inline-flex size-6 items-center justify-center rounded-md text-[11px] font-bold"
                                      :class="st.jk === 'L' ? 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300' : 'bg-theme-pink-500/10 text-theme-pink-500'"
                                      x-text="st.jk || '-'"></span>
                            </td>
                            <td class="px-4 py-2.5">
                                <span class="inline-flex items-center rounded-lg bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300"
                                      x-text="st.kelas || '-'"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- Footer -->
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">
            <span class="text-xs text-gray-500 dark:text-gray-400">
                Menampilkan <strong class="text-gray-800 dark:text-white" x-text="filteredAssigned().length"></strong> dari <strong x-text="assignedStudents.length"></strong> siswa bimbingan
            </span>
            <div class="flex items-center gap-2">
                <button type="button"
                    @click="viewModal = false; openAssign(guruId, guruNama)"
                    class="min-h-9 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                    Atur / Ubah Anak Wali
                </button>
                <button type="button" @click="viewModal = false"
                    class="min-h-9 rounded-xl bg-gray-800 px-4 py-2 text-xs font-semibold text-white hover:bg-gray-900 dark:bg-white/10 dark:hover:bg-white/20 cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
