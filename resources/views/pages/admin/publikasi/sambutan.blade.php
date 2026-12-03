@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Sambutan Kepala Sekolah</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Kelola daftar sambutan resmi Kepala Sekolah yang tampil di beranda website.</p>
        </div>
        <a href="{{ route('admin.sambutan.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-xs transition hover:bg-brand-600">
            <x-svg.plus class="size-4" />
            <span>Tambah Sambutan</span>
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        {{-- Header & Search Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                    </svg>
                </span>
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Daftar Sambutan</h3>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ $sambutans->total() }}
                </span>
            </div>

            <form action="{{ route('admin.sambutan.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari nama atau jabatan..."
                        class="h-9 w-56 rounded-xl border border-gray-200 bg-white ps-3.5 pe-9 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 sm:w-64" />
                    <button type="submit" title="Cari"
                        class="absolute inset-y-0 end-0 flex items-center pe-3 text-gray-400 hover:text-brand-500 cursor-pointer">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 11 11Z" />
                        </svg>
                    </button>
                </div>
                @if(!empty($keyword))
                    <a href="{{ route('admin.sambutan.index') }}"
                        class="inline-flex h-9 items-center rounded-xl border border-gray-200 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-start text-sm">
                <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                    <tr>
                        <th class="w-14 px-5 py-3 text-center">No</th>
                        <th class="w-24 px-5 py-3 text-center">Foto</th>
                        <th class="px-5 py-3 text-start">Nama &amp; Jabatan</th>
                        <th class="w-32 px-5 py-3 text-center">Status</th>
                        <th class="w-32 px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($sambutans as $idx => $s)
                        @php
                            $isAktif = in_array(strtolower((string) ($s->status ?? '')), ['aktif', 'active', '1'], true);
                            $photoUrl = (!empty($s->photo) && $s->photo !== 'default.png')
                                ? upload_url($s->photo, 'sambutan')
                                : person_avatar(null, null, 'gtk');
                        @endphp
                        <tr class="transition hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400">
                                {{ $sambutans->firstItem() + $idx }}
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <img src="{{ $photoUrl }}" alt="{{ $s->name }}"
                                    onerror="this.onerror=null; this.src='{{ person_avatar(null, null, 'gtk') }}'"
                                    class="mx-auto size-12 rounded-full border-2 border-white object-cover shadow-theme-xs dark:border-gray-700"
                                    loading="lazy" />
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-col">
                                    <span class="font-semibold text-gray-800 dark:text-white/90">{{ $s->name }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $s->position }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($isAktif)
                                    <span class="inline-flex items-center rounded-full bg-success-50 px-3 py-1 text-xs font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-400">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                        Tidak Aktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.sambutan.edit', $s->id) }}" title="Edit Sambutan"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-warning-600 transition hover:border-warning-300 hover:bg-warning-50 dark:border-gray-700 dark:bg-gray-800 dark:text-warning-400 dark:hover:bg-warning-500/10">
                                        <x-svg.pencil class="size-4" />
                                    </a>
                                    <form action="{{ route('admin.sambutan.delete', $s->id) }}" method="POST" class="inline"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus sambutan ini?')">
                                        @csrf
                                        <button type="submit" title="Hapus Sambutan"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-error-600 transition hover:border-error-300 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-800 dark:text-error-400 dark:hover:bg-error-500/10 cursor-pointer">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                Data sambutan belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer & Pagination --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">
                @if($sambutans->total() > 0)
                    Menampilkan <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $sambutans->firstItem() }}</span>–<span class="font-semibold text-gray-700 dark:text-gray-200">{{ $sambutans->lastItem() }}</span> dari <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $sambutans->total() }}</span> data sambutan
                @else
                    Menampilkan 0 data sambutan
                @endif
            </div>
            <div>
                {{ $sambutans->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
