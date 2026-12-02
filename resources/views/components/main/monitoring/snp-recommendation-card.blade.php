@props([
    'nama' => 'Standar Pendidikan',
    'persentase' => 0,
])

<div class="rounded-2xl border {{ $persentase < 85 ? 'border-warning-200 bg-warning-50/40 dark:border-warning-500/20 dark:bg-warning-500/5' : 'border-success-200 bg-success-50/40 dark:border-success-500/20 dark:bg-success-500/5' }} p-6 shadow-theme-xs">
    <div class="flex items-center gap-2.5 mb-3">
        <span class="flex size-8 items-center justify-center rounded-xl {{ $persentase < 85 ? 'bg-warning-500 text-white' : 'bg-success-500 text-white' }}">
            @if($persentase < 85)
                <svg class="size-4 fill-current" viewBox="0 0 20 20"><path d="M10 2a6 6 0 00-6 6c0 2.22 1.21 4.16 3 5.2V15a1 1 0 001 1h4a1 1 0 001-1v-1.8c1.79-1.04 3-2.98 3-5.2a6 6 0 00-6-6zm1 15H9v1h2v-1z"/></svg>
            @else
                <x-svg.check class="size-4" />
            @endif
        </span>
        <h3 class="text-base font-bold text-gray-800 dark:text-white">
            Analisis & Rekomendasi Tindak Lanjut Mutu
        </h3>
    </div>

    @if($persentase < 85)
        <div class="space-y-3 text-xs sm:text-sm text-gray-700 dark:text-gray-300">
            <p>
                Berdasarkan data sistem saat ini, capaian <strong>{{ $nama }}</strong> berada pada angka <strong>{{ $persentase }}%</strong> dan masih perlu ditingkatkan untuk mencapai kualifikasi <em>Sangat Baik (≥ 85%)</em>. Berikut adalah langkah-langkah yang disarankan:
            </p>
            <ul class="list-disc ps-5 space-y-1.5">
                <li>Lakukan koordinasi dengan wakil kepala sekolah atau unit terkait untuk melengkapi berkas/data yang masih kurang.</li>
                <li>Pastikan operator, wali kelas, atau guru pengampu menginput data operasional secara rutin (harian/mingguan).</li>
                <li>Lakukan evaluasi berkala melalui rapat tinjauan manajemen sekolah dan pantau progres grafik capaian pada Dashboard Kepala Sekolah.</li>
            </ul>
        </div>
    @else
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 py-2">
            <div class="flex size-12 items-center justify-center rounded-2xl bg-success-100 text-success-600 dark:bg-success-500/20 dark:text-success-400 shrink-0">
                <x-svg.check class="size-6" />
            </div>
            <div>
                <h4 class="text-sm sm:text-base font-bold text-success-800 dark:text-success-300">
                    Capaian Sangat Baik! ({{ $persentase }}%)
                </h4>
                <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 mt-0.5">
                    Data menunjukkan indikator <strong>{{ $nama }}</strong> telah terpenuhi dengan sangat baik sesuai target penjaminan mutu dan instrumen Akreditasi Sekolah. Pertahankan konsistensi pemutakhiran data secara berkala.
                </p>
            </div>
        </div>
    @endif
</div>
