<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AlumniController extends Controller
{
    private function buildFilteredQuery(Request $request)
    {
        $query = Alumni::query();

        if ($request->filled('keyword')) {
            $keyword = trim((string) $request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', "%{$keyword}%")
                    ->orWhere('nipd', 'like', "%{$keyword}%")
                    ->orWhere('nisn', 'like', "%{$keyword}%")
                    ->orWhere('no_ijazah', 'like', "%{$keyword}%")
                    ->orWhere('bekerja_nama_perusahaan', 'like', "%{$keyword}%")
                    ->orWhere('kuliah_nama_perguruan_tinggi', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('tahun_lulus')) {
            $selectedTahun = trim((string) $request->tahun_lulus);
            $query->where(function ($sub) use ($selectedTahun) {
                $sub->where('tahun_lulus', $selectedTahun)
                    ->orWhereYear('tanggal_keluar', $selectedTahun);
            });
        }

        return $query;
    }

    private function formatAcademicYearLabel(?string $tahunLulus): string
    {
        $yr = (int) trim((string) $tahunLulus);
        if ($yr >= 1990 && $yr <= 2100) {
            return 'TA ' . ($yr - 1) . '/' . $yr . ' (Lulus ' . $yr . ')';
        }
        return $tahunLulus ? ('Tahun ' . $tahunLulus) : 'Semua Tahun Ajaran / Angkatan';
    }

    private function resolveTahunLulus($row): string
    {
        $th = trim((string) ($row->tahun_lulus ?? ''));
        if ($th !== '' && $th !== '0') {
            return $th;
        }
        if (!empty($row->tanggal_keluar)) {
            $ts = strtotime((string) $row->tanggal_keluar);
            if ($ts) {
                return date('Y', $ts);
            }
        }
        return '';
    }

    private function computeStats($collection): array
    {
        return [
            'total' => $collection->count(),
            'laki' => $collection->filter(fn ($a) => strtoupper((string) ($a->jk ?? '')) === 'L')->count(),
            'perempuan' => $collection->filter(fn ($a) => strtoupper((string) ($a->jk ?? '')) === 'P')->count(),
            'bekerja' => $collection->filter(fn ($a) => !empty($a->bekerja_nama_perusahaan))->count(),
            'kuliah' => $collection->filter(fn ($a) => !empty($a->kuliah_nama_perguruan_tinggi))->count(),
        ];
    }

    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $limit = ($perPage === 'all') ? 2000 : max(1, (int) $perPage);

        $query = $this->buildFilteredQuery($request);
        $stats = $this->computeStats((clone $query)->get(['jk', 'bekerja_nama_perusahaan', 'kuliah_nama_perguruan_tinggi']));

        $alumni = (clone $query)
            ->orderByRaw("COALESCE(NULLIF(TRIM(tahun_lulus), ''), NULLIF(YEAR(tanggal_keluar), 0)) DESC")
            ->orderBy('nama', 'asc')
            ->paginate($limit)
            ->withQueryString();

        $tahunLulusList = DB::table('alumni')
            ->select(DB::raw("DISTINCT COALESCE(NULLIF(TRIM(tahun_lulus), ''), NULLIF(YEAR(tanggal_keluar), 0)) as yr"))
            ->where(function ($sub) {
                $sub->where(fn ($q) => $q->whereNotNull('tahun_lulus')->where('tahun_lulus', '!=', ''))
                    ->orWhere(fn ($q) => $q->whereNotNull('tanggal_keluar')->whereRaw('YEAR(tanggal_keluar) > 1990'));
            })
            ->orderByDesc('yr')
            ->pluck('yr')
            ->filter(fn ($y) => !empty($y) && (int) $y > 1990)
            ->map(fn ($y) => (string) $y)
            ->unique()
            ->values();

        return view('pages.admin.alumni.index', [
            'title' => 'Data Alumni',
            'alumni' => $alumni,
            'tahunLulusList' => $tahunLulusList,
            'selected_tahun' => $request->tahun_lulus,
            'keyword' => $request->keyword,
            'perPage' => $perPage,
            'stats' => $stats,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $rows = $this->buildFilteredQuery($request)
            ->orderByRaw("COALESCE(NULLIF(TRIM(tahun_lulus), ''), NULLIF(YEAR(tanggal_keluar), 0)) DESC")
            ->orderBy('nama', 'asc')
            ->get();

        $school = DB::table('school_identity')->first();
        $schoolName = strtoupper((string) ($school->nama_sekolah ?? 'SMA NEGERI BENLUTU'));
        $npsn = !empty($school->npsn) ? 'NPSN: ' . $school->npsn : '';
        $alamat = trim(implode(', ', array_filter([
            $school->alamat ?? null,
            !empty($school->kecamatan) ? 'Kec. ' . $school->kecamatan : null,
            !empty($school->kabupaten_kota) ? 'Kab. ' . $school->kabupaten_kota : null,
        ])));
        $kontak = trim(implode(' | ', array_filter([
            $npsn,
            !empty($school->telepon) ? 'Telp: ' . $school->telepon : null,
            !empty($school->email) ? 'Email: ' . $school->email : null,
        ])));

        $kopLines = array_values(array_filter([
            'PEMERINTAH PROVINSI NUSA TENGGARA TIMUR',
            'DINAS PENDIDIKAN DAN KEBUDAYAAN',
            $schoolName,
            $alamat,
            $kontak,
        ]));

        $selectedTahun = trim((string) $request->input('tahun_lulus', ''));
        $filterLabel = $selectedTahun !== ''
            ? $this->formatAcademicYearLabel($selectedTahun)
            : 'Semua Tahun Ajaran / Angkatan';
        if ($request->filled('keyword')) {
            $filterLabel .= ' • Pencarian: "' . trim((string) $request->keyword) . '"';
        }

        $data = [];
        foreach ($rows as $idx => $r) {
            $th = $this->resolveTahunLulus($r);
            $taLabel = ($th !== '' && is_numeric($th)) ? (((int) $th - 1) . '/' . $th) : '-';
            $ttl = trim(($r->tempat_lahir ?: '') . ($r->tanggal_lahir ? (', ' . format_tanggal_indo($r->tanggal_lahir)) : ''), ', ');
            if (!empty($r->bekerja_nama_perusahaan)) {
                $statusAktivitas = 'Bekerja';
                $detailAktivitas = $r->bekerja_nama_perusahaan . (!empty($r->bekerja_pekerjaan) ? ' (' . $r->bekerja_pekerjaan . ')' : '');
            } elseif (!empty($r->kuliah_nama_perguruan_tinggi)) {
                $statusAktivitas = 'Kuliah';
                $detailAktivitas = $r->kuliah_nama_perguruan_tinggi . (!empty($r->kuliah_program_studi) ? ' - ' . $r->kuliah_program_studi : '');
            } else {
                $statusAktivitas = 'Belum Terlacak';
                $detailAktivitas = '-';
            }

            $data[] = [
                $idx + 1,
                $r->nama ?: '-',
                (string) ($r->nipd ?: '-'),
                (string) ($r->nisn ?: '-'),
                strtoupper((string) ($r->jk ?: '-')),
                $ttl ?: '-',
                $th ?: '-',
                $taLabel,
                (string) ($r->no_ijazah ?: '-'),
                $statusAktivitas,
                $detailAktivitas,
            ];
        }

        $fileSuffix = $selectedTahun !== '' ? ('Lulus_' . preg_replace('/[^0-9A-Za-z_-]/', '', $selectedTahun)) : 'Semua_Angkatan';

        return \App\Support\ExcelHelper::download(
            'Data_Alumni_' . $fileSuffix . '_' . date('Ymd_Hi') . '.xlsx',
            ['No', 'Nama Lengkap', 'NIPD', 'NISN', 'JK', 'Tempat, Tanggal Lahir', 'Tahun Lulus', 'Tahun Ajaran', 'No. Ijazah', 'Status Aktivitas', 'Instansi / Perguruan Tinggi'],
            $data,
            'Data Alumni',
            'DATA ALUMNI / PENELUSURAN LULUSAN — ' . $filterLabel,
            $kopLines
        );
    }

    public function exportPdf(Request $request)
    {
        $rows = $this->buildFilteredQuery($request)
            ->orderByRaw("COALESCE(NULLIF(TRIM(tahun_lulus), ''), NULLIF(YEAR(tanggal_keluar), 0)) DESC")
            ->orderBy('nama', 'asc')
            ->get();

        $school = DB::table('school_identity')->first();
        $selectedTahun = trim((string) $request->input('tahun_lulus', ''));
        $filterLabel = $selectedTahun !== ''
            ? $this->formatAcademicYearLabel($selectedTahun)
            : 'Semua Tahun Ajaran / Angkatan';
        if ($request->filled('keyword')) {
            $filterLabel .= ' • Kata Kunci: "' . trim((string) $request->keyword) . '"';
        }

        return view('pages.admin.alumni.export_pdf', [
            'title' => 'Laporan Data Alumni' . ($selectedTahun !== '' ? ' Tahun Lulus ' . $selectedTahun : ''),
            'school' => $school,
            'rows' => $rows,
            'stats' => $this->computeStats($rows),
            'selected_tahun' => $selectedTahun,
            'filter_label' => $filterLabel,
            'keyword' => $request->keyword,
        ]);
    }

    public function create()
    {
        return view('pages.admin.alumni.form', [
            'title' => 'Tambah Data Alumni',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'nipd' => 'required|string|max:50|unique:alumni,nipd',
            'nisn' => 'nullable|string|max:20',
            'jk' => 'required|in:L,P',
            'tahun_lulus' => 'nullable|string|max:10',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'no_ijazah' => 'nullable|string|max:100',
            'bekerja_nama_perusahaan' => 'nullable|string|max:150',
            'bekerja_pekerjaan' => 'nullable|string|max:100',
            'kuliah_nama_perguruan_tinggi' => 'nullable|string|max:150',
            'kuliah_program_studi' => 'nullable|string|max:100',
            'foto_ijazah' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:2048',
        ]);

        if ($request->hasFile('foto_ijazah')) {
            $file = $request->file('foto_ijazah');
            $fileName = \App\Services\ImageOptimizationService::store($file, public_path('uploads/alumni/ijazah'), time() . '_' . Str::random(10), 1600, 82);
            $validated['foto_ijazah'] = $fileName;
        }

        Alumni::create($validated);

        return redirect()->route('admin.alumni.index')->with('success', 'Data alumni berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $alumni = Alumni::findOrFail($id);

        return view('pages.admin.alumni.form', [
            'title' => 'Edit Data Alumni',
            'alumni' => $alumni,
        ]);
    }

    public function update(Request $request, $id)
    {
        $alumni = Alumni::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'nipd' => 'required|string|max:50|unique:alumni,nipd,' . $id,
            'nisn' => 'nullable|string|max:20',
            'jk' => 'required|in:L,P',
            'tahun_lulus' => 'nullable|string|max:10',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'no_ijazah' => 'nullable|string|max:100',
            'bekerja_nama_perusahaan' => 'nullable|string|max:150',
            'bekerja_pekerjaan' => 'nullable|string|max:100',
            'kuliah_nama_perguruan_tinggi' => 'nullable|string|max:150',
            'kuliah_program_studi' => 'nullable|string|max:100',
            'foto_ijazah' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:2048',
        ]);

        if ($request->hasFile('foto_ijazah')) {
            $file = $request->file('foto_ijazah');
            $fileName = \App\Services\ImageOptimizationService::store($file, public_path('uploads/alumni/ijazah'), time() . '_' . Str::random(10), 1600, 82);
            $validated['foto_ijazah'] = $fileName;
        }

        $alumni->update($validated);

        return redirect()->route('admin.alumni.index')->with('success', 'Data alumni berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $alumni = Alumni::findOrFail($id);
        $alumni->delete();

        return redirect()->route('admin.alumni.index')->with('success', 'Data alumni berhasil dihapus.');
    }

    public function import_view()
    {
        return view('pages.admin.master.shared.import', [
            'title' => 'Import Data Alumni',
            'subtitle' => 'Impor massal data penelusuran lulusan (alumni) dari file Excel (.xlsx).',
            'moduleLabel' => 'Data Alumni',
            'backUrl' => route('admin.alumni.index'),
            'templateUrl' => route('admin.alumni.download_template'),
            'importUrl' => route('admin.alumni.import'),
            'headers' => ['Nama Lengkap', 'NIPD', 'NISN', 'JK (L/P)', 'Tahun Lulus', 'No Ijazah', 'Perusahaan Kerja', 'Perguruan Tinggi'],
            'notes' => [
                'Nama Lengkap dan NIPD wajib diisi.',
                'Jika NIPD sudah ada di database alumni, data akan diperbarui.',
            ],
        ]);
    }

    public function download_template()
    {
        return \App\Support\ExcelHelper::download(
            'template_alumni.xlsx',
            ['Nama Lengkap', 'NIPD', 'NISN', 'JK', 'Tahun Lulus', 'No Ijazah', 'Perusahaan Kerja', 'Perguruan Tinggi'],
            [
                ['Maria Kase', '2021001', '0051234567', 'P', '2024', 'DN-24/M-SMA/0001', '', 'Universitas Nusa Cendana'],
            ],
            'Template Alumni'
        );
    }

    public function import(Request $request)
    {
        $request->validate(['file_excel' => 'required|file|max:10240']);
        $imported = 0;

        $file = $request->file('file_excel');
        $allRows = \App\Support\ExcelHelper::readRows($file->getRealPath(), $file->getClientOriginalExtension());
        foreach (array_slice($allRows, 1) as $row) {
            $nama = trim((string) ($row[0] ?? ''));
            $nipd = trim((string) ($row[1] ?? ''));
            if ($nama === '' || $nipd === '') continue;

            $jk = strtoupper(trim((string) ($row[3] ?? 'L')));
            $jk = in_array($jk, ['L', 'P'], true) ? $jk : 'L';

            Alumni::updateOrCreate(
                ['nipd' => $nipd],
                [
                    'nama' => $nama,
                    'nisn' => trim((string) ($row[2] ?? '')) ?: null,
                    'jk' => $jk,
                    'tahun_lulus' => trim((string) ($row[4] ?? '')) ?: null,
                    'no_ijazah' => trim((string) ($row[5] ?? '')) ?: null,
                    'bekerja_nama_perusahaan' => trim((string) ($row[6] ?? '')) ?: null,
                    'kuliah_nama_perguruan_tinggi' => trim((string) ($row[7] ?? '')) ?: null,
                ]
            );
            $imported++;
        }

        return redirect()->route('admin.alumni.index')->with('success', "Berhasil mengimpor {$imported} data alumni.");
    }
}
