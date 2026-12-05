@props(['settings'])

@php
    $fmtTime = fn ($val, $def) => $val ? substr((string) $val, 0, 5) : $def;
@endphp

<div class="space-y-4">
    <div>
        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-800 dark:text-white flex items-center gap-2">
            <x-svg.time class="size-4 text-brand-500" />
            <span>Pengaturan Jam Absensi</span>
        </h3>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
            Tentukan rentang jam absen masuk, jam pulang reguler (Senin–Kamis), dan jam pulang khusus hari Jumat.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Absen Masuk -->
        <div class="rounded-2xl border border-gray-200 bg-gray-50/70 p-4 dark:border-gray-800 dark:bg-gray-800/40 space-y-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-brand-600 dark:text-brand-400">
                Absen Masuk (Senin – Jumat)
            </h4>
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                    Mulai Absen Masuk <span class="text-error-500">*</span>
                </label>
                <input type="time" name="jam_masuk_mulai"
                    value="{{ old('jam_masuk_mulai', $fmtTime($settings->jam_masuk_mulai ?? null, '06:00')) }}" required
                    class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                    Selesai (Batas Terlambat) <span class="text-error-500">*</span>
                </label>
                <input type="time" name="jam_masuk_selesai"
                    value="{{ old('jam_masuk_selesai', $fmtTime($settings->jam_masuk_selesai ?? null, '07:30')) }}" required
                    class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
            </div>
        </div>

        <!-- Absen Pulang (Senin - Kamis & Khusus Jumat) -->
        <div class="rounded-2xl border border-gray-200 bg-gray-50/70 p-4 dark:border-gray-800 dark:bg-gray-800/40 space-y-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-brand-600 dark:text-brand-400">
                Absen Pulang (Senin – Kamis)
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pb-3 border-b border-gray-200/80 dark:border-gray-700">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                        Mulai (Batas Pulang Cepat) <span class="text-error-500">*</span>
                    </label>
                    <input type="time" name="jam_pulang_mulai"
                        value="{{ old('jam_pulang_mulai', $fmtTime($settings->jam_pulang_mulai ?? null, '14:00')) }}" required
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                        Selesai <span class="text-error-500">*</span>
                    </label>
                    <input type="time" name="jam_pulang_selesai"
                        value="{{ old('jam_pulang_selesai', $fmtTime($settings->jam_pulang_selesai ?? null, '17:00')) }}" required
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>
            </div>

            <h4 class="text-xs font-bold uppercase tracking-wider text-success-600 dark:text-success-400 flex items-center gap-1.5 pt-1">
                <x-svg.calendar class="size-3.5" />
                <span>Khusus Hari Jumat</span>
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                        Mulai (Batas Pulang Cepat) <span class="text-error-500">*</span>
                    </label>
                    <input type="time" name="jam_pulang_jumat_mulai"
                        value="{{ old('jam_pulang_jumat_mulai', $fmtTime($settings->jam_pulang_jumat_mulai ?? null, '11:00')) }}" required
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                        Selesai <span class="text-error-500">*</span>
                    </label>
                    <input type="time" name="jam_pulang_jumat_selesai"
                        value="{{ old('jam_pulang_jumat_selesai', $fmtTime($settings->jam_pulang_jumat_selesai ?? null, '14:00')) }}" required
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>
            </div>
        </div>
    </div>
</div>
