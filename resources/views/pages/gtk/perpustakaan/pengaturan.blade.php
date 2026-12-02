@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Konfigurasi identitas perpustakaan, batas peminjaman, denda keterlambatan &amp; desain background kartu anggota.</p>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <form action="{{ url('gtk/perpustakaan/pengaturan/save') }}" method="POST" enctype="multipart/form-data"
          class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-6">
        @csrf

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div class="sm:col-span-2 lg:col-span-3">
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Nama Perpustakaan</label>
                <input type="text" name="nama_perpustakaan" value="{{ old('nama_perpustakaan', $cfg->nama_perpustakaan ?? '') }}"
                       class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Kepala Perpustakaan</label>
                <input type="text" name="kepala_perpustakaan" value="{{ old('kepala_perpustakaan', $cfg->kepala_perpustakaan ?? '') }}"
                       class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">NIP Kepala Perpustakaan</label>
                <input type="text" name="nip_kepala_perpustakaan" value="{{ old('nip_kepala_perpustakaan', $cfg->nip_kepala_perpustakaan ?? '') }}"
                       class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Maksimal Buku Dipinjam</label>
                <input type="number" name="maks_buku_pinjam" min="1" value="{{ old('maks_buku_pinjam', $cfg->maks_buku_pinjam ?? 3) }}"
                       class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Lama Pinjam Default (Hari)</label>
                <input type="number" name="lama_pinjam" min="1" value="{{ old('lama_pinjam', $cfg->lama_pinjam ?? 7) }}"
                       class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tarif Denda Per Hari (Rp)</label>
                <input type="number" name="denda_per_hari" min="0" value="{{ old('denda_per_hari', $cfg->denda_per_hari ?? 500) }}"
                       class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 border-t border-gray-100 pt-5 dark:border-gray-800">
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Background Kartu Depan (Opsional)</label>
                <input type="file" name="bg_kartu_depan" accept="image/*"
                       class="block w-full text-xs text-gray-500 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-600">
                @if(!empty($cfg->bg_kartu_depan))
                    <img src="{{ asset('uploads/kartu_perpustakaan/' . $cfg->bg_kartu_depan) }}" alt="BG Depan" class="mt-2 h-24 rounded-xl border object-cover">
                @endif
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Background Kartu Belakang (Opsional)</label>
                <input type="file" name="bg_kartu_belakang" accept="image/*"
                       class="block w-full text-xs text-gray-500 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-600">
                @if(!empty($cfg->bg_kartu_belakang))
                    <img src="{{ asset('uploads/kartu_perpustakaan/' . $cfg->bg_kartu_belakang) }}" alt="BG Belakang" class="mt-2 h-24 rounded-xl border object-cover">
                @endif
            </div>
        </div>

        <div class="flex justify-end pt-2 border-t border-gray-100 dark:border-gray-800">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                <x-svg.check class="size-4" />
                <span>Simpan Pengaturan</span>
            </button>
        </div>
    </form>
</div>
@endsection
