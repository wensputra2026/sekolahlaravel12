@props(['settings'])

<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-gray-800 dark:text-white flex items-center gap-2">
                <x-svg.building class="size-4 text-brand-500" />
                <span>Titik Koordinat & Radius Sekolah</span>
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Presensi mandiri ponsel hanya diizinkan di dalam batas lingkaran radius ini (kecuali diizinkan bebas radius).
            </p>
        </div>
    </div>

    <!-- Import dari Google Maps (Iframe/URL) -->
    <div class="rounded-xl border border-dashed border-brand-300 bg-brand-50/50 p-4 dark:border-brand-500/30 dark:bg-brand-500/5">
        <label class="block text-xs font-bold text-brand-800 dark:text-brand-300 mb-1.5">
            Import Koordinat dari Google Maps (Iframe / URL)
        </label>
        <div class="flex flex-col sm:flex-row gap-2">
            <textarea id="google-maps-paste" rows="2"
                placeholder="Paste kode <iframe src=&quot;...&quot;> atau URL Google Maps sekolah di sini..."
                class="flex-1 rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs text-gray-800 placeholder-gray-400 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
            <button type="button" id="btn-parse-maps"
                class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition shrink-0 cursor-pointer">
                <x-svg.download class="size-4" />
                <span>Import Koordinat</span>
            </button>
        </div>
        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 italic">
            Buka Google Maps &rarr; Bagikan (Share) &rarr; Sematkan Peta (Embed a map) &rarr; Salin HTML, lalu tempel di atas.
        </p>
        <p id="maps-parse-feedback" class="hidden text-xs font-semibold mt-1.5"></p>
    </div>

    <!-- Latitude, Longitude, Radius -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                Latitude (Lintang) <span class="text-error-500">*</span>
            </label>
            <input type="text" name="latitude" id="input-lat"
                value="{{ old('latitude', $settings->latitude ?? '-9.892500') }}" required
                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm font-mono text-gray-800 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
            <span class="text-[11px] text-gray-400 mt-0.5 block">Contoh: -10.024765</span>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                Longitude (Bujur) <span class="text-error-500">*</span>
            </label>
            <input type="text" name="longitude" id="input-lng"
                value="{{ old('longitude', $settings->longitude ?? '124.217100') }}" required
                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm font-mono text-gray-800 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
            <span class="text-[11px] text-gray-400 mt-0.5 block">Contoh: 124.267812</span>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                Radius Maksimal (Meter) <span class="text-error-500">*</span>
            </label>
            <div class="relative">
                <input type="number" name="radius" id="input-radius" min="10" max="5000"
                    value="{{ old('radius', $settings->radius ?? '100') }}" required
                    class="h-10 w-full rounded-xl border border-gray-200 bg-white ps-3.5 pe-16 text-xs sm:text-sm font-semibold text-gray-800 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                <span class="absolute inset-y-0 end-0 flex items-center pe-3.5 text-xs font-semibold text-gray-400">Meter</span>
            </div>
            <span class="text-[11px] text-error-500 mt-0.5 block">* Jarak maksimal GTK/Siswa untuk dapat melakukan absensi.</span>
        </div>
    </div>
</div>
