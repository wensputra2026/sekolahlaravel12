@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addModal: {{ $errors->any() && old('_form_mode') === 'add' ? 'true' : 'false' }},
    addMediaType: @js(old('media_type', 'image')),
    editModal: false,
    editId: null,
    editMediaType: 'image',
    editTitle: '',
    editDesc: '',
    editLink: '',
    editVideoUrl: '',
    editHasVideoFile: false,
    editHasImage: false,
    editOrder: 1,
    editStatus: 'Active',
    previewType: '',
    previewSrc: '',
    previewTitle: '',
    openPreview(type, src, title) {
        if (!src) return;
        this.previewType = type;
        this.previewSrc = src;
        this.previewTitle = title || 'Preview Slider';
    },
    closePreview() {
        this.previewType = '';
        this.previewSrc = '';
        this.previewTitle = '';
    },
    startEdit(s) {
        this.editId = s.id;
        this.editMediaType = s.media_type || 'image';
        this.editTitle = s.title || '';
        this.editDesc = s.description || '';
        this.editLink = s.link || '';
        this.editVideoUrl = s.video_url || '';
        this.editHasVideoFile = Boolean(s.video_file);
        this.editHasImage = Boolean(s.image);
        this.editOrder = s.order_index ?? 1;
        this.editStatus = (s.status === 'Inactive') ? 'Inactive' : 'Active';
        this.editModal = true;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Slider &amp; Banner Beranda</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola hero slider beranda website sekolah dalam format Gambar, Video YouTube, atau Upload Video MP4/WebM ({{ count($sliders) }} Slide).</p>
        </div>
        <button type="button" @click="addMediaType = 'image'; addModal = true" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Slider</span>
        </button>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <p class="font-semibold mb-1">Gagal menyimpan slider:</p>
            <ul class="list-disc ps-5 space-y-0.5 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse($sliders as $s)
            @php
                $rawType = strtolower(trim((string) ($s->media_type ?? '')));
                if (! in_array($rawType, ['image', 'youtube', 'video'], true)) {
                    if (! empty($s->video_file)) {
                        $rawType = 'video';
                    } elseif (! empty($s->video_url)) {
                        $rawType = 'youtube';
                    } else {
                        $rawType = 'image';
                    }
                }
                $imgSrc = ! empty($s->image) ? upload_url($s->image) : null;
                $videoSrc = ! empty($s->video_file) ? upload_url($s->video_file) : null;
                $ytId = ($rawType === 'youtube' && ! empty($s->video_url)) ? getYouTubeId($s->video_url) : '';
                $ytThumb = $ytId !== '' ? "https://i.ytimg.com/vi/{$ytId}/hqdefault.jpg" : null;
                $ytEmbed = $ytId !== '' ? "https://www.youtube-nocookie.com/embed/{$ytId}?autoplay=1&rel=0" : null;

                $previewType = $rawType;
                $previewUrl = $rawType === 'youtube'
                    ? $ytEmbed
                    : ($rawType === 'video' ? $videoSrc : $imgSrc);
                $cardTitle = $s->title ?: ('Slide #' . $s->order_index);
            @endphp
            <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-theme-xs hover:shadow-theme-md transition dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between group">
                <div>
                    <div class="relative aspect-video bg-gray-900 overflow-hidden cursor-pointer"
                         @if($previewUrl) @click="openPreview(@js($previewType), @js($previewUrl), @js($cardTitle))" @endif>
                        @if($rawType === 'video' && $videoSrc)
                            <video src="{{ $videoSrc }}" @if($imgSrc) poster="{{ $imgSrc }}" @endif muted playsinline preload="metadata" class="w-full h-full object-cover"></video>
                            <div class="absolute inset-0 bg-black/30 flex items-center justify-center">
                                <span class="inline-flex items-center justify-center size-12 rounded-full bg-black/65 text-white ring-2 ring-white/40 group-hover:scale-110 transition-transform">
                                    <svg class="size-5 ms-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                </span>
                            </div>
                        @elseif($rawType === 'youtube' && ($imgSrc || $ytThumb))
                            <img src="{{ $imgSrc ?: $ytThumb }}" alt="{{ $cardTitle }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                            <div class="absolute inset-0 bg-black/30 flex items-center justify-center">
                                <span class="inline-flex items-center justify-center size-12 rounded-full bg-error-600/90 text-white shadow-lg ring-2 ring-white/40 group-hover:scale-110 transition-transform">
                                    <svg class="size-5 ms-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                </span>
                            </div>
                        @elseif($imgSrc)
                            <img src="{{ $imgSrc }}" alt="{{ $cardTitle }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                            <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                <span class="rounded-full bg-black/65 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur-xs">Klik untuk perbesar</span>
                            </div>
                        @else
                            <div class="w-full h-full flex items-center justify-center text-xs text-gray-400">Belum ada media</div>
                        @endif

                        <div class="absolute top-3 start-3 flex items-center gap-1.5">
                            <span class="rounded-full bg-black/75 px-2.5 py-0.5 text-[11px] font-bold text-white backdrop-blur-xs">
                                Slide #{{ $s->order_index }}
                            </span>
                            @if($rawType === 'youtube')
                                <span class="rounded-full bg-error-600/90 px-2 py-0.5 text-[10px] font-bold text-white">YouTube</span>
                            @elseif($rawType === 'video')
                                <span class="rounded-full bg-brand-600/90 px-2 py-0.5 text-[10px] font-bold text-white">Video</span>
                            @else
                                <span class="rounded-full bg-gray-800/80 px-2 py-0.5 text-[10px] font-bold text-white">Gambar</span>
                            @endif
                        </div>

                        <span class="absolute top-3 end-3 rounded-full {{ ($s->status ?? 'Active') === 'Inactive' ? 'bg-gray-600/90' : 'bg-success-500/90' }} px-2.5 py-0.5 text-[10px] font-bold text-white">
                            {{ $s->status ?? 'Active' }}
                        </span>
                    </div>

                    @if(!empty($s->title) || !empty($s->description))
                        <div class="px-4 pt-3.5 pb-1">
                            @if(!empty($s->title))
                                <h3 class="text-sm font-bold text-gray-800 dark:text-white line-clamp-1">{{ $s->title }}</h3>
                            @endif
                            @if(!empty($s->description))
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-2">{{ $s->description }}</p>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="px-4 py-3 mt-2 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                    @if($previewUrl)
                        <button type="button" @click="openPreview(@js($previewType), @js($previewUrl), @js($cardTitle))"
                            class="text-xs font-semibold text-brand-600 hover:underline cursor-pointer">
                            {{ $rawType === 'image' ? 'Lihat Banner' : 'Putar Preview' }}
                        </button>
                    @else
                        <span class="text-xs text-gray-400">Tanpa media</span>
                    @endif

                    <div class="flex items-center gap-3">
                        <button type="button"
                            @click="startEdit(@js([
                                'id' => $s->id,
                                'media_type' => $rawType,
                                'title' => $s->title,
                                'description' => $s->description,
                                'link' => $s->link,
                                'video_url' => $s->video_url ?? '',
                                'video_file' => $s->video_file ?? '',
                                'image' => $s->image ?? '',
                                'order_index' => $s->order_index,
                                'status' => $s->status ?? 'Active',
                            ]))"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-warning-600 hover:text-warning-700 cursor-pointer">
                            <x-svg.pencil class="size-3.5" />
                            <span>Edit</span>
                        </button>
                        <form action="{{ route('admin.slider.delete', $s->id) }}" method="POST" onsubmit="return confirm('Hapus slider ini?')">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1 text-xs font-semibold text-error-600 hover:text-error-800 cursor-pointer">
                                <x-svg.trash class="size-3.5" />
                                <span>Hapus</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-gray-200 bg-white py-12 dark:border-gray-800 dark:bg-white/[0.03]">
                <x-common.empty-state title="Belum Ada Slider" description="Klik Tambah Slider untuk mengunggah banner gambar, video YouTube, atau video MP4/WebM." />
            </div>
        @endforelse
    </div>

    <!-- Modal Tambah Slider -->
    <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-lg max-h-[90vh] overflow-y-auto custom-scrollbar rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Tambah Slider Baru</h3>
            <form action="{{ route('admin.slider.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="_form_mode" value="add">
                <input type="hidden" name="media_type" :value="addMediaType">

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">Jenis Media Slider</label>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" @click="addMediaType = 'image'"
                            :class="addMediaType === 'image' ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5'"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold transition cursor-pointer text-center">
                            Gambar
                        </button>
                        <button type="button" @click="addMediaType = 'youtube'"
                            :class="addMediaType === 'youtube' ? 'border-error-500 bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300' : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5'"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold transition cursor-pointer text-center">
                            YouTube
                        </button>
                        <button type="button" @click="addMediaType = 'video'"
                            :class="addMediaType === 'video' ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5'"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold transition cursor-pointer text-center">
                            Upload Video
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul Banner (Opsional)</label>
                    <input type="text" name="title" value="{{ old('title') }}" placeholder="Kosongkan jika ingin tampil penuh tanpa teks" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>

                <div x-show="addMediaType === 'youtube'" x-cloak>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautan Video YouTube *</label>
                    <input type="url" name="video_url" value="{{ old('video_url') }}" :required="addMediaType === 'youtube'" placeholder="https://www.youtube.com/watch?v=... atau https://youtu.be/..." class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Mendukung link YouTube reguler, youtu.be, YouTube Shorts, maupun YouTube Live. Video otomatis diputar tanpa suara di background dan tersedia tombol putar dengan suara.</p>
                </div>

                <div x-show="addMediaType === 'video'" x-cloak>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">File Video (MP4 / WebM / OGG / MOV) *</label>
                    <input type="file" name="video_file" accept="video/mp4,video/webm,video/ogg,video/quicktime,.mp4,.webm,.ogg,.mov" :required="addMediaType === 'video'" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2 dark:text-gray-200" />
                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Disarankan format MP4 (H.264) rasio 16:9, ukuran maksimal 50 MB agar ringan saat dimuat pengunjung.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                        <span x-show="addMediaType === 'image'">Gambar Banner *</span>
                        <span x-show="addMediaType !== 'image'" x-cloak>Poster / Thumbnail Cadangan (Opsional)</span>
                    </label>
                    <input type="file" name="image" accept="image/*" :required="addMediaType === 'image'" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2 dark:text-gray-200" />
                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400" x-show="addMediaType !== 'image'" x-cloak>Ditampilkan sementara saat video dimuat (opsional, YouTube otomatis memakai thumbnail bawaan jika dikosongkan).</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Deskripsi (Opsional)</label>
                    <textarea name="description" rows="2" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('description') }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautan (Opsional)</label>
                        <input type="text" name="link" value="{{ old('link') }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Urutan</label>
                        <input type="number" name="order_index" value="{{ old('order_index', count($sliders) + 1) }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 dark:text-gray-200 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Slider -->
    <div x-cloak x-show="editModal" @keydown.escape.window="editModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative w-full max-w-lg max-h-[90vh] overflow-y-auto custom-scrollbar rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Edit Slider</h3>
            <form :action="'{{ url('/admin/slider/update') }}/' + editId" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="media_type" :value="editMediaType">

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">Jenis Media Slider</label>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" @click="editMediaType = 'image'"
                            :class="editMediaType === 'image' ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5'"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold transition cursor-pointer text-center">
                            Gambar
                        </button>
                        <button type="button" @click="editMediaType = 'youtube'"
                            :class="editMediaType === 'youtube' ? 'border-error-500 bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300' : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5'"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold transition cursor-pointer text-center">
                            YouTube
                        </button>
                        <button type="button" @click="editMediaType = 'video'"
                            :class="editMediaType === 'video' ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5'"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold transition cursor-pointer text-center">
                            Upload Video
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul Banner</label>
                    <input type="text" name="title" x-model="editTitle" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>

                <div x-show="editMediaType === 'youtube'" x-cloak>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautan Video YouTube *</label>
                    <input type="url" name="video_url" x-model="editVideoUrl" :required="editMediaType === 'youtube'" placeholder="https://www.youtube.com/watch?v=..." class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>

                <div x-show="editMediaType === 'video'" x-cloak>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                        <span x-text="editHasVideoFile ? 'Ganti File Video (Opsional)' : 'Upload File Video (MP4 / WebM / OGG / MOV) *'"></span>
                    </label>
                    <input type="file" name="video_file" accept="video/mp4,video/webm,video/ogg,video/quicktime,.mp4,.webm,.ogg,.mov" :required="editMediaType === 'video' && !editHasVideoFile" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2 dark:text-gray-200" />
                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400" x-show="editHasVideoFile">Biarkan kosong jika tetap memakai video yang sudah terunggah.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                        <span x-show="editMediaType === 'image'" x-text="editHasImage ? 'Ganti Gambar Banner (Opsional)' : 'Gambar Banner *'"></span>
                        <span x-show="editMediaType !== 'image'" x-cloak>Ganti Poster / Thumbnail (Opsional)</span>
                    </label>
                    <input type="file" name="image" accept="image/*" :required="editMediaType === 'image' && !editHasImage" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2 dark:text-gray-200" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Deskripsi</label>
                    <textarea name="description" x-model="editDesc" rows="2" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautan</label>
                        <input type="text" name="link" x-model="editLink" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Urutan</label>
                        <input type="number" name="order_index" x-model="editOrder" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Status</label>
                        <select name="status" x-model="editStatus" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 dark:text-gray-200 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Preview Banner / Video -->
    <div x-cloak x-show="previewSrc !== ''" @keydown.escape.window="closePreview()" @click.self="closePreview()" class="fixed inset-0 z-99999 flex items-center justify-center p-4 bg-black/85 backdrop-blur-xs">
        <div class="relative max-w-4xl w-full rounded-2xl overflow-hidden bg-gray-950 shadow-2xl border border-white/10" @click.stop>
            <button type="button" @click="closePreview()" class="absolute top-3 end-3 z-10 p-2 rounded-full bg-black/60 text-white hover:bg-black/80 cursor-pointer" aria-label="Tutup Preview">
                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <template x-if="previewType === 'image' && previewSrc !== ''">
                <img :src="previewSrc" :alt="previewTitle" class="w-full max-h-[80vh] object-contain bg-black">
            </template>
            <template x-if="previewType === 'video' && previewSrc !== ''">
                <video :src="previewSrc" controls autoplay playsinline class="w-full max-h-[80vh] bg-black"></video>
            </template>
            <template x-if="previewType === 'youtube' && previewSrc !== ''">
                <iframe :src="previewSrc" :title="previewTitle" class="w-full aspect-video max-h-[80vh] bg-black border-0" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
            </template>
            <div class="px-5 py-3 bg-white dark:bg-gray-900 text-sm font-semibold text-gray-800 dark:text-white" x-text="previewTitle"></div>
        </div>
    </div>
</div>
@endsection
