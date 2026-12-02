@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Supervisi kelengkapan perangkat pembelajaran dan modul ajar guru beserta status persetujuan.</p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Total Perangkat</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ $summary['total'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Disetujui</p>
            <p class="text-2xl font-bold text-success-600 dark:text-success-400 mt-1">{{ $summary['disetujui'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Menunggu</p>
            <p class="text-2xl font-bold text-warning-600 dark:text-warning-400 mt-1">{{ $summary['menunggu'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Revisi / Ditolak</p>
            <p class="text-2xl font-bold text-error-600 dark:text-error-400 mt-1">{{ $summary['ditolak'] ?? 0 }}</p>
        </div>
    </div>

    <form method="GET" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-wrap items-center gap-3">
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Cari nama guru, NIP, atau jenis perangkat..." class="h-9 flex-1 min-w-[200px] rounded-lg border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
        <select name="status" class="h-9 rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
            <option value="">Semua Status</option>
            @foreach(['Menunggu', 'Disetujui', 'Revisi', 'Ditolak'] as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="h-9 rounded-lg bg-brand-500 px-4 text-xs font-semibold text-white hover:bg-brand-600 transition">Filter</button>
        @if(request()->hasAny(['keyword', 'status']))
            <a href="{{ url('gtk/kepala-sekolah/supervisi-akademik') }}" class="h-9 inline-flex items-center rounded-lg border border-gray-300 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Reset</a>
        @endif
    </form>

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-start">Nama Guru</th>
                        <th class="py-3.5 px-4 text-start">Jenis Perangkat</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center">Berkas</th>
                        <th class="py-3.5 px-4 text-center">Aksi Supervisi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($perangkat as $p)
                        <tr>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $p->nama_guru ?: '-' }}</div>
                                @if(!empty($p->nip))<div class="text-[11px] font-mono text-gray-400">NIP. {{ $p->nip }}</div>@endif
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $p->jenis_perangkat }}</td>
                            <td class="py-3 px-4 text-center">
                                @php $isOk = in_array($p->status, ['Disetujui', 'Approved', 'Valid']); $isRej = in_array($p->status, ['Ditolak', 'Rejected', 'Revisi']); @endphp
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $isOk ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : ($isRej ? 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400' : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400') }}">
                                    {{ $p->status ?: 'Menunggu' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if(!empty($p->file_path))<a href="{{ asset($p->file_path) }}" target="_blank" class="text-brand-600 font-semibold hover:underline">Buka File</a>
                                @elseif(!empty($p->link_drive))<a href="{{ $p->link_drive }}" target="_blank" class="text-brand-600 font-semibold hover:underline">Drive</a>
                                @else - @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <form method="POST" action="{{ url('gtk/kepala-sekolah/supervisi-akademik/status/' . $p->id) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="Disetujui">
                                        <button type="submit" class="rounded-lg bg-success-50 px-2.5 py-1 text-xs font-semibold text-success-700 hover:bg-success-100 dark:bg-success-500/15 dark:text-success-400">Setujui</button>
                                    </form>
                                    <form method="POST" action="{{ url('gtk/kepala-sekolah/supervisi-akademik/status/' . $p->id) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="Revisi">
                                        <button type="submit" class="rounded-lg bg-warning-50 px-2.5 py-1 text-xs font-semibold text-warning-700 hover:bg-warning-100 dark:bg-warning-500/15 dark:text-warning-400">Revisi</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12"><x-common.empty-state title="Belum Ada Data Supervisi" description="Belum ada perangkat ajar yang sesuai filter." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($perangkat->hasPages())<div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $perangkat->links() }}</div>@endif
    </div>
</div>
@endsection
