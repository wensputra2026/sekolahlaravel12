@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Ringkasan eksekutif SDM, absensi harian, supervisi perangkat ajar, dan jurnal pembelajaran sekolah.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ url('gtk/kepala-sekolah/supervisi-akademik') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition">Supervisi Akademik</a>
            <a href="{{ url('admin/monitoring') }}" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 transition">8 Standar Pendidikan</a>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <a href="{{ url('gtk/kepala-sekolah/laporan-kinerja') }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-brand-300 transition dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total GTK</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ number_format($stats['gtk'] ?? 0) }}</p>
            <p class="text-[11px] text-brand-600 dark:text-brand-400 mt-1">Lihat Laporan Kinerja &rarr;</p>
        </a>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Siswa Aktif &bull; Rombel</p>
            <p class="text-2xl font-bold text-success-600 dark:text-success-400 mt-1">{{ number_format($stats['siswa'] ?? 0) }}</p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">{{ number_format($stats['kelas'] ?? 0) }} Rombongan Belajar</p>
        </div>
        <a href="{{ url('gtk/kepala-sekolah/monitoring-absensi') }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-brand-300 transition dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Absensi Hari Ini</p>
            <p class="text-2xl font-bold text-brand-600 dark:text-brand-400 mt-1">{{ number_format($stats['absensi_hari_ini'] ?? 0) }}</p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">GTK: {{ $stats['absensi_gtk_hari_ini'] ?? 0 }} &bull; Siswa: {{ $stats['absensi_siswa_hari_ini'] ?? 0 }}</p>
        </a>
        <a href="{{ url('gtk/kepala-sekolah/supervisi-akademik') }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-brand-300 transition dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Perangkat Ajar</p>
            <p class="text-2xl font-bold text-warning-600 dark:text-warning-400 mt-1">{{ $stats['perangkat_valid'] ?? 0 }} / {{ $stats['perangkat_total'] ?? 0 }}</p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">{{ $stats['perangkat_pending'] ?? 0 }} menunggu supervisi</p>
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ url('gtk/kepala-sekolah/validasi-dokumen') }}" class="rounded-xl border border-gray-200 bg-white p-4 hover:border-brand-300 transition dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm font-semibold text-gray-800 dark:text-white">Validasi Dokumen</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">KOSP/KTSP &amp; Program Kerja</p>
        </a>
        <a href="{{ url('gtk/kepala-sekolah/monitoring-jurnal') }}" class="rounded-xl border border-gray-200 bg-white p-4 hover:border-brand-300 transition dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm font-semibold text-gray-800 dark:text-white">Monitoring Jurnal</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ number_format($stats['jurnal_bulan'] ?? 0) }} entri bulan ini</p>
        </a>
        <a href="{{ url('gtk/kepala-sekolah/monitoring-absensi') }}" class="rounded-xl border border-gray-200 bg-white p-4 hover:border-brand-300 transition dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm font-semibold text-gray-800 dark:text-white">Monitoring Absensi</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kehadiran harian GTK &amp; Siswa</p>
        </a>
        <a href="{{ url('admin/monitoring') }}" class="rounded-xl border border-gray-200 bg-white p-4 hover:border-brand-300 transition dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm font-semibold text-gray-800 dark:text-white">8 Standar Pendidikan</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Audit mutu &amp; instrumen SNP</p>
        </a>
    </div>

    <!-- Analitik Eksekutif Kepala Sekolah (Tren Kehadiran, Kepatuhan Jurnal & Ketuntasan Nilai) -->
    @php $an = $analytics ?? []; @endphp
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <div class="xl:col-span-7 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white">Tren Kehadiran 14 Hari Terakhir</h3>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">Jumlah GTK dan Siswa unik yang tercatat hadir setiap hari.</p>
                </div>
                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">Live Presensi</span>
            </div>
            <div id="kepsek-attendance-chart" class="min-h-[260px]"></div>
        </div>

        <div class="xl:col-span-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white">Kepatuhan Jurnal KBM Bulan Ini</h3>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        <strong>{{ $an['jurnal_active_teachers'] ?? 0 }}</strong> dari {{ $stats['gtk'] ?? 0 }} GTK aktif mengisi jurnal (<strong>{{ $an['jurnal_compliance_pct'] ?? 0 }}%</strong>).
                    </p>
                </div>
                <span class="rounded-full bg-success-50 px-2.5 py-0.5 text-[11px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-400">{{ $an['jurnal_compliance_pct'] ?? 0 }}%</span>
            </div>
            @if(!empty($an['top_jurnal_names']))
                <div id="kepsek-jurnal-chart" class="min-h-[260px]"></div>
            @else
                <div class="flex min-h-[240px] items-center justify-center text-xs text-gray-400">Belum ada pengisian jurnal KBM di bulan berjalan.</div>
            @endif
        </div>

        <div class="xl:col-span-12 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white">Peta Ketuntasan Nilai per Kelas (KKM &ge; 75)</h3>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Persentase ketuntasan &amp; rata-rata nilai siswa per rombongan belajar{{ !empty($an['ketuntasan_source']) ? ' (Sumber: ' . $an['ketuntasan_source'] . ')' : '' }}.
                    </p>
                </div>
            </div>
            @if(!empty($an['ketuntasan_kelas']))
                <div id="kepsek-ketuntasan-chart" class="min-h-[260px]"></div>
            @else
                <div class="flex min-h-[160px] items-center justify-center text-xs text-gray-400">Belum ada data penilaian / nilai rapor siswa untuk dipetakan.</div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-800">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Jurnal Mengajar Terbaru</h3>
                <a href="{{ url('gtk/kepala-sekolah/monitoring-jurnal') }}" class="text-xs font-semibold text-brand-600 hover:underline">Lihat Semua</a>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($recentJurnal as $j)
                    <div class="px-5 py-3 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-800 dark:text-white truncate">{{ $j->nama_guru ?: '-' }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $j->nama_mapel ?: 'Umum' }} {{ $j->nama_kelas ? '• ' . $j->nama_kelas : '' }} — {{ \Illuminate\Support\Str::limit($j->materi ?? '-', 55) }}</p>
                        </div>
                        <span class="text-[11px] text-gray-400 whitespace-nowrap">{{ format_tanggal_indo($j->tanggal) }}</span>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-gray-400">Belum ada entri jurnal mengajar.</div>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-800">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Perangkat Pembelajaran Terbaru</h3>
                <a href="{{ url('gtk/kepala-sekolah/supervisi-akademik') }}" class="text-xs font-semibold text-brand-600 hover:underline">Supervisi</a>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($pendingPerangkat as $p)
                    <div class="px-5 py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-800 dark:text-white truncate">{{ $p->nama_guru ?: '-' }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $p->jenis_perangkat ?? '-' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ in_array($p->status, ['Disetujui', 'Approved', 'Valid']) ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400' }}">
                            {{ $p->status ?: 'Menunggu' }}
                        </span>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-gray-400">Belum ada perangkat pembelajaran yang diunggah.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const an = @json($analytics ?? []);

    function renderCharts() {
        if (typeof window.ApexCharts === 'undefined') return;
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#98a2b3' : '#667085';
        const gridColor = isDark ? '#1d2939' : '#f2f4f7';

        const attEl = document.getElementById('kepsek-attendance-chart');
        if (attEl) {
            attEl.innerHTML = '';
            new ApexCharts(attEl, {
                chart: { type: 'area', height: 260, toolbar: { show: false }, fontFamily: 'Outfit, sans-serif' },
                series: [
                    { name: 'Siswa Hadir', data: an.trend_siswa || [] },
                    { name: 'GTK Hadir', data: an.trend_gtk || [] }
                ],
                colors: ['#0b3d91', '#f59e0b'],
                stroke: { curve: 'smooth', width: 2.5 },
                fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
                dataLabels: { enabled: false },
                xaxis: { categories: an.trend_labels || [], labels: { style: { colors: textColor, fontSize: '11px' } } },
                yaxis: { labels: { style: { colors: textColor, fontSize: '11px' } } },
                grid: { borderColor: gridColor },
                legend: { position: 'top', labels: { colors: textColor } },
                tooltip: { theme: isDark ? 'dark' : 'light' }
            }).render();
        }

        const jurEl = document.getElementById('kepsek-jurnal-chart');
        if (jurEl && (an.top_jurnal_names || []).length) {
            jurEl.innerHTML = '';
            new ApexCharts(jurEl, {
                chart: { type: 'bar', height: 260, toolbar: { show: false }, fontFamily: 'Outfit, sans-serif' },
                plotOptions: { bar: { horizontal: true, borderRadius: 6, barHeight: '60%' } },
                series: [{ name: 'Jurnal Bulan Ini', data: an.top_jurnal_counts || [] }],
                colors: ['#12b76a'],
                dataLabels: { enabled: true },
                xaxis: { categories: an.top_jurnal_names || [], labels: { style: { colors: textColor, fontSize: '11px' } } },
                yaxis: { labels: { style: { colors: textColor, fontSize: '11px' } } },
                grid: { borderColor: gridColor },
                tooltip: { theme: isDark ? 'dark' : 'light' }
            }).render();
        }

        const ketEl = document.getElementById('kepsek-ketuntasan-chart');
        if (ketEl && (an.ketuntasan_kelas || []).length) {
            ketEl.innerHTML = '';
            new ApexCharts(ketEl, {
                chart: { type: 'bar', height: 260, toolbar: { show: false }, fontFamily: 'Outfit, sans-serif' },
                plotOptions: { bar: { borderRadius: 6, columnWidth: '48%' } },
                series: [
                    { name: 'Ketuntasan (%)', data: an.ketuntasan_pct || [] },
                    { name: 'Rata-rata Nilai', data: an.ketuntasan_avg || [] }
                ],
                colors: ['#465fff', '#f59e0b'],
                dataLabels: { enabled: false },
                xaxis: { categories: an.ketuntasan_kelas || [], labels: { style: { colors: textColor, fontSize: '11px' } } },
                yaxis: { max: 100, labels: { style: { colors: textColor, fontSize: '11px' } } },
                grid: { borderColor: gridColor },
                legend: { position: 'top', labels: { colors: textColor } },
                tooltip: { theme: isDark ? 'dark' : 'light' }
            }).render();
        }
    }

    function boot() {
        if (typeof window.ApexCharts !== 'undefined') {
            renderCharts();
        } else {
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/apexcharts';
            s.onload = renderCharts;
            document.head.appendChild(s);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
    window.addEventListener('theme-changed', renderCharts);
})();
</script>
@endpush
