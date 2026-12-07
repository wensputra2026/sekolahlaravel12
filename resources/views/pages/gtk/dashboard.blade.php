@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Dashboard GTK</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Selamat datang, <strong>{{ $gtk->nama ?? auth()->user()->name ?? 'GTK' }}</strong> &bull; {{ formatTanggalIndonesia() }} &bull; TA: {{ $activeYear ? $activeYear->year . ' (' . $activeYear->semester . ')' : '-' }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('gtk.absensi') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-success-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-success-600 shadow-theme-xs transition">
                <x-svg.check-circle class="size-4" />
                <span>Absen Masuk</span>
            </a>
            <a href="{{ route('gtk.absensi') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-amber-600 shadow-theme-xs transition">
                <x-svg.time class="size-4" />
                <span>Absen Pulang</span>
            </a>
            <a href="{{ url('gtk/jurnal') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition">
                <x-svg.book class="size-4" />
                <span>Isi Jurnal Hari Ini</span>
            </a>
        </div>
    </div>

    @php
        $myRoles = auth()->check() && !auth()->user()->isAdmin() ? auth()->user()->getAvailableRoles() : [];
    @endphp
    @if(count($myRoles) > 1)
        <div class="rounded-2xl border border-brand-200/70 bg-brand-50/40 p-4 dark:border-brand-500/20 dark:bg-brand-500/5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-bold text-gray-700 dark:text-gray-200">Pintasan Peran Tugas Anda:</span>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach($myRoles as $mr)
                        <a href="{{ route('switch.role', ['role' => $mr['slug']]) }}"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:border-brand-500 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 transition no-underline">
                            <span>{{ $mr['name'] }}</span>
                            <span>&rarr;</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <a href="{{ url('gtk/jadwal') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] hover:border-brand-500/50 transition">
            <p class="text-xs text-gray-500 dark:text-gray-400">Jadwal Mengajar</p>
            <p class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['jadwal'] }}</p>
        </a>
        <a href="{{ url('gtk/jurnal') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] hover:border-brand-500/50 transition">
            <p class="text-xs text-gray-500 dark:text-gray-400">Jurnal Mengajar</p>
            <p class="mt-1.5 text-2xl font-bold text-brand-600 dark:text-brand-400">{{ $stats['jurnal'] }}</p>
        </a>
        <a href="{{ url('gtk/materi') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] hover:border-brand-500/50 transition">
            <p class="text-xs text-gray-500 dark:text-gray-400">Materi LMS</p>
            <p class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['materi'] }}</p>
        </a>
        <a href="{{ url('gtk/perangkat') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] hover:border-brand-500/50 transition">
            <p class="text-xs text-gray-500 dark:text-gray-400">Perangkat Ajar</p>
            <p class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['perangkat'] }}</p>
        </a>
        <a href="{{ url('gtk/guru-wali') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] hover:border-brand-500/50 transition">
            <p class="text-xs text-gray-500 dark:text-gray-400">Siswa Bimbingan</p>
            <p class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['bimbingan'] }}</p>
        </a>
        <a href="{{ url('gtk/absensi/rekap') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] hover:border-brand-500/50 transition">
            <p class="text-xs text-gray-500 dark:text-gray-400">Absensi Bulan Ini</p>
            <p class="mt-1.5 text-2xl font-bold text-success-600 dark:text-success-400">{{ $stats['absensi_bulan'] }}</p>
        </a>
    </div>

    <x-common.video-guide-card audience="gtk" />

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-800">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white">Jurnal Mengajar Terakhir</h3>
            <a href="{{ url('gtk/jurnal') }}" class="text-xs font-semibold text-brand-600 hover:underline">Kelola Jurnal &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3 px-4 text-start">Tanggal</th>
                        <th class="py-3 px-4 text-start">Mapel & Kelas</th>
                        <th class="py-3 px-4 text-start">Materi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($recentJurnal as $j)
                        <tr>
                            <td class="py-3 px-4 text-gray-500 whitespace-nowrap">{{ format_tanggal_indo($j->tanggal) }}</td>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $j->nama_mapel ?: '-' }} <span class="text-xs text-brand-600">({{ $j->nama_kelas ?: '-' }})</span></td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $j->materi }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-8 text-center text-gray-400">Belum ada jurnal mengajar tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
