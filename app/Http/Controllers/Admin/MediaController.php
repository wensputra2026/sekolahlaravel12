<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public function foto(Request $request)
    {
        $albums = DB::table('albums')
            ->whereRaw("LOWER(COALESCE(type, 'foto')) = 'foto'")
            ->orderBy('id', 'desc')
            ->paginate(12);

        $itemCounts = DB::table('gallery_items')
            ->select('album_id', DB::raw('COUNT(*) as total'))
            ->groupBy('album_id')
            ->pluck('total', 'album_id');

        $albumIds = $albums->pluck('id')->all();
        $firstPhotos = [];
        if (!empty($albumIds)) {
            $rows = DB::table('gallery_items')
                ->whereIn('album_id', $albumIds)
                ->orderBy('id', 'desc')
                ->get(['album_id', 'thumbnail', 'file_url']);
            foreach ($rows as $row) {
                if (!isset($firstPhotos[$row->album_id])) {
                    $firstPhotos[$row->album_id] = $row->thumbnail ?: $row->file_url;
                }
            }
        }

        return view('pages.admin.media.foto', [
            'title' => 'Galeri Foto Kegiatan',
            'albums' => $albums,
            'itemCounts' => $itemCounts,
            'firstPhotos' => $firstPhotos,
        ]);
    }

    public function video(Request $request)
    {
        $videoAlbums = DB::table('albums')
            ->whereRaw("LOWER(type) = 'video'")
            ->orderBy('id', 'desc')
            ->get();

        $defaultAlbumId = $videoAlbums->first()->id ?? null;

        $query = DB::table('gallery_items')
            ->join('albums', 'albums.id', '=', 'gallery_items.album_id')
            ->whereRaw("LOWER(albums.type) = 'video'")
            ->select('gallery_items.*', 'albums.name as album_name');

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('gallery_items.title', 'like', "%{$kw}%")->orWhere('gallery_items.file_url', 'like', "%{$kw}%")->orWhere('albums.name', 'like', "%{$kw}%"));
        }

        if ($request->filled('album_id')) {
            $query->where('gallery_items.album_id', $request->album_id);
        }

        $videoItems = $query->orderBy('gallery_items.id', 'desc')->paginate(12)->withQueryString();

        return view('pages.admin.media.video', [
            'title' => 'Galeri Video Dokumentasi',
            'videoAlbums' => $videoAlbums,
            'defaultAlbumId' => $defaultAlbumId,
            'videoItems' => $videoItems,
        ]);
    }

    public function store_album(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:200',
            'type' => 'required|in:Foto,Video,foto,video',
            'description' => 'nullable|string',
            'cover' => 'nullable|image|max:4096',
        ]);

        $cover = null;
        if ($request->hasFile('cover')) {
            $dir = public_path('uploads/albums');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $cover = time() . '_' . Str::random(8) . '.' . $request->file('cover')->getClientOriginalExtension();
            $request->file('cover')->move($dir, $cover);
        }

        DB::table('albums')->insert([
            'name' => $v['name'],
            'slug' => Str::slug($v['name']) . '-' . time(),
            'type' => ucfirst(strtolower($v['type'])),
            'description' => $v['description'] ?? null,
            'cover' => $cover,
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Album galeri berhasil dibuat.');
    }

    public function update_album(Request $request, $id)
    {
        $v = $request->validate([
            'name' => 'required|string|max:200',
            'description' => 'nullable|string',
            'cover' => 'nullable|image|max:4096',
        ]);

        $payload = [
            'name' => $v['name'],
            'description' => $v['description'] ?? null,
            'updated_at' => now(),
        ];

        if ($request->hasFile('cover')) {
            $dir = public_path('uploads/albums');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $cover = time() . '_' . Str::random(8) . '.' . $request->file('cover')->getClientOriginalExtension();
            $request->file('cover')->move($dir, $cover);
            $payload['cover'] = $cover;
        }

        DB::table('albums')->where('id', $id)->update($payload);
        return redirect()->back()->with('success', 'Album galeri berhasil diperbarui.');
    }

    public function delete_album($id)
    {
        DB::table('gallery_items')->where('album_id', $id)->delete();
        DB::table('albums')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Album galeri berhasil dihapus.');
    }

    public function album_detail($id)
    {
        $album = DB::table('albums')->where('id', $id)->first();
        if (!$album) abort(404);
        $items = DB::table('gallery_items')->where('album_id', $id)->orderBy('id', 'desc')->get();

        return view('pages.admin.media.album_detail', [
            'title' => 'Isi Album: ' . $album->name,
            'album' => $album,
            'items' => $items,
        ]);
    }

    public function store_item(Request $request, $album_id)
    {
        $album = DB::table('albums')->where('id', $album_id)->first();
        if (!$album) abort(404);

        $v = $request->validate([
            'title' => 'nullable|string|max:200',
            'description' => 'nullable|string',
            'file_url' => 'nullable|string|max:500',
            'file_upload' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,mp4|max:10240',
        ]);

        $fileUrl = $v['file_url'] ?? null;
        if ($request->hasFile('file_upload')) {
            $dir = public_path('uploads/gallery');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name = time() . '_' . Str::random(8) . '.' . $request->file('file_upload')->getClientOriginalExtension();
            $request->file('file_upload')->move($dir, $name);
            $fileUrl = 'uploads/gallery/' . $name;
        }

        if (!$fileUrl) {
            return redirect()->back()->with('error', 'Unggah file atau masukkan URL video/foto.');
        }

        DB::table('gallery_items')->insert([
            'album_id' => $album->id,
            'title' => $v['title'] ?: $album->name,
            'file_url' => $fileUrl,
            'thumbnail' => $fileUrl,
            'description' => $v['description'] ?? null,
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Item media berhasil ditambahkan ke album.');
    }

    public function delete_item($id)
    {
        DB::table('gallery_items')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Item media berhasil dihapus.');
    }

    public function slider(Request $request)
    {
        $sliders = DB::table('sliders')->orderBy('order_index', 'asc')->orderBy('id', 'desc')->paginate(12);
        return view('pages.admin.media.slider', [
            'title' => 'Slider & Banner Beranda',
            'sliders' => $sliders,
        ]);
    }

    public function store_slider(Request $request)
    {
        $mediaType = strtolower(trim((string) $request->input('media_type', 'image')));
        if (! in_array($mediaType, ['image', 'youtube', 'video'], true)) {
            $mediaType = 'image';
        }

        $rules = [
            'media_type' => 'nullable|in:image,youtube,video',
            'title' => 'nullable|string|max:200',
            'description' => 'nullable|string',
            'link' => 'nullable|string|max:500',
            'order_index' => 'nullable|integer',
            'image' => ($mediaType === 'image' ? 'required' : 'nullable') . '|image|max:5120',
            'video_url' => ($mediaType === 'youtube' ? 'required' : 'nullable') . '|string|max:500',
            'video_file' => ($mediaType === 'video' ? 'required' : 'nullable') . '|file|mimes:mp4,webm,ogg,mov|max:51200',
        ];

        $v = $request->validate($rules, [
            'image.required' => 'Gambar banner slider wajib diunggah.',
            'image.image' => 'File gambar banner harus berupa gambar (JPG, PNG, WebP).',
            'image.max' => 'Ukuran gambar banner maksimal 5 MB.',
            'video_url.required' => 'Tautan video YouTube wajib diisi.',
            'video_file.required' => 'File video (MP4/WebM/OGG/MOV) wajib diunggah.',
            'video_file.mimes' => 'Format video harus MP4, WebM, OGG, atau MOV.',
            'video_file.max' => 'Ukuran video maksimal 50 MB.',
        ]);

        $videoUrl = trim((string) ($v['video_url'] ?? ''));
        if ($mediaType === 'youtube' && getYouTubeId($videoUrl) === '') {
            return redirect()->back()->withInput()->withErrors([
                'video_url' => 'Tautan YouTube tidak valid. Gunakan link youtube.com/watch?v=..., youtu.be/..., atau youtube.com/shorts/...',
            ]);
        }

        $dir = public_path('uploads/sliders');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $img = '';
        if ($request->hasFile('image')) {
            $ext = strtolower($request->file('image')->getClientOriginalExtension() ?: 'jpg');
            $img = 'uploads/sliders/' . time() . '_' . Str::random(8) . '.' . $ext;
            $request->file('image')->move($dir, basename($img));
        }

        $videoFile = null;
        if ($mediaType === 'video' && $request->hasFile('video_file')) {
            $ext = strtolower($request->file('video_file')->getClientOriginalExtension() ?: 'mp4');
            $videoFile = 'uploads/sliders/video_' . time() . '_' . Str::random(8) . '.' . $ext;
            $request->file('video_file')->move($dir, basename($videoFile));
        }

        $payload = [
            'title' => (string) ($v['title'] ?? ''),
            'description' => $v['description'] ?? null,
            'link' => $v['link'] ?? null,
            'image' => $img,
            'media_type' => $mediaType,
            'video_url' => $mediaType === 'youtube' ? $videoUrl : null,
            'video_file' => $mediaType === 'video' ? $videoFile : null,
            'order_index' => (int) ($v['order_index'] ?? 0),
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $columns = Schema::getColumnListing('sliders');
        DB::table('sliders')->insert(array_intersect_key($payload, array_flip($columns)));
        $this->flushPublicSliderCache();

        return redirect()->back()->with('success', 'Slider baru berhasil ditambahkan.');
    }

    public function update_slider(Request $request, $id)
    {
        $existing = DB::table('sliders')->where('id', $id)->first();
        if (! $existing) {
            return redirect()->back()->with('error', 'Data slider tidak ditemukan.');
        }

        $existingType = strtolower(trim((string) ($existing->media_type ?? 'image')));
        $mediaType = strtolower(trim((string) $request->input('media_type', $existingType ?: 'image')));
        if (! in_array($mediaType, ['image', 'youtube', 'video'], true)) {
            $mediaType = 'image';
        }

        $needsImage = $mediaType === 'image' && empty($existing->image);
        $needsVideoFile = $mediaType === 'video' && empty($existing->video_file);

        $v = $request->validate([
            'media_type' => 'nullable|in:image,youtube,video',
            'title' => 'nullable|string|max:200',
            'description' => 'nullable|string',
            'link' => 'nullable|string|max:500',
            'order_index' => 'nullable|integer',
            'status' => 'nullable|in:Active,Inactive',
            'image' => ($needsImage ? 'required' : 'nullable') . '|image|max:5120',
            'video_url' => ($mediaType === 'youtube' ? 'required' : 'nullable') . '|string|max:500',
            'video_file' => ($needsVideoFile ? 'required' : 'nullable') . '|file|mimes:mp4,webm,ogg,mov|max:51200',
        ], [
            'image.required' => 'Gambar banner wajib diunggah untuk slider bertipe gambar.',
            'video_url.required' => 'Tautan video YouTube wajib diisi.',
            'video_file.required' => 'File video (MP4/WebM/OGG/MOV) wajib diunggah untuk slider bertipe video.',
            'video_file.mimes' => 'Format video harus MP4, WebM, OGG, atau MOV.',
            'video_file.max' => 'Ukuran video maksimal 50 MB.',
        ]);

        $videoUrl = trim((string) ($v['video_url'] ?? ($existing->video_url ?? '')));
        if ($mediaType === 'youtube' && getYouTubeId($videoUrl) === '') {
            return redirect()->back()->withInput()->withErrors([
                'video_url' => 'Tautan YouTube tidak valid. Gunakan link youtube.com/watch?v=..., youtu.be/..., atau youtube.com/shorts/...',
            ]);
        }

        $dir = public_path('uploads/sliders');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $payload = [
            'title' => (string) ($v['title'] ?? ''),
            'description' => $v['description'] ?? null,
            'link' => $v['link'] ?? null,
            'media_type' => $mediaType,
            'video_url' => $mediaType === 'youtube' ? $videoUrl : null,
            'order_index' => (int) ($v['order_index'] ?? ($existing->order_index ?? 0)),
            'status' => $v['status'] ?? ($existing->status ?? 'Active'),
            'updated_at' => now(),
        ];

        if ($request->hasFile('image')) {
            $ext = strtolower($request->file('image')->getClientOriginalExtension() ?: 'jpg');
            $img = 'uploads/sliders/' . time() . '_' . Str::random(8) . '.' . $ext;
            $request->file('image')->move($dir, basename($img));
            $this->deleteLocalSliderFile($existing->image ?? null);
            $payload['image'] = $img;
        }

        if ($mediaType === 'video') {
            if ($request->hasFile('video_file')) {
                $ext = strtolower($request->file('video_file')->getClientOriginalExtension() ?: 'mp4');
                $videoFile = 'uploads/sliders/video_' . time() . '_' . Str::random(8) . '.' . $ext;
                $request->file('video_file')->move($dir, basename($videoFile));
                $this->deleteLocalSliderFile($existing->video_file ?? null);
                $payload['video_file'] = $videoFile;
            }
        } else {
            if (! empty($existing->video_file)) {
                $this->deleteLocalSliderFile($existing->video_file);
            }
            $payload['video_file'] = null;
        }

        $columns = Schema::getColumnListing('sliders');
        DB::table('sliders')->where('id', $id)->update(array_intersect_key($payload, array_flip($columns)));
        $this->flushPublicSliderCache();

        return redirect()->back()->with('success', 'Slider berhasil diperbarui.');
    }

    public function delete_slider($id)
    {
        $existing = DB::table('sliders')->where('id', $id)->first();
        if ($existing) {
            $this->deleteLocalSliderFile($existing->image ?? null);
            $this->deleteLocalSliderFile($existing->video_file ?? null);
        }
        DB::table('sliders')->where('id', $id)->delete();
        $this->flushPublicSliderCache();

        return redirect()->back()->with('success', 'Slider berhasil dihapus.');
    }

    private function flushPublicSliderCache(): void
    {
        try {
            Cache::forget('global_school_data');
        } catch (\Throwable) {
        }
    }

    private function deleteLocalSliderFile(?string $relativePath): void
    {
        $clean = ltrim(trim((string) $relativePath), '/');
        if ($clean === '' || ! str_starts_with($clean, 'uploads/sliders/')) {
            return;
        }
        $fullPath = public_path($clean);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    public function download(Request $request)
    {
        $query = DB::table('downloads');
        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('title', 'like', "%{$kw}%")->orWhere('description', 'like', "%{$kw}%")->orWhere('file', 'like', "%{$kw}%"));
        }
        $downloads = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('pages.admin.media.download', [
            'title' => 'Pusat Unduhan & Dokumen',
            'downloads' => $downloads,
            'keyword' => $request->keyword,
        ]);
    }

    public function store_download(Request $request)
    {
        $v = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'access' => 'nullable|in:Public,Private',
            'status' => 'nullable|in:Active,Inactive',
            'file' => 'required|file|max:20480',
        ]);

        $file = $request->file('file');
        $dir = public_path('uploads/downloads');
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $name = time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file->getClientOriginalName());
        $size = round($file->getSize() / 1024, 1) . ' KB';
        $ext = strtoupper($file->getClientOriginalExtension());
        $file->move($dir, $name);

        DB::table('downloads')->insert([
            'title' => $v['title'],
            'description' => $v['description'] ?? null,
            'file' => $name,
            'download_count' => 0,
            'size' => $size,
            'type' => $ext,
            'access' => $v['access'] ?? 'Public',
            'status' => $v['status'] ?? 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Dokumen unduhan berhasil diunggah.');
    }

    public function update_download(Request $request, $id)
    {
        $v = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'access' => 'nullable|in:Public,Private',
            'status' => 'nullable|in:Active,Inactive',
            'file' => 'nullable|file|max:20480',
        ]);

        $payload = [
            'title' => $v['title'],
            'description' => $v['description'] ?? null,
            'access' => $v['access'] ?? 'Public',
            'status' => $v['status'] ?? 'Active',
            'updated_at' => now(),
        ];

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $dir = public_path('uploads/downloads');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name = time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file->getClientOriginalName());
            $payload['size'] = round($file->getSize() / 1024, 1) . ' KB';
            $payload['type'] = strtoupper($file->getClientOriginalExtension());
            $file->move($dir, $name);
            $payload['file'] = $name;
        }

        DB::table('downloads')->where('id', $id)->update($payload);
        return redirect()->back()->with('success', 'Dokumen unduhan berhasil diperbarui.');
    }

    public function delete_download($id)
    {
        DB::table('downloads')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Dokumen unduhan berhasil dihapus.');
    }
}
