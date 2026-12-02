@extends('layouts.app')

@section('content')
@php
    $baseUrl = url('admin/' . ($type === 'halaman' ? 'halaman' : 'post'));
    $publicPrefix = $type === 'halaman' ? 'halaman/' : 'post/';
@endphp
<div class="space-y-6">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Daftar {{ strtolower($title) }} resmi website sekolah ({{ number_format($posts->total()) }} konten).
            </p>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
        <div class="flex items-center justify-between rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300" role="alert">
            <div class="flex items-center gap-3">
                <span class="flex size-8 items-center justify-center rounded-lg bg-success-500 text-white shrink-0">
                    <x-svg.check class="size-4" />
                </span>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-success-600 hover:text-success-800 dark:text-success-400 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>
    @endif

    <!-- Data Table Container -->
    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

        <!-- Top Table Controls -->
        <div class="flex flex-col gap-3 px-4 py-4 lg:flex-row lg:items-center lg:justify-between sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <form action="{{ $baseUrl }}" method="GET" class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
                <select name="per_page" onchange="this.form.submit()" title="Jumlah baris"
                    class="h-9 rounded-xl border border-gray-200 bg-gray-50/60 px-2.5 text-xs font-semibold text-gray-700 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    @foreach(['10' => '10', '25' => '25', '50' => '50', '100' => '100', 'all' => 'Semua'] as $pk => $pl)
                        <option value="{{ $pk }}" {{ (string) ($perPage ?? '10') === (string) $pk ? 'selected' : '' }}>{{ $pl }}</option>
                    @endforeach
                </select>

                <select name="status" onchange="this.form.submit()"
                    class="h-9 rounded-xl border border-gray-200 bg-gray-50/60 px-3 text-xs font-medium text-gray-700 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">Semua Status</option>
                    @foreach(['Publish' => 'Published', 'Pending' => 'Pending', 'Draft' => 'Draft'] as $sk => $sl)
                        <option value="{{ $sk }}" {{ ($status ?? '') === $sk ? 'selected' : '' }}>{{ $sl }}</option>
                    @endforeach
                </select>

                <div class="relative flex-1 sm:flex-none sm:w-64">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari judul tulisan..."
                        class="h-9 w-full rounded-xl border border-gray-200 bg-gray-50/60 ps-9 pe-3 text-xs text-gray-800 placeholder-gray-400 transition focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    <span class="absolute inset-y-0 start-0 flex items-center ps-3 text-gray-400">
                        <x-svg.search class="size-3.5" />
                    </span>
                </div>

                <button type="submit" class="h-9 rounded-xl bg-gray-100 px-3.5 text-xs font-semibold text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 transition cursor-pointer">
                    Cari
                </button>

                @if(($keyword ?? null) || ($status ?? null))
                    <a href="{{ $baseUrl }}" class="h-9 inline-flex items-center px-2.5 text-xs font-semibold text-gray-500 hover:text-gray-800 dark:text-gray-400">
                        Reset
                    </a>
                @endif
            </form>

            <a href="{{ $type === 'halaman' ? route('admin.halaman.create') : route('admin.post.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition shrink-0">
                <x-svg.plus class="size-4" />
                <span>{{ $type === 'halaman' ? 'Tambah Halaman' : 'Tambah Tulisan' }}</span>
            </a>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/30 dark:text-gray-400">
                        <th class="py-3.5 px-3 text-center w-12">No</th>
                        <th class="py-3.5 px-3 text-center w-20">Thumbnail</th>
                        <th class="py-3.5 px-4 text-start">Judul</th>
                        <th class="py-3.5 px-4 text-start w-40">Kategori</th>
                        <th class="py-3.5 px-4 text-start w-32">Penulis</th>
                        <th class="py-3.5 px-3 text-center w-28">Status</th>
                        <th class="py-3.5 px-4 text-center w-36">Tanggal</th>
                        <th class="py-3.5 px-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($posts as $idx => $p)
                        @php
                            $thumbUrl = !empty($p->thumbnail) ? upload_url($p->thumbnail) : null;
                            $stLower = strtolower((string) ($p->status ?? ''));
                            $isPub = in_array($stLower, ['publish', 'published', 'aktif', 'active'], true);
                            $isPending = in_array($stLower, ['pending', 'menunggu'], true);
                            $pubTs = (!empty($p->published_at) && $p->published_at !== '0000-00-00 00:00:00') ? strtotime($p->published_at) : null;
                        @endphp
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition">
                            <td class="py-3 px-3 text-center text-gray-400 font-medium">
                                {{ $posts->firstItem() + $idx }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                <div class="mx-auto h-13 w-16 rounded-xl overflow-hidden border border-gray-200 bg-gray-100 dark:border-gray-700 dark:bg-gray-800 flex items-center justify-center shadow-theme-xs">
                                    @if($thumbUrl)
                                        <img src="{{ $thumbUrl }}" alt="{{ $p->title }}" class="h-full w-full object-cover" loading="lazy">
                                    @else
                                        <svg class="size-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4 max-w-xs sm:max-w-sm">
                                <a href="{{ url($publicPrefix . $p->slug) }}" target="_blank"
                                    class="inline-flex items-start gap-1.5 font-semibold text-gray-800 hover:text-brand-600 dark:text-white dark:hover:text-brand-400 transition leading-snug">
                                    <span class="line-clamp-2">{{ $p->title }}</span>
                                    <svg class="size-3.5 mt-0.5 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                                <div class="mt-0.5 flex items-center gap-2 text-[11px] text-gray-400">
                                    <span class="font-mono truncate max-w-[220px]">/{{ $p->slug }}</span>
                                    @if(!empty($p->views))
                                        <span>&bull; {{ number_format($p->views) }}x dilihat</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                @if(!empty($p->category_name))
                                    <span class="inline-flex items-center rounded-md border border-gray-200 bg-gray-50 px-2 py-0.5 text-[11px] font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        {{ $p->category_name }}
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                                <div class="text-[11px] text-gray-400 mt-1 capitalize">{{ $p->type ?: 'Post' }}</div>
                            </td>
                            <td class="py-3 px-4 text-xs text-gray-600 dark:text-gray-300">
                                {{ $p->author_name ?: 'Admin' }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($isPub)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-success-50 px-2.5 py-0.5 text-[11px] font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-400">
                                        <span class="size-1.5 rounded-full bg-success-500"></span>
                                        Published
                                    </span>
                                @elseif($isPending)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-warning-50 px-2.5 py-0.5 text-[11px] font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-400">
                                        <span class="size-1.5 rounded-full bg-warning-500"></span>
                                        Pending
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                        <span class="size-1.5 rounded-full bg-gray-400"></span>
                                        Draft
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if($pubTs)
                                    <div class="text-xs font-semibold text-gray-700 dark:text-gray-200">{{ format_tanggal_indo($p->published_at) }}</div>
                                    <div class="text-[11px] text-gray-400 font-mono">{{ date('H:i', $pubTs) }}</div>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route('admin.post.edit', $p->id) }}" class="flex size-8 items-center justify-center rounded-lg bg-warning-50 text-warning-600 hover:bg-warning-100 dark:bg-warning-500/15 dark:text-warning-400 transition" title="Edit">
                                        <x-svg.edit class="size-4" />
                                    </a>
                                    <form action="{{ url('admin/post/delete/' . $p->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus tulisan ini?')">
                                        @csrf
                                        <button type="submit" class="flex size-8 items-center justify-center rounded-lg bg-error-50 text-error-600 hover:bg-error-100 dark:bg-error-500/15 dark:text-error-400 transition cursor-pointer" title="Hapus">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12">
                                <x-common.empty-state
                                    title="Belum Ada Konten"
                                    description="Belum ada tulisan atau halaman yang sesuai filter."
                                    icon="file"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($posts->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">
                {{ $posts->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
