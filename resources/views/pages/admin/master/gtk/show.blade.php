@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl dark:text-white">
                Profil GTK: {{ $gtk->nama }}
            </h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm dark:text-gray-400">
                Detail biodata dan rekam informasi tenaga pendidik / kependidikan sekolah.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.master.gtk.index') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 transition">
                <span>&larr; Kembali</span>
            </a>
            <a href="{{ route('admin.master.gtk.edit', $gtk->id) }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-brand-500 hover:bg-brand-600 text-white shadow-theme-xs transition">
                <x-svg.edit class="size-4" />
                <span>Edit Profil</span>
            </a>
        </div>
    </div>

    <!-- Main Profile Card -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Left Profile Badge -->
        <div class="lg:col-span-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 text-center flex flex-col items-center">
            <div class="relative size-32 rounded-2xl overflow-hidden bg-slate-100 ring-4 ring-slate-100 dark:ring-gray-800 shadow-md mb-4 flex items-center justify-center">
                @if($gtk->foto && file_exists(public_path('uploads/gtk/' . $gtk->foto)))
                    <img src="{{ asset('uploads/gtk/' . $gtk->foto) }}" alt="{{ $gtk->nama }}" class="size-full object-cover">
                @else
                    <span class="text-3xl font-extrabold text-brand-600 dark:text-brand-400">{{ strtoupper(substr($gtk->nama, 0, 2)) }}</span>
                @endif
            </div>

            <h3 class="text-base font-bold text-gray-900 dark:text-white">{{ $gtk->nama }}</h3>
            <p class="text-xs text-brand-600 dark:text-brand-400 font-semibold mt-0.5">{{ $gtk->jenis_ptk ?? 'Guru' }}</p>
            <p class="text-xs text-gray-400 mt-1 font-mono">NIP: {{ $gtk->nip ?: '-' }}</p>

            <div class="w-full mt-6 pt-6 border-t border-gray-100 dark:border-gray-800 text-start space-y-3 text-xs">
                <div class="flex justify-between">
                    <span class="text-gray-400">Status Pegawai:</span>
                    <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $gtk->status_kepegawaian ?? '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">NUPTK:</span>
                    <span class="font-mono text-gray-700 dark:text-gray-300">{{ $gtk->nuptk ?? '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Jenis Kelamin:</span>
                    <span class="font-medium text-gray-700 dark:text-gray-300">{{ $gtk->jk === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Agama:</span>
                    <span class="font-medium text-gray-700 dark:text-gray-300">{{ $gtk->agama ?? '-' }}</span>
                </div>
            </div>
        </div>

        <!-- Right Profile Details -->
        <div class="lg:col-span-8 rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
            <h3 class="text-base font-bold text-gray-900 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-5">
                Rincian Informasi GTK
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs sm:text-sm">
                <div>
                    <span class="block text-gray-400 text-xs mb-1">Tempat &amp; Tanggal Lahir</span>
                    <span class="font-semibold text-gray-800 dark:text-white">
                        {{ $gtk->tempat_lahir ?? '-' }}, {{ $gtk->tanggal_lahir ? format_tanggal_indo($gtk->tanggal_lahir) : '-' }}
                    </span>
                </div>
                <div>
                    <span class="block text-gray-400 text-xs mb-1">Tugas Tambahan / Jabatan</span>
                    <span class="font-semibold text-gray-800 dark:text-white">
                        {{ $gtk->tugas_tambahan ?: ($gtk->jabatan ?? 'Guru Mata Pelajaran') }}
                    </span>
                </div>
                <div>
                    <span class="block text-gray-400 text-xs mb-1">No. Handphone / WhatsApp</span>
                    <span class="font-semibold text-gray-800 dark:text-white">
                        {{ $gtk->hp ?: ($gtk->telepon ?: '-') }}
                    </span>
                </div>
                <div>
                    <span class="block text-gray-400 text-xs mb-1">Email Resmi</span>
                    <span class="font-semibold text-gray-800 dark:text-white">
                        {{ $gtk->email ?: '-' }}
                    </span>
                </div>
                <div class="sm:col-span-2">
                    <span class="block text-gray-400 text-xs mb-1">Alamat Domisili</span>
                    <span class="font-semibold text-gray-800 dark:text-white">
                        {{ $gtk->alamat_jalan ?: 'Belum diisi' }}
                    </span>
                </div>
                <div>
                    <span class="block text-gray-400 text-xs mb-1">Pangkat / Golongan</span>
                    <span class="font-semibold text-gray-800 dark:text-white">
                        {{ $gtk->pangkat_golongan ?: '-' }}
                    </span>
                </div>
                <div>
                    <span class="block text-gray-400 text-xs mb-1">Pendidikan Terakhir</span>
                    <span class="font-semibold text-gray-800 dark:text-white">
                        {{ $gtk->jenjang_pendidikan ?: ($gtk->gelar_akademik ?: '-') }}
                    </span>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
