<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesPublikasiShowcase
{
    private function storeGalleryImages(Request $request, string $table, string $foreignKey, int $parentId, string $folder): void
    {
        if (!$request->hasFile('gallery_images') || !Schema::hasTable($table)) {
            return;
        }

        $dest = public_path('uploads/' . $folder);
        if (!File::isDirectory($dest)) {
            File::makeDirectory($dest, 0755, true);
        }

        foreach ((array) $request->file('gallery_images') as $file) {
            if ($file && $file->isValid()) {
                $name = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
                $file->move($dest, $name);
                DB::table($table)->insert([
                    $foreignKey => $parentId,
                    'image_path' => $name,
                    'created_at' => now(),
                ]);
            }
        }
    }

    // 10. Ekstrakurikuler
    public function ekstrakurikuler(Request $request)
    {
        $query = DB::table('extracurriculars');
        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$kw}%")->orWhere('description', 'like', "%{$kw}%"));
        }

        $ekskul = $query->orderBy('name', 'asc')->paginate(15)->withQueryString();

        $bdcMembersMap = [];
        $bdcLastSynced = null;
        if (Schema::hasTable('settings')) {
            $rawMap = DB::table('settings')->where('setting_key', 'ekskul_bdc_members_map')->value('value');
            if ($rawMap) {
                $decoded = json_decode((string) $rawMap, true);
                if (is_array($decoded)) {
                    $bdcMembersMap = $decoded;
                }
            }
            $bdcLastSynced = DB::table('settings')->where('setting_key', 'ekskul_bdc_last_synced_at')->value('value');
        }

        return view('pages.admin.publikasi.ekstrakurikuler', [
            'title' => 'Ekstrakurikuler Sekolah',
            'ekskul' => $ekskul,
            'keyword' => $request->keyword,
            'bdcMembersMap' => $bdcMembersMap,
            'bdcLastSynced' => $bdcLastSynced,
        ]);
    }

    public function sync_ekstrakurikuler_bdc(\App\Services\BenlutuDataCenterSyncService $bdc)
    {
        try {
            $report = $bdc->syncAll(['ekstrakurikuler'], ['dry_run' => false, 'sync_gtk_details' => false]);
            $ek = $report['entities']['ekstrakurikuler'] ?? [];

            if (!empty($ek['error'])) {
                return redirect()->back()->with('error', 'Gagal menarik Ekstrakurikuler dari BENLUTU DATA CENTER: ' . $ek['error']);
            }
            if (!empty($report['errors'])) {
                return redirect()->back()->with('error', 'Gagal sinkronisasi Ekstrakurikuler: ' . implode(' | ', $report['errors']));
            }

            $note = trim((string) ($ek['note'] ?? ''));
            $msg = 'Sinkronisasi Ekstrakurikuler dari BENLUTU DATA CENTER berhasil! '
                . ($note !== '' ? $note : sprintf('%d baru, %d diperbarui.', (int) ($ek['created'] ?? 0), (int) ($ek['updated'] ?? 0)));

            return redirect()->back()->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menghubungi BENLUTU DATA CENTER: ' . $e->getMessage());
        }
    }

    public function create_ekstrakurikuler()
    {
        return view('pages.admin.publikasi.ekstrakurikuler_form', [
            'title' => 'Tambah Ekstrakurikuler',
            'extracurricular' => null,
            'gallery' => collect(),
        ]);
    }

    public function store_ekstrakurikuler(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|max:4096',
            'gallery_images.*' => 'nullable|image|max:4096',
        ]);

        $cover = $this->uploadImage($request, 'cover_image', 'extracurricular');

        $id = DB::table('extracurriculars')->insertGetId([
            'name' => $v['name'],
            'slug' => Str::slug($v['name']) . '-' . time(),
            'description' => $v['description'] ?? null,
            'cover_image' => $cover,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->storeGalleryImages($request, 'extracurricular_images', 'extracurricular_id', $id, 'extracurricular/gallery');

        return redirect()->route('admin.ekstrakurikuler.index')->with('success', 'Data ekstrakurikuler berhasil ditambahkan.');
    }

    public function edit_ekstrakurikuler($id)
    {
        $extracurricular = DB::table('extracurriculars')->where('id', $id)->first();
        abort_if(!$extracurricular, 404);

        $gallery = Schema::hasTable('extracurricular_images')
            ? DB::table('extracurricular_images')->where('extracurricular_id', $id)->orderBy('id', 'desc')->get()
            : collect();

        return view('pages.admin.publikasi.ekstrakurikuler_form', [
            'title' => 'Edit Ekstrakurikuler',
            'extracurricular' => $extracurricular,
            'gallery' => $gallery,
        ]);
    }

    public function update_ekstrakurikuler(Request $request, $id)
    {
        $v = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|max:4096',
            'gallery_images.*' => 'nullable|image|max:4096',
        ]);

        $payload = [
            'name' => $v['name'],
            'description' => $v['description'] ?? null,
            'updated_at' => now(),
        ];

        $cover = $this->uploadImage($request, 'cover_image', 'extracurricular');
        if ($cover) {
            $payload['cover_image'] = $cover;
        }

        DB::table('extracurriculars')->where('id', $id)->update($payload);
        $this->storeGalleryImages($request, 'extracurricular_images', 'extracurricular_id', (int) $id, 'extracurricular/gallery');

        return redirect()->route('admin.ekstrakurikuler.index')->with('success', 'Data ekstrakurikuler berhasil diperbarui.');
    }

    public function delete_ekstrakurikuler($id)
    {
        if (Schema::hasTable('extracurricular_images')) {
            DB::table('extracurricular_images')->where('extracurricular_id', $id)->delete();
        }
        DB::table('extracurriculars')->where('id', $id)->delete();
        return redirect()->route('admin.ekstrakurikuler.index')->with('success', 'Data ekstrakurikuler berhasil dihapus.');
    }

    public function delete_ekstrakurikuler_image($id)
    {
        if (Schema::hasTable('extracurricular_images')) {
            DB::table('extracurricular_images')->where('id', $id)->delete();
        }
        return redirect()->back()->with('success', 'Foto galeri ekstrakurikuler berhasil dihapus.');
    }

    // 11. Prestasi
    public function prestasi(Request $request)
    {
        $query = DB::table('achievements');

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$kw}%")
                ->orWhere('level', 'like', "%{$kw}%")
                ->orWhere('year', 'like', "%{$kw}%"));
        }

        if ($request->filled('level')) {
            $query->where('level', $request->level);
        }

        $prestasi = $query->orderBy('year', 'desc')->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('pages.admin.publikasi.prestasi', [
            'title' => 'Prestasi & Penghargaan',
            'prestasi' => $prestasi,
            'keyword' => $request->keyword,
            'levelFilter' => $request->level,
        ]);
    }

    public function create_prestasi()
    {
        return view('pages.admin.publikasi.prestasi_form', [
            'title' => 'Tambah Prestasi',
            'achievement' => null,
            'gallery' => collect(),
        ]);
    }

    public function store_prestasi(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:200',
            'level' => 'required|string|max:100',
            'year' => 'required|string|max:10',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|max:4096',
            'gallery_images.*' => 'nullable|image|max:4096',
        ]);

        $cover = $this->uploadImage($request, 'cover_image', 'achievement');

        $payload = [
            'name' => $v['name'],
            'slug' => Str::slug($v['name']) . '-' . time(),
            'level' => $v['level'],
            'year' => $v['year'],
            'description' => $v['description'] ?? null,
            'cover_image' => $cover,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('achievements', 'photo')) {
            $payload['photo'] = $cover;
        }

        $id = DB::table('achievements')->insertGetId($payload);
        $this->storeGalleryImages($request, 'achievement_images', 'achievement_id', $id, 'achievement/gallery');

        return redirect()->route('admin.prestasi.index')->with('success', 'Data prestasi berhasil ditambahkan.');
    }

    public function edit_prestasi($id)
    {
        $achievement = DB::table('achievements')->where('id', $id)->first();
        abort_if(!$achievement, 404);

        $gallery = Schema::hasTable('achievement_images')
            ? DB::table('achievement_images')->where('achievement_id', $id)->orderBy('id', 'desc')->get()
            : collect();

        return view('pages.admin.publikasi.prestasi_form', [
            'title' => 'Edit Prestasi',
            'achievement' => $achievement,
            'gallery' => $gallery,
        ]);
    }

    public function update_prestasi(Request $request, $id)
    {
        $v = $request->validate([
            'name' => 'required|string|max:200',
            'level' => 'required|string|max:100',
            'year' => 'required|string|max:10',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|max:4096',
            'gallery_images.*' => 'nullable|image|max:4096',
        ]);

        $payload = [
            'name' => $v['name'],
            'level' => $v['level'],
            'year' => $v['year'],
            'description' => $v['description'] ?? null,
            'updated_at' => now(),
        ];

        $cover = $this->uploadImage($request, 'cover_image', 'achievement');
        if ($cover) {
            $payload['cover_image'] = $cover;
            if (Schema::hasColumn('achievements', 'photo')) {
                $payload['photo'] = $cover;
            }
        }

        DB::table('achievements')->where('id', $id)->update($payload);
        $this->storeGalleryImages($request, 'achievement_images', 'achievement_id', (int) $id, 'achievement/gallery');

        return redirect()->route('admin.prestasi.index')->with('success', 'Data prestasi berhasil diperbarui.');
    }

    public function delete_prestasi($id)
    {
        if (Schema::hasTable('achievement_images')) {
            DB::table('achievement_images')->where('achievement_id', $id)->delete();
        }
        DB::table('achievements')->where('id', $id)->delete();
        return redirect()->route('admin.prestasi.index')->with('success', 'Data prestasi berhasil dihapus.');
    }

    public function delete_prestasi_image($id)
    {
        if (Schema::hasTable('achievement_images')) {
            DB::table('achievement_images')->where('id', $id)->delete();
        }
        return redirect()->back()->with('success', 'Foto galeri prestasi berhasil dihapus.');
    }

    // 12. Fasilitas Sekolah
    public function fasilitas(Request $request)
    {
        $query = DB::table('facilities');
        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$kw}%")->orWhere('description', 'like', "%{$kw}%"));
        }

        $fasilitas = $query->orderBy('name', 'asc')->paginate(10)->withQueryString();

        return view('pages.admin.publikasi.fasilitas', [
            'title' => 'Fasilitas & Sarana Sekolah',
            'fasilitas' => $fasilitas,
            'keyword' => $request->keyword,
        ]);
    }

    public function create_fasilitas()
    {
        return view('pages.admin.publikasi.fasilitas_form', [
            'title' => 'Tambah Fasilitas Sekolah',
            'facility' => null,
            'gallery' => collect(),
        ]);
    }

    public function store_fasilitas(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:200',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|max:4096',
            'gallery_images.*' => 'nullable|image|max:4096',
        ]);

        $cover = $this->uploadImage($request, 'cover_image', 'facility');

        $payload = [
            'name' => $v['name'],
            'slug' => Str::slug($v['name']) . '-' . time(),
            'description' => $v['description'] ?? null,
            'cover_image' => $cover,
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('facilities', 'photo')) {
            $payload['photo'] = $cover;
        }

        $id = DB::table('facilities')->insertGetId($payload);
        $this->storeGalleryImages($request, 'facility_images', 'facility_id', $id, 'facility/gallery');

        return redirect()->route('admin.fasilitas.index')->with('success', 'Data fasilitas berhasil ditambahkan.');
    }

    public function edit_fasilitas($id)
    {
        $facility = DB::table('facilities')->where('id', $id)->first();
        abort_if(!$facility, 404);

        $gallery = Schema::hasTable('facility_images')
            ? DB::table('facility_images')->where('facility_id', $id)->orderBy('id', 'desc')->get()
            : collect();

        return view('pages.admin.publikasi.fasilitas_form', [
            'title' => 'Edit Fasilitas Sekolah',
            'facility' => $facility,
            'gallery' => $gallery,
        ]);
    }

    public function update_fasilitas(Request $request, $id)
    {
        $v = $request->validate([
            'name' => 'required|string|max:200',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|max:4096',
            'gallery_images.*' => 'nullable|image|max:4096',
        ]);

        $payload = [
            'name' => $v['name'],
            'description' => $v['description'] ?? null,
            'updated_at' => now(),
        ];

        $cover = $this->uploadImage($request, 'cover_image', 'facility');
        if ($cover) {
            $payload['cover_image'] = $cover;
            if (Schema::hasColumn('facilities', 'photo')) {
                $payload['photo'] = $cover;
            }
        }

        DB::table('facilities')->where('id', $id)->update($payload);
        $this->storeGalleryImages($request, 'facility_images', 'facility_id', (int) $id, 'facility/gallery');

        return redirect()->route('admin.fasilitas.index')->with('success', 'Data fasilitas berhasil diperbarui.');
    }

    public function delete_fasilitas($id)
    {
        if (Schema::hasTable('facility_images')) {
            DB::table('facility_images')->where('facility_id', $id)->delete();
        }
        DB::table('facilities')->where('id', $id)->delete();
        return redirect()->route('admin.fasilitas.index')->with('success', 'Data fasilitas berhasil dihapus.');
    }

    public function delete_fasilitas_image($id)
    {
        if (Schema::hasTable('facility_images')) {
            DB::table('facility_images')->where('id', $id)->delete();
        }
        return redirect()->back()->with('success', 'Foto galeri fasilitas berhasil dihapus.');
    }
}
