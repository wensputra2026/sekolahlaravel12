<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LmsController extends Controller
{
    public function index(Request $request)
    {
        $activeYear = function_exists('active_school_year') ? active_school_year() : null;
        $activeYearId = $activeYear?->id;
        $hasMateriTa = Schema::hasColumn('materi_belajar', 'tahun_ajaran_id');
        $hasKelasTa = Schema::hasColumn('kelas', 'tahun_ajaran_id');

        $query = DB::table('materi_belajar')
            ->leftJoin('gtk', 'gtk.id', '=', 'materi_belajar.gtk_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'materi_belajar.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'materi_belajar.kelas_id')
            ->when($activeYearId && $hasMateriTa, fn ($q) => $q->where(fn ($sub) => $sub->where('materi_belajar.tahun_ajaran_id', $activeYearId)->orWhereNull('materi_belajar.tahun_ajaran_id')))
            ->select(
                'materi_belajar.*',
                'gtk.nama as nama_guru',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas'
            );

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(function ($q) use ($kw) {
                $q->where('materi_belajar.judul', 'like', "%{$kw}%")
                  ->orWhere('gtk.nama', 'like', "%{$kw}%")
                  ->orWhere('mata_pelajaran.nama', 'like', "%{$kw}%")
                  ->orWhere('kelas.nama', 'like', "%{$kw}%");
            });
        }

        if ($request->filled('kelas_id')) {
            $query->where('materi_belajar.kelas_id', $request->kelas_id);
        }

        $hasSemesterCol = Schema::hasColumn('materi_belajar', 'semester');
        if ($hasSemesterCol && $request->filled('semester')) {
            $query->where('materi_belajar.semester', $request->semester);
        }

        // Summary KPI counts
        $kpiBase = DB::table('materi_belajar')
            ->when($activeYearId && $hasMateriTa, fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $activeYearId)->orWhereNull('tahun_ajaran_id')));
        $totalCount = (clone $kpiBase)->count();
        $aktifCount = Schema::hasColumn('materi_belajar', 'is_active')
            ? (clone $kpiBase)->where('is_active', 1)->count()
            : $totalCount;
        $draftCount = max(0, $totalCount - $aktifCount);

        $materi = $query->orderBy('materi_belajar.id', 'desc')->paginate(10)->withQueryString();

        // Preload interaction metrics (akses_count & komentar_count) for current page items
        $materiIds = $materi->pluck('id')->all();
        $aksesCounts = [];
        $komentarCounts = [];

        if (!empty($materiIds)) {
            if (Schema::hasTable('materi_belajar_log')) {
                $fkCol = Schema::hasColumn('materi_belajar_log', 'materi_belajar_id') ? 'materi_belajar_id' : 'materi_id';
                if (Schema::hasColumn('materi_belajar_log', $fkCol)) {
                    $aksesCounts = DB::table('materi_belajar_log')
                        ->whereIn($fkCol, $materiIds)
                        ->select($fkCol, DB::raw('COUNT(*) as total'))
                        ->groupBy($fkCol)
                        ->pluck('total', $fkCol)
                        ->all();
                }
            }

            if (Schema::hasTable('materi_belajar_komentar')) {
                $fkCol = Schema::hasColumn('materi_belajar_komentar', 'materi_belajar_id') ? 'materi_belajar_id' : 'materi_id';
                if (Schema::hasColumn('materi_belajar_komentar', $fkCol)) {
                    $komentarCounts = DB::table('materi_belajar_komentar')
                        ->whereIn($fkCol, $materiIds)
                        ->select($fkCol, DB::raw('COUNT(*) as total'))
                        ->groupBy($fkCol)
                        ->pluck('total', $fkCol)
                        ->all();
                }
            }
        }

        foreach ($materi as $item) {
            $item->akses_count = (int) ($aksesCounts[$item->id] ?? 0);
            $item->komentar_count = (int) ($komentarCounts[$item->id] ?? 0);
            $item->resource_url = $this->resolveResourceUrl($item);
        }

        $kelasList = DB::table('kelas')
            ->when($activeYearId && $hasKelasTa, fn ($q) => $q->where('tahun_ajaran_id', $activeYearId))
            ->orderBy('nama', 'asc')
            ->get();
        $gtkList = DB::table('gtk')->orderBy('nama', 'asc')->get(['id', 'nama']);
        $mapelList = DB::table('mata_pelajaran')
            ->whereRaw("LOWER(COALESCE(status,'aktif')) IN ('aktif', 'active')")
            ->orderBy('nama', 'asc')
            ->get(['id', 'nama']);

        $defaultSemester = str_contains(strtolower((string) ($activeYear->semester ?? '')), 'genap') ? 'Genap' : 'Ganjil';

        return view('pages.admin.lms.index', [
            'title' => 'Materi Belajar (LMS)',
            'materi' => $materi,
            'kelasList' => $kelasList,
            'gtkList' => $gtkList,
            'mapelList' => $mapelList,
            'keyword' => $request->keyword,
            'kelas_id' => $request->kelas_id,
            'semester' => $request->semester,
            'defaultSemester' => $defaultSemester,
            'summary' => [
                'total' => $totalCount,
                'aktif' => $aktifCount,
                'draft' => $draftCount,
            ],
        ]);
    }

    public function resolveResourceUrl(object|array $materi): ?string
    {
        $m = (array) $materi;
        $linkUrl = trim((string) ($m['link_url'] ?? ''));
        if ($linkUrl !== '') {
            return $linkUrl;
        }

        $filePath = trim((string) ($m['file_path'] ?? ''), "/ \t\n\r\0\x0B");
        if ($filePath === '') {
            return null;
        }

        if (str_starts_with($filePath, 'http://') || str_starts_with($filePath, 'https://')) {
            return $filePath;
        }

        $baseName = basename($filePath);
        $candidates = [
            $filePath,
            'uploads/materi_belajar/' . $baseName,
            'uploads/materi/' . $baseName,
            'uploads/' . $baseName,
        ];

        foreach ($candidates as $cand) {
            if (file_exists(public_path($cand)) && !is_dir(public_path($cand))) {
                return asset($cand);
            }
        }

        return asset($filePath);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'gtk_id' => 'nullable|integer',
            'mata_pelajaran_id' => 'nullable|integer',
            'kelas_id' => 'nullable|string|max:30',
            'semester' => 'required|in:Ganjil,Genap',
            'tipe' => 'nullable|string|max:50',
            'link_url' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
            'file_materi' => 'nullable|file|max:10240',
        ]);

        $filePath = null;
        if ($request->hasFile('file_materi')) {
            $file = $request->file('file_materi');
            $dir = public_path('uploads/materi_belajar');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $name = time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file->getClientOriginalName());
            $file->move($dir, $name);
            $filePath = 'uploads/materi_belajar/' . $name;
        }

        $rawTarget = trim((string) ($validated['kelas_id'] ?? ''));

        $basePayload = [
            'gtk_id' => $validated['gtk_id'] ?? null,
            'mata_pelajaran_id' => $validated['mata_pelajaran_id'] ?? null,
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'tipe' => ($validated['tipe'] ?? null) ?: ($filePath ? 'file' : (!empty($validated['link_url']) ? 'link' : 'teks')),
            'file_path' => $filePath,
            'link_url' => $validated['link_url'] ?? null,
            'is_active' => $request->has('is_active') ? ($request->boolean('is_active') ? 1 : 0) : 1,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('materi_belajar', 'semester')) {
            $basePayload['semester'] = $validated['semester'];
        }
        $activeYear = function_exists('active_school_year') ? active_school_year() : null;
        if ($activeYear && Schema::hasColumn('materi_belajar', 'tahun_ajaran_id')) {
            $basePayload['tahun_ajaran_id'] = (int) $activeYear->id;
        }

        if (str_starts_with($rawTarget, 'tingkat:')) {
            $targetTingkat = strtoupper(trim(substr($rawTarget, 8)));
            $aliases = ['X' => ['X', '10'], 'XI' => ['XI', '11'], 'XII' => ['XII', '12']][$targetTingkat] ?? [$targetTingkat];
            $kelasIds = DB::table('kelas')
                ->when($activeYear && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                ->where(function ($q) use ($aliases, $targetTingkat) {
                    $q->whereIn(DB::raw("UPPER(TRIM(COALESCE(tingkat, '')))"), $aliases)
                      ->orWhere('nama', 'like', $targetTingkat . ' %');
                })
                ->orderBy('nama')
                ->pluck('id');

            if ($kelasIds->isEmpty()) {
                return redirect()->back()->with('error', 'Tidak ada kelas aktif pada Tingkat ' . $targetTingkat . '.');
            }
            foreach ($kelasIds as $kid) {
                $row = $basePayload;
                $row['kelas_id'] = (int) $kid;
                DB::table('materi_belajar')->insert($row);
            }
            return redirect()->route('admin.materi.index')->with('success', 'Materi belajar berhasil ditambahkan untuk ' . $kelasIds->count() . ' kelas Tingkat ' . $targetTingkat . '.');
        }

        $basePayload['kelas_id'] = ($rawTarget !== '' && ctype_digit($rawTarget)) ? (int) $rawTarget : null;
        DB::table('materi_belajar')->insert($basePayload);

        return redirect()->route('admin.materi.index')->with('success', 'Materi belajar berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $existing = DB::table('materi_belajar')->where('id', $id)->first();
        if (!$existing) {
            abort(404);
        }

        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'gtk_id' => 'nullable|integer',
            'mata_pelajaran_id' => 'nullable|integer',
            'kelas_id' => 'nullable|integer',
            'semester' => 'required|in:Ganjil,Genap',
            'tipe' => 'nullable|string|max:50',
            'link_url' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
            'file_materi' => 'nullable|file|max:10240',
        ]);

        $filePath = $existing->file_path;
        if ($request->hasFile('file_materi')) {
            $file = $request->file('file_materi');
            $dir = public_path('uploads/materi_belajar');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $name = time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file->getClientOriginalName());
            $file->move($dir, $name);
            $filePath = 'uploads/materi_belajar/' . $name;
        }

        $update = [
            'gtk_id' => $validated['gtk_id'] ?? null,
            'mata_pelajaran_id' => $validated['mata_pelajaran_id'] ?? null,
            'kelas_id' => $validated['kelas_id'] ?? null,
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'tipe' => ($validated['tipe'] ?? null) ?: ($filePath ? 'file' : (!empty($validated['link_url']) ? 'link' : 'teks')),
            'file_path' => $filePath,
            'link_url' => $validated['link_url'] ?? null,
            'is_active' => $request->boolean('is_active') ? 1 : 0,
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('materi_belajar', 'semester')) {
            $update['semester'] = $validated['semester'];
        }

        DB::table('materi_belajar')->where('id', $id)->update($update);

        return redirect()->route('admin.materi.index')->with('success', 'Materi belajar berhasil diperbarui.');
    }

    public function destroy($id)
    {
        DB::table('materi_belajar')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Materi belajar berhasil dihapus.');
    }
}
