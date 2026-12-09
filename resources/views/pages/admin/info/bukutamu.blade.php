@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Buku Tamu Digital</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola pesan dan kesan pengunjung website sekolah.</p>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Daftar Buku Tamu</h3>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $guestbooks->total() }}</span>
            </div>
            <form method="GET" action="{{ route('admin.bukutamu.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="status" onchange="this.form.submit()" class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    <option value="">Semua Status</option>
                    <option value="Show" {{ ($statusFilter ?? '') === 'Show' ? 'selected' : '' }}>Tampil</option>
                    <option value="Hidden" {{ ($statusFilter ?? '') === 'Hidden' ? 'selected' : '' }}>Disembunyikan</option>
                </select>
                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari nama / pesan..."
                        class="h-9 w-52 rounded-xl border border-gray-200 bg-white ps-3.5 pe-9 text-xs text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                    <button type="submit" class="absolute inset-y-0 end-0 flex items-center pe-3 text-gray-400 hover:text-brand-500 cursor-pointer"><x-svg.search class="size-3.5" /></button>
                </div>
                @if(!empty($keyword) || !empty($statusFilter))
                    <a href="{{ route('admin.bukutamu.index') }}" class="inline-flex h-9 items-center rounded-xl border border-gray-200 px-3 text-xs font-medium text-gray-600 dark:border-gray-700 dark:text-gray-300">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="py-3 px-4 text-center w-12">No</th>
                        <th class="py-3 px-4 text-start">Pengunjung</th>
                        <th class="py-3 px-4 text-start">Pesan / Kesan</th>
                        <th class="py-3 px-4 text-center w-28">Status</th>
                        <th class="py-3 px-4 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($guestbooks as $idx => $g)
                        @php $isShow = in_array(strtolower($g->status ?? ''), ['show','approved','aktif','active']); @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 text-center text-gray-400">{{ $guestbooks->firstItem() + $idx }}</td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $g->name }}</div>
                                <div class="text-[11px] text-gray-400">{{ $g->email }}</div>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $g->message }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isShow ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">{{ $isShow ? 'Tampil' : 'Disembunyikan' }}</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <form action="{{ route('admin.bukutamu.toggle', $g->id) }}" method="POST">@csrf<button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-brand-50 text-brand-600 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">{{ $isShow ? 'Sembunyikan' : 'Tampilkan' }}</button></form>
                                    <form action="{{ route('admin.bukutamu.delete', $g->id) }}" method="POST" onsubmit="return confirm('Hapus entri ini?')">@csrf<button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-error-600 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-800 cursor-pointer"><x-svg.trash class="size-4" /></button></form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12"><x-common.empty-state title="Belum Ada Buku Tamu" description="Belum ada pesan buku tamu pengunjung." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($guestbooks->hasPages())
            <div class="border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">{{ $guestbooks->links() }}</div>
        @endif
    </div>
</div>
@endsection
