<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Gtk;
use App\Models\TahunAjaran;
use App\Models\Jurusan;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KelasController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $limit = ($perPage === 'all') ? 1000 : (int)$perPage;

        // Get active year
        $activeYear = TahunAjaran::current();

        $query = Kelas::query()
            ->with(['waliKelas', 'jurusan', 'tahunAjaran'])
            ->withCount(['siswa' => function ($q) use ($activeYear) {
                $q->where('status', 'Aktif');
                if ($activeYear) {
                    $q->where('school_year_id', $activeYear->id);
                }
            }]);

        if ($activeYear) {
            $query->where('tahun_ajaran_id', $activeYear->id);
        }
        if (!$request->boolean('show_inactive')) {
            $query->whereRaw("LOWER(COALESCE(status, 'aktif')) NOT IN ('nonaktif', 'inactive')");
        }

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', "%{$keyword}%")
                  ->orWhere('kode', 'like', "%{$keyword}%")
                  ->orWhere('tingkat', 'like', "%{$keyword}%");
            });
        }

        $kelas = $query->orderBy('tingkat', 'asc')->orderBy('nama', 'asc')->paginate($limit)->withQueryString();
        $tahun_ajaran_all = TahunAjaran::orderBy('year', 'desc')->get();
        $gtk_list = Gtk::orderBy('nama', 'asc')->get();
        $jurusan_list = Jurusan::whereRaw("LOWER(status) IN ('aktif', 'active')")->orderBy('nama', 'asc')->get();

        return view('pages.admin.master.kelas.index', [
            'title' => 'Data Kelas',
            'kelas' => $kelas,
            'perPage' => $perPage,
            'active_year' => $activeYear,
            'tahun_ajaran_all' => $tahun_ajaran_all,
            'gtk_list' => $gtk_list,
            'jurusan_list' => $jurusan_list,
            'keyword' => $request->keyword,
        ]);
    }

    public function create()
    {
        $activeYear = TahunAjaran::current();
        $gtk_list = Gtk::orderBy('nama', 'asc')->get();
        $jurusan_list = Jurusan::whereRaw("LOWER(status) IN ('aktif', 'active')")->orderBy('nama', 'asc')->get();

        return view('pages.admin.master.kelas.form', [
            'title' => 'Tambah Kelas',
            'active_year' => $activeYear,
            'gtk_list' => $gtk_list,
            'jurusan_list' => $jurusan_list,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'tingkat' => 'required|string|max:20',
            'kode' => 'nullable|string|max:50',
            'jurusan_id' => 'nullable|integer',
            'wali_kelas_id' => 'nullable|integer',
            'keterangan' => 'nullable|string',
            'status' => 'required|in:Active,Inactive',
        ]);

        $activeYear = TahunAjaran::current();
        $validated['tahun_ajaran_id'] = $activeYear ? $activeYear->id : null;

        if (empty($validated['kode'])) {
            $validated['kode'] = strtoupper(str_replace(' ', '', $validated['nama']));
        }

        Kelas::create($validated);

        return redirect()->route('admin.master.kelas.index')->with('success', 'Data Kelas berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $kelas = Kelas::findOrFail($id);
        $gtk_list = Gtk::orderBy('nama', 'asc')->get();
        $jurusan_list = Jurusan::whereRaw("LOWER(status) IN ('aktif', 'active')")->orderBy('nama', 'asc')->get();
        $activeYear = TahunAjaran::current();

        return view('pages.admin.master.kelas.form', [
            'title' => 'Edit Kelas',
            'kelas' => $kelas,
            'gtk_list' => $gtk_list,
            'jurusan_list' => $jurusan_list,
            'active_year' => $activeYear,
        ]);
    }

    public function update(Request $request, $id)
    {
        $kelas = Kelas::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'tingkat' => 'required|string|max:20',
            'kode' => 'nullable|string|max:50',
            'jurusan_id' => 'nullable|integer',
            'wali_kelas_id' => 'nullable|integer',
            'keterangan' => 'nullable|string',
            'status' => 'required|in:Active,Inactive',
        ]);

        if (empty($validated['kode'])) {
            $validated['kode'] = strtoupper(str_replace(' ', '', $validated['nama']));
        }

        $kelas->update($validated);

        return redirect()->route('admin.master.kelas.index')->with('success', 'Data Kelas berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $kelas = Kelas::findOrFail($id);
        $kelas->delete();

        return redirect()->route('admin.master.kelas.index')->with('success', 'Data Kelas berhasil dihapus.');
    }

    public function getStudents($id)
    {
        $students = Siswa::where('id_kelas', $id)
            ->where('status', 'Aktif')
            ->select(['id', 'nama', 'nipd', 'nisn', 'jk', 'agama'])
            ->orderBy('nama', 'asc')
            ->get();

        return response()->json($students);
    }

    public function getListJson(Request $request)
    {
        $activeYear = TahunAjaran::current();
        $yearId = $request->get('tahun_ajaran_id', $activeYear?->id);

        $kelas = Kelas::query()
            ->when($yearId, fn ($q) => $q->where('tahun_ajaran_id', $yearId))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat', 'kode', 'jurusan_id', 'wali_kelas_id']);

        return response()->json($kelas);
    }

    public function bulkDelete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (is_string($ids)) {
            $ids = array_filter(explode(',', $ids));
        }
        if (empty($ids)) {
            return redirect()->back()->with('error', 'Tidak ada kelas yang dipilih.');
        }

        Kelas::whereIn('id', $ids)->delete();
        return redirect()->route('admin.master.kelas.index')->with('success', count($ids) . ' data kelas berhasil dihapus.');
    }

    public function copyData(Request $request)
    {
        $request->validate([
            'source_year_id' => 'required|integer',
        ]);

        $activeYear = TahunAjaran::current();
        if (!$activeYear) {
            return redirect()->back()->with('error', 'Belum ada Tahun Ajaran aktif.');
        }

        $sourceClasses = Kelas::where('tahun_ajaran_id', $request->source_year_id)->get();
        $copied = 0;

        foreach ($sourceClasses as $cls) {
            $exists = Kelas::where('tahun_ajaran_id', $activeYear->id)
                ->where('nama', $cls->nama)
                ->exists();
            if (!$exists) {
                Kelas::create([
                    'nama' => $cls->nama,
                    'tingkat' => $cls->tingkat,
                    'kode' => $cls->kode,
                    'jurusan_id' => $cls->jurusan_id,
                    'wali_kelas_id' => $cls->wali_kelas_id,
                    'tahun_ajaran_id' => $activeYear->id,
                    'keterangan' => $cls->keterangan,
                    'status' => $cls->status ?? 'Active',
                ]);
                $copied++;
            }
        }

        return redirect()->route('admin.master.kelas.index')->with('success', "Berhasil menyalin {$copied} kelas ke tahun ajaran aktif.");
    }

    public function import_view()
    {
        return view('pages.admin.master.shared.import', [
            'title' => 'Import Data Kelas',
            'subtitle' => 'Impor massal data kelas untuk tahun ajaran aktif.',
            'moduleLabel' => 'Kelas',
            'backUrl' => route('admin.master.kelas.index'),
            'templateUrl' => route('admin.master.kelas.download_template'),
            'importUrl' => route('admin.master.kelas.import'),
            'headers' => ['Nama Kelas', 'Tingkat (X/XI/XII)', 'Kode', 'Status (Active/Inactive)', 'Keterangan'],
            'notes' => [
                'Nama Kelas dan Tingkat wajib diisi.',
                'Kelas otomatis dikaitkan dengan Tahun Ajaran aktif.',
            ],
        ]);
    }

    public function download_template()
    {
        return \App\Support\ExcelHelper::download(
            'template_kelas.xlsx',
            ['Nama Kelas', 'Tingkat', 'Kode', 'Status', 'Keterangan'],
            [
                ['X-A', 'X', 'XA', 'Active', 'Kelas X A'],
                ['XI-IPA-1', 'XI', 'XIA1', 'Active', 'Kelas XI IPA 1'],
            ],
            'Template Kelas'
        );
    }

    public function import(Request $request)
    {
        $request->validate(['file_excel' => 'required|file|max:10240']);
        $activeYear = TahunAjaran::current();
        $imported = 0;

        $file = $request->file('file_excel');
        $allRows = \App\Support\ExcelHelper::readRows($file->getRealPath(), $file->getClientOriginalExtension());
        foreach (array_slice($allRows, 1) as $row) {
            $nama = trim((string) ($row[0] ?? ''));
            $tingkat = trim((string) ($row[1] ?? 'X'));
            if ($nama === '') continue;

            $statusVal = trim((string) ($row[3] ?? 'Active'));
            Kelas::updateOrCreate(
                ['nama' => $nama, 'tahun_ajaran_id' => $activeYear?->id],
                [
                    'tingkat' => $tingkat ?: 'X',
                    'kode' => trim((string) ($row[2] ?? '')) ?: strtoupper(str_replace(' ', '', $nama)),
                    'status' => in_array($statusVal, ['Active', 'Inactive'], true) ? $statusVal : 'Active',
                    'keterangan' => trim((string) ($row[4] ?? '')),
                ]
            );
            $imported++;
        }

        return redirect()->route('admin.master.kelas.index')->with('success', "Berhasil mengimpor {$imported} data kelas.");
    }
}
