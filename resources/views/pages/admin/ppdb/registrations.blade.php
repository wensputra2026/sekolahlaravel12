@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ detailModal: false, activeReg: {} }" @keydown.escape.window="detailModal = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola verifikasi berkas dan hasil seleksi pendaftar siswa baru.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.ppdb.export.excel', ['filter' => $filter, 'keyword' => $keyword]) }}" data-no-spa
                class="inline-flex items-center gap-1.5 rounded-xl bg-success-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-success-700 transition">
                <x-svg.download class="size-3.5" />
                <span>Export Excel</span>
            </a>
            <a href="{{ route('admin.ppdb.export.pdf', ['filter' => $filter, 'keyword' => $keyword]) }}" target="_blank" data-no-spa
                class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 transition">
                <x-svg.file class="size-3.5" />
                <span>Cetak PDF</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif

    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <form action="" method="GET" class="w-full sm:w-80 relative">
                <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari nama / no pendaftaran / NISN..."
                    class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/50 ps-10 pe-4 text-xs sm:text-sm text-gray-800 placeholder-gray-400 transition focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                <span class="absolute inset-y-0 start-0 flex items-center ps-3 text-gray-400"><x-svg.search class="size-4" /></span>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4 text-start">No. Daftar / NISN</th>
                        <th class="py-3.5 px-4 text-start">Nama Calon Siswa</th>
                        <th class="py-3.5 px-4 text-start">Asal Sekolah</th>
                        <th class="py-3.5 px-4 text-start">Pilihan Jurusan</th>
                        <th class="py-3.5 px-4 text-center w-28">Status</th>
                        <th class="py-3.5 px-4 text-center w-36">Aksi Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($registrations as $idx => $reg)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 text-center text-gray-400">{{ $registrations->firstItem() + $idx }}</td>
                            <td class="py-3 px-4">
                                <span class="font-bold text-gray-800 dark:text-white block font-mono">{{ $reg->registration_number }}</span>
                                <span class="text-xs text-gray-400 font-mono">{{ $reg->nisn ?: '-' }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-gray-800 dark:text-white block">{{ $reg->full_name }}</span>
                                <span class="text-xs text-gray-400">{{ $reg->gender == 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $reg->school_origin ?: '-' }}</td>
                            <td class="py-3 px-4 text-gray-700 dark:text-gray-300 font-medium">{{ $reg->major_choice ?: '-' }}</td>
                            <td class="py-3 px-4 text-center">
                                @if($reg->status === 'Diterima')
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400">Diterima</span>
                                @elseif($reg->status === 'Tidak Diterima')
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-error-50 text-error-700 dark:bg-error-500/10 dark:text-error-400">Ditolak</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-warning-50 text-warning-700 dark:bg-warning-500/10 dark:text-warning-400">{{ $reg->status ?: 'Menunggu' }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button" @click="activeReg = @js((array) $reg); detailModal = true"
                                        class="px-2 py-1 rounded text-[11px] font-semibold border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">Detail</button>
                                    <form action="{{ url('admin/ppdb/updateStatus/' . $reg->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="status" value="Diterima" />
                                        <button type="submit" class="px-2 py-1 rounded text-[11px] font-semibold bg-success-500 text-white hover:bg-success-600 transition cursor-pointer" title="Terima Siswa">Terima</button>
                                    </form>
                                    <form action="{{ url('admin/ppdb/updateStatus/' . $reg->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="status" value="Tidak Diterima" />
                                        <button type="submit" class="px-2 py-1 rounded text-[11px] font-semibold bg-error-500 text-white hover:bg-error-600 transition cursor-pointer" title="Tolak Siswa">Tolak</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12"><x-common.empty-state title="Belum Ada Pendaftar" description="Tidak ada data pendaftar pada kategori ini." icon="users" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($registrations->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $registrations->links() }}</div>
        @endif
    </div>

    {{-- Modal Detail Pendaftar --}}
    <div x-cloak x-show="detailModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="detailModal = false"></div>
        <div class="relative z-10 w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-800 dark:bg-gray-900 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white" x-text="activeReg.full_name || 'Detail Pendaftar'"></h3>
                    <p class="text-xs text-gray-500 font-mono" x-text="'No. Daftar: ' + (activeReg.registration_number || '-') + ' • NISN: ' + (activeReg.nisn || '-')"></p>
                </div>
                <button type="button" @click="detailModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">&times;</button>
            </div>
            <div class="max-h-80 overflow-y-auto divide-y divide-gray-100 rounded-xl border border-gray-100 text-xs dark:divide-gray-800 dark:border-gray-800">
                <div class="flex justify-between px-4 py-2.5"><span class="text-gray-500">Asal Sekolah</span><span class="font-semibold text-gray-800 dark:text-gray-200" x-text="activeReg.school_origin || '-'"></span></div>
                <div class="flex justify-between px-4 py-2.5"><span class="text-gray-500">Pilihan Jurusan</span><span class="font-semibold text-gray-800 dark:text-gray-200" x-text="activeReg.major_choice || '-'"></span></div>
                <div class="flex justify-between px-4 py-2.5"><span class="text-gray-500">Jenis Kelamin</span><span class="font-semibold text-gray-800 dark:text-gray-200" x-text="activeReg.gender === 'L' ? 'Laki-laki' : 'Perempuan'"></span></div>
                <div class="flex justify-between px-4 py-2.5"><span class="text-gray-500">No. HP / WhatsApp</span><span class="font-semibold text-gray-800 dark:text-gray-200" x-text="activeReg.phone || activeReg.whatsapp || '-'"></span></div>
                <div class="flex justify-between px-4 py-2.5"><span class="text-gray-500">Alamat</span><span class="font-semibold text-gray-800 dark:text-gray-200 text-end max-w-xs" x-text="activeReg.address || '-'"></span></div>
                <div class="flex justify-between px-4 py-2.5"><span class="text-gray-500">Status Seleksi</span><span class="font-bold text-brand-600" x-text="activeReg.status || 'Menunggu'"></span></div>
            </div>
            <div class="flex justify-end">
                <button type="button" @click="detailModal = false" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection
