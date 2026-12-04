@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kumpulan bahan ajar, modul PDF, bacaan, dan tautan belajar dari guru mata pelajaran.</p>
        </div>
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <select name="semester" onchange="this.form.submit()" class="h-9 rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Semester</option>
                <option value="Ganjil" {{ request('semester') === 'Ganjil' ? 'selected' : '' }}>Semester Ganjil</option>
                <option value="Genap" {{ request('semester') === 'Genap' ? 'selected' : '' }}>Semester Genap</option>
            </select>
            <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Cari judul materi / mapel..." class="h-9 rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            <button type="submit" class="h-9 rounded-lg bg-brand-500 px-3.5 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Cari</button>
        </form>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($materi as $m)
            @php
                $plainDesc = trim(strip_tags((string) ($m->deskripsi ?? '')));
            @endphp
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="inline-block rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">{{ $m->nama_mapel ?: 'Umum' }}</span>
                        @if(!empty($m->semester))
                            <span class="inline-block rounded-full bg-warning-50 px-2.5 py-0.5 text-[11px] font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">Semester {{ $m->semester }}</span>
                        @endif
                    </div>
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white mt-2">{{ $m->judul }}</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Guru: {{ $m->nama_guru ?: '-' }}</p>
                    @if($plainDesc !== '')
                        <p class="text-xs text-gray-600 dark:text-gray-300 mt-2 line-clamp-2">{{ Str::limit($plainDesc, 140) }}</p>
                    @endif
                </div>
                <div class="flex items-center justify-between pt-3 border-t border-gray-100 dark:border-gray-800">
                    <span class="text-[11px] text-gray-400">{{ $m->created_at ? format_tanggal_indo($m->created_at) : '' }}</span>
                    <a href="{{ route('siswa.materi.akses', $m->id) }}" class="rounded-lg bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-600 transition">Buka Materi</a>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-gray-200 bg-white p-12 dark:border-gray-800 dark:bg-white/[0.03]">
                <x-common.empty-state title="Belum Ada Materi" description="Belum ada materi belajar yang dipublikasikan untuk kelas Anda." />
            </div>
        @endforelse
    </div>
    @if($materi->hasPages())<div>{{ $materi->links() }}</div>@endif
</div>
@endsection
