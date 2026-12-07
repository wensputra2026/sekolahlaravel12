@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl border border-brand-200 bg-gradient-to-r from-brand-500 to-brand-600 p-6 text-white shadow-theme-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-medium text-white/80">Selamat Datang di Portal Peserta Didik</p>
                <h2 class="text-xl sm:text-2xl font-bold mt-1">{{ $siswa->nama ?? auth()->user()->name }}</h2>
                <p class="text-xs text-white/85 mt-1">
                    NISN: <span class="font-mono font-semibold">{{ $siswa->nisn ?? '-' }}</span>
                    &bull; Kelas: <span class="font-semibold">{{ $kelas->nama ?? '-' }}</span>
                    @if($wali)&bull; Wali Kelas: <span class="font-semibold">{{ $wali->nama }}</span>@endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('siswa.absensi') }}" class="rounded-xl bg-white px-4 py-2 text-xs font-bold text-brand-600 hover:bg-brand-50 transition">Absensi Hari Ini</a>
                <a href="{{ route('siswa.profil') }}" class="rounded-xl bg-white/15 px-4 py-2 text-xs font-semibold text-white hover:bg-white/25 transition">Profil Saya</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('siswa.mata_pelajaran') }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-brand-300 transition dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Mata Pelajaran</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ $stats['mapel'] ?? 0 }}</p>
        </a>
        <a href="{{ route('siswa.materi') }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-brand-300 transition dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Materi LMS</p>
            <p class="text-2xl font-bold text-brand-600 dark:text-brand-400 mt-1">{{ $stats['materi'] ?? 0 }}</p>
        </a>
        <a href="{{ route('siswa.absensi') }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-brand-300 transition dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Absensi Bulan Ini</p>
            <p class="text-2xl font-bold text-success-600 dark:text-success-400 mt-1">{{ $stats['absensi_bulan'] ?? 0 }}</p>
        </a>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Status Presensi ({{ format_tanggal_indo(now()->toDateString()) }})</p>
            <div class="mt-2 flex items-center gap-2 text-xs font-semibold">
                <span class="px-2 py-0.5 rounded {{ isset($absensiHariIni['Masuk']) ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-500' }}">Masuk: {{ isset($absensiHariIni['Masuk']) ? substr($absensiHariIni['Masuk']->jam, 0, 5) : 'Belum' }}</span>
                <span class="px-2 py-0.5 rounded {{ isset($absensiHariIni['Pulang']) ? 'bg-brand-50 text-brand-700' : 'bg-gray-100 text-gray-500' }}">Pulang: {{ isset($absensiHariIni['Pulang']) ? substr($absensiHariIni['Pulang']->jam, 0, 5) : 'Belum' }}</span>
            </div>
        </div>
    </div>

    <x-common.video-guide-card audience="siswa" />

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-800">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Jadwal Pelajaran Hari Ini ({{ $hariIni ?? '' }})</h3>
                <a href="{{ route('siswa.jadwal') }}" class="text-xs font-semibold text-brand-600 hover:underline">Jadwal Lengkap</a>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($jadwalHariIni ?? [] as $j)
                    <div class="px-5 py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-800 dark:text-white truncate">{{ $j->nama_mapel ?: '-' }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $j->nama_guru ?: '-' }}</p>
                        </div>
                        <span class="rounded-lg bg-brand-50 px-2.5 py-1 font-mono text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-400 whitespace-nowrap">
                            {{ substr($j->jam_mulai ?? '', 0, 5) }} - {{ substr($j->jam_selesai ?? '', 0, 5) }}
                        </span>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-gray-400">Tidak ada jadwal pelajaran untuk hari {{ $hariIni ?? 'ini' }}.</div>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-800">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Materi Belajar Terbaru</h3>
                <a href="{{ route('siswa.materi') }}" class="text-xs font-semibold text-brand-600 hover:underline">Semua Materi</a>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($materiTerbaru ?? [] as $m)
                    <a href="{{ route('siswa.materi.akses', $m->id) }}" class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-gray-50/70 dark:hover:bg-white/[0.02] transition">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-800 dark:text-white truncate">{{ $m->judul }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $m->nama_mapel ?: 'Umum' }}</p>
                        </div>
                        <span class="text-xs font-semibold text-brand-600 shrink-0">Buka &rarr;</span>
                    </a>
                @empty
                    <div class="p-8 text-center text-xs text-gray-400">Belum ada materi belajar terbaru.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
