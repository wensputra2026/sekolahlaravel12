<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesPublikasiTaxonomy
{
    public function kategori(Request $request)
    {
        $postCountSub = DB::table('posts')
            ->select('category_id', DB::raw('COUNT(*) as post_count'))
            ->whereNotNull('category_id')
            ->groupBy('category_id');

        $query = DB::table('categories')
            ->leftJoinSub($postCountSub, 'pc', 'pc.category_id', '=', 'categories.id')
            ->select('categories.*', DB::raw('COALESCE(pc.post_count, 0) as post_count'));

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('categories.name', 'like', "%{$kw}%")->orWhere('categories.slug', 'like', "%{$kw}%"));
        }

        $categories = $query->orderBy('categories.id', 'desc')->paginate(10)->withQueryString();

        return view('pages.admin.publikasi.kategori', [
            'title' => 'Kategori Konten',
            'categories' => $categories,
            'keyword' => $request->keyword,
        ]);
    }

    public function store_kategori(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
        ]);

        DB::table('categories')->insert([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'status' => 'Aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Kategori baru berhasil ditambahkan.');
    }

    public function update_kategori(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
        ]);

        DB::table('categories')->where('id', $id)->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function delete_kategori($id)
    {
        DB::table('categories')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Kategori berhasil dihapus.');
    }

    // 5. Tag
    public function tag(Request $request)
    {
        $query = DB::table('tags');

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$kw}%")->orWhere('slug', 'like', "%{$kw}%"));
        }

        $tags = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('pages.admin.publikasi.tag', [
            'title' => 'Tag Artikel',
            'tags' => $tags,
            'keyword' => $request->keyword,
        ]);
    }

    public function store_tag(Request $request)
    {
        $v = $request->validate(['name' => 'required|string|max:100']);
        DB::table('tags')->insert([
            'name' => $v['name'],
            'slug' => Str::slug($v['name']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Tag baru berhasil ditambahkan.');
    }

    public function update_tag(Request $request, $id)
    {
        $v = $request->validate(['name' => 'required|string|max:100']);
        DB::table('tags')->where('id', $id)->update([
            'name' => $v['name'],
            'slug' => Str::slug($v['name']),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Tag berhasil diperbarui.');
    }

    public function delete_tag($id)
    {
        DB::table('tags')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Tag berhasil dihapus.');
    }

    // 6. Quote
    public function quote(Request $request)
    {
        $query = DB::table('quotes');

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('content', 'like', "%{$kw}%")
                ->orWhere('author', 'like', "%{$kw}%")
                ->orWhere('category', 'like', "%{$kw}%"));
        }

        $quotes = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('pages.admin.publikasi.quote', [
            'title' => 'Kutipan / Quote Inspiratif',
            'quotes' => $quotes,
            'keyword' => $request->keyword,
        ]);
    }

    public function store_quote(Request $request)
    {
        $v = $request->validate([
            'content' => 'required|string',
            'author' => 'nullable|string|max:150',
            'category' => 'nullable|string|max:100',
            'status' => 'nullable|in:Active,Inactive',
        ]);

        DB::table('quotes')->insert([
            'content' => $v['content'],
            'author' => !empty($v['author']) ? $v['author'] : 'Anonim',
            'category' => !empty($v['category']) ? $v['category'] : 'Umum',
            'status' => $v['status'] ?? 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Kutipan berhasil ditambahkan.');
    }

    public function update_quote(Request $request, $id)
    {
        $v = $request->validate([
            'content' => 'required|string',
            'author' => 'nullable|string|max:150',
            'category' => 'nullable|string|max:100',
            'status' => 'nullable|in:Active,Inactive',
        ]);

        DB::table('quotes')->where('id', $id)->update([
            'content' => $v['content'],
            'author' => !empty($v['author']) ? $v['author'] : 'Anonim',
            'category' => !empty($v['category']) ? $v['category'] : 'Umum',
            'status' => $v['status'] ?? 'Active',
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Kutipan berhasil diperbarui.');
    }

    public function delete_quote($id)
    {
        DB::table('quotes')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Kutipan berhasil dihapus.');
    }

    // 7. Sambutan Kepala Sekolah
    public function sambutan(Request $request)
    {
        $query = DB::table('welcome_speech');

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$kw}%")->orWhere('position', 'like', "%{$kw}%"));
        }

        $sambutans = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('pages.admin.publikasi.sambutan', [
            'title' => 'Sambutan Kepala Sekolah',
            'sambutans' => $sambutans,
            'keyword' => $request->keyword,
        ]);
    }

    public function create_sambutan()
    {
        return view('pages.admin.publikasi.sambutan_form', [
            'title' => 'Tambah Sambutan Kepala Sekolah',
            'sambutan' => null,
        ]);
    }

    public function store_sambutan(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'position' => 'required|string|max:100',
            'content' => 'required|string',
            'status' => 'nullable|in:Aktif,Tidak Aktif',
            'photo' => 'nullable|image|max:4096',
        ]);

        $status = $validated['status'] ?? 'Aktif';
        if ($status === 'Aktif') {
            DB::table('welcome_speech')->update(['status' => 'Tidak Aktif']);
        }

        $payload = [
            'name' => $validated['name'],
            'position' => $validated['position'],
            'content' => $validated['content'],
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $photo = $this->uploadImage($request, 'photo', 'sambutan');
        if ($photo) {
            $payload['photo'] = $photo;
        }

        DB::table('welcome_speech')->insert($payload);

        return redirect()->route('admin.sambutan.index')->with('success', 'Sambutan Kepala Sekolah berhasil ditambahkan.');
    }

    public function edit_sambutan($id)
    {
        $sambutan = DB::table('welcome_speech')->where('id', $id)->first();
        abort_if(!$sambutan, 404);

        return view('pages.admin.publikasi.sambutan_form', [
            'title' => 'Edit Sambutan Kepala Sekolah',
            'sambutan' => $sambutan,
        ]);
    }

    public function update_sambutan(Request $request, $id = null)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'position' => 'required|string|max:100',
            'content' => 'required|string',
            'status' => 'nullable|in:Aktif,Tidak Aktif',
            'photo' => 'nullable|image|max:4096',
        ]);

        $status = $validated['status'] ?? 'Aktif';

        $payload = [
            'name' => $validated['name'],
            'position' => $validated['position'],
            'content' => $validated['content'],
            'status' => $status,
            'updated_at' => now(),
        ];

        $photo = $this->uploadImage($request, 'photo', 'sambutan');
        if ($photo) {
            $payload['photo'] = $photo;
        }

        $existing = $id
            ? DB::table('welcome_speech')->where('id', $id)->first()
            : DB::table('welcome_speech')->first();

        if ($status === 'Aktif') {
            DB::table('welcome_speech')
                ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                ->update(['status' => 'Tidak Aktif']);
        }

        if ($existing) {
            DB::table('welcome_speech')->where('id', $existing->id)->update($payload);
        } else {
            $payload['created_at'] = now();
            DB::table('welcome_speech')->insert($payload);
        }

        return redirect()->route('admin.sambutan.index')->with('success', 'Sambutan Kepala Sekolah berhasil diperbarui.');
    }

    public function delete_sambutan($id)
    {
        DB::table('welcome_speech')->where('id', $id)->delete();
        return redirect()->route('admin.sambutan.index')->with('success', 'Sambutan berhasil dihapus.');
    }

    // 8. Komentar
    public function komentar(Request $request)
    {
        $query = DB::table('comments')
            ->leftJoin('posts', 'posts.id', '=', 'comments.post_id')
            ->select('comments.*', 'posts.title as post_title', 'posts.slug as post_slug');

        if (!$this->isAdminPortal($request)) {
            $uid = auth()->id();
            $uname = mb_strtolower(trim((string) (auth()->user()?->name ?? '')));
            $query->where(function ($q) use ($uid, $uname) {
                $applied = false;
                if ($uid && Schema::hasColumn('posts', 'author_id')) {
                    $q->orWhere('posts.author_id', $uid);
                    $applied = true;
                }
                if ($uname !== '' && Schema::hasColumn('posts', 'author_name')) {
                    $q->orWhereRaw('LOWER(TRIM(posts.author_name)) = ?', [$uname]);
                    $applied = true;
                }
                if (!$applied) {
                    $q->whereRaw('1 = 0');
                }
            });
        }

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('comments.name', 'like', "%{$kw}%")
                ->orWhere('comments.email', 'like', "%{$kw}%")
                ->orWhere('comments.content', 'like', "%{$kw}%")
                ->orWhere('posts.title', 'like', "%{$kw}%"));
        }

        if ($request->filled('status')) {
            $query->where('comments.status', $request->status);
        }

        $comments = $query->orderBy('comments.id', 'desc')->paginate(10)->withQueryString();

        return view('pages.admin.publikasi.komentar', [
            'title' => 'Kelola Komentar',
            'comments' => $comments,
            'keyword' => $request->keyword,
            'statusFilter' => $request->status,
        ]);
    }

    public function approve_komentar($id)
    {
        DB::table('comments')->where('id', $id)->update(['status' => 'Approved', 'updated_at' => now()]);
        return redirect()->back()->with('success', 'Komentar telah disetujui.');
    }

    public function reject_komentar($id)
    {
        DB::table('comments')->where('id', $id)->update(['status' => 'Spam', 'updated_at' => now()]);
        return redirect()->back()->with('success', 'Komentar ditandai sebagai spam.');
    }

    public function reply_komentar(Request $request, $id)
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'min:2', 'max:3000'],
        ]);

        $parent = DB::table('comments')->where('id', (int) $id)->first();
        if (!$parent) {
            return redirect()->back()->with('error', 'Komentar tujuan tidak ditemukan.');
        }

        // Auto-approve the parent comment if still Pending so the reply thread is visible publicly
        if ($parent->status === 'Pending') {
            DB::table('comments')->where('id', $parent->id)->update([
                'status' => 'Approved',
                'updated_at' => now(),
            ]);
        }

        $user = auth()->user();
        $insert = [
            'post_id' => (int) $parent->post_id,
            'name' => trim((string) ($user->name ?? '')) ?: 'Admin Sekolah',
            'email' => trim((string) ($user->email ?? '')) ?: 'admin@smanben.sch.id',
            'content' => trim((string) $validated['content']),
            'status' => 'Approved',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('comments', 'parent_id')) {
            $insert['parent_id'] = !empty($parent->parent_id) ? (int) $parent->parent_id : (int) $parent->id;
        }
        if (Schema::hasColumn('comments', 'is_admin_reply')) {
            $insert['is_admin_reply'] = true;
        }

        DB::table('comments')->insert($insert);

        return redirect()->back()->with('success', 'Balasan admin berhasil dikirim dan langsung tampil di artikel.');
    }

    public function delete_komentar($id)
    {
        if (Schema::hasColumn('comments', 'parent_id')) {
            DB::table('comments')->where('parent_id', (int) $id)->delete();
        }
        DB::table('comments')->where('id', (int) $id)->delete();
        return redirect()->back()->with('success', 'Komentar berhasil dihapus.');
    }

    // 9. Link Terkait
    public function link(Request $request)
    {
        $query = DB::table('links')
            ->where(function ($q) {
                $q->whereNull('is_deleted')->orWhere('is_deleted', 0)->orWhere('is_deleted', 'false');
            });

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('link_title', 'like', "%{$kw}%")->orWhere('link_url', 'like', "%{$kw}%"));
        }

        $links = $query->orderBy('order_index', 'asc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('pages.admin.publikasi.link', [
            'title' => 'Link Tautan Terkait',
            'links' => $links,
            'keyword' => $request->keyword,
        ]);
    }

    public function store_link(Request $request)
    {
        $v = $request->validate([
            'link_title' => 'required|string|max:200',
            'link_url' => 'required|string|max:500',
            'link_target' => 'nullable|in:_blank,_self',
            'link_type' => 'nullable|in:link,banner',
            'order_index' => 'nullable|integer',
            'link_image' => 'nullable|image|max:4096',
        ]);

        $linkType = $v['link_type'] ?? 'link';
        $normInput = rtrim(strtolower(preg_replace('#^https?://#i', '', trim($v['link_url'])) ?? ''), '/');
        $dup = DB::table('links')
            ->where('link_type', $linkType)
            ->get(['id', 'link_url', 'link_title'])
            ->first(function ($r) use ($normInput, $v) {
                $u = rtrim(strtolower(preg_replace('#^https?://#i', '', trim((string) ($r->link_url ?? ''))) ?? ''), '/');
                return $u !== '' && $u === $normInput;
            });
        if ($dup) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['link_url' => 'URL tautan ini sudah terdaftar dengan judul "' . ($dup->link_title ?? '-') . '".']);
        }

        $image = $this->uploadImage($request, 'link_image', 'links');

        DB::table('links')->insert([
            'link_title' => trim($v['link_title']),
            'link_url' => trim($v['link_url']),
            'link_target' => $v['link_target'] ?? '_blank',
            'link_type' => $linkType,
            'link_image' => $image,
            'order_index' => $v['order_index'] ?? 0,
            'status' => 'Active',
            'is_deleted' => 'false',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Tautan terkait berhasil ditambahkan.');
    }

    public function update_link(Request $request, $id)
    {
        $v = $request->validate([
            'link_title' => 'required|string|max:200',
            'link_url' => 'required|string|max:500',
            'link_target' => 'nullable|in:_blank,_self',
            'link_type' => 'nullable|in:link,banner',
            'order_index' => 'nullable|integer',
            'link_image' => 'nullable|image|max:4096',
        ]);

        $linkType = $v['link_type'] ?? 'link';
        $normInput = rtrim(strtolower(preg_replace('#^https?://#i', '', trim($v['link_url'])) ?? ''), '/');
        $dup = DB::table('links')
            ->where('id', '!=', (int) $id)
            ->where('link_type', $linkType)
            ->get(['id', 'link_url', 'link_title'])
            ->first(function ($r) use ($normInput) {
                $u = rtrim(strtolower(preg_replace('#^https?://#i', '', trim((string) ($r->link_url ?? ''))) ?? ''), '/');
                return $u !== '' && $u === $normInput;
            });
        if ($dup) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['link_url' => 'URL tautan ini sudah digunakan oleh "' . ($dup->link_title ?? '-') . '".']);
        }

        $payload = [
            'link_title' => trim($v['link_title']),
            'link_url' => trim($v['link_url']),
            'link_target' => $v['link_target'] ?? '_blank',
            'link_type' => $linkType,
            'order_index' => $v['order_index'] ?? 0,
            'updated_at' => now(),
        ];

        $image = $this->uploadImage($request, 'link_image', 'links');
        if ($image) {
            $payload['link_image'] = $image;
        }

        DB::table('links')->where('id', $id)->update($payload);

        return redirect()->back()->with('success', 'Tautan terkait berhasil diperbarui.');
    }

    public function delete_link($id)
    {
        DB::table('links')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Tautan berhasil dihapus.');
    }
}
