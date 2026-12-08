<!-- Modal Atur Anak Wali (Guru Wali) -->
<div x-cloak x-show="assignModal" @keydown.escape.window="assignModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-3 sm:p-5">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="assignModal = false"></div>
    <div class="relative z-10 flex max-h-[88vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Atur Anak Wali</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Guru Pembina: <strong class="text-brand-600 dark:text-brand-400" x-text="guruNama"></strong> &bull; Terpilih: <strong x-text="selectedIds.length"></strong> siswa</p>
            </div>
            <button type="button" @click="assignModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer"><x-svg.x class="size-5" /></button>
        </div>

        <form :action="saveAction" method="POST" class="flex flex-1 flex-col overflow-hidden">
            @csrf
            <div class="border-b border-gray-100 bg-gray-50/60 px-5 py-3 dark:border-gray-800 dark:bg-white/[0.02] space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <input type="text" x-model="searchText" placeholder="Cari nama siswa, NISN, atau kelas..." class="h-9 flex-1 min-w-[180px] rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    <label class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-600 dark:text-gray-300 cursor-pointer">
                        <input type="checkbox" x-model="onlyUnassigned" class="rounded border-gray-300 text-brand-600">
                        <span>Hanya yang belum punya wali</span>
                    </label>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    <select name="periode_type" class="h-9 rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="tahunan" {{ ($policy['assignment_mode'] ?? 'tahunan') === 'tahunan' ? 'selected' : '' }}>Mode Tahunan (Ganjil + Genap)</option>
                        <option value="semester" {{ ($policy['assignment_mode'] ?? 'tahunan') === 'semester' ? 'selected' : '' }}>Mode Semester Ini Saja</option>
                    </select>
                    <input type="text" name="alasan_perubahan" placeholder="Alasan/Catatan perubahan (opsional)..." class="h-9 rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">
                <div x-show="loading" class="py-10 text-center text-xs text-gray-400">Memuat daftar siswa...</div>
                <div x-show="!loading" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <template x-for="st in filteredStudents()" :key="st.id">
                        <label class="flex items-start gap-2.5 rounded-xl border p-2.5 cursor-pointer transition"
                               :class="isSelected(st.id) ? 'border-brand-400 bg-brand-50/70 dark:border-brand-500/50 dark:bg-brand-500/15' : 'border-gray-200 hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-white/[0.02]'">
                            <input type="checkbox" name="student_ids[]" :value="st.id" :checked="isSelected(st.id)" @change="toggleId(st.id)" class="mt-0.5 rounded border-gray-300 text-brand-600">
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-gray-800 dark:text-white truncate" x-text="st.nama"></div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400" x-text="(st.kelas || '-') + ' • ' + (st.nisn || '-')"></div>
                            </div>
                        </label>
                    </template>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">
                <span class="text-xs text-gray-500 dark:text-gray-400">Total terpilih: <strong class="text-brand-600 dark:text-brand-400" x-text="selectedIds.length"></strong> siswa</span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="assignModal = false" class="min-h-10 rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="min-h-10 rounded-xl bg-brand-500 px-5 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Anak Wali</button>
                </div>
            </div>
        </form>
    </div>
</div>
