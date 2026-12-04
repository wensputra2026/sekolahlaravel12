@extends('layouts.app')

@section('content')
<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('siswa.materi') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
            <svg class="size-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
            <span>Kembali ke Daftar Materi</span>
        </a>
        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($materi->file_path))
                <a href="{{ asset($materi->file_path) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition">
                    <x-svg.download class="size-4" />
                    <span>Unduh Lampiran</span>
                </a>
            @endif
            @if(!empty($materi->link_url))
                <a href="{{ $materi->link_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-xl bg-success-600 px-4 py-2 text-xs font-semibold text-white hover:bg-success-700 transition">
                    <x-svg.link class="size-4" />
                    <span>Buka Tautan Video / Modul</span>
                </a>
            @endif
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                {{ $materi->nama_mapel ?: 'Mata Pelajaran' }}
            </span>
            @if(!empty($materi->semester))
                <span class="rounded-full bg-warning-50 px-3 py-1 text-xs font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">
                    Semester {{ $materi->semester }}
                </span>
            @endif
            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                {{ $materi->nama_kelas ?: 'Semua Kelas' }}
            </span>
        </div>

        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">{{ $materi->judul }}</h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Oleh <strong>{{ $materi->nama_guru ?: 'Guru Mata Pelajaran' }}</strong>
                @if(!empty($materi->created_at))
                    &bull; {{ format_tanggal_indo($materi->created_at) }}
                @endif
            </p>
        </div>

        <hr class="border-gray-100 dark:border-gray-800">

        @if(trim(strip_tags((string) ($materi->deskripsi ?? ''))) !== '')
            @php
                $safeContent = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', (string) $materi->deskripsi);
                $safeContent = strip_tags((string) $safeContent, '<p><br><b><strong><i><em><u><s><sub><sup><ul><ol><li><h1><h2><h3><h4><h5><h6><a><img><table><thead><tbody><tfoot><tr><th><td><blockquote><pre><code><hr><span><div><iframe>');
            @endphp
            <div class="public-article-prose text-sm leading-relaxed text-gray-700 dark:text-gray-200 max-w-none">
                {!! $safeContent !!}
            </div>
        @else
            <p class="text-sm text-gray-500 dark:text-gray-400">Silakan unduh lampiran atau buka tautan modul pembelajaran melalui tombol di atas.</p>
        @endif
    </div>
</div>
@endsection
