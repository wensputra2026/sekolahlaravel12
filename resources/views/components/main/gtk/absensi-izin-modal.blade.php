@props([
    'submitUrl',
])

<div x-data="{ open: false }"
     x-on:open-izin-modal.window="open = true"
     @keydown.escape.window="open = false"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-99999 flex items-center justify-center bg-black/55 p-4 backdrop-blur-xs">
    <div @click.outside="open = false" class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
        <div class="flex items-center justify-between bg-gray-800 px-5 py-4 text-white">
            <h5 class="text-sm font-bold flex items-center gap-2">
                <x-svg.file class="size-4" />
                <span>Lapor Ketidakhadiran (Izin / Sakit / Dinas Luar)</span>
            </h5>
            <button type="button" @click="open = false" class="text-white/75 hover:text-white cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>

        <form id="form-izin" action="{{ $submitUrl }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
            @csrf
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Jenis Ketidakhadiran</label>
                <select name="manual_status" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">-- Pilih Jenis --</option>
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Dinas Luar">Dinas Luar</option>
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Alasan / Keterangan</label>
                <textarea name="keterangan" rows="3" required placeholder="Contoh: Mengikuti BIMTEK di Kupang / Sakit demam"
                          class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Lampiran Surat / Bukti (Foto atau PDF)</label>
                <input type="file" name="lampiran" accept="image/*,application/pdf"
                       class="block w-full rounded-xl border border-gray-300 px-3 py-2 text-xs text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:text-gray-300">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                <button type="button" @click="open = false" class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="btn-submit-izin" class="rounded-xl bg-brand-600 px-5 py-2 text-xs font-bold text-white hover:bg-brand-700 cursor-pointer">
                    Kirim Laporan
                </button>
            </div>
        </form>
    </div>
</div>
