@php
    $cur = trim(request()->path(), '/');
    $wkTabs = [
        ['label' => 'Siswa', 'url' => url('gtk/wali-kelas'), 'match' => ['gtk/wali-kelas', 'gtk/wali_kelas']],
        ['label' => 'Guru Pengajar', 'url' => url('gtk/wali-kelas/guru'), 'match' => ['gtk/wali-kelas/guru', 'gtk/wali_kelas/guru']],
        ['label' => 'Leger Nilai', 'url' => url('gtk/wali-kelas/leger'), 'match' => ['gtk/wali-kelas/leger', 'gtk/wali_kelas/leger']],
        ['label' => 'Leger Rapor (Sm 1-6)', 'url' => url('gtk/wali-kelas/leger-rapor'), 'match' => ['gtk/wali-kelas/leger-rapor', 'gtk/wali_kelas/leger_rapor']],
        ['label' => 'Absensi', 'url' => url('gtk/wali-kelas/absensi'), 'match' => ['gtk/wali-kelas/absensi', 'gtk/wali_kelas/absensi']],
        ['label' => 'Monitoring Harian', 'url' => url('gtk/wali-kelas/rekap-harian'), 'match' => ['gtk/wali-kelas/rekap-harian', 'gtk/wali-kelas/rekap_harian', 'gtk/wali_kelas/rekap_harian']],
        ['label' => 'Pendaftaran Wajah', 'url' => url('gtk/wali-kelas/wajah'), 'match' => ['gtk/wali-kelas/wajah', 'gtk/wali_kelas/wajah']],
        ['label' => 'Riwayat Pengajuan', 'url' => url('gtk/wali-kelas/riwayat-perubahan'), 'match' => ['gtk/wali-kelas/riwayat-perubahan', 'gtk/wali-kelas/riwayat_perubahan', 'gtk/wali_kelas/riwayat_perubahan']],
    ];
@endphp
<div class="flex flex-wrap items-center gap-1.5 rounded-2xl border border-gray-200 bg-white p-2 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
    @foreach($wkTabs as $tab)
        @php $active = in_array($cur, $tab['match'], true); @endphp
        <a href="{{ $tab['url'] }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $active ? 'bg-brand-500 text-white shadow-theme-xs' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5' }}">
            {{ $tab['label'] }}
        </a>
    @endforeach
</div>
