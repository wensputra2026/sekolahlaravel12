@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Rekap jurnal mengajar guru &amp; jurnal harian Tenaga Kependidikan / Tata Usaha.</p>
    </div>

    <form method="GET" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-wrap items-center gap-3 overflow-visible">
        <div class="min-w-[220px]">
            <x-ui.searchable-select name="gtk_id" :options="$gtkList ?? []" :value="request('gtk_id')" placeholder="Semua Guru / GTK" size="sm" :autoSubmit="true" />
        </div>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Cari materi / mapel..." class="h-9 flex-1 min-w-[180px] rounded-lg border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
        <div class="flex items-center gap-1.5">
            <input type="date" name="tgl_awal" value="{{ request('tgl_awal') }}" class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
            <span class="text-xs text-gray-400">s/d</span>
            <input type="date" name="tgl_akhir" value="{{ request('tgl_akhir') }}" class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
        </div>
        <button type="submit" class="h-9 rounded-lg bg-brand-500 px-4 text-xs font-semibold text-white hover:bg-brand-600 transition">Filter</button>
        @if(request()->hasAny(['gtk_id', 'keyword', 'tgl_awal', 'tgl_akhir']))
            <a href="{{ url('gtk/kepala-sekolah/monitoring-jurnal') }}" class="h-9 inline-flex items-center rounded-lg border border-gray-300 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Reset</a>
        @endif
    </form>

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-start">Tanggal</th>
                        <th class="py-3.5 px-4 text-start">Guru / GTK</th>
                        <th class="py-3.5 px-4 text-start">Mapel / Unit Kerja</th>
                        <th class="py-3.5 px-4 text-start">Materi / Uraian Tugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($jurnal as $j)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 whitespace-nowrap text-gray-500">{{ format_tanggal_indo($j->tanggal) }}</td>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $j->nama_guru ?: '-' }}</td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $j->nama_mapel ?: ($j->tempat_kegiatan ?: 'Jurnal Harian') }} @if($j->nama_kelas)<span class="text-xs text-brand-600 font-medium">({{ $j->nama_kelas }})</span>@endif</td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $j->materi }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-12"><x-common.empty-state title="Belum Ada Jurnal" description="Belum ada catatan jurnal mengajar yang sesuai filter." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($jurnal->hasPages())<div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $jurnal->links() }}</div>@endif
    </div>
</div>
@endsection
