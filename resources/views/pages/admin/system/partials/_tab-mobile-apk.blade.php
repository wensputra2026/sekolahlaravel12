@php
    $apk = $mobileApk ?? [];
    $nextBuild = ((int) ($apk['version_code'] ?? 1)) + ($apk['has_apk'] ? 1 : 0);
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Form Upload & Rilis APK --}}
    <div class="lg:col-span-7 rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="text-base font-bold text-gray-800 dark:text-white">Rilis &amp; Auto-Update Aplikasi Android (APK)</h3>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
            Unggah file <code>.apk</code> terbaru hasil build (GitHub Actions / Android Studio). Naikkan angka <strong>Version Code</strong> setiap rilis baru agar aplikasi di HP GTK &amp; Siswa otomatis memunculkan notifikasi pembaruan.
        </p>

        <form action="{{ route('admin.utility.mobile_app') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Version Code (Angka Build) *</label>
                    <input type="number" name="version_code" min="1" required value="{{ old('version_code', $apk['version_code'] ?? 1) }}"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <span class="mt-1 block text-[11px] text-gray-500 dark:text-gray-400">Harus lebih besar dari versi sebelumnya (misal: {{ $nextBuild }}).</span>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Version Name (Label Versi) *</label>
                    <input type="text" name="version_name" required value="{{ old('version_name', $apk['version_name'] ?? '1.0.0') }}" placeholder="1.0.0"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">File APK (Opsional jika hanya ubah catatan)</label>
                    <input type="file" name="apk_file" accept=".apk,application/vnd.android.package-archive"
                        class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <span class="mt-1 block text-[11px] text-gray-500 dark:text-gray-400">Maksimal 50 MB, format <code>.apk</code>.</span>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Minimum Android</label>
                    <input type="text" name="min_android" value="{{ old('min_android', $apk['min_android'] ?? 'Android 7.0 (Nougat)') }}"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Catatan Pembaruan (Changelog)</label>
                <textarea name="changelog" rows="3" placeholder="Contoh: Perbaikan kamera wajah, peningkatan kecepatan absensi..."
                    class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('changelog', $apk['changelog'] ?? '') }}</textarea>
            </div>

            <label class="flex items-start gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/50 cursor-pointer">
                <input type="checkbox" name="force_update" value="1" {{ !empty($apk['force_update']) ? 'checked' : '' }}
                    class="mt-0.5 size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                <span>
                    <span class="block text-xs font-bold text-gray-800 dark:text-white">Wajibkan Pembaruan (Force Update)</span>
                    <span class="mt-0.5 block text-[11px] text-gray-500 dark:text-gray-400">Jika dicentang, dialog update pada APK versi lama tidak bisa dilewati sebelum pengguna memperbarui aplikasi.</span>
                </span>
            </label>

            <div class="pt-2 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 hover:bg-brand-600 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs transition cursor-pointer">
                    <x-svg.check class="size-4" />
                    <span>Simpan &amp; Publikasikan Rilis APK</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Status & Endpoint Info --}}
    <div class="lg:col-span-5 space-y-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h4 class="text-sm font-bold text-gray-800 dark:text-white">Status Rilis Aktif</h4>
                @if(!empty($apk['has_apk']))
                    <span class="rounded-full bg-success-100 px-2.5 py-0.5 text-[11px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-400">APK Tersedia</span>
                @else
                    <span class="rounded-full bg-warning-100 px-2.5 py-0.5 text-[11px] font-bold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">Belum Diunggah</span>
                @endif
            </div>

            <dl class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                <div class="py-2 flex justify-between gap-3">
                    <dt class="text-gray-500 dark:text-gray-400">Versi / Build</dt>
                    <dd class="font-bold text-gray-800 dark:text-white">v{{ $apk['version_name'] ?? '1.0.0' }} (Build #{{ $apk['version_code'] ?? 1 }})</dd>
                </div>
                <div class="py-2 flex justify-between gap-3">
                    <dt class="text-gray-500 dark:text-gray-400">Ukuran File</dt>
                    <dd class="font-semibold text-gray-800 dark:text-white">{{ $apk['file_size_human'] ?? '-' }}</dd>
                </div>
                <div class="py-2 flex justify-between gap-3">
                    <dt class="text-gray-500 dark:text-gray-400">Terakhir Diperbarui</dt>
                    <dd class="font-semibold text-gray-800 dark:text-white">{{ !empty($apk['updated_at']) ? $apk['updated_at'] : 'Belum pernah' }}</dd>
                </div>
            </dl>

            <div class="pt-2 flex flex-wrap gap-2">
                <a href="{{ route('public.download_apk') }}" target="_blank" data-no-spa
                    class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300">
                    <span>Buka Halaman Download Publik</span>
                </a>
                <a href="{{ route('api.mobile.version') }}" target="_blank" data-no-spa
                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <span>Cek JSON API Versi</span>
                </a>
            </div>
        </div>

        <div class="rounded-2xl border border-brand-200/80 bg-brand-50/60 p-4 text-xs text-brand-900 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-200 space-y-1.5 leading-relaxed">
            <p class="font-bold">Cara Build APK Otomatis (Tanpa Android Studio):</p>
            <ol class="list-decimal ps-4 space-y-1 text-[11px]">
                <li>Push proyek ini ke repository GitHub Anda.</li>
                <li>Buka tab <strong>Actions &rarr; Build Android APK &rarr; Run workflow</strong>.</li>
                <li>Isi <strong>Domain HTTPS VPS</strong> (misal <code>https://smanben.sch.id</code>), <code>version_code</code>, dan <code>version_name</code>.</li>
                <li>Unduh file <code>.apk</code> dari hasil Artifact lalu unggah di form sebelah kiri.</li>
            </ol>
        </div>
    </div>
</div>
