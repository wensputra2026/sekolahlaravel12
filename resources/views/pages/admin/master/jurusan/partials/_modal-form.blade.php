<!-- Modal Tambah / Edit Jurusan -->
<div x-cloak x-show="formModal" @keydown.escape.window="formModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="formModal = false"></div>
    <div class="relative z-10 w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="editId ? 'Edit Jurusan' : 'Tambah Jurusan'"></h3>
            <button type="button" @click="formModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer"><x-svg.x class="size-5" /></button>
        </div>
        <form :action="formAction" method="POST" class="p-5 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kode Jurusan</label>
                    <input type="text" name="kode" x-model="form.kode" placeholder="Contoh: KURMER, IPA, IPS" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Status <span class="text-error-500">*</span></label>
                    <select name="status" x-model="form.status" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Jurusan <span class="text-error-500">*</span></label>
                <input type="text" name="nama" x-model="form.nama" required placeholder="Contoh: Kurikulum SMA Merdeka" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Keterangan</label>
                <textarea name="keterangan" x-model="form.keterangan" rows="3" placeholder="Deskripsi jurusan (opsional)..." class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                <button type="button" @click="formModal = false" class="min-h-10 rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                <button type="submit" class="min-h-10 rounded-xl bg-brand-500 px-5 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer" x-text="editId ? 'Simpan Perubahan' : 'Simpan Jurusan'"></button>
            </div>
        </form>
    </div>
</div>
