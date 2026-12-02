@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ addPerangkat: false, addPendukung: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Unggah RPP / Modul Ajar, ATP, Prota, Promes, dan dokumen pendukung lainnya.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="addPendukung = true" class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">+ Pendukung</button>
            <button type="button" @click="addPerangkat = true" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                <x-svg.plus class="size-4" />
                <span>Unggah Perangkat</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800"><h3 class="text-sm font-bold text-gray-800 dark:text-white">Perangkat Pembelajaran</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3 px-4 text-start">Jenis Perangkat</th>
                        <th class="py-3 px-4 text-center">File / Tautan</th>
                        <th class="py-3 px-4 text-center">Status Verifikasi</th>
                        <th class="py-3 px-4 text-start">Catatan Kurikulum</th>
                        <th class="py-3 px-4 text-center w-20">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($perangkat as $p)
                        <tr>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $p->jenis_perangkat }}</td>
                            <td class="py-3 px-4 text-center">
                                @if($p->file_path)
                                    <a href="{{ asset($p->file_path) }}" target="_blank" class="text-xs font-semibold text-brand-600 hover:underline">Buka File</a>
                                @elseif($p->link_drive)
                                    <a href="{{ $p->link_drive }}" target="_blank" class="text-xs font-semibold text-brand-600 hover:underline">Google Drive</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center"><span class="px-2 py-0.5 rounded text-xs font-semibold bg-brand-50 text-brand-700">{{ $p->status ?: 'Menunggu' }}</span></td>
                            <td class="py-3 px-4 text-xs text-gray-500">{{ $p->catatan_kurikulum ?: '-' }}</td>
                            <td class="py-3 px-4 text-center">
                                <form action="{{ route('gtk.perangkat.delete', $p->id) }}" method="POST" onsubmit="return confirm('Hapus perangkat ini?')">@csrf<button type="submit" class="p-1 text-error-600 cursor-pointer"><x-svg.trash class="size-4" /></button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-gray-400">Belum ada perangkat pembelajaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800"><h3 class="text-sm font-bold text-gray-800 dark:text-white">Dokumen Pendukung ({{ count($pendukung) }})</h3></div>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse($pendukung as $pd)
                <div class="px-5 py-3 flex items-center justify-between">
                    <div>
                        <div class="font-semibold text-sm text-gray-800 dark:text-white">{{ $pd->nama }}</div>
                        <div class="text-xs text-gray-400">{{ $pd->jenis }} @if($pd->link_url) &bull; <a href="{{ $pd->link_url }}" target="_blank" class="text-brand-600 hover:underline">Buka Link</a> @endif</div>
                    </div>
                    <form action="{{ route('gtk.perangkat.pendukung.delete', $pd->id) }}" method="POST" onsubmit="return confirm('Hapus dokumen pendukung?')">@csrf<button type="submit" class="p-1 text-error-600 cursor-pointer"><x-svg.trash class="size-4" /></button></form>
                </div>
            @empty
                <div class="p-6 text-center text-xs text-gray-400">Belum ada dokumen pendukung.</div>
            @endforelse
        </div>
    </div>

    <div x-cloak x-show="addPerangkat" @keydown.escape.window="addPerangkat = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addPerangkat = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Unggah Perangkat Pembelajaran</h3>
            <form action="{{ route('gtk.perangkat.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jenis Perangkat *</label>
                    <input type="text" name="jenis_perangkat" required placeholder="Modul Ajar / ATP / Prota / Promes" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautan Google Drive</label>
                    <input type="url" name="link_drive" placeholder="https://drive.google.com/..." class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Atau Unggah Berkas</label>
                    <input type="file" name="file_perangkat" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-1.5" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="addPerangkat = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div x-cloak x-show="addPendukung" @keydown.escape.window="addPendukung = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addPendukung = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Tambah Dokumen Pendukung</h3>
            <form action="{{ route('gtk.perangkat.pendukung.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nama Dokumen *</label>
                    <input type="text" name="nama" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jenis</label>
                    <input type="text" name="jenis" value="Dokumen Pendukung" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Link URL</label>
                    <input type="url" name="link_url" placeholder="https://..." class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="addPendukung = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
