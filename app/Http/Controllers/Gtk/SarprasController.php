<?php

namespace App\Http\Controllers\Gtk;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SarprasController extends Controller
{
    public function index()
    {
        return view('pages.gtk.shared.dashboard', [
            'title' => 'Dashboard Sarana & Prasarana',
            'subtitle' => 'Inventarisasi aset tanah, bangunan, ruang, peralatan, komputer, dan peminjaman sarpras.',
            'cards' => [
                ['label' => 'Tanah & Bangunan', 'value' => DB::table('sarpras_tanah_bangunan')->count(), 'url' => url('gtk/sarpras/tanah_bangunan'), 'hint' => 'Kelola'],
                ['label' => 'Ruangan', 'value' => DB::table('sarpras_ruang')->count(), 'url' => url('gtk/sarpras/ruang'), 'hint' => 'Kelola'],
                ['label' => 'Alat & Komputer', 'value' => DB::table('sarpras_alat')->count() + DB::table('sarpras_komputer')->count(), 'url' => url('gtk/sarpras/alat'), 'color' => 'text-brand-600'],
                ['label' => 'Peminjaman Aktif', 'value' => DB::table('sarpras_peminjaman')->where('status', 'Dipinjam')->count(), 'url' => url('gtk/sarpras/peminjaman'), 'color' => 'text-amber-600'],
            ],
            'quickLinks' => [
                ['label' => 'Tanah & Bangunan', 'url' => url('gtk/sarpras/tanah_bangunan')],
                ['label' => 'Ruang Belajar & Lab', 'url' => url('gtk/sarpras/ruang')],
                ['label' => 'Alat & Mesin', 'url' => url('gtk/sarpras/alat')],
                ['label' => 'Angkutan', 'url' => url('gtk/sarpras/angkutan')],
                ['label' => 'Inventaris Buku', 'url' => url('gtk/sarpras/buku')],
                ['label' => 'Komputer & TIK', 'url' => url('gtk/sarpras/komputer')],
                ['label' => 'Inventaris Barang', 'url' => url('gtk/sarpras/inventaris')],
                ['label' => 'Peminjaman Sarpras', 'url' => url('gtk/sarpras/peminjaman')],
            ],
            'recentTable' => [
                'title' => 'Peminjaman Sarpras Aktif',
                'columns' => [
                    ['key' => 'tgl_pinjam', 'label' => 'Tgl Pinjam', 'type' => 'date'],
                    ['key' => 'peminjam_nama', 'label' => 'Peminjam', 'class' => 'font-semibold'],
                    ['key' => 'item_tabel', 'label' => 'Barang / Ruang'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ],
                'rows' => DB::table('sarpras_peminjaman')
                    ->where('status', 'Dipinjam')
                    ->orderBy('tgl_pinjam', 'desc')
                    ->orderBy('id', 'desc')
                    ->limit(8)
                    ->get(),
            ],
            'secondaryTable' => [
                'title' => 'Inventaris Barang Terbaru',
                'columns' => [
                    ['key' => 'kode_barang', 'label' => 'Kode', 'class' => 'font-mono text-xs'],
                    ['key' => 'nama_barang', 'label' => 'Nama Barang', 'class' => 'font-semibold'],
                    ['key' => 'sumber_dana', 'label' => 'Sumber', 'type' => 'badge'],
                    ['key' => 'harga', 'label' => 'Harga', 'type' => 'money'],
                ],
                'rows' => DB::table('sarpras_inventaris')
                    ->orderBy('id', 'desc')
                    ->limit(8)
                    ->get(),
            ],
        ]);
    }

    private function resourceConfig(string $type): array
    {
        return match ($type) {
            'tanah_bangunan' => [
                'table' => 'sarpras_tanah_bangunan', 'title' => 'Aset Tanah & Bangunan',
                'searchCols' => ['jenis', 'nama', 'lokasi', 'no_sertifikat', 'status_kepemilikan'],
                'hasKondisi' => true,
                'columns' => [['key' => 'jenis', 'label' => 'Jenis', 'type' => 'badge'], ['key' => 'nama', 'label' => 'Nama Aset', 'class' => 'font-semibold'], ['key' => 'luas', 'label' => 'Luas (mÂ²)'], ['key' => 'status_kepemilikan', 'label' => 'Kepemilikan'], ['key' => 'kondisi', 'label' => 'Kondisi', 'type' => 'badge']],
                'fields' => [
                    ['name' => 'jenis', 'label' => 'Jenis', 'type' => 'select', 'options' => ['Tanah' => 'Tanah', 'Bangunan' => 'Bangunan']],
                    ['name' => 'nama', 'label' => 'Nama Tanah / Bangunan', 'required' => true],
                    ['name' => 'luas', 'label' => 'Luas (mÂ²)', 'type' => 'number'],
                    ['name' => 'lokasi', 'label' => 'Lokasi'],
                    ['name' => 'no_sertifikat', 'label' => 'No. Sertifikat'],
                    ['name' => 'status_kepemilikan', 'label' => 'Status Kepemilikan', 'default' => 'Milik Negara'],
                    ['name' => 'kondisi', 'label' => 'Kondisi', 'type' => 'select', 'options' => ['Baik' => 'Baik', 'Rusak Ringan' => 'Rusak Ringan', 'Rusak Berat' => 'Rusak Berat']],
                ],
            ],
            'ruang' => [
                'table' => 'sarpras_ruang', 'title' => 'Data Ruangan',
                'searchCols' => ['kode_ruang', 'nama', 'jenis_ruang'],
                'hasKondisi' => true,
                'columns' => [['key' => 'kode_ruang', 'label' => 'Kode'], ['key' => 'nama', 'label' => 'Nama Ruang', 'class' => 'font-semibold'], ['key' => 'jenis_ruang', 'label' => 'Jenis', 'type' => 'badge'], ['key' => 'kapasitas', 'label' => 'Kapasitas'], ['key' => 'kondisi', 'label' => 'Kondisi', 'type' => 'badge']],
                'fields' => [
                    ['name' => 'kode_ruang', 'label' => 'Kode Ruang'],
                    ['name' => 'nama', 'label' => 'Nama Ruang', 'required' => true],
                    ['name' => 'jenis_ruang', 'label' => 'Jenis Ruang', 'default' => 'Ruang Kelas'],
                    ['name' => 'kapasitas', 'label' => 'Kapasitas', 'type' => 'number', 'default' => 36],
                    ['name' => 'luas', 'label' => 'Luas (mÂ²)', 'type' => 'number'],
                    ['name' => 'kondisi', 'label' => 'Kondisi', 'type' => 'select', 'options' => ['Baik' => 'Baik', 'Rusak Ringan' => 'Rusak Ringan', 'Rusak Berat' => 'Rusak Berat']],
                ],
            ],
            'alat' => [
                'table' => 'sarpras_alat', 'title' => 'Data Alat & Peralatan',
                'searchCols' => ['nama_alat', 'kategori', 'spesifikasi'],
                'hasKondisi' => true,
                'columns' => [['key' => 'nama_alat', 'label' => 'Nama Alat', 'class' => 'font-semibold'], ['key' => 'kategori', 'label' => 'Kategori', 'type' => 'badge'], ['key' => 'spesifikasi', 'label' => 'Spesifikasi'], ['key' => 'jumlah', 'label' => 'Jumlah', 'align' => 'text-center'], ['key' => 'kondisi', 'label' => 'Kondisi', 'type' => 'badge']],
                'fields' => [
                    ['name' => 'nama_alat', 'label' => 'Nama Alat', 'required' => true],
                    ['name' => 'kategori', 'label' => 'Kategori', 'default' => 'Elektronik'],
                    ['name' => 'spesifikasi', 'label' => 'Spesifikasi'],
                    ['name' => 'jumlah', 'label' => 'Jumlah', 'type' => 'number', 'default' => 1],
                    ['name' => 'kondisi', 'label' => 'Kondisi', 'type' => 'select', 'options' => ['Baik' => 'Baik', 'Rusak Ringan' => 'Rusak Ringan', 'Rusak Berat' => 'Rusak Berat']],
                ],
            ],
            'angkutan' => [
                'table' => 'sarpras_angkutan', 'title' => 'Data Kendaraan & Angkutan',
                'searchCols' => ['jenis_angkutan', 'merk', 'plat_nomor'],
                'hasKondisi' => true,
                'columns' => [['key' => 'jenis_angkutan', 'label' => 'Jenis', 'type' => 'badge'], ['key' => 'merk', 'label' => 'Merk / Tipe', 'class' => 'font-semibold'], ['key' => 'plat_nomor', 'label' => 'Plat Nomor'], ['key' => 'tahun_pembuatan', 'label' => 'Tahun'], ['key' => 'kondisi', 'label' => 'Kondisi', 'type' => 'badge']],
                'fields' => [
                    ['name' => 'jenis_angkutan', 'label' => 'Jenis Kendaraan', 'required' => true],
                    ['name' => 'merk', 'label' => 'Merk / Model', 'required' => true],
                    ['name' => 'plat_nomor', 'label' => 'Plat Nomor'],
                    ['name' => 'tahun_pembuatan', 'label' => 'Tahun Pembuatan', 'type' => 'number'],
                    ['name' => 'kondisi', 'label' => 'Kondisi', 'type' => 'select', 'default' => 'Baik', 'options' => ['Baik' => 'Baik', 'Rusak Ringan' => 'Rusak Ringan', 'Rusak Berat' => 'Rusak Berat']],
                ],
            ],
            'komputer' => [
                'table' => 'sarpras_komputer', 'title' => 'Data Komputer & Perangkat TIK',
                'searchCols' => ['nama_komputer', 'spesifikasi', 'os', 'ip_address'],
                'hasKondisi' => true,
                'columns' => [['key' => 'nama_komputer', 'label' => 'Nama Perangkat', 'class' => 'font-semibold'], ['key' => 'spesifikasi', 'label' => 'Spesifikasi'], ['key' => 'os', 'label' => 'OS'], ['key' => 'ip_address', 'label' => 'IP Address'], ['key' => 'kondisi', 'label' => 'Kondisi', 'type' => 'badge']],
                'fields' => [
                    ['name' => 'nama_komputer', 'label' => 'Nama Komputer / Laptop', 'required' => true],
                    ['name' => 'spesifikasi', 'label' => 'Spesifikasi'],
                    ['name' => 'os', 'label' => 'Sistem Operasi', 'default' => 'Windows 11'],
                    ['name' => 'ip_address', 'label' => 'IP Address'],
                    ['name' => 'kondisi', 'label' => 'Kondisi', 'type' => 'select', 'default' => 'Baik', 'options' => ['Baik' => 'Baik', 'Rusak Ringan' => 'Rusak Ringan', 'Rusak Berat' => 'Rusak Berat']],
                ],
            ],
            'inventaris' => [
                'table' => 'sarpras_inventaris', 'title' => 'Buku Inventaris Barang',
                'searchCols' => ['kode_barang', 'nama_barang', 'sumber_dana', 'lokasi'],
                'hasKondisi' => false,
                'columns' => [['key' => 'kode_barang', 'label' => 'Kode'], ['key' => 'nama_barang', 'label' => 'Nama Barang', 'class' => 'font-semibold'], ['key' => 'harga', 'label' => 'Harga', 'type' => 'money'], ['key' => 'sumber_dana', 'label' => 'Sumber Dana'], ['key' => 'lokasi', 'label' => 'Lokasi']],
                'fields' => [
                    ['name' => 'kode_barang', 'label' => 'Kode Barang', 'required' => true],
                    ['name' => 'nama_barang', 'label' => 'Nama Barang', 'required' => true],
                    ['name' => 'harga', 'label' => 'Harga Perolehan', 'type' => 'number', 'default' => 0],
                    ['name' => 'tgl_pembelian', 'label' => 'Tanggal Pembelian', 'type' => 'date', 'default' => date('Y-m-d')],
                    ['name' => 'sumber_dana', 'label' => 'Sumber Dana', 'default' => 'BOS'],
                    ['name' => 'lokasi', 'label' => 'Lokasi'],
                ],
            ],
            'buku' => [
                'table' => 'sarpras_buku', 'title' => 'Inventaris Buku Sarpras',
                'searchCols' => ['judul', 'penerbit', 'sumber_dana'],
                'hasKondisi' => false,
                'columns' => [['key' => 'judul', 'label' => 'Judul', 'class' => 'font-semibold'], ['key' => 'penerbit', 'label' => 'Penerbit'], ['key' => 'tahun', 'label' => 'Tahun'], ['key' => 'jumlah', 'label' => 'Jumlah'], ['key' => 'sumber_dana', 'label' => 'Sumber Dana']],
                'fields' => [
                    ['name' => 'judul', 'label' => 'Judul Buku', 'required' => true],
                    ['name' => 'penerbit', 'label' => 'Penerbit'],
                    ['name' => 'tahun', 'label' => 'Tahun', 'type' => 'number', 'default' => date('Y')],
                    ['name' => 'jumlah', 'label' => 'Jumlah', 'type' => 'number', 'default' => 1],
                    ['name' => 'sumber_dana', 'label' => 'Sumber Dana', 'default' => 'BOS'],
                ],
            ],
            default => [
                'table' => 'sarpras_peminjaman', 'title' => 'Peminjaman Sarana & Prasarana',
                'searchCols' => ['peminjam_nama', 'peminjam_tipe', 'item_tabel', 'keterangan'],
                'hasKondisi' => false,
                'columns' => [['key' => 'peminjam_nama', 'label' => 'Peminjam', 'class' => 'font-semibold'], ['key' => 'item_tabel', 'label' => 'Kategori Item'], ['key' => 'jumlah', 'label' => 'Jumlah'], ['key' => 'tgl_pinjam', 'label' => 'Tgl Pinjam', 'type' => 'date'], ['key' => 'status', 'label' => 'Status', 'type' => 'badge']],
                'fields' => [
                    ['name' => 'peminjam_nama', 'label' => 'Nama Peminjam', 'required' => true],
                    ['name' => 'peminjam_tipe', 'label' => 'Tipe Peminjam', 'type' => 'select', 'options' => ['GTK' => 'GTK', 'Siswa' => 'Siswa', 'Eksternal' => 'Eksternal']],
                    ['name' => 'item_tabel', 'label' => 'Jenis Barang / Ruang', 'required' => true, 'placeholder' => 'Proyektor / Lab / Sound System'],
                    ['name' => 'jumlah', 'label' => 'Jumlah', 'type' => 'number', 'default' => 1],
                    ['name' => 'tgl_pinjam', 'label' => 'Tanggal Pinjam', 'type' => 'date', 'default' => date('Y-m-d')],
                    ['name' => 'tgl_kembali_rencana', 'label' => 'Rencana Kembali', 'type' => 'date', 'default' => date('Y-m-d', strtotime('+1 day'))],
                    ['name' => 'keterangan', 'label' => 'Keterangan'],
                ],
            ],
        };
    }

    public function listResource(Request $request, string $type)
    {
        $cfg = $this->resourceConfig($type);
        $isLaporan = $type === 'laporan_peminjaman';
        $isLoan = in_array($type, ['peminjaman', 'laporan_peminjaman'], true);

        $query = DB::table($cfg['table']);
        if ($request->filled('keyword') && !empty($cfg['searchCols'])) {
            $kw = trim((string) $request->keyword);
            $cols = $cfg['searchCols'];
            $query->where(function ($q) use ($cols, $kw) {
                foreach ($cols as $idx => $col) {
                    if ($idx === 0) {
                        $q->where($col, 'like', "%{$kw}%");
                    } else {
                        $q->orWhere($col, 'like', "%{$kw}%");
                    }
                }
            });
        }

        $filters = [];
        if (!empty($cfg['hasKondisi'])) {
            $filters[] = [
                'name' => 'kondisi',
                'placeholder' => 'Semua Kondisi',
                'options' => ['Baik' => 'Baik', 'Rusak Ringan' => 'Rusak Ringan', 'Rusak Berat' => 'Rusak Berat'],
            ];
            if ($request->filled('kondisi')) {
                $query->where('kondisi', $request->kondisi);
            }
        }

        if ($isLoan) {
            $filters[] = [
                'name' => 'status',
                'placeholder' => 'Semua Status',
                'options' => ['Dipinjam' => 'Dipinjam', 'Dikembalikan' => 'Dikembalikan'],
            ];
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            if ($request->filled('tgl_awal')) {
                $query->whereDate('tgl_pinjam', '>=', $request->tgl_awal);
            }
            if ($request->filled('tgl_akhir')) {
                $query->whereDate('tgl_pinjam', '<=', $request->tgl_akhir);
            }
        }

        $rowActions = $type === 'peminjaman'
            ? [['label' => 'Kembalikan', 'urlBase' => url('gtk/sarpras/peminjaman/kembalikan'), 'method' => 'POST', 'class' => 'bg-success-500 text-white hover:bg-success-600']]
            : [];

        return view('pages.gtk.shared.crud_table', [
            'title' => $isLaporan ? 'Laporan Peminjaman Sarpras' : $cfg['title'],
            'searchable' => true,
            'dateRangeFilter' => $isLoan,
            'filters' => $filters,
            'rows' => $query->orderBy('id', 'desc')->paginate(10)->withQueryString(),
            'columns' => $cfg['columns'],
            'storeUrl' => $isLaporan ? null : url('gtk/sarpras/' . $type . '/store'),
            'updateUrlBase' => $isLaporan ? null : url('gtk/sarpras/' . $type . '/update'),
            'deleteUrlBase' => $isLaporan ? null : url('gtk/sarpras/' . $type . '/delete'),
            'rowActions' => $rowActions,
            'addLabel' => 'Tambah Data',
            'fields' => $isLaporan ? [] : $cfg['fields'],
        ]);
    }

    public function updateResource(Request $request, string $type, $id)
    {
        $cfg = $this->resourceConfig($type);
        $data = [];
        foreach ($cfg['fields'] as $f) {
            $name = $f['name'];
            if ($request->has($name)) {
                $data[$name] = $request->input($name);
            }
        }
        $data['updated_at'] = now();
        DB::table($cfg['table'])->where('id', $id)->update($data);
        return redirect()->back()->with('success', 'Data sarpras berhasil diperbarui.');
    }

    public function kembalikanPeminjaman($id)
    {
        DB::table('sarpras_peminjaman')->where('id', $id)->update([
            'status' => 'Dikembalikan',
            'tgl_kembali_realisasi' => now()->toDateString(),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Status peminjaman sarpras ditandai sudah dikembalikan.');
    }

    public function storeResource(Request $request, string $type)
    {
        $cfg = $this->resourceConfig($type);
        $data = [];
        foreach ($cfg['fields'] as $f) {
            $name = $f['name'];
            $data[$name] = $request->input($name);
        }
        if ($type === 'peminjaman') {
            $data['status'] = 'Dipinjam';
            $data['item_id'] = 0;
        }
        $data['created_at'] = now();
        $data['updated_at'] = now();

        DB::table($cfg['table'])->insert($data);
        return redirect()->back()->with('success', 'Data sarpras berhasil ditambahkan.');
    }

    public function deleteResource(string $type, $id)
    {
        $cfg = $this->resourceConfig($type);
        DB::table($cfg['table'])->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Data sarpras berhasil dihapus.');
    }
}
