@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Daftar dokumen KOSP/KTSP dan program kerja kurikulum untuk validasi pimpinan.</p>
        </div>
        <form method="GET" class="flex items-center gap-2">
            <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari dokumen / program..." class="h-9 rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
            <button type="submit" class="h-9 rounded-lg bg-brand-500 px-3.5 text-xs font-semibold text-white hover:bg-brand-600">Cari</button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Dokumen KOSP / KTSP</h3>
                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">{{ count($dokumen) }}</span>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($dokumen as $d)
                    <div class="p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-semibold text-sm text-gray-800 dark:text-white truncate">{{ $d->nama_dokumen }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $d->kategori ?: 'Kurikulum' }}</div>
                        </div>
                        @if(!empty($d->file_path))
                            <a href="{{ asset($d->file_path) }}" target="_blank" class="rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-400 whitespace-nowrap">Buka Berkas</a>
                        @endif
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-gray-400">Belum ada dokumen KOSP/KTSP.</div>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Program Kerja Kurikulum</h3>
                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">{{ count($program) }}</span>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($program as $pr)
                    <div class="p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-semibold text-sm text-gray-800 dark:text-white truncate">{{ $pr->nama_program }}</div>
                            @php
                                $stRaw = strtolower(trim((string) ($pr->status ?? '')));
                                $stLabel = in_array($stRaw, ['approved', 'disetujui'], true) ? 'Disetujui' : (in_array($stRaw, ['rejected', 'ditolak'], true) ? 'Ditolak' : 'Menunggu');
                            @endphp
                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $pr->kategori ?: '-' }} &bull; <span class="font-semibold">{{ $stLabel }}</span></div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <form method="POST" action="{{ url('gtk/kepala-sekolah/validasi-dokumen/program/' . $pr->id) }}">
                                @csrf
                                <input type="hidden" name="status" value="Approved">
                                <button type="submit" class="rounded-lg bg-success-50 px-2.5 py-1 text-xs font-semibold text-success-700 hover:bg-success-100 dark:bg-success-500/15 dark:text-success-400">Setujui</button>
                            </form>
                            <form method="POST" action="{{ url('gtk/kepala-sekolah/validasi-dokumen/program/' . $pr->id) }}">
                                @csrf
                                <input type="hidden" name="status" value="Rejected">
                                <button type="submit" class="rounded-lg bg-error-50 px-2.5 py-1 text-xs font-semibold text-error-700 hover:bg-error-100 dark:bg-error-500/15 dark:text-error-400">Tolak</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-gray-400">Belum ada program kerja kurikulum.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
