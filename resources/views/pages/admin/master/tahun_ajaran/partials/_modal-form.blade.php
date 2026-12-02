<!-- Modal Tambah / Edit Tahun Ajaran -->
<div x-cloak x-show="formModal" @keydown.escape.window="formModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="formModal = false"></div>
    <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="editId ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran'"></h3>
            <button type="button" @click="formModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer"><x-svg.x class="size-5" /></button>
        </div>
        <form :action="formAction" method="POST" class="p-5 space-y-4">
            @csrf
            <template x-if="editId"><input type="hidden" name="_method" value="PUT"></template>
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tahun Ajaran <span class="text-error-500">*</span></label>
                <input type="text" name="year" x-model="form.year" required placeholder="Contoh: 2026/2027" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Semester <span class="text-error-500">*</span></label>
                    <select name="semester" x-model="form.semester" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Status <span class="text-error-500">*</span></label>
                    <select name="status" x-model="form.status" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="Active">Aktif</option>
                        <option value="Inactive">Tidak Aktif</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                <button type="button" @click="formModal = false" class="min-h-10 rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                <button type="submit" class="min-h-10 rounded-xl bg-brand-500 px-5 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer" x-text="editId ? 'Simpan Perubahan' : 'Tambah Tahun Ajaran'"></button>
            </div>
        </form>
    </div>
</div>
