<?php

namespace App\Http\Controllers\Gtk;

use App\Http\Controllers\Controller;
use App\Services\BenlutuDataCenterSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SarprasController extends Controller
{
    public function index(Request $request)
    {
        $tab = (string) $request->query('tab', 'prasarana');
        if (!in_array($tab, ['prasarana', 'sarana', 'profil'], true)) {
            $tab = 'prasarana';
        }

        // Load synced Data Pelengkap, Periodik, Sanitasi & Blockgrant from settings (populated via BDC sync)
        $settingsMap = Schema::hasTable('settings')
            ? DB::table('settings')
                ->whereIn('setting_key', ['sarpras_bdc_summary', 'sarpras_extended_profile', 'sarpras_blockgrants', 'sarpras_last_synced_at'])
                ->pluck('value', 'setting_key')
                ->all()
            : [];

        $bdcSummary = !empty($settingsMap['sarpras_bdc_summary'])
            ? (json_decode((string) $settingsMap['sarpras_bdc_summary'], true) ?: [])
            : [];
        $extendedProfile = !empty($settingsMap['sarpras_extended_profile'])
            ? (json_decode((string) $settingsMap['sarpras_extended_profile'], true) ?: [])
            : [];
        $blockgrants = !empty($settingsMap['sarpras_blockgrants'])
            ? (json_decode((string) $settingsMap['sarpras_blockgrants'], true) ?: [])
            : [];
        $lastSyncedAt = $settingsMap['sarpras_last_synced_at'] ?? null;

        // Live counts from synced tables
        $totalRuang = DB::table('sarpras_ruang')->count();
        $totalLuas = (float) DB::table('sarpras_ruang')->sum('luas');
        $totalAlatRows = DB::table('sarpras_alat')->count();
        $totalAlatUnits = (int) DB::table('sarpras_alat')->sum('jumlah');
        $totalKomputer = DB::table('sarpras_komputer')->count();
        $totalTanahBangunan = DB::table('sarpras_tanah_bangunan')->count();
        $peminjamanAktif = DB::table('sarpras_peminjaman')->where('status', 'Dipinjam')->count();

        $goodUnits = isset($bdcSummary['good_units'])
            ? (int) $bdcSummary['good_units']
            : (int) DB::table('sarpras_alat')->where('kondisi', 'Baik')->sum('jumlah');
        $damagedUnits = isset($bdcSummary['damaged_units'])
            ? (int) $bdcSummary['damaged_units']
            : (int) DB::table('sarpras_alat')->where('kondisi', '!=', 'Baik')->sum('jumlah');

        // Tab 1: Prasarana (sarpras_ruang + aggregated sarana count per room)
        $q = trim((string) $request->query('q', ''));
        $locationFilter = trim((string) $request->query('location', ''));
        $conditionFilter = trim((string) $request->query('condition', ''));

        $ruangStats = DB::table('sarpras_alat')
            ->whereNotNull('ruang_id')
            ->select('ruang_id', DB::raw('COUNT(*) as jenis_cnt'), DB::raw('SUM(jumlah) as unit_cnt'))
            ->groupBy('ruang_id')
            ->get()
            ->keyBy('ruang_id');

        $prasaranaList = collect();
        if ($tab === 'prasarana') {
            $prasaranaList = DB::table('sarpras_ruang')
                ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                    $sub->where('nama', 'like', "%{$q}%")
                        ->orWhere('kode_ruang', 'like', "%{$q}%")
                        ->orWhere('jenis_ruang', 'like', "%{$q}%");
                }))
                ->orderBy('nama')
                ->paginate(25)
                ->withQueryString();
        }

        // Tab 2: Sarana / Inventaris (sarpras_alat joined with sarpras_ruang)
        $saranaList = null;
        $locations = [];
        if ($tab === 'sarana') {
            $locations = DB::table('sarpras_ruang')->orderBy('nama')->pluck('nama')->unique()->values()->all();
            $saranaList = DB::table('sarpras_alat')
                ->leftJoin('sarpras_ruang', 'sarpras_ruang.id', '=', 'sarpras_alat.ruang_id')
                ->select('sarpras_alat.*', 'sarpras_ruang.nama as nama_ruang', 'sarpras_ruang.kode_ruang')
                ->when($q !== '', fn ($qr) => $qr->where(function ($sub) use ($q) {
                    $sub->where('sarpras_alat.nama_alat', 'like', "%{$q}%")
                        ->orWhere('sarpras_alat.spesifikasi', 'like', "%{$q}%")
                        ->orWhere('sarpras_alat.kategori', 'like', "%{$q}%")
                        ->orWhere('sarpras_ruang.nama', 'like', "%{$q}%");
                }))
                ->when($locationFilter !== '', fn ($qr) => $qr->where('sarpras_ruang.nama', $locationFilter))
                ->when($conditionFilter === 'good', fn ($qr) => $qr->where('sarpras_alat.kondisi', 'Baik'))
                ->when($conditionFilter === 'damaged', fn ($qr) => $qr->where('sarpras_alat.kondisi', '!=', 'Baik'))
                ->orderBy('sarpras_ruang.nama')
                ->orderBy('sarpras_alat.nama_alat')
                ->paginate(30)
                ->withQueryString();
        }

        // Tab 3: Filtered extended_profile if search applied
        $filteredProfile = $extendedProfile;
        if ($tab === 'profil' && $q !== '') {
            $ql = mb_strtolower($q);
            $filteredProfile = array_filter(
                $extendedProfile,
                static fn ($v, $k) => str_contains(mb_strtolower((string) $k), $ql) || str_contains(mb_strtolower((string) $v), $ql),
                ARRAY_FILTER_USE_BOTH
            );
        }

        $activeLoans = DB::table('sarpras_peminjaman')
            ->where('status', 'Dipinjam')
            ->orderBy('tgl_pinjam', 'desc')
            ->orderBy('id', 'desc')
            ->limit(6)
            ->get();

        return view('pages.gtk.sarpras.index', [
            'title' => 'Sarana, Prasarana & Data Pelengkap Sekolah',
            'tab' => $tab,
            'q' => $q,
            'locationFilter' => $locationFilter,
            'conditionFilter' => $conditionFilter,
            'lastSyncedAt' => $lastSyncedAt,
            'summary' => [
                'total_ruang' => $totalRuang,
                'total_luas' => $totalLuas > 0 ? $totalLuas : (float) ($bdcSummary['total_area_m2'] ?? 0),
                'total_alat_rows' => $totalAlatRows,
                'total_alat_units' => $totalAlatUnits,
                'bdc_equipment_rows' => (int) ($bdcSummary['total_equipment_rows'] ?? $totalAlatRows),
                'good_units' => $goodUnits,
                'damaged_units' => $damagedUnits,
                'profile_fields' => count($extendedProfile),
                'grants_count' => count($blockgrants),
                'tanah_bangunan' => $totalTanahBangunan,
                'komputer' => $totalKomputer,
                'peminjaman_aktif' => $peminjamanAktif,
            ],
            'ruangStats' => $ruangStats,
            'prasaranaList' => $prasaranaList,
            'saranaList' => $saranaList,
            'locations' => $locations,
            'extendedProfile' => $filteredProfile,
            'totalProfileCount' => count($extendedProfile),
            'blockgrants' => $blockgrants,
            'activeLoans' => $activeLoans,
        ]);
    }

    /**
     * 1-Click pull of all 3 Sarpras tabs (Prasarana, Sarana, Data Pelengkap & Sanitasi, Blockgrant)
     * directly from centralized BENLUTU DATA CENTER.
     */
    public function syncFromBdc(BenlutuDataCenterSyncService $bdc)
    {
        try {
            $report = $bdc->syncAll(['sarpras'], [
                'dry_run' => false,
                'sync_gtk_details' => false,
            ]);
            $sp = $report['entities']['sarpras'] ?? [];

            if (!empty($sp['error'])) {
                return redirect()->route('gtk.sarpras.index')
                    ->with('error', 'Gagal menarik Sarpras dari BENLUTU DATA CENTER: ' . $sp['error']);
            }
            if (!empty($report['errors'])) {
                return redirect()->route('gtk.sarpras.index')
                    ->with('error', 'Gagal sinkronisasi Sarpras: ' . implode(' | ', $report['errors']));
            }

            $note = trim((string) ($sp['note'] ?? ''));
            $msg = 'Sinkronisasi Sarana, Prasarana & Profil Pelengkap dari BENLUTU DATA CENTER berhasil! '
                . ($note !== '' ? $note : sprintf('%d baru, %d diperbarui.', (int) ($sp['created'] ?? 0), (int) ($sp['updated'] ?? 0)));

            return redirect()->route('gtk.sarpras.index')->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->route('gtk.sarpras.index')
                ->with('error', 'Gagal menghubungi BENLUTU DATA CENTER: ' . $e->getMessage());
        }
    }

    private function resourceConfig(string $type): array
    {
        return match ($type) {
            'tanah_bangunan' => [
                'table' => 'sarpras_tanah_bangunan', 'title' => 'Aset Tanah & Bangunan',
                'searchCols' => ['jenis', 'nama', 'lokasi', 'no_sertifikat', 'status_kepemilikan'],
                'hasKondisi' => true,
                'columns' => [['key' => 'jenis', 'label' => 'Jenis', 'type' => 'badge'], ['key' => 'nama', 'label' => 'Nama Aset', 'class' => 'font-semibold'], ['key' => 'luas', 'label' => 'Luas (m²)'], ['key' => 'status_kepemilikan', 'label' => 'Kepemilikan'], ['key' => 'kondisi', 'label' => 'Kondisi', 'type' => 'badge']],
                'fields' => [
                    ['name' => 'jenis', 'label' => 'Jenis', 'type' => 'select', 'options' => ['Tanah' => 'Tanah', 'Bangunan' => 'Bangunan']],
                    ['name' => 'nama', 'label' => 'Nama Tanah / Bangunan', 'required' => true],
                    ['name' => 'luas', 'label' => 'Luas (m²)', 'type' => 'number'],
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
                    ['name' => 'luas', 'label' => 'Luas (m²)', 'type' => 'number'],
                    ['name' => 'kondisi', 'label' => 'Kondisi', 'type' => 'select', 'options' => ['Baik' => 'Baik', 'Rusak Ringan' => 'Rusak Ringan', 'Rusak Berat' => 'Rusak Berat']],
                ],
            ],
            'alat' => [
                'table' => 'sarpras_alat', 'title' => 'Data Sarana / Alat & Peralatan',
                'searchCols' => ['sarpras_alat.nama_alat', 'sarpras_alat.kategori', 'sarpras_alat.spesifikasi', 'sarpras_ruang.nama'],
                'hasKondisi' => true,
                'columns' => [['key' => 'nama_alat', 'label' => 'Jenis Sarana / Alat', 'class' => 'font-semibold'], ['key' => 'nama_ruang', 'label' => 'Letak / Ruang'], ['key' => 'kategori', 'label' => 'Kepemilikan', 'type' => 'badge'], ['key' => 'spesifikasi', 'label' => 'Spesifikasi'], ['key' => 'jumlah', 'label' => 'Jumlah', 'align' => 'text-center'], ['key' => 'kondisi', 'label' => 'Kondisi', 'type' => 'badge']],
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
                'searchCols' => ['sarpras_komputer.nama_komputer', 'sarpras_komputer.spesifikasi', 'sarpras_komputer.os', 'sarpras_komputer.ip_address', 'sarpras_ruang.nama'],
                'hasKondisi' => true,
                'columns' => [['key' => 'nama_komputer', 'label' => 'Nama Perangkat', 'class' => 'font-semibold'], ['key' => 'nama_ruang', 'label' => 'Letak / Ruang'], ['key' => 'spesifikasi', 'label' => 'Spesifikasi & Jumlah'], ['key' => 'kondisi', 'label' => 'Kondisi', 'type' => 'badge']],
                'fields' => [
                    ['name' => 'nama_komputer', 'label' => 'Nama Komputer / Laptop', 'required' => true],
                    ['name' => 'spesifikasi', 'label' => 'Spesifikasi'],
                    ['name' => 'os', 'label' => 'Sistem Operasi', 'default' => 'Windows 11'],
                    ['name' => 'ip_address', 'label' => 'IP Address'],
                    ['name' => 'kondisi', 'label' => 'Kondisi', 'type' => 'select', 'default' => 'Baik', 'options' => ['Baik' => 'Baik', 'Rusak Ringan' => 'Rusak Ringan', 'Rusak Berat' => 'Rusak Berat']],
                ],
            ],
            'inventaris' => [
                'table' => 'sarpras_inventaris', 'title' => 'Buku Inventaris Barang (KIB)',
                'searchCols' => ['kode_barang', 'nama_barang', 'sumber_dana', 'lokasi'],
                'hasKondisi' => false,
                'columns' => [
                    ['key' => 'kode_barang', 'label' => 'Kode Barang', 'class' => 'font-mono text-xs'],
                    ['key' => 'nama_barang', 'label' => 'Nama Barang', 'class' => 'font-semibold'],
                    ['key' => 'tgl_pembelian', 'label' => 'Tgl Beli', 'type' => 'date'],
                    ['key' => 'harga', 'label' => 'Harga Perolehan', 'type' => 'money'],
                    ['key' => 'sumber_dana', 'label' => 'Sumber Dana', 'type' => 'badge'],
                    ['key' => 'lokasi', 'label' => 'Lokasi'],
                ],
                'fields' => [
                    ['name' => 'kode_barang', 'label' => 'Kode Barang', 'required' => true, 'placeholder' => 'Contoh: INV-2026-001'],
                    ['name' => 'nama_barang', 'label' => 'Nama Barang', 'required' => true, 'placeholder' => 'Contoh: Proyektor Epson EB-X500'],
                    ['name' => 'harga', 'label' => 'Harga Perolehan (Rp)', 'type' => 'number', 'default' => 0],
                    ['name' => 'tgl_pembelian', 'label' => 'Tanggal Pembelian', 'type' => 'date', 'default' => date('Y-m-d')],
                    ['name' => 'sumber_dana', 'label' => 'Sumber Dana', 'type' => 'combobox', 'default' => 'BOS', 'options' => ['BOS', 'BOS Kinerja', 'DAK', 'APBD', 'APBN', 'Hibah', 'Komite Sekolah'], 'allowCustom' => true],
                    ['name' => 'lokasi', 'label' => 'Lokasi / Ruangan', 'type' => 'combobox', 'options' => $this->roomOptions(), 'allowCustom' => true, 'placeholder' => 'Pilih ruangan dari database atau ketik...'],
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
                'columns' => [
                    ['key' => 'peminjam_nama', 'label' => 'Peminjam', 'class' => 'font-semibold'],
                    ['key' => 'peminjam_tipe', 'label' => 'Tipe', 'type' => 'badge'],
                    ['key' => 'item_tabel', 'label' => 'Barang / Ruang'],
                    ['key' => 'jumlah', 'label' => 'Jml', 'align' => 'text-center'],
                    ['key' => 'tgl_pinjam', 'label' => 'Tgl Pinjam', 'type' => 'date'],
                    ['key' => 'tgl_kembali_rencana', 'label' => 'Rencana Kembali', 'type' => 'date'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ],
                'fields' => [
                    ['name' => 'peminjam_tipe', 'label' => 'Tipe Peminjam', 'type' => 'select', 'default' => 'GTK', 'options' => ['GTK' => 'GTK (Guru / Tendik)', 'Siswa' => 'Siswa Aktif', 'Eksternal' => 'Eksternal / Umum']],
                    [
                        'name' => 'peminjam_nama',
                        'label' => 'Nama Peminjam',
                        'type' => 'combobox',
                        'dependsOn' => 'peminjam_tipe',
                        'optionsByDep' => $this->borrowerOptionsByType(),
                        'allowCustom' => true,
                        'required' => true,
                        'placeholder' => 'Ketik untuk mencari nama GTK / Siswa...',
                    ],
                    [
                        'name' => 'item_tabel',
                        'label' => 'Jenis Barang / Ruang',
                        'type' => 'combobox',
                        'options' => $this->borrowableItemOptions(),
                        'allowCustom' => true,
                        'required' => true,
                        'placeholder' => 'Cari barang, komputer, inventaris, atau ruang...',
                    ],
                    ['name' => 'jumlah', 'label' => 'Jumlah', 'type' => 'number', 'default' => 1],
                    ['name' => 'tgl_pinjam', 'label' => 'Tanggal Pinjam', 'type' => 'date', 'default' => date('Y-m-d')],
                    ['name' => 'tgl_kembali_rencana', 'label' => 'Rencana Kembali', 'type' => 'date', 'default' => date('Y-m-d', strtotime('+1 day'))],
                    ['name' => 'keterangan', 'label' => 'Keterangan'],
                ],
            ],
        };
    }

    /**
     * Load room names from `sarpras_ruang` for searchable comboboxes.
     *
     * @return array<int, string>
     */
    private function roomOptions(): array
    {
        if (!Schema::hasTable('sarpras_ruang')) {
            return [];
        }
        return DB::table('sarpras_ruang')
            ->orderBy('nama')
            ->pluck('nama')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Load searchable borrower lists grouped by `peminjam_tipe` (GTK, Siswa, Eksternal).
     *
     * @return array<string, array<string, string>>
     */
    private function borrowerOptionsByType(): array
    {
        $gtkOpts = [];
        if (Schema::hasTable('gtk')) {
            foreach (DB::table('gtk')->orderBy('nama')->get(['nama', 'jenis_ptk', 'nip']) as $g) {
                $name = trim((string) ($g->nama ?? ''));
                if ($name === '') {
                    continue;
                }
                $role = trim((string) ($g->jenis_ptk ?: 'GTK'));
                $nip = trim((string) ($g->nip ?? ''));
                $gtkOpts[$name] = "{$name} — {$role}" . ($nip !== '' ? " ({$nip})" : '');
            }
        }

        $siswaOpts = [];
        if (Schema::hasTable('siswa')) {
            $activeYear = \App\Models\TahunAjaran::current();
            $rows = DB::table('siswa')
                ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                ->where('siswa.status', 'Aktif')
                ->when($activeYear, fn ($q) => $q->where('siswa.school_year_id', $activeYear->id))
                ->orderBy('siswa.nama')
                ->get(['siswa.nama', 'siswa.nisn', 'kelas.nama as nama_kelas']);
            foreach ($rows as $s) {
                $name = trim((string) ($s->nama ?? ''));
                if ($name === '') {
                    continue;
                }
                $kls = trim((string) ($s->nama_kelas ?: '-'));
                $nisn = trim((string) ($s->nisn ?: '-'));
                $siswaOpts[$name] = "{$name} ({$kls} • {$nisn})";
            }
        }

        return [
            'GTK' => $gtkOpts,
            'Siswa' => $siswaOpts,
            'Eksternal' => [],
        ];
    }

    /**
     * Load all borrowable Sarpras items from DB (Ruang, Komputer, Inventaris, Angkutan, Sarana/Alat).
     *
     * @return array<string, string>
     */
    private function borrowableItemOptions(): array
    {
        $opts = [];

        if (Schema::hasTable('sarpras_ruang')) {
            foreach (DB::table('sarpras_ruang')->orderBy('nama')->get(['nama', 'kode_ruang']) as $r) {
                $val = '[Ruang] ' . trim((string) $r->nama);
                $code = trim((string) ($r->kode_ruang ?? ''));
                $opts[$val] = $val . ($code !== '' ? " ({$code})" : '');
            }
        }

        if (Schema::hasTable('sarpras_komputer')) {
            foreach (DB::table('sarpras_komputer')->orderBy('nama_komputer')->get(['nama_komputer', 'spesifikasi']) as $k) {
                $val = '[Komputer] ' . trim((string) $k->nama_komputer);
                $spec = trim((string) ($k->spesifikasi ?? ''));
                $opts[$val] = $val . ($spec !== '' ? " — {$spec}" : '');
            }
        }

        if (Schema::hasTable('sarpras_inventaris')) {
            foreach (DB::table('sarpras_inventaris')->orderBy('nama_barang')->get(['kode_barang', 'nama_barang', 'lokasi']) as $inv) {
                $val = '[Inventaris] ' . trim((string) $inv->nama_barang);
                $extra = trim(implode(' • ', array_filter([$inv->kode_barang ?? null, $inv->lokasi ?? null])));
                $opts[$val] = $val . ($extra !== '' ? " ({$extra})" : '');
            }
        }

        if (Schema::hasTable('sarpras_angkutan')) {
            foreach (DB::table('sarpras_angkutan')->orderBy('merk')->get(['jenis_angkutan', 'merk', 'plat_nomor']) as $a) {
                $val = '[Angkutan] ' . trim(($a->jenis_angkutan ?? '') . ' ' . ($a->merk ?? ''));
                $plat = trim((string) ($a->plat_nomor ?? ''));
                $opts[$val] = $val . ($plat !== '' ? " ({$plat})" : '');
            }
        }

        if (Schema::hasTable('sarpras_alat')) {
            $alats = DB::table('sarpras_alat')
                ->leftJoin('sarpras_ruang', 'sarpras_ruang.id', '=', 'sarpras_alat.ruang_id')
                ->select('sarpras_alat.nama_alat', 'sarpras_alat.jumlah', 'sarpras_ruang.nama as nama_ruang')
                ->orderBy('sarpras_alat.nama_alat')
                ->orderBy('sarpras_ruang.nama')
                ->get();
            foreach ($alats as $al) {
                $ruang = trim((string) ($al->nama_ruang ?? ''));
                $val = '[Alat] ' . trim((string) $al->nama_alat) . ($ruang !== '' ? " — {$ruang}" : '');
                $opts[$val] = $val . ' (' . (int) ($al->jumlah ?? 0) . ' unit)';
            }
        }

        return $opts;
    }

    private function buildFilteredQuery(Request $request, string $type, array $cfg)
    {
        $isLoan = in_array($type, ['peminjaman', 'laporan_peminjaman'], true);
        $query = DB::table($cfg['table']);
        if ($type === 'alat') {
            $query->leftJoin('sarpras_ruang', 'sarpras_ruang.id', '=', 'sarpras_alat.ruang_id')
                ->select('sarpras_alat.*', 'sarpras_ruang.nama as nama_ruang');
        } elseif ($type === 'komputer') {
            $query->leftJoin('sarpras_ruang', 'sarpras_ruang.id', '=', 'sarpras_komputer.ruang_id')
                ->select('sarpras_komputer.*', 'sarpras_ruang.nama as nama_ruang');
        }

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

        if (!empty($cfg['hasKondisi']) && $request->filled('kondisi')) {
            $query->where($cfg['table'] . '.kondisi', $request->kondisi);
        }

        if ($isLoan) {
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

        return $query;
    }

    public function listResource(Request $request, string $type)
    {
        $cfg = $this->resourceConfig($type);
        $isLaporan = $type === 'laporan_peminjaman';
        $isLoan = in_array($type, ['peminjaman', 'laporan_peminjaman'], true);

        $query = $this->buildFilteredQuery($request, $type, $cfg);

        $filters = [];
        if (!empty($cfg['hasKondisi'])) {
            $filters[] = [
                'name' => 'kondisi',
                'placeholder' => 'Semua Kondisi',
                'options' => ['Baik' => 'Baik', 'Rusak Ringan' => 'Rusak Ringan', 'Rusak Berat' => 'Rusak Berat'],
            ];
        }
        if ($isLoan) {
            $filters[] = [
                'name' => 'status',
                'placeholder' => 'Semua Status',
                'options' => ['Dipinjam' => 'Dipinjam', 'Dikembalikan' => 'Dikembalikan'],
            ];
        }

        $rowActions = $type === 'peminjaman'
            ? [['label' => 'Kembalikan', 'urlBase' => url('gtk/sarpras/peminjaman/kembalikan'), 'method' => 'POST', 'class' => 'bg-success-500 text-white hover:bg-success-600']]
            : [];

        $qs = $request->getQueryString();
        $suffix = $qs ? ('?' . $qs) : '';
        $headerActions = [
            ['label' => 'Ekspor Excel (.xlsx)', 'url' => route('gtk.sarpras.export.excel', ['type' => $type]) . $suffix],
            ['label' => 'Cetak / PDF', 'url' => route('gtk.sarpras.export.print', ['type' => $type]) . $suffix, 'target' => '_blank'],
        ];

        $summaryCards = [];
        if ($type === 'inventaris') {
            $invTotal = (clone $query)->count();
            $invNilai = (float) (clone $query)->sum('harga');
            $invBos = (clone $query)->where('sumber_dana', 'like', '%BOS%')->count();
            $summaryCards = [
                ['label' => 'Total Aset Tercatat', 'value' => number_format($invTotal) . ' Item', 'sub' => 'Sesuai filter aktif'],
                ['label' => 'Total Nilai Perolehan', 'value' => 'Rp ' . number_format($invNilai, 0, ',', '.'), 'color' => 'text-brand-600 dark:text-brand-400', 'sub' => 'Akumulasi harga beli'],
                ['label' => 'Sumber Dana BOS', 'value' => number_format($invBos) . ' Item', 'color' => 'text-success-600 dark:text-success-400', 'sub' => 'Pengadaan dana BOS'],
                ['label' => 'Sumber Lainnya', 'value' => number_format(max(0, $invTotal - $invBos)) . ' Item', 'sub' => 'DAK / Hibah / Komite'],
            ];
        } elseif ($isLoan) {
            $loanTotal = (clone $query)->count();
            $loanActive = (clone $query)->where('status', 'Dipinjam')->count();
            $loanDone = (clone $query)->where('status', 'Dikembalikan')->count();
            $summaryCards = [
                ['label' => 'Total Transaksi', 'value' => number_format($loanTotal), 'sub' => 'Sesuai filter aktif'],
                ['label' => 'Sedang Dipinjam', 'value' => number_format($loanActive), 'color' => 'text-warning-600 dark:text-warning-400', 'sub' => 'Belum dikembalikan'],
                ['label' => 'Sudah Dikembalikan', 'value' => number_format($loanDone), 'color' => 'text-success-600 dark:text-success-400', 'sub' => 'Selesai'],
            ];
        }

        return view('pages.gtk.shared.crud_table', [
            'title' => $isLaporan ? 'Laporan Peminjaman Sarpras' : $cfg['title'],
            'searchable' => true,
            'dateRangeFilter' => $isLoan,
            'filters' => $filters,
            'summaryCards' => $summaryCards,
            'headerActions' => $headerActions,
            'rows' => $query->orderBy($cfg['table'] . '.id', 'desc')->paginate(15)->withQueryString(),
            'columns' => $cfg['columns'],
            'storeUrl' => $isLaporan ? null : url('gtk/sarpras/' . $type . '/store'),
            'updateUrlBase' => $isLaporan ? null : url('gtk/sarpras/' . $type . '/update'),
            'deleteUrlBase' => $isLaporan ? null : url('gtk/sarpras/' . $type . '/delete'),
            'rowActions' => $rowActions,
            'addLabel' => 'Tambah Data',
            'fields' => $isLaporan ? [] : $cfg['fields'],
        ]);
    }

    /**
     * Export filtered Sarpras table (Inventaris KIB, Peminjaman, Ruang, Alat, Komputer, dll.) to Excel (.xlsx).
     */
    public function exportExcel(Request $request, string $type)
    {
        $cfg = $this->resourceConfig($type);
        $title = $type === 'laporan_peminjaman' ? 'Laporan Peminjaman Sarpras' : $cfg['title'];
        $rows = $this->buildFilteredQuery($request, $type, $cfg)
            ->orderBy($cfg['table'] . '.id', 'desc')
            ->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr(preg_replace('/[^A-Za-z0-9 ]/', '', $title) ?: 'Sarpras', 0, 31));

        $cols = $cfg['columns'];
        $lastColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($cols) + 1);

        $sheet->setCellValue('A1', strtoupper($title) . ' — SMA NEGERI BENLUTU');
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sheet->setCellValue('A2', 'Dicetak pada: ' . now()->format('d/m/Y H:i') . ' WITA • Total: ' . $rows->count() . ' data');
        $sheet->mergeCells("A2:{$lastColLetter}2");
        $sheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true);

        // Headers at Row 4
        $sheet->setCellValue('A4', 'No');
        foreach ($cols as $idx => $c) {
            $colL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 2);
            $sheet->setCellValue($colL . '4', $c['label']);
        }
        $sheet->getStyle("A4:{$lastColLetter}4")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '1D4ED8']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ]);

        $rNum = 5;
        $totalHarga = 0.0;
        foreach ($rows as $i => $row) {
            $sheet->setCellValue('A' . $rNum, $i + 1);
            foreach ($cols as $idx => $c) {
                $colL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 2);
                $k = $c['key'];
                $val = $row->{$k} ?? '';
                if (($c['type'] ?? '') === 'money') {
                    $num = (float) $val;
                    $totalHarga += $num;
                    $sheet->setCellValue($colL . $rNum, $num);
                    $sheet->getStyle($colL . $rNum)->getNumberFormat()->setFormatCode('#,##0');
                } else {
                    $sheet->setCellValue($colL . $rNum, (string) $val);
                }
            }
            $rNum++;
        }

        if ($type === 'inventaris' && $rows->count() > 0) {
            $sheet->setCellValue('A' . $rNum, 'TOTAL NILAI PEROLEHAN');
            $sheet->mergeCells("A{$rNum}:D{$rNum}");
            $sheet->setCellValue('E' . $rNum, $totalHarga);
            $sheet->getStyle('E' . $rNum)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("A{$rNum}:{$lastColLetter}{$rNum}")->getFont()->setBold(true);
        }

        foreach (range(1, count($cols) + 1) as $cIdx) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx))->setAutoSize(true);
        }

        $filename = 'sarpras-' . $type . '-' . date('Ymd-His') . '.xlsx';
        return response()->streamDownload(static function () use ($spreadsheet): void {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Render printable A4 / Save-as-PDF report for any Sarpras table (Inventaris KIB, Peminjaman, dll.).
     */
    public function printReport(Request $request, string $type)
    {
        $cfg = $this->resourceConfig($type);
        $title = $type === 'laporan_peminjaman' ? 'Laporan Peminjaman Sarana & Prasarana' : $cfg['title'];
        $rows = $this->buildFilteredQuery($request, $type, $cfg)
            ->orderBy($cfg['table'] . '.id', 'desc')
            ->get();

        $school = Schema::hasTable('school_identity') ? DB::table('school_identity')->first() : null;
        $totalHarga = $type === 'inventaris' ? (float) $rows->sum('harga') : null;

        return view('pages.gtk.sarpras.print_report', [
            'title' => $title,
            'type' => $type,
            'columns' => $cfg['columns'],
            'rows' => $rows,
            'school' => $school,
            'totalHarga' => $totalHarga,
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
