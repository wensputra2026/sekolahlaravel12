<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class JurusanController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $perPage = $request->input('per_page', 10);
        $limit = ($perPage === 'all') ? 1000 : (int)$perPage;

        $query = Jurusan::query();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if (!empty($status) && in_array($status, ['aktif', 'nonaktif'], true)) {
            $query->where('status', $status);
        }

        $jurusan = $query->orderBy('nama', 'asc')
                         ->paginate($limit)
                         ->withQueryString();

        $stats = [
            'total' => Jurusan::count(),
            'aktif' => Jurusan::where('status', 'aktif')->count(),
            'nonaktif' => Jurusan::where('status', 'nonaktif')->count(),
        ];

        return view('pages.admin.master.jurusan.index', [
            'title' => 'Data Jurusan',
            'jurusan' => $jurusan,
            'perPage' => $perPage,
            'search' => $search,
            'status' => $status,
            'stats' => $stats,
        ]);
    }

    public function create()
    {
        return view('pages.admin.master.jurusan.form', [
            'title' => 'Tambah Jurusan',
            'jurusan' => null,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
            'keterangan' => 'nullable|string',
            'status' => 'required|in:aktif,nonaktif',
        ], [
            'nama.required' => 'Nama jurusan wajib diisi.',
            'status.required' => 'Status wajib dipilih.',
        ]);

        if (empty($validated['kode'])) {
            $count = Jurusan::count() + 1;
            $validated['kode'] = 'JUR' . str_pad($count, 3, '0', STR_PAD_LEFT);
        }

        Jurusan::create($validated);

        return redirect()->route('admin.master.jurusan.index')
                         ->with('success', 'Data jurusan berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $jurusan = Jurusan::findOrFail($id);

        return view('pages.admin.master.jurusan.form', [
            'title' => 'Edit Jurusan',
            'jurusan' => $jurusan,
        ]);
    }

    public function update(Request $request, $id)
    {
        $jurusan = Jurusan::findOrFail($id);

        $validated = $request->validate([
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
            'keterangan' => 'nullable|string',
            'status' => 'required|in:aktif,nonaktif',
        ], [
            'nama.required' => 'Nama jurusan wajib diisi.',
            'status.required' => 'Status wajib dipilih.',
        ]);

        $jurusan->update($validated);

        return redirect()->route('admin.master.jurusan.index')
                         ->with('success', 'Data jurusan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $jurusan = Jurusan::findOrFail($id);
        $jurusan->delete();

        return redirect()->route('admin.master.jurusan.index')
                         ->with('success', 'Data jurusan berhasil dihapus.');
    }

    public function import_view()
    {
        $headers = ['Kode', 'Nama', 'Keterangan', 'Status'];

        return view('pages.admin.master.jurusan.import', [
            'title' => 'Import Jurusan',
            'headers' => $headers,
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|file|max:10240',
        ], [
            'file_excel.required' => 'Silakan pilih file untuk diunggah.',
        ]);

        $file = $request->file('file_excel');
        $rows = \App\Support\ExcelHelper::readRows($file->getRealPath(), $file->getClientOriginalExtension());

        $imported = 0;
        foreach ($rows as $index => $row) {
            if ($index === 0) {
                continue; // Skip header row
            }

            $kode = trim((string) ($row[0] ?? ''));
            $nama = trim((string) ($row[1] ?? ''));
            $keterangan = trim((string) ($row[2] ?? ''));
            $status = strtolower(trim((string) ($row[3] ?? 'aktif')));
            if (!in_array($status, ['aktif', 'nonaktif'], true)) {
                $status = 'aktif';
            }

            if (!empty($nama)) {
                $existing = !empty($kode) ? Jurusan::where('kode', $kode)->first() : null;

                if ($existing) {
                    $existing->update([
                        'nama' => $nama,
                        'keterangan' => $keterangan,
                        'status' => $status,
                    ]);
                } else {
                    Jurusan::create([
                        'kode' => !empty($kode) ? $kode : ('JUR' . str_pad($imported + 1, 3, '0', STR_PAD_LEFT)),
                        'nama' => $nama,
                        'keterangan' => $keterangan,
                        'status' => $status,
                    ]);
                }
                $imported++;
            }
        }

        return redirect()->route('admin.master.jurusan.index')
                         ->with('success', "Berhasil mengimpor {$imported} data jurusan.");
    }

    public function download_template(): BinaryFileResponse
    {
        return \App\Support\ExcelHelper::download(
            'template_jurusan.xlsx',
            ['Kode', 'Nama', 'Keterangan', 'Status'],
            [
                ['KURMER', 'Kurikulum SMA Merdeka', 'Jurusan Kurikulum Merdeka', 'aktif'],
                ['K13', 'Kurikulum 2013', 'Jurusan Kurikulum 2013', 'aktif'],
                ['IPA', 'Ilmu Pengetahuan Alam', 'Jurusan MIPA', 'aktif'],
                ['IPS', 'Ilmu Pengetahuan Sosial', 'Jurusan IPS', 'aktif'],
            ],
            'Template Jurusan'
        );
    }
}
