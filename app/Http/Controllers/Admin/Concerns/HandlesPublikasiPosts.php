<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesPublikasiPosts
{
    private function uploadImage(Request $request, string $field, string $subdir): ?string
    {
        if (!$request->hasFile($field)) {
            return null;
        }
        $file = $request->file($field);
        $dir = public_path('uploads/' . $subdir);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $name);
        return $name;
    }

    private function isAdminPortal(Request $request): bool
    {
        if ($request->is('siswa/*') || $request->is('gtk/*')) {
            return false;
        }
        $rawRole = strtolower((string) (auth()->user()?->role ?? ''));
        $activeRole = strtolower((string) session('current_role', $rawRole));
        return in_array($activeRole, ['admin', 'operator', 'superadmin'], true);
    }

    private function isPostOwnedByCurrentUser(object $post): bool
    {
        $uid = auth()->id();
        $uname = mb_strtolower(trim((string) (auth()->user()?->name ?? '')));
        if ($uid && isset($post->author_id) && (int) $post->author_id === (int) $uid) {
            return true;
        }
        if ($uid && isset($post->user_id) && (int) $post->user_id === (int) $uid) {
            return true;
        }
        if ($uname !== '' && !empty($post->author_name) && mb_strtolower(trim((string) $post->author_name)) === $uname) {
            return true;
        }
        return false;
    }

    private function postListRedirectUrl(Request $request, string $type = 'post'): string
    {
        $rawRole = strtolower((string) (auth()->user()?->role ?? ''));
        $activeRole = strtolower((string) session('current_role', $rawRole));
        if ($request->is('siswa/*') || $activeRole === 'siswa') {
            return 'siswa/blog';
        }
        if ($request->is('gtk/*') || !in_array($activeRole, ['admin', 'operator', 'superadmin'], true)) {
            return 'gtk/blog';
        }
        return in_array($type, ['halaman', 'page'], true) ? 'admin/halaman' : 'admin/post';
    }

    // 1. Post (Blog / Berita / Artikel / Pengumuman) & Halaman Statis
    public function posts(Request $request, string $type = 'post')
    {
        $hasAuthorCol = Schema::hasColumn('posts', 'author_id');
        $hasUserCol = !$hasAuthorCol && Schema::hasColumn('posts', 'user_id');
        $hasAuthorNameCol = Schema::hasColumn('posts', 'author_name');
        $isAdmin = $this->isAdminPortal($request);

        $query = DB::table('posts')
            ->leftJoin('categories', 'categories.id', '=', 'posts.category_id');

        if ($hasAuthorCol) {
            $query->leftJoin('users', 'users.id', '=', 'posts.author_id')
                ->select('posts.*', 'categories.name as category_name', DB::raw("COALESCE(NULLIF(posts.author_name, ''), users.name, 'Admin') as author_name"));
        } elseif ($hasUserCol) {
            $query->leftJoin('users', 'users.id', '=', 'posts.user_id')
                ->select('posts.*', 'categories.name as category_name', DB::raw("COALESCE(NULLIF(posts.author_name, ''), users.name, 'Admin') as author_name"));
        } else {
            $query->select('posts.*', 'categories.name as category_name', DB::raw("'Admin' as author_name"));
        }

        // Filter khusus untuk GTK & Siswa: hanya tampilkan tulisan miliknya sendiri
        if (!$isAdmin) {
            $uid = auth()->id();
            $uname = mb_strtolower(trim((string) (auth()->user()?->name ?? '')));
            $query->where(function ($q) use ($uid, $uname, $hasAuthorCol, $hasUserCol, $hasAuthorNameCol) {
                $applied = false;
                if ($uid && $hasAuthorCol) {
                    $q->orWhere('posts.author_id', $uid);
                    $applied = true;
                }
                if ($uid && $hasUserCol) {
                    $q->orWhere('posts.user_id', $uid);
                    $applied = true;
                }
                if ($uname !== '' && $hasAuthorNameCol) {
                    $q->orWhereRaw('LOWER(TRIM(posts.author_name)) = ?', [$uname]);
                    $applied = true;
                }
                if (!$applied) {
                    $q->whereRaw('1 = 0');
                }
            });
        }

        if ($type === 'halaman') {
            $query->whereIn('posts.type', ['halaman', 'page']);
        } else {
            $query->where(function ($q) {
                $q->whereNull('posts.type')
                  ->orWhereNotIn('posts.type', ['halaman', 'page']);
            });
        }

        if ($request->filled('status')) {
            $st = $request->status;
            if ($st === 'Publish') {
                $query->whereIn('posts.status', ['Publish', 'Published', 'Aktif', 'Active']);
            } else {
                $query->where('posts.status', $st);
            }
        }

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('posts.title', 'like', "%{$kw}%")->orWhere('posts.slug', 'like', "%{$kw}%"));
        }

        $perPageRaw = $request->get('per_page', '10');
        $perPage = $perPageRaw === 'all' ? 500 : max(10, min(200, (int) $perPageRaw));

        $posts = $query->orderBy('posts.id', 'desc')->paginate($perPage)->withQueryString();
        $categories = DB::table('categories')->orderBy('name', 'asc')->get();

        return view('pages.admin.publikasi.posts', [
            'title' => ($type === 'halaman') ? 'Halaman Statis' : 'Blog & Berita Sekolah',
            'type' => $type,
            'posts' => $posts,
            'categories' => $categories,
            'keyword' => $request->keyword,
            'status' => $request->status,
            'perPage' => $perPageRaw,
        ]);
    }

    private function postFormDependencies(?object $post = null): array
    {
        $categories = DB::table('categories')->orderBy('name', 'asc')->get();
        $gtkList = \Illuminate\Support\Facades\Schema::hasTable('gtk')
            ? DB::table('gtk')->orderBy('nama')->pluck('nama')->all()
            : [];
        $siswaList = \Illuminate\Support\Facades\Schema::hasTable('siswa')
            ? DB::table('siswa')->where('status', 'Aktif')->orderBy('nama')->pluck('nama')->all()
            : [];

        $authorOptions = [];
        $adminName = auth()->user()->name ?? 'Administrator';
        $authorOptions['admin|' . $adminName] = 'Admin (' . $adminName . ')';
        foreach ($gtkList as $nama) {
            $authorOptions['gtk|' . $nama] = 'GTK — ' . $nama;
        }
        foreach ($siswaList as $nama) {
            $authorOptions['siswa|' . $nama] = 'Siswa — ' . $nama;
        }

        $selectedAuthor = 'admin|' . $adminName;
        if ($post && !empty($post->author_name)) {
            foreach ($authorOptions as $key => $lbl) {
                $parts = explode('|', $key, 2);
                if (($parts[1] ?? '') === $post->author_name) {
                    $selectedAuthor = $key;
                    break;
                }
            }
        }

        $tagsString = '';
        if ($post && \Illuminate\Support\Facades\Schema::hasTable('post_tags') && \Illuminate\Support\Facades\Schema::hasTable('tags')) {
            $tagsString = DB::table('post_tags')
                ->join('tags', 'tags.id', '=', 'post_tags.tag_id')
                ->where('post_tags.post_id', $post->id)
                ->pluck('tags.name')
                ->implode(', ');
        }

        return compact('categories', 'authorOptions', 'selectedAuthor', 'tagsString');
    }

    private function syncPostTags(int $postId, ?string $rawTags): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('post_tags') || !\Illuminate\Support\Facades\Schema::hasTable('tags')) {
            return;
        }
        DB::table('post_tags')->where('post_id', $postId)->delete();
        if (!$rawTags) {
            return;
        }
        $names = array_unique(array_filter(array_map('trim', explode(',', $rawTags))));
        foreach ($names as $tagName) {
            $slug = Str::slug($tagName);
            if ($slug === '') continue;
            $tag = DB::table('tags')->where('slug', $slug)->first();
            $tagId = $tag ? $tag->id : DB::table('tags')->insertGetId([
                'name' => $tagName,
                'slug' => $slug,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('post_tags')->insert([
                'post_id' => $postId,
                'tag_id' => $tagId,
            ]);
        }
    }

    public function upload_post_image(Request $request)
    {
        $request->validate(['image' => 'required|image|max:5120']);
        $name = $this->uploadImage($request, 'image', 'content');
        return response(asset('uploads/content/' . $name), 200, ['Content-Type' => 'text/plain']);
    }

    public function create_post(string $type = 'post')
    {
        $deps = $this->postFormDependencies(null);
        return view('pages.admin.publikasi.post_form', $deps + [
            'title' => ($type === 'halaman') ? 'Tambah Halaman Statis' : 'Tambah Artikel / Berita',
            'type' => $type,
            'post' => null,
        ]);
    }

    public function store_post(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|string|max:50',
            'category_id' => 'nullable|integer',
            'excerpt' => 'nullable|string',
            'content' => 'required|string',
            'status' => 'nullable|string|max:30',
            'published_at' => 'nullable|string',
            'author_choice' => 'nullable|string|max:200',
            'tags' => 'nullable|string|max:500',
            'video_url' => 'nullable|string|max:500',
            'thumbnail' => 'nullable|image|max:4096',
        ]);

        $slug = Str::slug($validated['title']);
        if (DB::table('posts')->where('slug', $slug)->exists()) {
            $slug .= '-' . time();
        }

        $thumb = $this->uploadImage($request, 'thumbnail', 'posts');
        $authorName = auth()->user()->name ?? 'Administrator';
        if ($this->isAdminPortal($request) && !empty($validated['author_choice']) && str_contains($validated['author_choice'], '|')) {
            $authorName = explode('|', $validated['author_choice'], 2)[1] ?: $authorName;
        }
        $publishedAt = !empty($validated['published_at'])
            ? date('Y-m-d H:i:s', strtotime($validated['published_at']))
            : now();

        $postId = DB::table('posts')->insertGetId([
            'title' => $validated['title'],
            'slug' => $slug,
            'type' => $validated['type'],
            'category_id' => $validated['category_id'] ?? null,
            'excerpt' => $validated['excerpt'] ?: Str::limit(strip_tags($validated['content']), 180),
            'content' => $validated['content'],
            'thumbnail' => $thumb,
            'video_url' => $validated['video_url'] ?? null,
            'status' => $validated['status'] ?? 'Publish',
            'is_featured' => $request->boolean('is_featured') ? 1 : 0,
            'author_id' => auth()->id(),
            'author_name' => $authorName,
            'published_at' => $publishedAt,
            'views' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->syncPostTags((int) $postId, $validated['tags'] ?? null);

        return redirect($this->postListRedirectUrl($request, $validated['type']))->with('success', 'Konten berhasil ditambahkan.');
    }

    public function edit_post(Request $request, $id)
    {
        $post = DB::table('posts')->where('id', $id)->first();
        if (!$post) abort(404);
        if (!$this->isAdminPortal($request) && !$this->isPostOwnedByCurrentUser($post)) {
            abort(403, 'Anda tidak memiliki izin untuk mengedit tulisan ini.');
        }
        $deps = $this->postFormDependencies($post);
        $type = in_array($post->type, ['halaman', 'page'], true) ? 'halaman' : 'post';

        return view('pages.admin.publikasi.post_form', $deps + [
            'title' => ($type === 'halaman') ? 'Edit Halaman Statis' : 'Edit Artikel / Berita',
            'type' => $type,
            'post' => $post,
        ]);
    }

    public function update_post(Request $request, $id)
    {
        $post = DB::table('posts')->where('id', $id)->first();
        if (!$post) abort(404);
        if (!$this->isAdminPortal($request) && !$this->isPostOwnedByCurrentUser($post)) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah tulisan ini.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|string|max:50',
            'category_id' => 'nullable|integer',
            'excerpt' => 'nullable|string',
            'content' => 'required|string',
            'status' => 'nullable|string|max:30',
            'published_at' => 'nullable|string',
            'author_choice' => 'nullable|string|max:200',
            'tags' => 'nullable|string|max:500',
            'video_url' => 'nullable|string|max:500',
            'thumbnail' => 'nullable|image|max:4096',
        ]);

        $authorName = $post->author_name ?? (auth()->user()->name ?? 'Administrator');
        if ($this->isAdminPortal($request) && !empty($validated['author_choice']) && str_contains($validated['author_choice'], '|')) {
            $authorName = explode('|', $validated['author_choice'], 2)[1] ?: $authorName;
        } elseif (!$this->isAdminPortal($request)) {
            $authorName = auth()->user()->name ?? $authorName;
        }

        $update = [
            'title' => $validated['title'],
            'type' => $validated['type'],
            'category_id' => $validated['category_id'] ?? null,
            'excerpt' => $validated['excerpt'] ?: Str::limit(strip_tags($validated['content']), 180),
            'content' => $validated['content'],
            'video_url' => $validated['video_url'] ?? null,
            'status' => $validated['status'] ?? 'Publish',
            'author_name' => $authorName,
            'is_featured' => $request->boolean('is_featured') ? 1 : 0,
            'updated_at' => now(),
        ];

        if (!empty($validated['published_at'])) {
            $update['published_at'] = date('Y-m-d H:i:s', strtotime($validated['published_at']));
        }

        $thumb = $this->uploadImage($request, 'thumbnail', 'posts');
        if ($thumb) {
            $update['thumbnail'] = $thumb;
        }

        DB::table('posts')->where('id', $id)->update($update);
        $this->syncPostTags((int) $id, $validated['tags'] ?? null);

        return redirect($this->postListRedirectUrl($request, $validated['type']))->with('success', 'Konten berhasil diperbarui.');
    }

    public function delete_post(Request $request, $id)
    {
        $post = DB::table('posts')->where('id', $id)->first();
        if ($post && !$this->isAdminPortal($request) && !$this->isPostOwnedByCurrentUser($post)) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus tulisan ini.');
        }
        DB::table('posts')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Konten artikel berhasil dihapus.');
    }

    // 2. Agenda
}
