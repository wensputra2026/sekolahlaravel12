@props(['settings'])

<div x-data="{ fullMapOpen: false }" class="space-y-4">
    <!-- Preview Satelit Card -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-gray-800">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white flex items-center gap-2">
                <x-svg.globe class="size-4 text-brand-500" />
                <span>Preview Peta Satelit</span>
            </h3>
            <button type="button" id="btn-maximize-map" @click="fullMapOpen = true; $nextTick(() => window.dispatchEvent(new CustomEvent('open-large-map')))"
                class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-brand-50 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 transition cursor-pointer"
                title="Tampilkan Peta Besar">
                <x-svg.aspect-square class="size-3.5" />
                <span>Perbesar Peta</span>
            </button>
        </div>

        <div id="map" class="w-full h-[350px] z-10"></div>

        <div class="px-4 py-2.5 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-800 text-[11px] text-gray-500 dark:text-gray-400">
            Klik pada peta atau geser pin biru untuk menentukan titik tengah lokasi sekolah. Lingkaran hijau menunjukkan cakupan radius absensi.
        </div>
    </div>

    <!-- Panduan Akurasi Card -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-2.5">
        <h3 class="text-sm font-bold text-gray-800 dark:text-white flex items-center gap-2">
            <x-svg.info-circle class="size-4 text-brand-500" />
            <span>Panduan Akurasi Titik Koordinat</span>
        </h3>
        <ol class="list-decimal ps-4 space-y-1.5 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
            <li>Gunakan tampilan <strong>Satelit</strong> pada sudut kanan atas peta untuk melihat atap gedung sekolah secara nyata.</li>
            <li>Letakkan pin tepat di <strong>tengah komplek sekolah</strong> untuk cakupan radius yang adil ke seluruh ruang kelas.</li>
            <li><strong>Radius</strong> disarankan minimal <strong>50m – 150m</strong> untuk mengantisipasi toleransi akurasi GPS ponsel.</li>
        </ol>
    </div>

    <!-- Fullscreen Map Modal -->
    <div x-cloak x-show="fullMapOpen" @keydown.escape.window="fullMapOpen = false"
        class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/70 backdrop-blur-xs" @click="fullMapOpen = false"></div>
        <div class="relative w-full max-w-5xl rounded-2xl bg-white shadow-2xl dark:bg-gray-900 overflow-hidden z-10">
            <div class="flex items-center justify-between px-6 py-4 bg-brand-600 text-white">
                <h4 class="text-sm sm:text-base font-bold flex items-center gap-2">
                    <x-svg.globe class="size-5" />
                    <span>Pilih Lokasi Sekolah (Tampilan Layar Penuh)</span>
                </h4>
                <button type="button" @click="fullMapOpen = false" class="text-white/80 hover:text-white cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>
            <div id="map-large" class="w-full h-[70vh]"></div>
            <div class="px-6 py-3.5 bg-gray-50 dark:bg-gray-800 flex justify-end">
                <button type="button" @click="fullMapOpen = false"
                    class="rounded-xl bg-brand-500 px-6 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                    Selesai & Gunakan Lokasi Ini
                </button>
            </div>
        </div>
    </div>
</div>
