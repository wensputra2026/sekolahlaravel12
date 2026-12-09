<?php

namespace App\Http\Controllers\Gtk;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TataUsahaController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();

        return view('pages.gtk.shared.dashboard', [
            'title' => 'Dashboard Tata Usaha',
            'subtitle' => 'Administrasi persuratan, notulen rapat, masa kerja kepegawaian, kartu pelajar, dan rekapitulasi presensi sekolah.',
            'cards' => [
                ['label' => 'Surat Masuk', 'value' => DB::table('surat_masuk')->count(), 'url' => url('gtk/tata-usaha/surat-masuk'), 'hint' => 'Agenda Surat Masuk'],
                ['label' => 'Surat Keluar', 'value' => DB::table('surat_keluar')->count(), 'url' => url('gtk/tata-usaha/surat-keluar'), 'hint' => 'Agenda Surat Keluar'],
                ['label' => 'Notulen Rapat', 'value' => DB::table('notulen_rapat')->count(), 'url' => url('gtk/tata-usaha/notulen-rapat'), 'hint' => 'Risalah & Daftar Hadir'],
                ['label' => 'Masa Kerja GTK', 'value' => DB::table('gtk')->count(), 'url' => url('gtk/tata-usaha/masa-kerja'), 'color' => 'text-brand-600', 'hint' => 'Lihat Masa Kerja'],
                ['label' => 'Absensi Siswa Hari Ini', 'value' => DB::table('absensi')->whereNotNull('id_siswa')->where('tanggal', $today)->count(), 'url' => url('gtk/tata-usaha/rekap-absen-siswa'), 'color' => 'text-success-600', 'hint' => 'Rekap Absen Siswa'],
                ['label' => 'Absensi GTK Hari Ini', 'value' => DB::table('absensi')->whereNotNull('id_gtk')->where('tanggal', $today)->count(), 'url' => url('gtk/tata-usaha/rekap-absen-gtk'), 'color' => 'text-success-600', 'hint' => 'Rekap Absen GTK'],
                ['label' => 'Master Data GTK', 'value' => DB::table('gtk')->count(), 'url' => url('gtk/tata-usaha/gtk'), 'hint' => 'Kelola Data GTK'],
                ['label' => 'Master Data Siswa', 'value' => DB::table('siswa')->where('status', 'Aktif')->count(), 'url' => url('gtk/tata-usaha/siswa'), 'hint' => 'Kelola Data Siswa'],
                ['label' => 'Permintaan Perubahan Data', 'value' => DB::table('perubahan_identitas_siswa')->whereIn('status', ['Pending', 'Menunggu'])->count(), 'url' => url('gtk/tata-usaha/perubahan-data'), 'color' => 'text-amber-600', 'hint' => 'Verifikasi Pengajuan'],
                ['label' => 'Log & Pengaturan Absensi', 'value' => DB::table('absensi')->where('tanggal', $today)->count(), 'url' => url('admin/absensi/logs'), 'hint' => 'Buka Log Absensi'],
            ],
            'quickLinks' => [
                ['label' => 'Agenda Surat Masuk', 'desc' => 'Catat & disposisi surat masuk resmi', 'url' => url('gtk/tata-usaha/surat-masuk')],
                ['label' => 'Agenda Surat Keluar', 'desc' => 'Penomoran & arsip surat keluar sekolah', 'url' => url('gtk/tata-usaha/surat-keluar')],
                ['label' => 'Notulen & Daftar Hadir Rapat', 'desc' => 'Dokumentasi risalah & absensi rapat dinas', 'url' => url('gtk/tata-usaha/notulen-rapat')],
                ['label' => 'Cetak Kartu Pelajar CR80', 'desc' => 'Kartu pelajar 2 sisi lipat dengan QR & foto', 'url' => url('gtk/tata-usaha/kartu-pelajar')],
                ['label' => 'Masa Kerja Kepegawaian GTK', 'desc' => 'Perhitungan otomatis masa kerja dari TMT', 'url' => url('gtk/tata-usaha/masa-kerja')],
                ['label' => 'Rekap Absensi Siswa', 'desc' => 'Laporan kehadiran bulanan peserta didik', 'url' => url('gtk/tata-usaha/rekap-absen-siswa')],
                ['label' => 'Rekap Absensi GTK & Durasi Kerja', 'desc' => 'Laporan jam masuk, pulang & durasi kerja GTK', 'url' => url('gtk/tata-usaha/rekap-absen-gtk')],
                ['label' => 'Log Absensi Harian', 'desc' => 'Konfirmasi izin/sakit & input absensi manual', 'url' => url('admin/absensi/logs')],
                ['label' => 'Pengaturan Geofencing Absensi', 'desc' => 'Koordinat GPS, radius & jam kerja sekolah', 'url' => url('admin/absensi/settings')],
            ],
            'recentTable' => [
                'title' => 'Surat Masuk Terbaru',
                'columns' => [
                    ['key' => 'tanggal_diterima', 'label' => 'Tgl Diterima', 'type' => 'date'],
                    ['key' => 'nomor_surat', 'label' => 'No. Surat', 'class' => 'font-mono text-xs'],
                    ['key' => 'pengirim', 'label' => 'Pengirim', 'class' => 'font-semibold'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ],
                'rows' => DB::table('surat_masuk')
                    ->orderBy('tanggal_diterima', 'desc')
                    ->orderBy('id', 'desc')
                    ->limit(8)
                    ->get(),
            ],
            'secondaryTable' => [
                'title' => 'Surat Keluar Terbaru',
                'columns' => [
                    ['key' => 'tanggal_surat', 'label' => 'Tgl Surat', 'type' => 'date'],
                    ['key' => 'nomor_surat', 'label' => 'No. Surat', 'class' => 'font-mono text-xs'],
                    ['key' => 'tujuan', 'label' => 'Tujuan', 'class' => 'font-semibold'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ],
                'rows' => DB::table('surat_keluar')
                    ->orderBy('tanggal_surat', 'desc')
                    ->orderBy('id', 'desc')
                    ->limit(8)
                    ->get(),
            ],
        ]);
    }

    /**
     * Safely parse a date input (Y-m-d, d/m/Y, or Indonesian "09 Desember 2026") to Y-m-d.
     */
    private function normalizeDate(?string $raw): string
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return now()->toDateString();
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
            return $val;
        }
        $indoMonths = [
            'januari' => 'January', 'februari' => 'February', 'maret' => 'March',
            'april' => 'April', 'mei' => 'May', 'juni' => 'June',
            'juli' => 'July', 'agustus' => 'August', 'september' => 'September',
            'oktober' => 'October', 'november' => 'November', 'desember' => 'December',
        ];
        $translated = str_ireplace(array_keys($indoMonths), array_values($indoMonths), $val);
        try {
            return Carbon::parse($translated)->toDateString();
        } catch (\Throwable) {
            return now()->toDateString();
        }
    }

    /**
     * Safely store uploaded letter attachment into existing canonical uploads/tata_usaha/{subFolder}.
     *
     * @return array{path: ?string, error: ?string}
     */
    private function storeSuratUpload(Request $request, string $subFolder, string $prefix): array
    {
        if (!$request->hasFile('file_surat')) {
            // Detect PHP-level upload errors (e.g. file exceeds upload_max_filesize)
            $rawError = $_FILES['file_surat']['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($rawError !== UPLOAD_ERR_NO_FILE && $rawError !== UPLOAD_ERR_OK) {
                $msg = match ($rawError) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran berkas melebihi batas maksimal upload server (upload_max_filesize). Kompres PDF/gambar Anda terlebih dahulu.',
                    UPLOAD_ERR_PARTIAL => 'Unggahan berkas terputus. Silakan coba unggah ulang.',
                    default => 'Gagal mengunggah berkas (kode error PHP: ' . $rawError . ').',
                };
                return ['path' => null, 'error' => $msg];
            }
            return ['path' => null, 'error' => null];
        }

        $file = $request->file('file_surat');
        if (!$file || !$file->isValid()) {
            return ['path' => null, 'error' => 'Berkas tidak valid atau gagal diunggah ke server.'];
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
        $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx'];
        if ($ext === '' || !in_array($ext, $allowed, true)) {
            return ['path' => null, 'error' => 'Format berkas tidak didukung. Gunakan PDF, JPG, PNG, WebP, atau DOC/DOCX.'];
        }
        if ($file->getSize() > 15 * 1024 * 1024) {
            return ['path' => null, 'error' => 'Ukuran berkas maksimal 15 MB.'];
        }

        $relDir = 'uploads/tata_usaha/' . trim($subFolder, '/');
        $absDir = public_path($relDir);

        try {
            if (!is_dir($absDir) && !@mkdir($absDir, 0775, true) && !is_dir($absDir)) {
                return ['path' => null, 'error' => "Folder tujuan {$relDir} tidak dapat dibuat. Pastikan izin folder public/uploads di server dimiliki oleh www:www (chmod 775)."];
            }
            if (!is_writable($absDir)) {
                return ['path' => null, 'error' => "Folder tujuan {$relDir} tidak bisa ditulisi (permission denied). Jalankan: chown -R www:www public/uploads && chmod -R 775 public/uploads."];
            }

            $filename = time() . '_' . $prefix . '_' . Str::random(8) . '.' . $ext;
            $file->move($absDir, $filename);

            return ['path' => $relDir . '/' . $filename, 'error' => null];
        } catch (\Throwable $e) {
            report($e);
            return ['path' => null, 'error' => 'Gagal menyimpan berkas surat: ' . $e->getMessage()];
        }
    }

    private function suratMasukQuery(Request $request)
    {
        $query = DB::table('surat_masuk');
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('nomor_surat', 'like', "%{$kw}%")->orWhere('pengirim', 'like', "%{$kw}%")->orWhere('perihal', 'like', "%{$kw}%"));
        }
        if ($request->filled('tgl_awal')) {
            $query->whereDate('tanggal_diterima', '>=', $request->tgl_awal);
        }
        if ($request->filled('tgl_akhir')) {
            $query->whereDate('tanggal_diterima', '<=', $request->tgl_akhir);
        }

        return $query;
    }

    public function suratMasuk(Request $request)
    {
        $query = $this->suratMasukQuery($request);
        $qs = http_build_query(array_filter($request->only(['status', 'keyword', 'tgl_awal', 'tgl_akhir']), fn ($v) => $v !== null && $v !== ''));
        $suffix = $qs ? '?' . $qs : '';

        return view('pages.gtk.shared.crud_table', [
            'title' => 'Agenda Surat Masuk',
            'subtitle' => 'Pencatatan surat masuk, status disposisi, dan arsip digital.',
            'searchable' => true,
            'dateRangeFilter' => true,
            'filters' => [
                ['name' => 'status', 'placeholder' => 'Semua Status', 'options' => ['Baru' => 'Baru', 'Didisposisi' => 'Didisposisi', 'Selesai' => 'Selesai']],
            ],
            'headerActions' => [
                ['label' => 'Export Excel', 'url' => url('gtk/tata-usaha/surat-masuk/excel') . $suffix],
                ['label' => 'Cetak PDF', 'url' => url('gtk/tata-usaha/surat-masuk/print') . $suffix, 'target' => '_blank'],
            ],
            'rows' => $query->orderBy('tanggal_diterima', 'desc')->orderBy('id', 'desc')->paginate(10)->withQueryString(),
            'columns' => [
                ['key' => 'nomor_surat', 'label' => 'Nomor Surat', 'class' => 'font-mono text-xs font-semibold'],
                ['key' => 'tanggal_surat', 'label' => 'Tgl Surat', 'type' => 'date'],
                ['key' => 'tanggal_diterima', 'label' => 'Tgl Diterima', 'type' => 'date'],
                ['key' => 'pengirim', 'label' => 'Pengirim', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                ['key' => 'perihal', 'label' => 'Perihal'],
                ['key' => 'sifat', 'label' => 'Sifat', 'type' => 'badge'],
                ['key' => 'disposisi_ke', 'label' => 'Disposisi'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'badge', 'align' => 'text-center'],
                ['key' => 'file_surat', 'label' => 'Berkas', 'type' => 'file', 'folder' => 'uploads/tata_usaha/surat_masuk', 'align' => 'text-center'],
            ],
            'storeUrl' => url('gtk/tata-usaha/surat-masuk/store'),
            'updateUrlBase' => url('gtk/tata-usaha/surat-masuk/update'),
            'deleteUrlBase' => url('gtk/tata-usaha/surat-masuk/delete'),
            'addLabel' => 'Catat Surat Masuk',
            'fields' => [
                ['name' => 'nomor_surat', 'label' => 'Nomor Surat', 'required' => true],
                ['name' => 'tanggal_surat', 'label' => 'Tanggal Surat', 'type' => 'date', 'default' => date('Y-m-d'), 'required' => true],
                ['name' => 'tanggal_diterima', 'label' => 'Tanggal Diterima', 'type' => 'date', 'default' => date('Y-m-d'), 'required' => true],
                ['name' => 'pengirim', 'label' => 'Pengirim / Instansi', 'required' => true],
                ['name' => 'perihal', 'label' => 'Perihal', 'required' => true],
                ['name' => 'sifat', 'label' => 'Sifat Surat', 'type' => 'select', 'default' => 'Biasa', 'options' => ['Biasa' => 'Biasa', 'Penting' => 'Penting', 'Rahasia' => 'Rahasia']],
                ['name' => 'status', 'label' => 'Status Disposisi', 'type' => 'select', 'default' => 'Baru', 'options' => ['Baru' => 'Baru', 'Didisposisi' => 'Didisposisi', 'Selesai' => 'Selesai']],
                ['name' => 'disposisi_ke', 'label' => 'Disposisi Kepada'],
                ['name' => 'catatan_disposisi', 'label' => 'Catatan Disposisi', 'type' => 'textarea'],
                ['name' => 'file_surat', 'label' => 'Scan Surat (PDF/Gambar)', 'type' => 'file', 'accept' => '.pdf,.jpg,.jpeg,.png'],
            ],
        ]);
    }

    public function storeSuratMasuk(Request $request)
    {
        $request->validate(['nomor_surat' => 'required', 'pengirim' => 'required', 'perihal' => 'required']);
        $upload = $this->storeSuratUpload($request, 'surat_masuk', 'sm');
        if ($upload['error']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }
        $status = in_array($request->status, ['Baru', 'Didisposisi', 'Selesai'], true) ? $request->status : 'Baru';

        DB::table('surat_masuk')->insert([
            'nomor_surat' => clean_plain_text($request->nomor_surat),
            'tanggal_surat' => $this->normalizeDate($request->tanggal_surat),
            'tanggal_diterima' => $this->normalizeDate($request->tanggal_diterima),
            'pengirim' => clean_plain_text($request->pengirim),
            'perihal' => clean_plain_text($request->perihal),
            'sifat' => in_array($request->sifat, ['Biasa', 'Penting', 'Rahasia'], true) ? $request->sifat : 'Biasa',
            'disposisi_ke' => clean_plain_text($request->disposisi_ke) ?: null,
            'catatan_disposisi' => clean_plain_text($request->catatan_disposisi) ?: null,
            'file_surat' => $upload['path'],
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Surat masuk berhasil dicatat.');
    }

    public function updateSuratMasuk(Request $request, $id)
    {
        $request->validate(['nomor_surat' => 'required', 'pengirim' => 'required', 'perihal' => 'required']);
        $upload = $this->storeSuratUpload($request, 'surat_masuk', 'sm');
        if ($upload['error']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }
        $status = in_array($request->status, ['Baru', 'Didisposisi', 'Selesai'], true) ? $request->status : 'Baru';
        $data = [
            'nomor_surat' => clean_plain_text($request->nomor_surat),
            'tanggal_surat' => $this->normalizeDate($request->tanggal_surat),
            'tanggal_diterima' => $this->normalizeDate($request->tanggal_diterima),
            'pengirim' => clean_plain_text($request->pengirim),
            'perihal' => clean_plain_text($request->perihal),
            'sifat' => in_array($request->sifat, ['Biasa', 'Penting', 'Rahasia'], true) ? $request->sifat : 'Biasa',
            'status' => $status,
            'disposisi_ke' => clean_plain_text($request->disposisi_ke) ?: null,
            'catatan_disposisi' => clean_plain_text($request->catatan_disposisi) ?: null,
            'updated_at' => now(),
        ];
        if ($upload['path'] !== null) {
            $data['file_surat'] = $upload['path'];
        }
        DB::table('surat_masuk')->where('id', $id)->update($data);
        return redirect()->back()->with('success', 'Surat masuk berhasil diperbarui.');
    }

    public function deleteSuratMasuk($id)
    {
        DB::table('surat_masuk')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Surat masuk dihapus.');
    }

    public function printSuratMasuk(Request $request)
    {
        return view('pages.shared.print_report', [
            'title' => 'Buku Agenda Surat Masuk',
            'subtitle' => 'Rekapitulasi Surat Masuk & Disposisi',
            'rows' => $this->suratMasukQuery($request)->orderBy('tanggal_diterima', 'desc')->get(),
            'columns' => [
                ['key' => 'nomor_surat', 'label' => 'Nomor Surat'],
                ['key' => 'tanggal_surat', 'label' => 'Tanggal Surat', 'type' => 'date'],
                ['key' => 'tanggal_diterima', 'label' => 'Tanggal Diterima', 'type' => 'date'],
                ['key' => 'pengirim', 'label' => 'Pengirim'],
                ['key' => 'perihal', 'label' => 'Perihal'],
                ['key' => 'sifat', 'label' => 'Sifat', 'align' => 'text-center'],
                ['key' => 'disposisi_ke', 'label' => 'Disposisi Ke'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'text-center'],
            ],
        ]);
    }

    private function suratKeluarQuery(Request $request)
    {
        $query = DB::table('surat_keluar');
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('nomor_surat', 'like', "%{$kw}%")->orWhere('tujuan', 'like', "%{$kw}%")->orWhere('perihal', 'like', "%{$kw}%"));
        }
        if ($request->filled('tgl_awal')) {
            $query->whereDate('tanggal_surat', '>=', $request->tgl_awal);
        }
        if ($request->filled('tgl_akhir')) {
            $query->whereDate('tanggal_surat', '<=', $request->tgl_akhir);
        }

        return $query;
    }

    public function suratKeluar(Request $request)
    {
        $query = $this->suratKeluarQuery($request);
        $qs = http_build_query(array_filter($request->only(['status', 'keyword', 'tgl_awal', 'tgl_akhir']), fn ($v) => $v !== null && $v !== ''));
        $suffix = $qs ? '?' . $qs : '';

        $nextNo = str_pad((string) (DB::table('surat_keluar')->count() + 1), 3, '0', STR_PAD_LEFT) . '/SMANBEN/OUT/' . date('Y');

        return view('pages.gtk.shared.crud_table', [
            'title' => 'Agenda Surat Keluar',
            'subtitle' => 'Penomoran otomatis dan pengarsipan surat keluar resmi sekolah.',
            'searchable' => true,
            'dateRangeFilter' => true,
            'filters' => [
                ['name' => 'status', 'placeholder' => 'Semua Status', 'options' => ['Draft' => 'Draft', 'Disetujui' => 'Disetujui', 'Dikirim' => 'Dikirim']],
            ],
            'headerActions' => [
                ['label' => 'Export Excel', 'url' => url('gtk/tata-usaha/surat-keluar/excel') . $suffix],
                ['label' => 'Cetak PDF', 'url' => url('gtk/tata-usaha/surat-keluar/print') . $suffix, 'target' => '_blank'],
            ],
            'rows' => $query->orderBy('tanggal_surat', 'desc')->orderBy('id', 'desc')->paginate(10)->withQueryString(),
            'columns' => [
                ['key' => 'nomor_surat', 'label' => 'Nomor Surat', 'class' => 'font-mono text-xs font-semibold'],
                ['key' => 'tanggal_surat', 'label' => 'Tgl Surat', 'type' => 'date'],
                ['key' => 'tujuan', 'label' => 'Tujuan', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                ['key' => 'perihal', 'label' => 'Perihal'],
                ['key' => 'penandatangan', 'label' => 'Penandatangan'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'badge', 'align' => 'text-center'],
                ['key' => 'catatan', 'label' => 'Catatan'],
                ['key' => 'file_surat', 'label' => 'Berkas', 'type' => 'file', 'folder' => 'uploads/tata_usaha/surat_keluar', 'align' => 'text-center'],
            ],
            'storeUrl' => url('gtk/tata-usaha/surat-keluar/store'),
            'updateUrlBase' => url('gtk/tata-usaha/surat-keluar/update'),
            'deleteUrlBase' => url('gtk/tata-usaha/surat-keluar/delete'),
            'addLabel' => 'Catat Surat Keluar',
            'fields' => [
                ['name' => 'nomor_surat', 'label' => 'Nomor Surat (Otomatis)', 'default' => $nextNo, 'required' => true],
                ['name' => 'tanggal_surat', 'label' => 'Tanggal Surat', 'type' => 'date', 'default' => date('Y-m-d'), 'required' => true],
                ['name' => 'tujuan', 'label' => 'Tujuan Surat', 'required' => true],
                ['name' => 'perihal', 'label' => 'Perihal', 'required' => true],
                ['name' => 'penandatangan', 'label' => 'Penandatangan', 'default' => 'Kepala Sekolah', 'required' => true],
                ['name' => 'status', 'label' => 'Status Surat', 'type' => 'select', 'default' => 'Draft', 'options' => ['Draft' => 'Draft', 'Disetujui' => 'Disetujui', 'Dikirim' => 'Dikirim']],
                ['name' => 'catatan', 'label' => 'Catatan Tambahan', 'type' => 'textarea'],
                ['name' => 'file_surat', 'label' => 'Arsip Surat (PDF/Gambar)', 'type' => 'file', 'accept' => '.pdf,.jpg,.jpeg,.png'],
            ],
        ]);
    }

    public function storeSuratKeluar(Request $request)
    {
        $request->validate(['nomor_surat' => 'required', 'tujuan' => 'required', 'perihal' => 'required']);
        $upload = $this->storeSuratUpload($request, 'surat_keluar', 'sk');
        if ($upload['error']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }
        $status = in_array($request->status, ['Draft', 'Disetujui', 'Dikirim'], true) ? $request->status : 'Draft';

        DB::table('surat_keluar')->insert([
            'nomor_surat' => clean_plain_text($request->nomor_surat),
            'tanggal_surat' => $this->normalizeDate($request->tanggal_surat),
            'tujuan' => clean_plain_text($request->tujuan),
            'perihal' => clean_plain_text($request->perihal),
            'penandatangan' => clean_plain_text($request->penandatangan ?? 'Kepala Sekolah') ?: 'Kepala Sekolah',
            'file_surat' => $upload['path'],
            'status' => $status,
            'catatan' => clean_plain_text($request->catatan) ?: null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Surat keluar berhasil dicatat.');
    }

    public function updateSuratKeluar(Request $request, $id)
    {
        $request->validate(['nomor_surat' => 'required', 'tujuan' => 'required', 'perihal' => 'required']);
        $upload = $this->storeSuratUpload($request, 'surat_keluar', 'sk');
        if ($upload['error']) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }
        $status = in_array($request->status, ['Draft', 'Disetujui', 'Dikirim'], true) ? $request->status : 'Draft';
        $data = [
            'nomor_surat' => clean_plain_text($request->nomor_surat),
            'tanggal_surat' => $this->normalizeDate($request->tanggal_surat),
            'tujuan' => clean_plain_text($request->tujuan),
            'perihal' => clean_plain_text($request->perihal),
            'penandatangan' => clean_plain_text($request->penandatangan ?? 'Kepala Sekolah') ?: 'Kepala Sekolah',
            'status' => $status,
            'catatan' => clean_plain_text($request->catatan) ?: null,
            'updated_at' => now(),
        ];
        if ($upload['path'] !== null) {
            $data['file_surat'] = $upload['path'];
        }
        DB::table('surat_keluar')->where('id', $id)->update($data);
        return redirect()->back()->with('success', 'Surat keluar berhasil diperbarui.');
    }

    public function deleteSuratKeluar($id)
    {
        DB::table('surat_keluar')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Surat keluar dihapus.');
    }

    public function printSuratKeluar(Request $request)
    {
        return view('pages.shared.print_report', [
            'title' => 'Buku Agenda Surat Keluar',
            'subtitle' => 'Rekapitulasi Surat Keluar Resmi Sekolah',
            'rows' => $this->suratKeluarQuery($request)->orderBy('tanggal_surat', 'desc')->get(),
            'columns' => [
                ['key' => 'nomor_surat', 'label' => 'Nomor Surat'],
                ['key' => 'tanggal_surat', 'label' => 'Tanggal Surat', 'type' => 'date'],
                ['key' => 'tujuan', 'label' => 'Tujuan'],
                ['key' => 'perihal', 'label' => 'Perihal'],
                ['key' => 'penandatangan', 'label' => 'Penandatangan'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'text-center'],
                ['key' => 'catatan', 'label' => 'Catatan'],
            ],
        ]);
    }

    public function notulenRapat(Request $request)
    {
        $query = DB::table('notulen_rapat');
        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('judul', 'like', "%{$kw}%")->orWhere('tempat', 'like', "%{$kw}%")->orWhere('pimpinan_rapat', 'like', "%{$kw}%"));
        }
        if ($request->filled('tgl_awal')) {
            $query->whereDate('tanggal', '>=', $request->tgl_awal);
        }
        if ($request->filled('tgl_akhir')) {
            $query->whereDate('tanggal', '<=', $request->tgl_akhir);
        }

        $gtkNames = DB::table('gtk')->orderBy('nama')->pluck('nama', 'nama')->toArray();

        return view('pages.gtk.shared.crud_table', [
            'title' => 'Notulen & Daftar Hadir Rapat Sekolah',
            'subtitle' => 'Dokumentasi risalah rapat dinas, waktu pelaksanaan, daftar peserta hadir, dan rencana tindak lanjut.',
            'searchable' => true,
            'dateRangeFilter' => true,
            'headerActions' => [
                ['label' => 'Export Excel', 'url' => url('gtk/tata-usaha/notulen-rapat/excel')],
            ],
            'rows' => $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->paginate(10)->withQueryString(),
            'columns' => [
                ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'waktu_mulai', 'label' => 'Mulai'],
                ['key' => 'judul', 'label' => 'Judul Rapat', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                ['key' => 'tempat', 'label' => 'Tempat'],
                ['key' => 'pimpinan_rapat', 'label' => 'Pimpinan'],
                ['key' => 'notulis', 'label' => 'Notulis'],
                ['key' => 'dokumentasi', 'label' => 'Foto', 'type' => 'file', 'folder' => 'uploads/tata_usaha/notulen', 'align' => 'text-center'],
            ],
            'storeUrl' => url('gtk/tata-usaha/notulen-rapat/store'),
            'updateUrlBase' => url('gtk/tata-usaha/notulen-rapat/update'),
            'deleteUrlBase' => url('gtk/tata-usaha/notulen-rapat/delete'),
            'rowActions' => [
                ['label' => 'Cetak Notulen', 'urlBase' => url('gtk/tata-usaha/notulen-rapat/print'), 'target' => '_blank'],
                ['label' => 'Daftar Hadir', 'urlBase' => url('gtk/tata-usaha/notulen-rapat/print-absensi'), 'target' => '_blank', 'class' => 'bg-success-50 text-success-700 hover:bg-success-100 dark:bg-success-500/15 dark:text-success-400'],
            ],
            'addLabel' => 'Tambah Notulen',
            'fields' => [
                ['name' => 'judul', 'label' => 'Judul / Acara Rapat', 'required' => true],
                ['name' => 'tanggal', 'label' => 'Tanggal Rapat', 'type' => 'date', 'default' => date('Y-m-d'), 'required' => true],
                ['name' => 'waktu_mulai', 'label' => 'Waktu Mulai', 'type' => 'time', 'default' => '08:00'],
                ['name' => 'waktu_selesai', 'label' => 'Waktu Selesai', 'type' => 'time', 'default' => '11:00'],
                ['name' => 'tempat', 'label' => 'Tempat Rapat', 'default' => 'Ruang Guru'],
                ['name' => 'pimpinan_rapat', 'label' => 'Pimpinan Rapat', 'type' => 'datalist', 'options' => $gtkNames],
                ['name' => 'notulis', 'label' => 'Notulis Rapat', 'type' => 'datalist', 'options' => $gtkNames],
                ['name' => 'peserta_hadir', 'label' => 'Daftar Peserta Hadir (Pisahkan dengan koma)', 'type' => 'textarea', 'placeholder' => 'Contoh: Drs. Yohanes, Maria S.Pd, ...'],
                ['name' => 'agenda', 'label' => 'Agenda Rapat', 'type' => 'textarea'],
                ['name' => 'isi_rapat', 'label' => 'Hasil Pembahasan / Keputusan Rapat', 'type' => 'textarea', 'required' => true],
                ['name' => 'tindak_lanjut', 'label' => 'Rencana Tindak Lanjut', 'type' => 'textarea'],
                ['name' => 'dokumentasi', 'label' => 'Foto Dokumentasi Rapat', 'type' => 'file', 'accept' => 'image/*'],
            ],
        ]);
    }

    public function storeNotulen(Request $request)
    {
        $request->validate(['judul' => 'required', 'tanggal' => 'required|date']);
        $docPath = null;
        if ($request->hasFile('dokumentasi')) {
            $dir = public_path('uploads/tata_usaha/notulen');
            $name = \App\Services\ImageOptimizationService::store($request->file('dokumentasi'), $dir, time() . '_notulen_' . Str::random(6), 1600, 82);
            $docPath = 'uploads/tata_usaha/notulen/' . $name;
        }
        $peserta = $request->peserta_hadir;
        if (is_array($peserta)) {
            $peserta = implode(', ', $peserta);
        }

        DB::table('notulen_rapat')->insert([
            'judul' => $request->judul,
            'tanggal' => $request->tanggal,
            'waktu_mulai' => $request->waktu_mulai ?: '08:00',
            'waktu_selesai' => $request->waktu_selesai ?: '11:00',
            'tempat' => $request->tempat ?: 'Ruang Guru',
            'pimpinan_rapat' => $request->pimpinan_rapat,
            'notulis' => $request->notulis,
            'peserta_hadir' => $peserta,
            'agenda' => $request->agenda,
            'isi_rapat' => $request->isi_rapat,
            'tindak_lanjut' => $request->tindak_lanjut,
            'dokumentasi' => $docPath,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Notulen rapat berhasil disimpan.');
    }

    public function updateNotulen(Request $request, $id)
    {
        $request->validate(['judul' => 'required', 'tanggal' => 'required|date']);
        $peserta = $request->peserta_hadir;
        if (is_array($peserta)) {
            $peserta = implode(', ', $peserta);
        }
        $data = [
            'judul' => $request->judul,
            'tanggal' => $request->tanggal,
            'waktu_mulai' => $request->waktu_mulai,
            'waktu_selesai' => $request->waktu_selesai,
            'tempat' => $request->tempat,
            'pimpinan_rapat' => $request->pimpinan_rapat,
            'notulis' => $request->notulis,
            'peserta_hadir' => $peserta,
            'agenda' => $request->agenda,
            'isi_rapat' => $request->isi_rapat,
            'tindak_lanjut' => $request->tindak_lanjut,
            'updated_at' => now(),
        ];
        if ($request->hasFile('dokumentasi')) {
            $dir = public_path('uploads/tata_usaha/notulen');
            $name = \App\Services\ImageOptimizationService::store($request->file('dokumentasi'), $dir, time() . '_notulen_' . Str::random(6), 1600, 82);
            $data['dokumentasi'] = 'uploads/tata_usaha/notulen/' . $name;
        }
        DB::table('notulen_rapat')->where('id', $id)->update($data);
        return redirect()->back()->with('success', 'Notulen rapat berhasil diperbarui.');
    }

    public function deleteNotulen($id)
    {
        DB::table('notulen_rapat')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Notulen rapat dihapus.');
    }

    public function exportNotulenExcel()
    {
        $rows = DB::table('notulen_rapat')->orderBy('tanggal', 'desc')->get();
        $data = $rows->map(function ($n) {
            $peserta = array_filter(array_map('trim', explode(',', (string) ($n->peserta_hadir ?? ''))));
            return [
                format_tanggal_indo($n->tanggal),
                ($n->waktu_mulai ? substr($n->waktu_mulai, 0, 5) : '-') . ' - ' . ($n->waktu_selesai ? substr($n->waktu_selesai, 0, 5) : '-'),
                $n->judul,
                $n->tempat ?: '-',
                $n->pimpinan_rapat ?: '-',
                count($peserta) . ' Orang',
                $n->notulis ?: '-',
            ];
        })->all();

        return \App\Support\ExcelHelper::download(
            'data_notulen_rapat_' . date('Ymd') . '.xlsx',
            ['Tanggal', 'Waktu', 'Judul Rapat', 'Tempat', 'Pimpinan Rapat', 'Jumlah Peserta', 'Notulis'],
            $data,
            'Notulen Rapat',
            'Data Notulen Rapat Sekolah'
        );
    }

    public function printNotulen($id)
    {
        $item = DB::table('notulen_rapat')->where('id', $id)->first();
        if (!$item) abort(404);
        return view('pages.gtk.tata_usaha.notulen_print', [
            'item' => $item,
            'school' => DB::table('school_identity')->first(),
        ]);
    }

    public function printNotulenAbsensi($id)
    {
        $item = DB::table('notulen_rapat')->where('id', $id)->first();
        if (!$item) abort(404);
        return view('pages.gtk.tata_usaha.notulen_absensi_print', [
            'item' => $item,
            'school' => DB::table('school_identity')->first(),
            'gtks' => DB::table('gtk')->orderBy('nama')->get(['id', 'nama', 'nip', 'jenis_ptk']),
        ]);
    }

    private function normalizeGtkDate(?string $raw): ?string
    {
        $val = trim((string) $raw);
        if ($val === '' || $val === '0000-00-00' || $val === '-') {
            return null;
        }
        if (preg_match('/^(\d{8})$/', $val)) {
            if (preg_match('/^(19|20)\d{2}/', $val)) {
                return substr($val, 0, 4) . '-' . substr($val, 4, 2) . '-' . substr($val, 6, 2);
            }
            return substr($val, 4, 4) . '-' . substr($val, 2, 2) . '-' . substr($val, 0, 2);
        }
        return $val;
    }

    private function resolveMasaKerjaPeriod(Request $request): array
    {
        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $bulanRaw = trim((string) $request->input('bulan', ''));
        $bulan = ($bulanRaw !== '' && is_numeric($bulanRaw) && (int) $bulanRaw >= 1 && (int) $bulanRaw <= 12)
            ? (int) $bulanRaw
            : null;
        $tahunRaw = trim((string) $request->input('tahun', ''));
        $tahun = ($tahunRaw !== '' && is_numeric($tahunRaw) && (int) $tahunRaw >= 2000 && (int) $tahunRaw <= 2100)
            ? (int) $tahunRaw
            : (int) now()->format('Y');

        if ($bulan !== null) {
            $endDate = Carbon::create($tahun, $bulan, 1)->endOfMonth();
            $periodLabel = 'Bulan ' . $bulanNames[$bulan] . ' ' . $tahun . ' (Per ' . format_tanggal_indo($endDate->toDateString()) . ')';
            $shortTitle = 'BULAN ' . strtoupper($bulanNames[$bulan]) . ' ' . $tahun;
        } else {
            $endDate = Carbon::now();
            $periodLabel = 'Per Hari Ini (' . format_tanggal_indo($endDate->toDateString()) . ')';
            $shortTitle = 'PER ' . strtoupper(format_tanggal_indo($endDate->toDateString()));
        }

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'bulan_names' => $bulanNames,
            'end_date' => $endDate,
            'period_label' => $periodLabel,
            'short_title' => $shortTitle,
        ];
    }

    private function computeGtkTenure(object $row, ?Carbon $endDate = null): object
    {
        $end = $endDate ? $endDate->copy() : Carbon::now();
        $tmtSekolah = $this->normalizeGtkDate($row->tmt_mulai_sekolah ?? null);
        $tglSuratTugas = $this->normalizeGtkDate($row->tanggal_surat_tugas ?? null);
        $tmtTugas = $this->normalizeGtkDate($row->tmt_tugas ?? null);

        // Prioritas utama: tmt_mulai_sekolah (dikunci lokal, tidak pernah tertimpa Dapodik/BDC).
        // Fallback otomatis ke Tgl Surat Tugas / TMT Tugas / TMT Pengangkatan / CPNS bila belum diset manual.
        if ($tmtSekolah) {
            $rawStart = $tmtSekolah;
            $source = 'sekolah';
        } else {
            $rawStart = $tglSuratTugas
                ?? $tmtTugas
                ?? $this->normalizeGtkDate($row->tmt_pengangkatan ?? null)
                ?? $this->normalizeGtkDate($row->tanggal_cpns ?? null);
            $source = $rawStart ? 'dapodik' : 'kosong';
        }

        $row->no_surat_tugas_display = !empty($row->no_surat_tugas) ? trim((string) $row->no_surat_tugas) : '-';
        $row->tgl_surat_tugas_display = $tglSuratTugas;
        $row->tmt_tugas_display = $tmtTugas;
        $row->tmt_mulai_sekolah_display = $tmtSekolah;
        $row->tmt_awal = $rawStart;
        $row->tmt_source = $source;
        $row->tanggal_akhir = $end->toDateString();
        $row->masa_kerja = '-';

        if ($rawStart) {
            try {
                $start = Carbon::parse($rawStart);
                $row->tmt_awal = $start->toDateString();
                if ($start->greaterThan($end)) {
                    $row->masa_kerja = '0 Tahun, 0 Bulan, 0 Hari';
                } else {
                    $diff = $start->diff($end);
                    $row->masa_kerja = "{$diff->y} Tahun, {$diff->m} Bulan, {$diff->d} Hari";
                }
            } catch (\Throwable $e) {
                $row->masa_kerja = 'Format Tanggal Salah';
            }
        }

        $row->nip_nuptk = $row->nip ?: ($row->nuptk ?: '-');
        return $row;
    }

    private function buildMasaKerjaQuery(Request $request)
    {
        $query = DB::table('gtk');
        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('nama', 'like', "%{$kw}%")
                ->orWhere('nip', 'like', "%{$kw}%")
                ->orWhere('nuptk', 'like', "%{$kw}%")
                ->orWhere('no_surat_tugas', 'like', "%{$kw}%"));
        }
        return $query;
    }

    public function masaKerja(Request $request)
    {
        $period = $this->resolveMasaKerjaPeriod($request);
        $perPage = $request->get('per_page', 25);
        $limit = ($perPage === 'all') ? 500 : max(10, (int) $perPage);

        $allForStats = $this->buildMasaKerjaQuery($request)->get()->map(fn ($r) => $this->computeGtkTenure($r, $period['end_date']));
        $stats = [
            'total' => $allForStats->count(),
            'locked' => $allForStats->where('tmt_source', 'sekolah')->count(),
            'fallback' => $allForStats->where('tmt_source', 'dapodik')->count(),
            'empty' => $allForStats->where('tmt_source', 'kosong')->count(),
        ];

        $paginator = $this->buildMasaKerjaQuery($request)
            ->orderBy('nama')
            ->paginate($limit)
            ->withQueryString();
        $paginator->getCollection()->transform(fn ($r) => $this->computeGtkTenure($r, $period['end_date']));

        return view('pages.gtk.tata_usaha.masa_kerja', [
            'title' => 'Rekap Masa Kerja GTK',
            'rows' => $paginator,
            'period' => $period,
            'stats' => $stats,
            'keyword' => $request->keyword,
            'perPage' => $perPage,
        ]);
    }

    public function updateTmtMulaiSekolah(Request $request, int $id)
    {
        if (! Schema::hasColumn('gtk', 'tmt_mulai_sekolah')) {
            return redirect()->back()->with('error', 'Kolom tmt_mulai_sekolah belum tersedia. Jalankan migrasi database.');
        }

        $v = $request->validate([
            'tmt_mulai_sekolah' => 'nullable|date',
        ]);

        $gtk = DB::table('gtk')->where('id', $id)->first();
        if (! $gtk) {
            return redirect()->back()->with('error', 'Data GTK tidak ditemukan.');
        }

        DB::table('gtk')->where('id', $id)->update([
            'tmt_mulai_sekolah' => $v['tmt_mulai_sekolah'] ?: null,
        ]);

        $msg = $v['tmt_mulai_sekolah']
            ? "Tanggal mulai tugas di sekolah untuk {$gtk->nama} dikunci ke " . format_tanggal_indo($v['tmt_mulai_sekolah']) . ' (aman dari sinkron Dapodik).'
            : "Kunci tanggal awal sekolah untuk {$gtk->nama} dilepas (kembali otomatis ke data Dapodik).";

        return redirect()->back()->with('success', $msg);
    }

    public function printMasaKerja(Request $request)
    {
        $period = $this->resolveMasaKerjaPeriod($request);
        $rows = $this->buildMasaKerjaQuery($request)
            ->orderBy('nama')
            ->get()
            ->map(fn ($r) => $this->computeGtkTenure($r, $period['end_date']));

        return view('pages.gtk.tata_usaha.masa_kerja_print', [
            'title' => 'Data Masa Kerja Guru dan Pegawai — ' . $period['short_title'],
            'period' => $period,
            'school' => DB::table('school_identity')->first(),
            'rows' => $rows,
            'keyword' => $request->keyword,
        ]);
    }

    public function exportMasaKerjaExcel(Request $request)
    {
        $period = $this->resolveMasaKerjaPeriod($request);
        $rows = $this->buildMasaKerjaQuery($request)
            ->orderBy('nama')
            ->get()
            ->map(fn ($r) => $this->computeGtkTenure($r, $period['end_date']));

        $school = DB::table('school_identity')->first();
        $schoolName = strtoupper((string) ($school->nama_sekolah ?? 'SMA NEGERI BENLUTU'));
        $alamat = trim(implode(', ', array_filter([
            $school->alamat ?? null,
            !empty($school->kecamatan) ? 'Kec. ' . $school->kecamatan : null,
            !empty($school->kabupaten_kota) ? 'Kab. ' . $school->kabupaten_kota : null,
        ])));
        $kontak = trim(implode(' | ', array_filter([
            !empty($school->npsn) ? 'NPSN: ' . $school->npsn : null,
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

        $data = [];
        foreach ($rows as $idx => $r) {
            $data[] = [
                $idx + 1,
                $r->nama,
                (string) $r->nip_nuptk,
                $r->status_kepegawaian ?: '-',
                $r->tmt_awal ? format_tanggal_indo($r->tmt_awal) : '-',
                $r->tmt_source === 'sekolah' ? 'Terkunci (Sekolah)' : ($r->tmt_source === 'dapodik' ? 'Otomatis Dapodik' : '-'),
                $r->tgl_surat_tugas_display ? format_tanggal_indo($r->tgl_surat_tugas_display) : '-',
                format_tanggal_indo($r->tanggal_akhir),
                $r->masa_kerja,
            ];
        }

        $suffix = $period['bulan']
            ? ($period['tahun'] . '_' . str_pad((string) $period['bulan'], 2, '0', STR_PAD_LEFT))
            : date('Ymd_Hi');

        return \App\Support\ExcelHelper::download(
            'Data_Masa_Kerja_GTK_' . $suffix . '.xlsx',
            ['No', 'Nama Lengkap', 'NIP / NUPTK', 'Status Kepegawaian', 'Tanggal Awal di Sekolah', 'Sumber Tanggal', 'Tgl Surat Tugas (Dapodik)', 'Tanggal Akhir', 'Masa Kerja di Sekolah'],
            $data,
            $period['bulan'] ? ($period['bulan_names'][$period['bulan']] . ' ' . $period['tahun']) : 'Masa Kerja GTK',
            'DATA MASA KERJA GURU DAN PEGAWAI — ' . $period['period_label'],
            $kopLines
        );
    }

    public function kartuPelajar(Request $request)
    {
        $activeYearId = function_exists('active_school_year') ? active_school_year()?->id : null;
        $query = DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->where('siswa.status', 'Aktif')
            ->when($activeYearId && \Illuminate\Support\Facades\Schema::hasColumn('siswa', 'school_year_id'), fn ($q) => $q->where('siswa.school_year_id', $activeYearId))
            ->select('siswa.*', 'kelas.nama as nama_kelas');

        if ($request->filled('kelas_id')) {
            $query->where('siswa.id_kelas', $request->kelas_id);
        }
        if ($request->filled('keyword')) {
            $kw = $request->keyword;
            $query->where(fn ($q) => $q->where('siswa.nama', 'like', "%{$kw}%")->orWhere('siswa.nisn', 'like', "%{$kw}%")->orWhere('siswa.nipd', 'like', "%{$kw}%"));
        }

        $kelasOpts = DB::table('kelas')
            ->when($activeYearId && \Illuminate\Support\Facades\Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYearId))
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->toArray();
        $school = DB::table('school_identity')->first();
        $bgDepan = file_exists(public_path('uploads/kartu/kartu_pelajar_depan.png')) ? 'uploads/kartu/kartu_pelajar_depan.png' : null;
        $bgBelakang = file_exists(public_path('uploads/kartu/kartu_pelajar_belakang.png')) ? 'uploads/kartu/kartu_pelajar_belakang.png' : null;

        $extraCardHtml = view('components.main.tu.kartu-template-card', [
            'school' => $school,
            'bgDepan' => $bgDepan,
            'bgBelakang' => $bgBelakang,
        ])->render();

        $printAllUrl = url('gtk/tata-usaha/kartu-pelajar/print') . ($request->filled('kelas_id') ? '?kelas_id=' . urlencode($request->kelas_id) : '');

        return view('pages.gtk.shared.crud_table', [
            'title' => 'Data & Cetak Kartu Pelajar Siswa (CR80 2 Sisi)',
            'subtitle' => 'Pilih kelas atau centang siswa tertentu untuk mencetak Kartu Pelajar CR80 (85.6mm Ã— 53.98mm) 2 sisi.',
            'searchable' => true,
            'selectable' => true,
            'bulkActionUrl' => url('gtk/tata-usaha/kartu-pelajar/print'),
            'bulkActionLabel' => 'Cetak Siswa Terpilih',
            'bulkInputName' => 'siswa_ids[]',
            'extraCardHtml' => $extraCardHtml,
            'filters' => [
                ['name' => 'kelas_id', 'placeholder' => '-- Semua Kelas --', 'options' => $kelasOpts],
            ],
            'headerActions' => [
                ['label' => 'Cetak Semua / Kelas Ini', 'url' => $printAllUrl, 'target' => '_blank'],
            ],
            'rows' => $query->orderBy('kelas.nama')->orderBy('siswa.nama')->paginate(10)->withQueryString(),
            'columns' => [
                ['key' => 'foto', 'label' => 'Foto', 'type' => 'image', 'folder' => 'uploads/siswa', 'align' => 'text-center'],
                ['key' => 'nama', 'label' => 'Nama Siswa', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                ['key' => 'nisn', 'label' => 'NISN', 'class' => 'font-mono text-xs'],
                ['key' => 'nipd', 'label' => 'NIPD', 'class' => 'font-mono text-xs'],
                ['key' => 'nama_kelas', 'label' => 'Kelas', 'type' => 'badge'],
                ['key' => 'jk', 'label' => 'JK', 'align' => 'text-center'],
            ],
            'rowActions' => [
                ['label' => 'Cetak Kartu', 'urlBase' => url('gtk/tata-usaha/kartu-pelajar/print?siswa_id='), 'target' => '_blank'],
            ],
        ]);
    }

    public function updateTemplateKartuPelajar(Request $request)
    {
        $dir = public_path('uploads/kartu');
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        if ($request->hasFile('bg_depan')) {
            $request->file('bg_depan')->move($dir, 'kartu_pelajar_depan.png');
        }
        if ($request->hasFile('bg_belakang')) {
            $request->file('bg_belakang')->move($dir, 'kartu_pelajar_belakang.png');
        }

        return redirect()->back()->with('success', 'Desain background Kartu Pelajar berhasil diperbarui.');
    }

    public function printKartuPelajar(Request $request)
    {
        $query = DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->where('siswa.status', 'Aktif')
            ->select('siswa.*', 'kelas.nama as nama_kelas');

        $ids = $request->input('siswa_ids', []);
        if ($request->filled('siswa_id')) {
            $ids = array_merge((array) $ids, [(int) $request->input('siswa_id')]);
        }
        if (!empty($ids)) {
            $query->whereIn('siswa.id', array_map('intval', (array) $ids));
        } elseif ($request->filled('kelas_id')) {
            $query->where('siswa.id_kelas', $request->kelas_id);
        } else {
            $query->limit(60);
        }

        $students = $query->orderBy('kelas.nama')->orderBy('siswa.nama')->get();
        $kepsek = DB::table('gtk')
            ->where('jenis_ptk', 'like', '%Kepala Sekolah%')
            ->first();

        return view('pages.gtk.tata_usaha.kartu_pelajar_print', [
            'students' => $students,
            'school' => DB::table('school_identity')->first(),
            'kepsek' => $kepsek,
            'bgDepan' => file_exists(public_path('uploads/kartu/kartu_pelajar_depan.png')) ? 'uploads/kartu/kartu_pelajar_depan.png' : null,
            'bgBelakang' => file_exists(public_path('uploads/kartu/kartu_pelajar_belakang.png')) ? 'uploads/kartu/kartu_pelajar_belakang.png' : null,
        ]);
    }

    private function buildAttendanceQuery(Request $request, string $target)
    {
        $bulan = (int) ($request->input('bulan', $request->input('month', date('n'))));
        $tahun = (int) ($request->input('tahun', $request->input('year', date('Y'))));
        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate = date('Y-m-t', strtotime($startDate));

        $query = DB::table('absensi')
            ->whereBetween('absensi.tanggal', [$startDate, $endDate]);

        if ($target === 'gtk') {
            $query->join('gtk', 'gtk.id', '=', 'absensi.id_gtk')
                ->select('absensi.*', 'gtk.nama as nama_orang', 'gtk.nip as nomor_induk');
            if ($request->filled('keyword')) {
                $kw = $request->keyword;
                $query->where(fn ($q) => $q->where('gtk.nama', 'like', "%{$kw}%")->orWhere('gtk.nip', 'like', "%{$kw}%"));
            }
        } else {
            $query->join('siswa', 'siswa.id', '=', 'absensi.id_siswa')
                ->select('absensi.*', 'siswa.nama as nama_orang', 'siswa.nisn as nomor_induk');
            if ($request->filled('keyword')) {
                $kw = $request->keyword;
                $query->where(fn ($q) => $q->where('siswa.nama', 'like', "%{$kw}%")->orWhere('siswa.nisn', 'like', "%{$kw}%"));
            }
        }

        return [$query, $bulan, $tahun];
    }

    private function attachWorkDuration($rows, string $target)
    {
        $pairs = [];
        foreach ($rows as $r) {
            $personId = $target === 'gtk' ? ($r->id_gtk ?? 0) : ($r->id_siswa ?? 0);
            $k = $r->tanggal . '_' . $personId;
            if (!isset($pairs[$k])) {
                $pairs[$k] = ['masuk' => null, 'pulang' => null];
            }
            if ($r->jenis === 'Masuk' && !$pairs[$k]['masuk']) {
                $pairs[$k]['masuk'] = $r->jam;
            } elseif (in_array($r->jenis, ['Pulang', 'Keluar'], true)) {
                $pairs[$k]['pulang'] = $r->jam;
            }
        }

        foreach ($rows as $r) {
            $personId = $target === 'gtk' ? ($r->id_gtk ?? 0) : ($r->id_siswa ?? 0);
            $k = $r->tanggal . '_' . $personId;
            $r->jam_kerja = '-';
            if (!empty($pairs[$k]['masuk']) && !empty($pairs[$k]['pulang'])) {
                try {
                    $m = Carbon::parse($r->tanggal . ' ' . $pairs[$k]['masuk']);
                    $p = Carbon::parse($r->tanggal . ' ' . $pairs[$k]['pulang']);
                    if ($p->greaterThan($m)) {
                        $diff = $m->diff($p);
                        $r->jam_kerja = $diff->h . ' j ' . $diff->i . ' m';
                    }
                } catch (\Throwable $e) {
                }
            }
            $r->jarak_formatted = isset($r->jarak) && (float) $r->jarak > 0 ? round((float) $r->jarak, 1) . ' m' : '-';
            $r->bukti_file = (!empty($r->foto) && $r->foto !== '-') ? $r->foto : (!empty($r->lampiran) ? $r->lampiran : null);
        }

        return $rows;
    }

    public function rekapAbsen(Request $request, string $target = 'siswa')
    {
        [$query, $bulan, $tahun] = $this->buildAttendanceQuery($request, $target);
        $paginator = $query->orderBy('absensi.tanggal', 'desc')->orderBy('absensi.jam', 'desc')->paginate(10)->withQueryString();
        $this->attachWorkDuration($paginator->getCollection(), $target);

        $bulanOpts = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $tahunOpts = [];
        for ($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--) {
            $tahunOpts[$y] = (string) $y;
        }

        $qs = http_build_query(['bulan' => $bulan, 'tahun' => $tahun]);

        return view('pages.gtk.shared.crud_table', [
            'title' => $target === 'gtk' ? 'Rekap Absensi & Jam Kerja GTK' : 'Rekap Absensi Siswa',
            'subtitle' => 'Periode: ' . ($bulanOpts[$bulan] ?? '') . ' ' . $tahun,
            'searchable' => true,
            'filters' => [
                ['name' => 'bulan', 'options' => $bulanOpts, 'value' => $bulan],
                ['name' => 'tahun', 'options' => $tahunOpts, 'value' => $tahun],
            ],
            'headerActions' => [
                ['label' => 'Export Excel', 'url' => url('gtk/tata-usaha/rekap-absen-' . $target . '/excel') . '?' . $qs],
                ['label' => 'Cetak PDF', 'url' => url('gtk/tata-usaha/rekap-absen-' . $target . '/print') . '?' . $qs, 'target' => '_blank'],
            ],
            'rows' => $paginator,
            'columns' => [
                ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'jam', 'label' => 'Jam'],
                ['key' => 'nama_orang', 'label' => 'Nama', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                ['key' => 'nomor_induk', 'label' => $target === 'gtk' ? 'NIP' : 'NISN', 'class' => 'font-mono text-xs'],
                ['key' => 'jenis', 'label' => 'Jenis'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'badge', 'align' => 'text-center'],
                ['key' => 'jam_kerja', 'label' => 'Durasi Kerja', 'align' => 'text-center'],
                ['key' => 'jarak_formatted', 'label' => 'Jarak GPS', 'align' => 'text-center'],
                ['key' => 'bukti_file', 'label' => 'Foto/Lampiran', 'type' => 'file', 'folder' => 'uploads/absensi', 'align' => 'text-center'],
            ],
        ]);
    }

    public function printRekapAbsen(Request $request, string $target = 'siswa')
    {
        [$query, $bulan, $tahun] = $this->buildAttendanceQuery($request, $target);
        $rows = $this->attachWorkDuration($query->orderBy('absensi.tanggal', 'desc')->orderBy('absensi.jam', 'desc')->get(), $target);

        return view('pages.shared.print_report', [
            'title' => $target === 'gtk' ? 'Rekapitulasi Absensi GTK' : 'Rekapitulasi Absensi Siswa',
            'subtitle' => "Periode Bulan {$bulan} Tahun {$tahun}",
            'rows' => $rows,
            'columns' => [
                ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'jam', 'label' => 'Jam'],
                ['key' => 'nama_orang', 'label' => 'Nama Lengkap'],
                ['key' => 'nomor_induk', 'label' => $target === 'gtk' ? 'NIP' : 'NISN'],
                ['key' => 'jenis', 'label' => 'Jenis', 'align' => 'text-center'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'text-center'],
                ['key' => 'jam_kerja', 'label' => 'Durasi Kerja', 'align' => 'text-center'],
                ['key' => 'keterangan', 'label' => 'Keterangan'],
            ],
        ]);
    }

    public function exportRekapAbsenExcel(Request $request, string $target = 'siswa')
    {
        [$query, $bulan, $tahun] = $this->buildAttendanceQuery($request, $target);
        $rows = $this->attachWorkDuration($query->orderBy('absensi.tanggal', 'desc')->orderBy('absensi.jam', 'desc')->get(), $target);

        $data = $rows->map(fn ($r) => [
            format_tanggal_indo($r->tanggal),
            $r->jam,
            $r->nama_orang,
            (string) ($r->nomor_induk ?: '-'),
            $r->jenis,
            $r->status,
            $r->jam_kerja ?: '-',
            $r->jarak_formatted ?: '-',
            $r->keterangan ?: '-',
        ])->all();

        return \App\Support\ExcelHelper::download(
            "rekap_absen_{$target}_{$tahun}_{$bulan}.xlsx",
            ['Tanggal', 'Jam', 'Nama', $target === 'gtk' ? 'NIP' : 'NISN', 'Jenis', 'Status', 'Durasi Kerja', 'Jarak GPS', 'Keterangan'],
            $data,
            'Rekap Absen',
            ($target === 'gtk' ? 'Rekap Absensi GTK' : 'Rekap Absensi Siswa') . " ({$bulan}/{$tahun})"
        );
    }

    public function exportSuratMasukExcel(Request $request)
    {
        $rows = $this->suratMasukQuery($request)->orderBy('tanggal_diterima', 'desc')->get();
        $data = $rows->map(fn ($r) => [
            $r->nomor_surat,
            format_tanggal_indo($r->tanggal_surat),
            format_tanggal_indo($r->tanggal_diterima),
            clean_plain_text($r->pengirim),
            clean_plain_text($r->perihal),
            $r->sifat ?: '-',
            $r->status ?: 'Baru',
            clean_plain_text($r->disposisi_ke) ?: '-',
            clean_plain_text($r->catatan_disposisi) ?: '-',
        ])->all();

        return \App\Support\ExcelHelper::download(
            'agenda_surat_masuk.xlsx',
            ['Nomor Surat', 'Tanggal Surat', 'Tanggal Diterima', 'Pengirim', 'Perihal', 'Sifat', 'Status', 'Disposisi Ke', 'Catatan Disposisi'],
            $data,
            'Surat Masuk',
            'Buku Agenda Surat Masuk'
        );
    }

    public function exportSuratKeluarExcel(Request $request)
    {
        $rows = $this->suratKeluarQuery($request)->orderBy('tanggal_surat', 'desc')->get();
        $data = $rows->map(fn ($r) => [
            $r->nomor_surat,
            format_tanggal_indo($r->tanggal_surat),
            clean_plain_text($r->tujuan),
            clean_plain_text($r->perihal),
            clean_plain_text($r->penandatangan) ?: '-',
            $r->status ?: 'Draft',
            clean_plain_text($r->catatan) ?: '-',
        ])->all();

        return \App\Support\ExcelHelper::download(
            'agenda_surat_keluar.xlsx',
            ['Nomor Surat', 'Tanggal Surat', 'Tujuan', 'Perihal', 'Penandatangan', 'Status', 'Catatan'],
            $data,
            'Surat Keluar',
            'Buku Agenda Surat Keluar'
        );
    }
}
