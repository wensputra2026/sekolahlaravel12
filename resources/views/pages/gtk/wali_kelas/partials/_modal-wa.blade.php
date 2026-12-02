<!-- Modal Update WA Orang Tua -->
<div x-cloak x-show="waModal" @keydown.escape.window="waModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="waModal = false"></div>
    <div class="relative w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 z-10">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-gray-800 dark:text-white">Update Nomor WA Orang Tua</h3>
            <button type="button" @click="waModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>
        <form method="POST" action="{{ route('gtk.wali_kelas.update_contact') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="siswa_id" :value="waSiswaId">
            <div>
                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Nama Siswa</label>
                <div class="text-sm font-bold text-gray-800 dark:text-white" x-text="waSiswaNama"></div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nomor WhatsApp Orang Tua / Wali</label>
                <input type="text" name="no_wa_ortu" x-model="waNumber" placeholder="Contoh: 081234567890" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                <p class="mt-1 text-[11px] text-gray-400">Digunakan untuk notifikasi kehadiran dan komunikasi wali kelas.</p>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="waModal = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-success-500 px-4 py-2 text-xs font-semibold text-white hover:bg-success-600 cursor-pointer">Simpan Nomor WA</button>
            </div>
        </form>
    </div>
</div>
