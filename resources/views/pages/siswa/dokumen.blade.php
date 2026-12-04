@extends('layouts.app')

@section('content')
@php
    $isSkl = ($docType ?? '') === 'SKL';
    $hasPdf = $isSkl && ! empty($hasSklPdf) && ! empty($sklPdfUrl);
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Dokumen resmi {{ $docType }} peserta didik {{ $school->nama_sekolah ?? 'SMA Negeri Benlutu' }}.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($hasPdf)
                <a href="{{ $sklDownloadUrl }}"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-success-600 px-4 py-2 text-xs font-bold text-white hover:bg-success-700 shadow-theme-xs transition no-underline">
                    <x-svg.download class="size-4" />
                    <span>Unduh SKL (PDF)</span>
                </a>
                <a href="{{ $sklPdfUrl }}" target="_blank"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-bold text-white hover:bg-brand-600 shadow-theme-xs transition no-underline">
                    <x-svg.file class="size-4" />
                    <span>Buka / Cetak PDF</span>
                </a>
            @else
                <button type="button" onclick="window.print()"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                    <x-svg.printer class="size-4" />
                    <span>Cetak Dokumen</span>
                </button>
            @endif
        </div>
    </div>

    @if($hasPdf)
        <div class="rounded-2xl border border-success-200 bg-success-50/70 p-4 flex flex-wrap items-center justify-between gap-3 dark:border-success-500/30 dark:bg-success-500/10 print:hidden">
            <div class="min-w-0">
                <p class="text-xs sm:text-sm font-bold text-success-800 dark:text-success-300">
                    File SKL Resmi (e-Rapor) Tersedia
                </p>
                <p class="text-[11px] text-success-700/90 dark:text-success-300/80 mt-0.5 truncate">
                    {{ $siswa->nama ?? '-' }} &bull; NISN {{ $siswa->nisn ?? '-' }} &bull; {{ $kelas->nama ?? 'Kelas XII' }}
                    @if(!empty($sklOriginalName))
                        &bull; <span class="font-mono">{{ $sklOriginalName }}</span>
                    @endif
                </p>
            </div>
            <a href="{{ $sklDownloadUrl }}"
                class="shrink-0 inline-flex items-center gap-1.5 rounded-xl bg-success-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-success-700 transition no-underline">
                <x-svg.download class="size-3.5" />
                <span>Simpan PDF</span>
            </a>
        </div>

        <div class="w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
            <iframe src="{{ $sklPdfUrl }}#view=FitH"
                title="{{ $title }} - {{ $siswa->nama ?? '' }}"
                class="w-full h-[70vh] min-h-[520px] border-0 bg-gray-100 dark:bg-gray-950"></iframe>
            <div class="border-t border-gray-100 bg-gray-50/70 px-4 py-3 text-center text-xs text-gray-500 dark:border-gray-800 dark:bg-gray-900/60 dark:text-gray-400">
                Jika pratinjau PDF tidak tampil penuh di layar HP/APK, gunakan tombol
                <a href="{{ $sklDownloadUrl }}" class="font-bold text-brand-600 hover:underline dark:text-brand-400">Unduh SKL (PDF)</a>
                atau
                <a href="{{ $sklPdfUrl }}" target="_blank" class="font-bold text-brand-600 hover:underline dark:text-brand-400">Buka di Tab Baru</a>.
            </div>
        </div>
    @else
        @if($isSkl)
            <div class="rounded-2xl border border-warning-200 bg-warning-50/70 p-4 text-xs text-warning-900 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-200 print:hidden">
                <p class="font-bold">File SKL PDF dari e-Rapor Belum Diunggah</p>
                <p class="mt-0.5">Admin / Tata Usaha belum mengunggah file SKL PDF dari e-Rapor untuk data Anda. Sementara waktu Anda dapat melihat ringkasan dokumen digital di bawah ini atau menghubungi Tata Usaha sekolah.</p>
            </div>
        @endif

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
    @endif
</div>
@endsection
