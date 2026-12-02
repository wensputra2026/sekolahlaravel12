@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ addModal: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Bagikan modul ajar, video pembelajaran, dan bahan bacaan untuk siswa.</p>
        </div>
        <button type="button" @click="addModal = true" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Materi</span>
        </button>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-start">Judul Materi</th>
                        <th class="py-3.5 px-4 text-start">Mata Pelajaran</th>
                        <th class="py-3.5 px-4 text-start">Kelas</th>
                        <th class="py-3.5 px-4 text-center">Lampiran</th>
                        <th class="py-3.5 px-4 text-center w-20">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($materi as $m)
                        <tr>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $m->judul }}</div>
                                <div class="text-xs text-gray-400 line-clamp-1">{{ strip_tags($m->deskripsi ?: '-') }}</div>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $m->nama_mapel ?: '-' }}</td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $m->nama_kelas ?: 'Semua Kelas' }}</td>
                            <td class="py-3 px-4 text-center">
                                @if($m->file_path)
                                    <a href="{{ asset($m->file_path) }}" target="_blank" class="text-xs font-semibold text-brand-600 hover:underline">Unduh File</a>
                                @elseif($m->link_url)
                                    <a href="{{ $m->link_url }}" target="_blank" class="text-xs font-semibold text-brand-600 hover:underline">Buka Tautan</a>
                                @else
                                    <span class="text-gray-400 text-xs">Teks</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <form action="{{ route('gtk.materi.delete', $m->id) }}" method="POST" onsubmit="return confirm('Hapus materi ini?')">
                                    @csrf
                                    <button type="submit" class="p-1 text-error-600 cursor-pointer"><x-svg.trash class="size-4" /></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12"><x-common.empty-state title="Belum Ada Materi" description="Unggah bahan ajar atau tautan modul pembelajaran." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-lg rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Tambah Materi Belajar</h3>
            <form action="{{ route('gtk.materi.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul Materi *</label>
                    <input type="text" name="judul" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Mata Pelajaran</label>
                        <x-ui.searchable-select name="mata_pelajaran_id" :options="$mapelList->pluck('nama', 'id')->toArray()" placeholder="-- Pilih --" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kelas Target</label>
                        <x-ui.searchable-select name="kelas_id" :options="$kelasList->pluck('nama', 'id')->toArray()" placeholder="Semua Kelas" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautan Video / Modul (Opsional)</label>
                    <input type="url" name="link_url" placeholder="https://..." class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Berkas (PDF/DOC/PPT)</label>
                    <input type="file" name="file_materi" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-1.5" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Deskripsi</label>
                    <textarea name="deskripsi" rows="3" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
