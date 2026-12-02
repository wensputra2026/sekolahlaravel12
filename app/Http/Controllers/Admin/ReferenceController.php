<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ReferenceController extends Controller
{
    protected array $titles = [
        'agama' => 'Data Agama',
        'status_pegawai' => 'Status Pegawai',
        'jenis_ptk' => 'Jenis PTK',
        'tugas_tambahan' => 'Tugas Tambahan',
        'pangkat_golongan' => 'Pangkat / Golongan',
        'sumber_gaji' => 'Sumber Gaji',
        'status_kawin' => 'Status Kawin',
        'pekerjaan' => 'Pekerjaan',
        'lembaga_angkat' => 'Lembaga Pengangkat',
        'bank' => 'Bank',
        'jenis_tinggal' => 'Jenis Tinggal',
        'jenjang_pendidikan' => 'Jenjang Pendidikan',
        'penghasilan' => 'Penghasilan',
        'kategori_karya_tulis' => 'Kategori Karya Tulis',
        'moda_transportasi' => 'Moda Transportasi',
        'kebutuhan_khusus' => 'Kebutuhan Khusus',
        'alasan_keluar' => 'Alasan Keluar',
    ];

    public function index(Request $request, string $table = 'agama')
    {
        if (!array_key_exists($table, $this->titles) || !Schema::hasTable($table)) {
            abort(404, 'Tabel referensi tidak ditemukan.');
        }

        $query = DB::table($table);

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            if ($table === 'tugas_tambahan') {
                $query->where('nama_tugas', 'like', "%{$keyword}%");
            } else {
                $query->where(function ($q) use ($keyword) {
                    $q->where('nama', 'like', "%{$keyword}%");
                    if (Schema::hasColumn($q->from, 'kode')) {
                        $q->orWhere('kode', 'like', "%{$keyword}%");
                    }
                });
            }
        }

        // Normalize ordering
        if ($table === 'tugas_tambahan') {
            $query->orderBy('nama_tugas', 'asc');
        } elseif (Schema::hasColumn($table, 'id')) {
            $query->orderBy('id', 'asc');
        }

        $cols = Schema::getColumnListing($table);
        $hasKode = in_array('kode', $cols, true) || $table === 'tugas_tambahan';
        $hasKeterangan = in_array('keterangan', $cols, true);
        $hasStatus = in_array('status', $cols, true);

        $data = $query->get()->map(function ($row) use ($table) {
            if ($table === 'tugas_tambahan') {
                $row->nama = $row->nama_tugas ?? '';
                $row->kode = $row->slug ?? '';
                $row->status = 'aktif';
                $row->keterangan = '-';
            } else {
                $row->nama = $row->nama ?? '';
                $row->kode = $row->kode ?? '';
                $row->keterangan = $row->keterangan ?? '';
                $row->status = strtolower($row->status ?? 'aktif');
            }
            return $row;
        });

        $baseUrl = ($table === 'agama') ? url('admin/master/agama') : url('admin/master/ref/' . $table);

        return view('pages.admin.master.referensi.index', [
            'title' => $this->titles[$table],
            'table_title' => $this->titles[$table],
            'table' => $table,
            'allTables' => $this->titles,
            'data' => $data,
            'hasKode' => $hasKode,
            'hasKeterangan' => $hasKeterangan,
            'hasStatus' => $hasStatus,
            'baseUrl' => $baseUrl,
            'keyword' => $request->keyword,
        ]);
    }

    public function store(Request $request, string $table = 'agama')
    {
        if (!array_key_exists($table, $this->titles) || !Schema::hasTable($table)) {
            abort(404);
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'kode' => 'nullable|string|max:50',
            'keterangan' => 'nullable|string',
            'status' => 'nullable|string|max:20',
        ]);

        if ($table === 'tugas_tambahan') {
            DB::table('tugas_tambahan')->insert([
                'nama_tugas' => $validated['nama'],
                'slug' => Str::slug($validated['nama']),
            ]);
        } else {
            $cols = Schema::getColumnListing($table);
            $insert = [
                'nama' => $validated['nama'],
            ];

            if (in_array('kode', $cols, true)) {
                $insert['kode'] = $validated['kode'] ?: strtoupper(Str::slug($validated['nama'], '_'));
            }
            if (in_array('keterangan', $cols, true)) {
                $insert['keterangan'] = $validated['keterangan'] ?? null;
            }
            if (in_array('status', $cols, true)) {
                $rawStatus = strtolower($validated['status'] ?? 'aktif');
                $insert['status'] = in_array($rawStatus, ['aktif', 'nonaktif'], true) ? $rawStatus : 'aktif';
            }
            if (in_array('created_at', $cols, true)) {
                $insert['created_at'] = now();
            }
            if (in_array('updated_at', $cols, true)) {
                $insert['updated_at'] = now();
            }

            DB::table($table)->insert($insert);
        }

        $redirectUrl = ($table === 'agama') ? url('admin/master/agama') : url('admin/master/ref/' . $table);
        return redirect($redirectUrl)->with('success', 'Data ' . $this->titles[$table] . ' berhasil ditambahkan.');
    }

    public function update(Request $request, string $table, $id = null)
    {
        if ($id === null) {
            $id = $table;
            $table = 'agama';
        }

        if (!array_key_exists($table, $this->titles) || !Schema::hasTable($table)) {
            abort(404);
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'kode' => 'nullable|string|max:50',
            'keterangan' => 'nullable|string',
            'status' => 'nullable|string|max:20',
        ]);

        if ($table === 'tugas_tambahan') {
            DB::table('tugas_tambahan')->where('id', $id)->update([
                'nama_tugas' => $validated['nama'],
                'slug' => Str::slug($validated['nama']),
            ]);
        } else {
            $cols = Schema::getColumnListing($table);
            $update = [
                'nama' => $validated['nama'],
            ];

            if (in_array('kode', $cols, true) && isset($validated['kode'])) {
                $update['kode'] = $validated['kode'];
            }
            if (in_array('keterangan', $cols, true)) {
                $update['keterangan'] = $validated['keterangan'] ?? null;
            }
            if (in_array('status', $cols, true) && isset($validated['status'])) {
                $rawStatus = strtolower($validated['status']);
                $update['status'] = in_array($rawStatus, ['aktif', 'nonaktif'], true) ? $rawStatus : 'aktif';
            }
            if (in_array('updated_at', $cols, true)) {
                $update['updated_at'] = now();
            }

            DB::table($table)->where('id', $id)->update($update);
        }

        $redirectUrl = ($table === 'agama') ? url('admin/master/agama') : url('admin/master/ref/' . $table);
        return redirect($redirectUrl)->with('success', 'Data ' . $this->titles[$table] . ' berhasil diperbarui.');
    }

    public function destroy(string $table, $id = null)
    {
        if ($id === null) {
            $id = $table;
            $table = 'agama';
        }

        if (!array_key_exists($table, $this->titles) || !Schema::hasTable($table)) {
            abort(404);
        }

        DB::table($table)->where('id', $id)->delete();

        $redirectUrl = ($table === 'agama') ? url('admin/master/agama') : url('admin/master/ref/' . $table);
        return redirect($redirectUrl)->with('success', 'Data ' . $this->titles[$table] . ' berhasil dihapus.');
    }
}
