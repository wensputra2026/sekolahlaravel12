<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AlumniController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $limit = ($perPage === 'all') ? 1000 : (int)$perPage;

        $query = Alumni::query();

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', "%{$keyword}%")
                  ->orWhere('nipd', 'like', "%{$keyword}%")
                  ->orWhere('nisn', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('tahun_lulus')) {
            $query->where('tahun_lulus', $request->tahun_lulus);
        }

        $alumni = $query->orderBy('tahun_lulus', 'desc')
            ->orderBy('nama', 'asc')
            ->paginate($limit)
            ->withQueryString();

        $tahunLulusList = Alumni::select('tahun_lulus')
            ->whereNotNull('tahun_lulus')
            ->where('tahun_lulus', '!=', '')
            ->distinct()
            ->orderBy('tahun_lulus', 'desc')
            ->pluck('tahun_lulus');

        return view('pages.admin.alumni.index', [
            'title' => 'Data Alumni',
            'alumni' => $alumni,
            'tahunLulusList' => $tahunLulusList,
            'selected_tahun' => $request->tahun_lulus,
            'keyword' => $request->keyword,
            'perPage' => $perPage,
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
            'foto_ijazah' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        if ($request->hasFile('foto_ijazah')) {
            $file = $request->file('foto_ijazah');
            $fileName = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/alumni/ijazah'), $fileName);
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
            'foto_ijazah' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        if ($request->hasFile('foto_ijazah')) {
            $file = $request->file('foto_ijazah');
            $fileName = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/alumni/ijazah'), $fileName);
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
