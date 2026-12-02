<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataPelajaran;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MataPelajaranController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $perPage = $request->input('per_page', 10);
        $limit = ($perPage === 'all') ? 1000 : (int)$perPage;

        $query = MataPelajaran::query();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%")
                  ->orWhere('kelompok', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if (!empty($status) && in_array($status, ['aktif', 'nonaktif'], true)) {
            $query->where('status', $status);
        }

        $mataPelajaran = $query->orderBy('urutan', 'asc')
                               ->orderBy('nama', 'asc')
                               ->paginate($limit)
                               ->withQueryString();

        $stats = [
            'total' => MataPelajaran::count(),
            'aktif' => MataPelajaran::where('status', 'aktif')->count(),
            'nonaktif' => MataPelajaran::where('status', 'nonaktif')->count(),
        ];

        return view('pages.admin.master.mata_pelajaran.index', [
            'title' => 'Data Mata Pelajaran',
            'mata_pelajaran' => $mataPelajaran,
            'mataPelajaran' => $mataPelajaran,
            'perPage' => $perPage,
            'search' => $search,
            'status' => $status,
            'stats' => $stats,
        ]);
    }

    public function create()
    {
        return view('pages.admin.master.mata_pelajaran.form', [
            'title' => 'Tambah Mata Pelajaran',
            'mata_pelajaran' => null,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
            'fase' => 'nullable|string|max:10',
            'kelompok' => 'nullable|string|max:50',
            'urutan' => 'nullable|integer',
            'keterangan' => 'nullable|string',
            'status' => 'required|in:aktif,nonaktif',
        ], [
            'nama.required' => 'Nama mata pelajaran wajib diisi.',
            'status.required' => 'Status wajib dipilih.',
        ]);

        if (empty($validated['kode'])) {
            $count = MataPelajaran::count() + 1;
            $validated['kode'] = 'MP' . str_pad($count, 3, '0', STR_PAD_LEFT);
        }

        if (empty($validated['urutan'])) {
            $validated['urutan'] = 99;
        }

        if (empty($validated['fase'])) {
            $validated['fase'] = 'E/F';
        }

        if (empty($validated['kelompok'])) {
            $validated['kelompok'] = 'Umum';
        }

        MataPelajaran::create($validated);

        return redirect()->route('admin.master.mata_pelajaran.index')
                         ->with('success', 'Data mata pelajaran berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $mataPelajaran = MataPelajaran::findOrFail($id);

        return view('pages.admin.master.mata_pelajaran.form', [
            'title' => 'Edit Mata Pelajaran',
            'mata_pelajaran' => $mataPelajaran,
        ]);
    }

    public function update(Request $request, $id)
    {
        $mataPelajaran = MataPelajaran::findOrFail($id);

        $validated = $request->validate([
            'kode' => 'nullable|string|max:50',
            'nama' => 'required|string|max:255',
            'fase' => 'nullable|string|max:10',
            'kelompok' => 'nullable|string|max:50',
            'urutan' => 'nullable|integer',
            'keterangan' => 'nullable|string',
            'status' => 'required|in:aktif,nonaktif',
        ], [
            'nama.required' => 'Nama mata pelajaran wajib diisi.',
            'status.required' => 'Status wajib dipilih.',
        ]);

        $mataPelajaran->update($validated);

        return redirect()->route('admin.master.mata_pelajaran.index')
                         ->with('success', 'Data mata pelajaran berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $mataPelajaran = MataPelajaran::findOrFail($id);
        $mataPelajaran->delete();

        return redirect()->route('admin.master.mata_pelajaran.index')
                         ->with('success', 'Data mata pelajaran berhasil dihapus.');
    }

    public function import_view()
    {
        $headers = ['Kode', 'Nama', 'Fase (E/F)', 'Kelompok', 'Urutan', 'Keterangan', 'Status'];

        return view('pages.admin.master.mata_pelajaran.import', [
            'title' => 'Import Mata Pelajaran',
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
            $fase = trim((string) ($row[2] ?? 'E/F'));
            $kelompok = trim((string) ($row[3] ?? 'Umum'));
            $urutan = is_numeric($row[4] ?? null) ? (int)$row[4] : 99;
            $keterangan = trim((string) ($row[5] ?? ''));
            $status = strtolower(trim((string) ($row[6] ?? 'aktif')));
            if (!in_array($status, ['aktif', 'nonaktif'], true)) {
                $status = 'aktif';
            }

            if (!empty($nama)) {
                MataPelajaran::updateOrCreate(
                    ['kode' => !empty($kode) ? $kode : ('MP' . str_pad($imported + 1, 3, '0', STR_PAD_LEFT))],
                    [
                        'nama' => $nama,
                        'fase' => $fase ?: 'E/F',
                        'kelompok' => $kelompok ?: 'Umum',
                        'urutan' => $urutan,
                        'keterangan' => $keterangan,
                        'status' => $status,
                    ]
                );
                $imported++;
            }
        }

        return redirect()->route('admin.master.mata_pelajaran.index')
                         ->with('success', "Berhasil mengimpor {$imported} data mata pelajaran.");
    }

    public function download_template(): BinaryFileResponse
    {
        return \App\Support\ExcelHelper::download(
            'template_mata_pelajaran.xlsx',
            ['Kode', 'Nama', 'Fase (E/F)', 'Kelompok', 'Urutan', 'Keterangan', 'Status'],
            [
                ['MP001', 'Pendidikan Agama dan Budi Pekerti', 'E/F', 'A. Umum/Wajib', '1', 'Wajib', 'aktif'],
                ['MP002', 'Pendidikan Pancasila', 'E/F', 'A. Umum/Wajib', '2', 'Wajib', 'aktif'],
                ['MP003', 'Bahasa Indonesia', 'E/F', 'A. Umum/Wajib', '3', 'Wajib', 'aktif'],
            ],
            'Template Mapel'
        );
    }
}
