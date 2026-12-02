@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pemantauan presensi harian GTK dan peserta didik tanggal {{ format_tanggal_indo($tanggal) }}.</p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Total Log Hari Ini</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ $summary['total'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">GTK</p>
            <p class="text-2xl font-bold text-brand-600 dark:text-brand-400 mt-1">{{ $summary['gtk'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Siswa</p>
            <p class="text-2xl font-bold text-success-600 dark:text-success-400 mt-1">{{ $summary['siswa'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Tercatat Hadir</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ $summary['hadir'] ?? 0 }}</p>
        </div>
    </div>

    <form method="GET" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-wrap items-center gap-3">
        <input type="date" name="tanggal" value="{{ $tanggal }}" class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
        <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari nama GTK / siswa..." class="h-9 flex-1 min-w-[180px] rounded-lg border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
        <select name="peran" class="h-9 rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
            <option value="">Semua Peran</option>
            <option value="GTK" {{ ($peran ?? '') === 'GTK' ? 'selected' : '' }}>GTK</option>
            <option value="Siswa" {{ ($peran ?? '') === 'Siswa' ? 'selected' : '' }}>Siswa</option>
        </select>
        <select name="status" class="h-9 rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
            <option value="">Semua Status</option>
            @foreach(['Hadir', 'Tepat Waktu', 'Terlambat', 'Sakit', 'Izin', 'Alpa'] as $st)
                <option value="{{ $st }}" {{ ($status ?? '') === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="h-9 rounded-lg bg-brand-500 px-4 text-xs font-semibold text-white hover:bg-brand-600 transition">Filter</button>
    </form>

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-start">Jam</th>
                        <th class="py-3.5 px-4 text-start">Nama Lengkap</th>
                        <th class="py-3.5 px-4 text-center">Peran</th>
                        <th class="py-3.5 px-4 text-center">Jenis</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($logs as $l)
                        <tr>
                            <td class="py-3 px-4 font-mono text-xs text-gray-500">{{ $l->jam ?: '-' }}</td>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $l->nama_lengkap ?: '-' }}</td>
                            <td class="py-3 px-4 text-center"><span class="px-2 py-0.5 rounded text-xs font-semibold {{ $l->peran === 'GTK' ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">{{ $l->peran }}</span></td>
                            <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-300">{{ $l->jenis ?: '-' }}</td>
                            <td class="py-3 px-4 text-center"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400">{{ $l->status ?: 'Hadir' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12"><x-common.empty-state title="Belum Ada Absensi" description="Belum ada catatan presensi pada tanggal yang dipilih." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())<div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $logs->links() }}</div>@endif
    </div>
</div>
@endsection
