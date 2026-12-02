@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Tipe Album: {{ $album->type }} &bull; {{ count($items) }} Item Media</p>
        </div>
        <a href="{{ strtolower($album->type ?? '') === 'video' ? route('admin.galeri.video') : route('admin.galeri.foto') }}"
            class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            Kembali ke Galeri
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-3">Tambah Item Media</h3>
        <form action="{{ route('admin.galeri.item.store', $album->id) }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul Item</label>
                <input type="text" name="title" placeholder="Keterangan foto/video" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Unggah File (Gambar/MP4)</label>
                <input type="file" name="file_upload" accept="image/*,video/mp4" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-1.5" />
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Atau URL YouTube / Gambar</label>
                <input type="text" name="file_url" placeholder="https://youtube.com/..." class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
            </div>
            <div>
                <button type="submit" class="h-10 w-full rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Tambah ke Album</button>
            </div>
        </form>
    </div>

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
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
        @forelse($items as $it)
            @php
                $rawUrl = trim((string) ($it->file_url ?? ''));
                $ytId = $extractYtId($rawUrl);
                $thumbUrl = $ytId
                    ? "https://img.youtube.com/vi/{$ytId}/hqdefault.jpg"
                    : (!empty($it->thumbnail) ? upload_url($it->thumbnail) : ($rawUrl ? upload_url($rawUrl) : null));
                $openUrl = $ytId
                    ? "https://www.youtube.com/watch?v={$ytId}"
                    : (str_starts_with($rawUrl, 'http') ? $rawUrl : ($rawUrl ? upload_url($rawUrl) : '#'));
            @endphp
            <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-theme-xs hover:shadow-theme-md transition dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between group">
                <div>
                    <a href="{{ $openUrl }}" target="_blank" class="relative block aspect-video bg-gray-100 dark:bg-gray-800 overflow-hidden">
                        @if($thumbUrl)
                            <img src="{{ $thumbUrl }}" alt="{{ $it->title ?: 'Media' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-xs text-gray-400">Tanpa Preview</div>
                        @endif
                        @if($ytId)
                            <span class="absolute inset-0 flex items-center justify-center bg-black/25 group-hover:bg-black/40 transition">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-error-600 text-white shadow-md">
                                    <svg class="size-5 ms-0.5 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                </span>
                            </span>
                            <span class="absolute top-2 end-2 rounded bg-black/75 px-2 py-0.5 text-[10px] font-bold text-white">YouTube</span>
                        @endif
                    </a>
                    <div class="p-3 pb-1">
                        <div class="text-xs font-semibold text-gray-800 dark:text-white line-clamp-2">{{ $it->title ?: 'Media #' . $it->id }}</div>
                        @if($ytId)
                            <div class="text-[11px] text-gray-400 truncate mt-0.5">{{ $rawUrl }}</div>
                        @endif
                    </div>
                </div>
                <div class="px-3 py-2.5 mt-2 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between">
                    <a href="{{ $openUrl }}" target="_blank" class="text-[11px] font-semibold text-brand-600 hover:underline">{{ $ytId ? 'Tonton' : 'Buka' }}</a>
                    <form action="{{ route('admin.galeri.item.delete', $it->id) }}" method="POST" onsubmit="return confirm('Hapus item ini?')">
                        @csrf
                        <button type="submit" class="text-[11px] font-semibold text-error-600 hover:underline cursor-pointer">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12"><x-common.empty-state title="Album Masih Kosong" description="Unggah foto atau tambahkan tautan video menggunakan form di atas." /></div>
        @endforelse
    </div>
</div>
@endsection
