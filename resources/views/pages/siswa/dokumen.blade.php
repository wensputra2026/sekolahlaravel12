@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Dokumen resmi {{ $docType }} peserta didik {{ $school->nama_sekolah ?? 'SMA Negeri Benlutu' }}.</p>
        </div>
        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Cetak Dokumen</button>
    </div>

    <div class="w-full rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-5">
        <div class="text-center border-b border-gray-200 dark:border-gray-700 pb-4">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white uppercase">{{ $school->nama_sekolah ?? 'SMA NEGERI BENLUTU' }}</h3>
            <p class="text-xs text-gray-500">{{ $school->alamat ?? '' }} &bull; NPSN: {{ $school->npsn ?? '-' }}</p>
            <p class="mt-3 text-sm font-bold text-brand-600 uppercase">{{ $title }}</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm">
            <div><span class="text-gray-400">Nama Peserta Didik:</span> <strong class="block text-gray-900 dark:text-white">{{ $siswa->nama ?? '-' }}</strong></div>
            <div><span class="text-gray-400">NISN / NIPD:</span> <strong class="block font-mono text-gray-900 dark:text-white">{{ $siswa->nisn ?? '-' }} / {{ $siswa->nipd ?? '-' }}</strong></div>
            <div><span class="text-gray-400">Kelas:</span> <strong class="block text-gray-900 dark:text-white">{{ $kelas->nama ?? '-' }}</strong></div>
            <div><span class="text-gray-400">Status Peserta Didik:</span> <strong class="block text-success-600">{{ $siswa->status ?? 'Aktif' }}</strong></div>
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400 pt-2">
            Dokumen ini diterbitkan secara elektronik oleh sistem akademik sekolah. Untuk legalisasi basah, silakan hubungi bagian Tata Usaha sekolah.
        </p>
    </div>
</div>
@endsection
