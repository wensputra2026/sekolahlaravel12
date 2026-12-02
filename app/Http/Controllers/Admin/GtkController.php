<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gtk;
use App\Models\TahunAjaran;
use App\Services\GtkProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class GtkController extends Controller
{
    public function __construct(private readonly GtkProfileService $profileService)
    {
    }

    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $limit = ($perPage === 'all') ? 2000 : max(10, (int) $perPage);
        $filterTahunAjaran = $request->get('tahun_ajaran_id');

        $activeYear = TahunAjaran::current();
        $tahunAjaranAll = TahunAjaran::orderByDesc('id')->get();

        $query = Gtk::query();

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', "%{$keyword}%")
                  ->orWhere('nip', 'like', "%{$keyword}%")
                  ->orWhere('nik', 'like', "%{$keyword}%")
                  ->orWhere('nuptk', 'like', "%{$keyword}%")
                  ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        if ($filterTahunAjaran && $filterTahunAjaran !== 'all' && Schema::hasColumn('gtk', 'tahun_ajaran_id')) {
            $query->where('tahun_ajaran_id', $filterTahunAjaran);
        }

        if ($request->filled('jenis_ptk')) {
            $query->where('jenis_ptk', $request->jenis_ptk);
        }

        if ($request->filled('status_kepegawaian')) {
            $query->where('status_kepegawaian', $request->status_kepegawaian);
        }

        $gtk = $query->orderBy('nama', 'asc')
            ->paginate($limit, ['*'], 'page_gtk')
            ->withQueryString();

        $gtkIds = $gtk->getCollection()->pluck('id')->all();

        $tugasTambahanMap = [];
        $kelasMap = [];
        $mapelMap = [];

        if (!empty($gtkIds)) {
            if (Schema::hasTable('gtk_tugas') && Schema::hasTable('tugas_tambahan')) {
                $tugasRows = DB::table('gtk_tugas')
                    ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                    ->whereIn('gtk_tugas.gtk_id', $gtkIds)
                    ->when($activeYear, fn ($q) => $q->where('gtk_tugas.tahun_ajaran_id', $activeYear->id))
                    ->select('gtk_tugas.gtk_id', 'tugas_tambahan.nama_tugas')
                    ->get();
                foreach ($tugasRows as $row) {
                    $tugasTambahanMap[$row->gtk_id][] = $row->nama_tugas;
                }
            }

            if (Schema::hasTable('kelas')) {
                $kelasRows = DB::table('kelas')
                    ->whereIn('wali_kelas_id', $gtkIds)
                    ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                    ->select('id', 'nama', 'wali_kelas_id')
                    ->get();
                foreach ($kelasRows as $row) {
                    $kelasMap[$row->wali_kelas_id][] = $row->nama;
                }
            }

            if ($activeYear && Schema::hasTable('guru_mapel')) {
                $mapelRows = DB::table('guru_mapel')
                    ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
                    ->join('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
                    ->whereIn('guru_mapel.gtk_id', $gtkIds)
                    ->where('guru_mapel.tahun_ajaran_id', $activeYear->id)
                    ->select('guru_mapel.gtk_id', 'mata_pelajaran.nama as mapel_nama', 'kelas.nama as kelas_nama')
                    ->get();
                foreach ($mapelRows as $row) {
                    $mapelMap[$row->gtk_id][] = "{$row->mapel_nama} ({$row->kelas_nama})";
                }
            }
        }

        return view('pages.admin.master.gtk.index', [
            'title' => 'Data GTK',
            'gtk' => $gtk,
            'perPage' => $perPage,
            'keyword' => $request->keyword,
            'filter_tahun_ajaran' => $filterTahunAjaran,
            'selected_jenis_ptk' => $request->jenis_ptk,
            'selected_status' => $request->status_kepegawaian,
            'active_year' => $activeYear,
            'tahun_ajaran_all' => $tahunAjaranAll,
            'tugas_tambahan_map' => $tugasTambahanMap,
            'kelas_map' => $kelasMap,
            'mapel_map' => $mapelMap,
        ]);
    }

    public function create()
    {
        return view('pages.admin.master.gtk.form', array_merge(
            $this->profileService->loadFormContext(null),
            [
                'title' => 'Tambah GTK',
                'page_gtk' => request()->query('page_gtk'),
            ]
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:150',
            'nik' => 'required|string|max:30|unique:gtk,nik',
            'jk' => 'required|in:L,P',
            'foto' => 'nullable|image|max:3072',
        ]);

        $gtk = $this->profileService->saveProfile($request, null, true);

        return redirect()->route('admin.master.gtk.index')
            ->with('success', "Data GTK ({$gtk->nama}) berhasil ditambahkan.");
    }

    public function show($id)
    {
        $gtk = Gtk::findOrFail($id);

        return view('pages.admin.master.gtk.show', [
            'title' => 'Profil GTK: ' . $gtk->nama,
            'gtk' => $gtk,
        ]);
    }

    public function edit(Request $request, $id)
    {
        $gtk = Gtk::findOrFail($id);

        return view('pages.admin.master.gtk.form', array_merge(
            $this->profileService->loadFormContext($gtk),
            [
                'title' => 'Edit GTK',
                'page_gtk' => $request->query('page_gtk'),
            ]
        ));
    }

    public function update(Request $request, $id)
    {
        $gtk = Gtk::findOrFail($id);

        $request->validate([
            'nama' => 'required|string|max:150',
            'nik' => ['required', 'string', 'max:30', Rule::unique('gtk', 'nik')->ignore($gtk->id)],
            'jk' => 'required|in:L,P',
            'foto' => 'nullable|image|max:3072',
        ]);

        $this->profileService->saveProfile($request, $gtk->id, true);

        $pageGtk = $request->input('page_gtk', $request->query('page_gtk'));

        return redirect()
            ->route('admin.master.gtk.edit', array_filter(['id' => $gtk->id, 'page_gtk' => $pageGtk]))
            ->with('active_tab', $request->input('active_tab', 'identitas'))
            ->with('success', 'Data GTK berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        $gtk = Gtk::findOrFail($id);
        $gtk->delete();

        if (Schema::hasTable('gtk_tugas')) {
            DB::table('gtk_tugas')->where('gtk_id', $id)->delete();
        }
        if (Schema::hasTable('users')) {
            DB::table('users')->where('id_gtk', $id)->delete();
        }

        $pageGtk = $request->input('page_gtk', $request->query('page_gtk'));

        return redirect()
            ->route('admin.master.gtk.index', array_filter(['page_gtk' => $pageGtk]))
            ->with('success', 'Data GTK berhasil dihapus.');
    }

    public function import_view()
    {
        return view('pages.admin.master.shared.import', [
            'title' => 'Import Data GTK',
            'subtitle' => 'Impor massal data Guru dan Tenaga Kependidikan.',
            'moduleLabel' => 'Data GTK',
            'backUrl' => route('admin.master.gtk.index'),
            'templateUrl' => route('admin.master.gtk.download_template'),
            'importUrl' => route('admin.master.gtk.import'),
            'headers' => ['Nama Lengkap', 'JK (L/P)', 'NIP', 'NUPTK', 'Jenis PTK', 'Status Kepegawaian', 'Email', 'HP'],
            'notes' => [
                'Nama Lengkap dan JK (L atau P) wajib diisi.',
                'Jika NIP sudah ada, data akan diperbarui.',
            ],
        ]);
    }

    public function download_template()
    {
        return \App\Support\ExcelHelper::download(
            'template_gtk.xlsx',
            ['Nama Lengkap', 'JK', 'NIP', 'NUPTK', 'Jenis PTK', 'Status Kepegawaian', 'Email', 'HP'],
            [
                ['Budi Santoso, S.Pd', 'L', '198001012005011001', '1234567890123456', 'Guru', 'PNS', 'budi@smanben.sch.id', '081234567890'],
            ],
            'Template GTK'
        );
    }

    public function import(Request $request)
    {
        $request->validate(['file_excel' => 'required|file|max:20480']);
        $file = $request->file('file_excel');
        $ext = $file->getClientOriginalExtension();

        /** @var \App\Services\DapodikImportService $dapodik */
        $dapodik = app(\App\Services\DapodikImportService::class);
        $detected = $dapodik->detectType($file->getRealPath(), $ext);

        if (in_array($detected, ['gtk', 'profil_sekolah'], true)) {
            $res = $dapodik->run($file->getRealPath(), $ext, $detected, ['dry_run' => false]);
            return redirect()->route('admin.master.gtk.index')->with(
                'success',
                "Update-Import Dapodik GTK selesai: {$res['created']} baru, {$res['updated']} diperbarui, {$res['unchanged']} sama."
            );
        }

        $imported = 0;
        $allRows = \App\Support\ExcelHelper::readRows($file->getRealPath(), $ext);
        foreach (array_slice($allRows, 1) as $row) {
            $nama = trim((string) ($row[0] ?? ''));
            if ($nama === '') continue;

            $jk = strtoupper(trim((string) ($row[1] ?? 'L')));
            $jk = in_array($jk, ['L', 'P'], true) ? $jk : 'L';
            $nip = trim((string) ($row[2] ?? '')) ?: null;

            $payload = [
                'nama' => $nama,
                'jk' => $jk,
                'nip' => $nip,
                'nuptk' => trim((string) ($row[3] ?? '')) ?: null,
                'jenis_ptk' => trim((string) ($row[4] ?? '')) ?: 'Guru',
                'status_kepegawaian' => trim((string) ($row[5] ?? '')) ?: null,
                'email' => trim((string) ($row[6] ?? '')) ?: null,
                'hp' => trim((string) ($row[7] ?? '')) ?: null,
            ];

            if ($nip) {
                Gtk::updateOrCreate(['nip' => $nip], $payload);
            } else {
                Gtk::create($payload);
            }
            $imported++;
        }

        return redirect()->route('admin.master.gtk.index')->with('success', "Berhasil mengimpor {$imported} data GTK.");
    }

    public function copyData(Request $request)
    {
        $sourceYearId = $request->input('source_year_id');
        $activeYear = TahunAjaran::current();

        if (!$activeYear) {
            return redirect()->back()->with('error', 'Tidak ada tahun ajaran aktif.');
        }

        if ($sourceYearId && (int) $sourceYearId === (int) $activeYear->id) {
            return redirect()->back()->with('error', 'Tahun sumber dan tahun aktif tidak boleh sama.');
        }

        $query = Gtk::query();
        if ($sourceYearId && Schema::hasColumn('gtk', 'tahun_ajaran_id')) {
            $query->where('tahun_ajaran_id', $sourceYearId);
        }
        $sourceGtks = $query->get();

        if ($sourceGtks->isEmpty()) {
            $sourceGtks = Gtk::where(fn ($q) => $q->whereNull('keluar_karena')->orWhere('keluar_karena', ''))->get();
        }

        if ($sourceGtks->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data GTK yang dapat disalin.');
        }

        $count = 0;
        if (Schema::hasColumn('gtk', 'tahun_ajaran_id')) {
            foreach ($sourceGtks as $g) {
                $g->update(['tahun_ajaran_id' => $activeYear->id]);
                $count++;
            }
        }

        return redirect()->route('admin.master.gtk.index', ['tahun_ajaran_id' => $activeYear->id])
            ->with('success', "Sebanyak {$count} data GTK berhasil diperbarui ke tahun ajaran aktif ({$activeYear->year} - {$activeYear->semester}).");
    }

    public function syncDapodik(Request $request, \App\Services\DapodikImportService $dapodik)
    {
        $request->validate([
            'file_excel'     => 'required|file|max:20480',
            'mode'           => 'nullable|in:auto,gtk,formulir_ptk',
            'action_mode'    => 'nullable|in:commit,preview',
        ]);

        $file = $request->file('file_excel');
        $mode = (string) $request->input('mode', 'auto');
        $isPreview = $request->input('action_mode') === 'preview';

        try {
            $result = $dapodik->run(
                $file->getRealPath(),
                $file->getClientOriginalExtension(),
                $mode,
                [
                    'dry_run'      => $isPreview,
                    'create_users' => $request->boolean('create_users'),
                ]
            );

            $verb = $isPreview ? 'Simulasi Preview (belum disimpan)' : 'Sinkronisasi Dapodik GTK selesai';
            $msg = "{$verb} [{$result['label']}]: {$result['created']} baru, {$result['updated']} diperbarui, {$result['unchanged']} tidak berubah, {$result['skipped']} dilewati.";

            return redirect()
                ->route('admin.master.gtk.index')
                ->with('dapodik_result', $result)
                ->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.master.gtk.index')
                ->with('error', 'Gagal memproses file Excel Dapodik: ' . $e->getMessage());
        }
    }
}
