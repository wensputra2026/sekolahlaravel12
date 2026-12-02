@props([])

<div x-data="{
        open: false,
        alasan: '',
        error: '',
        submitting: false,
        presets: [
            'Kendala kendaraan / transportasi',
            'Hujan deras / cuaca buruk',
            'Keperluan keluarga mendesak',
            'Tugas dinas luar pagi'
        ],
        async submitLate() {
            const trimmed = this.alasan.trim();
            if (!trimmed) {
                this.error = 'Silakan masukkan alasan izin terlambat terlebih dahulu.';
                return;
            }
            this.error = '';
            this.submitting = true;
            try {
                if (typeof window.takeSnapshot === 'function') {
                    await window.takeSnapshot('Masuk', 'Izin Terlambat', trimmed);
                }
                this.open = false;
                this.alasan = '';
            } finally {
                this.submitting = false;
            }
        }
    }"
    x-on:open-izin-terlambat-modal.window="open = true; error = ''; $nextTick(() => $refs.alasanInput?.focus())"
    @keydown.escape.window="if (!submitting) open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-99999 flex items-center justify-center bg-black/55 p-4 backdrop-blur-xs">
    <div @click.outside="if (!submitting) open = false"
         class="w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
        <!-- Modal Header -->
        <div class="flex items-center justify-between border-b border-amber-200/70 bg-amber-50/80 px-5 py-4 dark:border-amber-500/20 dark:bg-amber-500/10">
            <div class="flex items-center gap-2.5">
                <span class="flex size-9 items-center justify-center rounded-xl bg-amber-500 text-white shadow-theme-xs shrink-0">
                    <x-svg.time class="size-5" />
                </span>
                <div>
                    <h5 class="text-sm font-bold text-gray-900 dark:text-white">Izin Terlambat (Dengan Foto)</h5>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">Foto kamera & GPS akan direkam otomatis saat mengirim.</p>
                </div>
            </div>
            <button type="button" @click="if (!submitting) open = false"
                    class="rounded-lg p-1 text-gray-400 hover:bg-amber-100 hover:text-gray-700 dark:hover:bg-white/10 dark:hover:text-white transition cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>

        <!-- Modal Body -->
        <form @submit.prevent="submitLate()" class="p-5 space-y-4">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                    Alasan Keterlambatan <span class="text-error-500">*</span>
                </label>
                <textarea x-ref="alasanInput"
                          x-model="alasan"
                          rows="3"
                          placeholder="Tuliskan alasan keterlambatan Anda secara singkat dan jelas..."
                          class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 placeholder:text-gray-400 focus:border-amber-500 focus:outline-none focus:ring-3 focus:ring-amber-500/15 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-500"></textarea>

                <p x-show="error" x-text="error" class="mt-1.5 text-xs font-medium text-error-600 dark:text-error-400"></p>
            </div>

            <!-- Quick Reason Presets -->
            <div>
                <span class="mb-1.5 block text-[11px] font-medium text-gray-500 dark:text-gray-400">Pilihan cepat:</span>
                <div class="flex flex-wrap gap-1.5">
                    <template x-for="item in presets" :key="item">
                        <button type="button"
                                @click="alasan = item; error = ''"
                                class="rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-[11px] font-medium text-gray-600 hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:border-amber-500/40 dark:hover:bg-amber-500/10 dark:hover:text-amber-300 transition cursor-pointer"
                                x-text="item">
                        </button>
                    </template>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="flex items-center justify-end gap-2 border-t border-gray-100 pt-3 dark:border-gray-800">
                <button type="button"
                        @click="if (!submitting) open = false"
                        :disabled="submitting"
                        class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        :disabled="submitting"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 px-5 py-2 text-xs font-bold text-white shadow-theme-xs hover:bg-amber-600 disabled:opacity-60 transition cursor-pointer">
                    <x-svg.camera class="size-4 shrink-0" />
                    <span x-text="submitting ? 'Mengirim Presensi...' : 'Ambil Foto & Kirim'"></span>
                </button>
            </div>
        </form>
    </div>
</div>
