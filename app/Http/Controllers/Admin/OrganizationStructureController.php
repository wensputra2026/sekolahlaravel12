<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OrganizationChartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class OrganizationStructureController extends Controller
{
    public function __construct(private readonly OrganizationChartService $orgService)
    {
    }

    private function clearCaches(): void
    {
        try {
            Cache::forget('public_sitemap_xml_v1');
            Cache::forget('global_school_data');
        } catch (\Throwable) {
        }
    }

    public function index(Request $request)
    {
        $nodes = $this->orgService->getNodes(false);
        $gtkList = Schema::hasTable('gtk')
            ? DB::table('gtk')
                ->where(fn ($q) => $q->whereNull('keluar_karena')->orWhere('keluar_karena', ''))
                ->orderBy('nama')
                ->get(['id', 'nama', 'nip', 'foto', 'jk', 'jenis_ptk'])
                ->map(fn ($g) => [
                    'id' => (int) $g->id,
                    'nama' => (string) $g->nama,
                    'nip' => (string) ($g->nip ?? ''),
                    'jenis_ptk' => (string) ($g->jenis_ptk ?? ''),
                    'avatar_url' => person_avatar($g->foto ?? null, $g->jk ?? null, 'gtk'),
                ])
                ->all()
            : [];

        $tab = $request->query('tab', 'design');
        if (!in_array($tab, ['design', 'list'], true)) {
            $tab = 'design';
        }

        return view('pages.admin.publikasi.struktur-organisasi', [
            'title' => 'Struktur Organisasi Sekolah',
            'nodes' => $nodes,
            'gtkList' => $gtkList,
            'tab' => $tab,
        ]);
    }

    public function printChart()
    {
        $site = app(\App\Services\PublicSiteData::class)->globalData();
        return view('public.organization', [
            'publicSite' => $site,
            'site' => $site,
            'title' => 'Cetak Struktur Organisasi',
            'nodes' => $this->orgService->getNodes(true),
            'chart' => $this->orgService->getOfficialChartData(),
            'isAdminPrint' => true,
        ]);
    }

    private function storeNodePhoto(Request $request, ?string $currentPhoto = null): array
    {
        $photoPath = $currentPhoto;
        if ($request->boolean('remove_photo')) {
            $photoPath = null;
        }

        if (!$request->hasFile('photo')) {
            return ['ok' => true, 'path' => $photoPath];
        }

        $file = $request->file('photo');
        if (!$file || !$file->isValid()) {
            return ['ok' => false, 'error' => 'File foto gagal diunggah (ukuran melebihi batas server atau file rusak).'];
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?: 'jpg'));
        $filename = time() . '_' . Str::random(8) . '.' . $ext;

        foreach (['uploads/organization', 'uploads/sambutan', 'uploads'] as $relDir) {
            $dir = public_path($relDir);
            try {
                if (!is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                if (is_dir($dir) && is_writable($dir)) {
                    $file->move($dir, $filename);
                    return ['ok' => true, 'path' => $relDir . '/' . $filename];
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return ['ok' => false, 'error' => 'Folder unggahan server tidak dapat ditulisi. Periksa izin folder uploads.'];
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'position' => 'required|string|max:160',
            'name' => 'nullable|string|max:160',
            'nip' => 'nullable|string|max:60',
            'parent_id' => 'nullable|integer|exists:organization_structure,id',
            'gtk_id' => 'nullable|integer',
            'order_index' => 'nullable|integer|min:0',
            'branch_side' => 'nullable|in:center,left,right',
            'connector_from' => 'nullable|in:bottom,left,right,top',
            'status' => 'nullable|in:Active,Inactive',
            'photo' => 'nullable|image|max:3072',
        ], [
            'position.required' => 'Nama jabatan wajib diisi.',
            'photo.image' => 'File foto harus berupa gambar (JPG/PNG/WebP).',
            'photo.max' => 'Ukuran foto maksimal 3 MB.',
        ]);

        $gtkId = !empty($v['gtk_id']) ? (int) $v['gtk_id'] : null;
        $name = trim((string) ($v['name'] ?? ''));
        $nip = trim((string) ($v['nip'] ?? ''));

        if ($gtkId && Schema::hasTable('gtk')) {
            $gtk = DB::table('gtk')->where('id', $gtkId)->first(['nama', 'nip']);
            if ($gtk) {
                if ($name === '') $name = (string) $gtk->nama;
                if ($nip === '') $nip = (string) ($gtk->nip ?? '');
            }
        }

        $upload = $this->storeNodePhoto($request, null);
        if (!$upload['ok']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }
        $photoPath = $upload['path'];

        $branchSide = $v['branch_side'] ?? 'center';
        $connectorFrom = $v['connector_from'] ?? match ($branchSide) {
            'left' => 'right',
            'right' => 'left',
            default => 'bottom',
        };

        $orderIndex = isset($v['order_index'])
            ? (int) $v['order_index']
            : ((int) DB::table('organization_structure')->max('order_index') + 1);

        $now = now();
        $cols = Schema::getColumnListing('organization_structure');
        $payload = array_intersect_key([
            'parent_id' => !empty($v['parent_id']) ? (int) $v['parent_id'] : null,
            'gtk_id' => $gtkId,
            'name' => $name !== '' ? $name : trim($v['position']),
            'position' => trim($v['position']),
            'nip' => $nip !== '' ? $nip : null,
            'photo' => $photoPath,
            'order_index' => $orderIndex,
            'branch_side' => $branchSide,
            'connector_from' => $connectorFrom,
            'status' => $v['status'] ?? 'Active',
            'created_at' => $now,
            'updated_at' => $now,
        ], array_flip($cols));

        DB::table('organization_structure')->insert($payload);

        $this->clearCaches();

        return redirect()->route('admin.struktur_organisasi.index', ['tab' => $request->input('redirect_tab', 'design')])
            ->with('success', 'Jabatan "' . trim($v['position']) . '" berhasil ditambahkan ke Struktur Organisasi.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $existing = DB::table('organization_structure')->where('id', $id)->first();
        if (!$existing) {
            return redirect()->back()->with('error', 'Data jabatan tidak ditemukan.');
        }

        $v = $request->validate([
            'position' => 'required|string|max:160',
            'name' => 'nullable|string|max:160',
            'nip' => 'nullable|string|max:60',
            'parent_id' => 'nullable|integer',
            'gtk_id' => 'nullable|integer',
            'order_index' => 'nullable|integer|min:0',
            'branch_side' => 'nullable|in:center,left,right',
            'connector_from' => 'nullable|in:bottom,left,right,top',
            'status' => 'nullable|in:Active,Inactive',
            'photo' => 'nullable|image|max:3072',
            'remove_photo' => 'nullable|boolean',
        ], [
            'position.required' => 'Nama jabatan wajib diisi.',
            'photo.image' => 'File foto harus berupa gambar (JPG/PNG/WebP).',
            'photo.max' => 'Ukuran foto maksimal 3 MB.',
        ]);

        $parentId = !empty($v['parent_id']) ? (int) $v['parent_id'] : null;
        if ($parentId === $id || ($parentId !== null && !DB::table('organization_structure')->where('id', $parentId)->exists())) {
            $parentId = null;
        }

        $gtkId = !empty($v['gtk_id']) ? (int) $v['gtk_id'] : null;
        $name = trim((string) ($v['name'] ?? ''));
        $nip = trim((string) ($v['nip'] ?? ''));

        if ($gtkId && Schema::hasTable('gtk')) {
            $gtk = DB::table('gtk')->where('id', $gtkId)->first(['nama', 'nip']);
            if ($gtk) {
                if ($name === '') $name = (string) $gtk->nama;
                if ($nip === '') $nip = (string) ($gtk->nip ?? '');
            }
        }

        $upload = $this->storeNodePhoto($request, $existing->photo ?? null);
        if (!$upload['ok']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }
        $photoPath = $upload['path'];

        $branchSide = $v['branch_side'] ?? ($existing->branch_side ?? 'center');
        $connectorFrom = $v['connector_from'] ?? match ($branchSide) {
            'left' => 'right',
            'right' => 'left',
            default => 'bottom',
        };

        $cols = Schema::getColumnListing('organization_structure');
        $payload = array_intersect_key([
            'parent_id' => $parentId,
            'gtk_id' => $gtkId,
            'name' => $name !== '' ? $name : trim($v['position']),
            'position' => trim($v['position']),
            'nip' => $nip !== '' ? $nip : null,
            'photo' => $photoPath,
            'order_index' => isset($v['order_index']) ? (int) $v['order_index'] : (int) ($existing->order_index ?? 0),
            'branch_side' => $branchSide,
            'connector_from' => $connectorFrom,
            'status' => $v['status'] ?? ($existing->status ?? 'Active'),
            'updated_at' => now(),
        ], array_flip($cols));

        DB::table('organization_structure')->where('id', $id)->update($payload);

        $this->clearCaches();

        return redirect()->route('admin.struktur_organisasi.index', ['tab' => $request->input('redirect_tab', 'design')])
            ->with('success', 'Jabatan "' . trim($v['position']) . '" berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $existing = DB::table('organization_structure')->where('id', $id)->first();
        if ($existing) {
            // Re-attach children to deleted node's parent so no node becomes broken
            DB::table('organization_structure')
                ->where('parent_id', $id)
                ->update(['parent_id' => $existing->parent_id, 'updated_at' => now()]);
            DB::table('organization_structure')->where('id', $id)->delete();
            $this->clearCaches();
        }

        return redirect()->back()->with('success', 'Data jabatan berhasil dihapus dari Struktur Organisasi.');
    }

    public function saveDesign(Request $request): JsonResponse
    {
        $v = $request->validate([
            'nodes' => 'required|array',
            'nodes.*.id' => 'required|integer|exists:organization_structure,id',
            'nodes.*.parent_id' => 'nullable|integer',
            'nodes.*.branch_side' => 'nullable|in:center,left,right',
            'nodes.*.connector_from' => 'nullable|in:bottom,left,right,top',
            'nodes.*.position_x' => 'nullable|numeric',
            'nodes.*.position_y' => 'nullable|numeric',
        ]);

        $now = now();
        DB::transaction(function () use ($v, $now) {
            foreach ($v['nodes'] as $item) {
                $id = (int) $item['id'];
                $pid = isset($item['parent_id']) && $item['parent_id'] !== null && (int) $item['parent_id'] !== $id
                    ? (int) $item['parent_id']
                    : null;

                DB::table('organization_structure')->where('id', $id)->update([
                    'parent_id' => $pid,
                    'branch_side' => $item['branch_side'] ?? 'center',
                    'connector_from' => $item['connector_from'] ?? 'bottom',
                    'position_x' => isset($item['position_x']) ? round((float) $item['position_x'], 2) : null,
                    'position_y' => isset($item['position_y']) ? round((float) $item['position_y'], 2) : null,
                    'updated_at' => $now,
                ]);
            }
        });

        $this->clearCaches();

        return response()->json([
            'ok' => true,
            'message' => 'Tata letak bagan struktur organisasi berhasil disimpan.',
        ]);
    }

    public function syncFromGtk(): RedirectResponse
    {
        if (!Schema::hasTable('gtk_tugas') || !Schema::hasTable('tugas_tambahan') || !Schema::hasTable('gtk')) {
            return redirect()->back()->with('error', 'Tabel tugas tambahan GTK tidak tersedia.');
        }

        $rootId = DB::table('organization_structure')->whereNull('parent_id')->orderBy('order_index')->value('id');
        $now = now();

        if (!$rootId) {
            $ks = DB::table('gtk_tugas as gt')
                ->join('tugas_tambahan as tt', 'tt.id', '=', 'gt.tugas_tambahan_id')
                ->join('gtk as g', 'g.id', '=', 'gt.gtk_id')
                ->whereRaw("LOWER(tt.nama_tugas) LIKE '%kepala sekolah%' AND LOWER(tt.nama_tugas) NOT LIKE '%wakil%'")
                ->select('g.id', 'g.nama', 'g.nip', 'g.foto')
                ->first();

            $rootId = DB::table('organization_structure')->insertGetId([
                'parent_id' => null,
                'gtk_id' => $ks ? (int) $ks->id : null,
                'name' => $ks ? $ks->nama : 'Kepala Sekolah',
                'position' => 'Kepala Sekolah',
                'nip' => $ks->nip ?? null,
                'photo' => $ks->foto ?? null,
                'order_index' => 1,
                'branch_side' => 'center',
                'connector_from' => 'bottom',
                'status' => 'Active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $added = 0;
        $order = (int) DB::table('organization_structure')->max('order_index') + 1;

        // 1. Pull directly from gtk.tugas_tambahan (Wakasek, Kepala Lab, Kepala Perpus, Kepala TU)
        $directLeaders = DB::table('gtk')
            ->where(fn ($q) => $q->whereNull('keluar_karena')->orWhere('keluar_karena', ''))
            ->whereNotNull('tugas_tambahan')
            ->where('tugas_tambahan', '!=', '')
            ->get(['id as gtk_id', 'nama', 'nip', 'foto', 'tugas_tambahan as nama_tugas']);

        // 2. Also check gtk_tugas + tugas_tambahan
        $relLeaders = DB::table('gtk_tugas as gt')
            ->join('tugas_tambahan as tt', 'tt.id', '=', 'gt.tugas_tambahan_id')
            ->join('gtk as g', 'g.id', '=', 'gt.gtk_id')
            ->whereRaw("(LOWER(tt.nama_tugas) LIKE '%wakil kepala%' OR LOWER(tt.nama_tugas) LIKE '%wakasek%' OR LOWER(tt.nama_tugas) LIKE '%kurikulum%' OR LOWER(tt.nama_tugas) LIKE '%kesiswaan%' OR LOWER(tt.nama_tugas) LIKE '%sarpras%' OR LOWER(tt.nama_tugas) LIKE '%humas%' OR LOWER(tt.nama_tugas) LIKE '%tata usaha%' OR LOWER(tt.nama_tugas) LIKE '%laboratorium%' OR LOWER(tt.nama_tugas) LIKE '%perpustakaan%')")
            ->select('g.id as gtk_id', 'g.nama', 'g.nip', 'g.foto', 'tt.nama_tugas')
            ->orderBy('tt.id')
            ->get();

        $allCandidates = $directLeaders->concat($relLeaders);
        $addedGtkIds = DB::table('organization_structure')->whereNotNull('gtk_id')->pluck('gtk_id')->map(fn ($v) => (int) $v)->all();

        foreach ($allCandidates as $ld) {
            $posLower = strtolower(trim((string) $ld->nama_tugas));
            if ($posLower === '' || str_contains($posLower, 'wali kelas') || (str_contains($posLower, 'kepala sekolah') && !str_contains($posLower, 'wakil'))) {
                continue;
            }
            if (in_array((int) $ld->gtk_id, $addedGtkIds, true)) {
                continue;
            }
            $isTu = str_contains($posLower, 'tata usaha');
            $prettyPos = match (true) {
                str_contains($posLower, 'kurikulum') => 'Wakasek Bidang Kurikulum',
                str_contains($posLower, 'kesiswaan') => 'Wakasek Bidang Kesiswaan',
                str_contains($posLower, 'sarpras') || str_contains($posLower, 'sarpen') => 'Wakasek Bidang Sarpras',
                str_contains($posLower, 'humas') => 'Wakasek Bidang Humas',
                str_contains($posLower, 'laboratorium') => 'Kepala Laboratorium',
                str_contains($posLower, 'perpustakaan') => 'Kepala Perpustakaan',
                $isTu => 'Kepala Tata Usaha',
                default => trim((string) $ld->nama_tugas),
            };

            // Avoid duplicate slot for same standard role
            if (DB::table('organization_structure')->whereRaw('LOWER(position) = ?', [strtolower($prettyPos)])->exists()) {
                continue;
            }

            DB::table('organization_structure')->insert([
                'parent_id' => (int) $rootId,
                'gtk_id' => (int) $ld->gtk_id,
                'name' => $ld->nama,
                'position' => $prettyPos,
                'nip' => $ld->nip,
                'photo' => $ld->foto,
                'order_index' => $order++,
                'branch_side' => $isTu ? 'right' : 'center',
                'connector_from' => $isTu ? 'left' : 'bottom',
                'status' => 'Active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $addedGtkIds[] = (int) $ld->gtk_id;
            $added++;
        }

        $this->clearCaches();

        return redirect()->route('admin.struktur_organisasi.index', ['tab' => 'design'])
            ->with('success', $added > 0
                ? "Berhasil menambahkan {$added} jabatan baru dari data Tugas Tambahan GTK."
                : 'Semua jabatan struktural GTK sudah sinkron dengan bagan organisasi.');
    }
}
