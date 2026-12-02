@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Ekstrakurikuler Sekolah</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Kelola daftar kegiatan ekstrakurikuler beserta galeri fotonya.</p>
        </div>
        <a href="{{ route('admin.ekstrakurikuler.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-xs transition hover:bg-brand-600">
            <x-svg.plus class="size-4" />
            <span>Tambah Baru</span>
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        {{-- Header & Search --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                    </svg>
                </span>
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Daftar Ekstrakurikuler</h3>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ $ekskul->total() }}
                </span>
            </div>

            <form action="{{ route('admin.ekstrakurikuler.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari ekstrakurikuler..."
                        class="h-9 w-56 rounded-xl border border-gray-200 bg-white ps-3.5 pe-9 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 sm:w-64" />
                    <button type="submit" title="Cari"
                        class="absolute inset-y-0 end-0 flex items-center pe-3 text-gray-400 hover:text-brand-500 cursor-pointer">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 11 11Z" />
                        </svg>
                    </button>
                </div>
                @if(!empty($keyword))
                    <a href="{{ route('admin.ekstrakurikuler.index') }}"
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
                        <th class="w-24 px-5 py-3 text-center">Cover</th>
                        <th class="px-5 py-3 text-start">Nama &amp; Deskripsi</th>
                        <th class="w-32 px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($ekskul as $idx => $ex)
                        @php
                            $coverUrl = !empty($ex->cover_image)
                                ? upload_url($ex->cover_image, 'extracurricular')
                                : '';
                        @endphp
                        <tr class="transition hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400">
                                {{ $ekskul->firstItem() + $idx }}
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($coverUrl)
                                    <img src="{{ $coverUrl }}" alt="{{ $ex->name }}"
                                        class="mx-auto size-14 rounded-xl border border-gray-200 object-cover shadow-theme-xs dark:border-gray-700"
                                        loading="lazy" />
                                @else
                                    <div class="mx-auto flex size-14 items-center justify-center rounded-xl border border-dashed border-gray-200 bg-gray-50 text-[10px] text-gray-400 dark:border-gray-700 dark:bg-gray-800">
                                        No Img
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-gray-800 dark:text-white/90">{{ $ex->name }}</div>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                    {{ \Illuminate\Support\Str::limit(strip_tags((string) ($ex->description ?? '')), 120) ?: '-' }}
                                </p>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.ekstrakurikuler.edit', $ex->id) }}" title="Edit"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-warning-600 transition hover:border-warning-300 hover:bg-warning-50 dark:border-gray-700 dark:bg-gray-800 dark:text-warning-400 dark:hover:bg-warning-500/10">
                                        <x-svg.pencil class="size-4" />
                                    </a>
                                    <form action="{{ route('admin.ekstrakurikuler.delete', $ex->id) }}" method="POST" class="inline"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus ekstrakurikuler ini?')">
                                        @csrf
                                        <button type="submit" title="Hapus"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-error-600 transition hover:border-error-300 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-800 dark:text-error-400 dark:hover:bg-error-500/10 cursor-pointer">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                Data ekstrakurikuler belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer & Pagination --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">
                @if($ekskul->total() > 0)
                    Menampilkan <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $ekskul->firstItem() }}</span>–<span class="font-semibold text-gray-700 dark:text-gray-200">{{ $ekskul->lastItem() }}</span> dari <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $ekskul->total() }}</span> ekstrakurikuler
                @else
                    Menampilkan 0 ekstrakurikuler
                @endif
            </div>
            <div>
                {{ $ekskul->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
