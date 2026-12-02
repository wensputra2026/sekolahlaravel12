@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ detailModal: false, activeReq: { nama: '', ket: '', items: {} } }" @keydown.escape.window="detailModal = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Permintaan Perubahan Data Siswa</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Verifikasi permohonan pembaruan identitas atau berkas KK siswa dari portal siswa/wali.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif

    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Daftar Permohonan</h3>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $requests->total() }}</span>
            </div>
            <form method="GET" action="{{ route('admin.perubahan_data.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="status" onchange="this.form.submit()" class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    <option value="">Semua Status</option>
                    <option value="Menunggu" {{ ($statusFilter ?? '') === 'Menunggu' ? 'selected' : '' }}>Menunggu</option>
                    <option value="Disetujui" {{ ($statusFilter ?? '') === 'Disetujui' ? 'selected' : '' }}>Disetujui</option>
                    <option value="Ditolak" {{ ($statusFilter ?? '') === 'Ditolak' ? 'selected' : '' }}>Ditolak</option>
                </select>
                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari nama siswa / NIPD..."
                        class="h-9 w-52 rounded-xl border border-gray-200 bg-white ps-3.5 pe-9 text-xs text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                    <button type="submit" class="absolute inset-y-0 end-0 flex items-center pe-3 text-gray-400 hover:text-brand-500 cursor-pointer"><x-svg.search class="size-3.5" /></button>
                </div>
                @if(!empty($keyword) || !empty($statusFilter))
                    <a href="{{ route('admin.perubahan_data.index') }}" class="inline-flex h-9 items-center rounded-xl border border-gray-200 px-3 text-xs font-medium text-gray-600 dark:border-gray-700 dark:text-gray-300">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="py-3 px-4 text-center w-12">No</th>
                        <th class="py-3 px-4 text-start">Nama Siswa</th>
                        <th class="py-3 px-4 text-start">Data yang Diubah</th>
                        <th class="py-3 px-4 text-start">Keterangan</th>
                        <th class="py-3 px-4 text-center w-28">Status</th>
                        <th class="py-3 px-4 text-center w-44">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($requests as $idx => $r)
                        @php
                            $decoded = is_string($r->data_perubahan ?? null) ? json_decode($r->data_perubahan, true) : null;
                            $fieldsMap = is_array($decoded) ? $decoded : ['Data' => (string) ($r->data_perubahan ?? '-')];
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 text-center text-gray-400">{{ $requests->firstItem() + $idx }}</td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $r->nama_siswa ?: '-' }}</div>
                                @if(!empty($r->nipd))<div class="text-[11px] text-gray-400">NIPD: {{ $r->nipd }}</div>@endif
                            </td>
                            <td class="py-3 px-4">
                                <button type="button" @click="activeReq = @js(['nama' => $r->nama_siswa ?: '-', 'ket' => $r->keterangan ?: '-', 'items' => $fieldsMap]); detailModal = true"
                                    class="inline-flex items-center gap-1 rounded-lg bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                                    Lihat {{ count($fieldsMap) }} Perubahan
                                </button>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ $r->keterangan ?: '-' }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $r->status === 'Disetujui' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : ($r->status === 'Ditolak' ? 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400' : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300') }}">
                                    {{ $r->status ?: 'Menunggu' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if(!$r->status || $r->status === 'Menunggu' || $r->status === 'Pending')
                                    <div class="flex items-center justify-center gap-1.5">
                                        <form action="{{ url('admin/perubahan_data/approve/' . $r->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-success-500 text-white hover:bg-success-600 transition cursor-pointer">Setuju</button>
                                        </form>
                                        <form action="{{ url('admin/perubahan_data/reject/' . $r->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-error-500 text-white hover:bg-error-600 transition cursor-pointer">Tolak</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12"><x-common.empty-state title="Tidak Ada Permintaan" description="Belum ada permohonan perubahan data siswa yang masuk." icon="file" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())
            <div class="border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">{{ $requests->links() }}</div>
        @endif
    </div>

    {{-- Modal Detail Perubahan --}}
    <div x-cloak x-show="detailModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="detailModal = false"></div>
        <div class="relative z-10 w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-800 dark:bg-gray-900 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-800 dark:text-white" x-text="'Detail Pengajuan: ' + activeReq.nama"></h3>
                <button type="button" @click="detailModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">&times;</button>
            </div>
            <div class="max-h-72 overflow-y-auto divide-y divide-gray-100 rounded-xl border border-gray-100 dark:divide-gray-800 dark:border-gray-800">
                <template x-for="[key, val] in Object.entries(activeReq.items || {})" :key="key">
                    <div class="flex items-start justify-between gap-4 px-4 py-2.5 text-xs">
                        <span class="font-semibold text-gray-500 uppercase" x-text="key.replace(/_/g, ' ')"></span>
                        <span class="font-medium text-gray-800 dark:text-gray-200 text-end" x-text="val || '-'"></span>
                    </div>
                </template>
            </div>
            <div class="flex justify-end">
                <button type="button" @click="detailModal = false" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection
