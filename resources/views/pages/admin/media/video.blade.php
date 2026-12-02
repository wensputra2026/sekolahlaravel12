@extends('layouts.app')

@section('content')
@php
    $extractYtId = function (?string $url): ?string {
        if (!$url) return null;
        $clean = preg_replace('/\s+/', '', $url);
        if (function_exists('getYouTubeId')) {
            $id = getYouTubeId($clean);
            if ($id) return $id;
        }
        if (preg_match('/(?:youtube\.com\/(?:watch\?.*v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $clean, $m)) {
            return $m[1];
        }
        return null;
    };
    $targetAlbumId = request('album_id') ?: ($defaultAlbumId ?? null);
@endphp

<div class="space-y-6" x-data="{ addModal: false, albumModal: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Galeri Video Dokumentasi</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Menampilkan seluruh koleksi video dokumentasi sekolah ({{ $videoItems->total() }} Video).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="albumModal = true" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 transition cursor-pointer">
                <span>+ Album Baru</span>
            </button>
            @if($targetAlbumId)
                <button type="button" @click="addModal = true" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                    <x-svg.plus class="size-4" />
                    <span>Tambah Video</span>
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <form method="GET" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-wrap items-center gap-3">
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Cari judul video atau URL YouTube..." class="h-9 flex-1 min-w-[200px] rounded-xl border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
        @if(($videoAlbums ?? collect())->count() > 1)
            <select name="album_id" onchange="this.form.submit()" class="h-9 rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Album Video</option>
                @foreach($videoAlbums as $va)
                    <option value="{{ $va->id }}" {{ (string) request('album_id') === (string) $va->id ? 'selected' : '' }}>{{ $va->name }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="h-9 rounded-xl bg-brand-500 px-4 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">Cari</button>
        @if(request()->hasAny(['keyword', 'album_id']))
            <a href="{{ route('admin.galeri.video') }}" class="h-9 inline-flex items-center rounded-xl border border-gray-300 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Reset</a>
        @endif
    </form>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
        @forelse($videoItems as $it)
            @php
                $rawUrl = trim((string) ($it->file_url ?? ''));
                $ytId = $extractYtId($rawUrl);
                $thumbUrl = $ytId
                    ? "https://img.youtube.com/vi/{$ytId}/hqdefault.jpg"
                    : (!empty($it->thumbnail) ? upload_url($it->thumbnail) : null);
                $openUrl = $ytId
                    ? "https://www.youtube.com/watch?v={$ytId}"
                    : (str_starts_with($rawUrl, 'http') ? $rawUrl : ($rawUrl ? upload_url($rawUrl) : '#'));
            @endphp
            <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-theme-xs hover:shadow-theme-md transition dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between group">
                <div>
                    <a href="{{ $openUrl }}" target="_blank" class="relative block aspect-video bg-gray-900 overflow-hidden">
                        @if($thumbUrl)
                            <img src="{{ $thumbUrl }}" alt="{{ $it->title ?: 'Video' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-xs text-gray-400">Video Dokumentasi</div>
                        @endif
                        <span class="absolute inset-0 flex items-center justify-center bg-black/25 group-hover:bg-black/40 transition">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-error-600 text-white shadow-md">
                                <svg class="size-5 ms-0.5 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            </span>
                        </span>
                        @if($ytId)
                            <span class="absolute top-2 end-2 rounded bg-black/75 px-2 py-0.5 text-[10px] font-bold text-white">YouTube</span>
                        @endif
                    </a>
                    <div class="p-3.5 pb-1">
                        <div class="text-xs font-bold text-gray-800 dark:text-white line-clamp-2">{{ $it->title ?: 'Video #' . $it->id }}</div>
                        <div class="text-[11px] text-gray-400 truncate mt-0.5">{{ $rawUrl }}</div>
                    </div>
                </div>
                <div class="px-3.5 py-2.5 mt-2 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between">
                    <a href="{{ $openUrl }}" target="_blank" class="text-xs font-semibold text-brand-600 hover:underline">Tonton</a>
                    <form action="{{ route('admin.galeri.item.delete', $it->id) }}" method="POST" onsubmit="return confirm('Hapus video ini?')">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-error-600 hover:underline cursor-pointer">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12"><x-common.empty-state title="Belum Ada Video" description="Belum ada video dokumentasi yang ditambahkan." icon="video" /></div>
        @endforelse
    </div>

    @if($videoItems->hasPages())
        <div>{{ $videoItems->links() }}</div>
    @endif

    @if($targetAlbumId)
        <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
                <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Tambah Video ke Galeri</h3>
                <form action="{{ route('admin.galeri.item.store', $targetAlbumId) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul Video *</label>
                        <input type="text" name="title" required placeholder="Judul dokumentasi video" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">URL YouTube</label>
                        <input type="text" name="file_url" placeholder="https://www.youtube.com/watch?v=..." class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Atau Unggah File MP4</label>
                        <input type="file" name="file_upload" accept="video/mp4" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2" />
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Video</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div x-cloak x-show="albumModal" @keydown.escape.window="albumModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="albumModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Buat Album Video Baru</h3>
            <form action="{{ route('admin.galeri.album.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="type" value="Video">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nama Album Video *</label>
                    <input type="text" name="name" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Deskripsi</label>
                    <textarea name="description" rows="2" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="albumModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
