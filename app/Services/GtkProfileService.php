<?php

namespace App\Services;

use App\Models\Gtk;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Shared Dapodik PTK service powering both Admin Master GTK
 * and self-service GTK Profile (19 tabs, 14 history tables, 19 berkas).
 */
class GtkProfileService
{
    public const DOKUMEN_FIELDS = [
        'file_ktp' => 'KTP',
        'file_kk' => 'Kartu Keluarga (KK)',
        'file_ijazah_sd' => 'Ijazah SD',
        'file_ijazah_smp' => 'Ijazah SMP',
        'file_ijazah_sma' => 'Ijazah SMA',
        'file_ijazah_s1' => 'Ijazah S1',
        'file_ijazah_s2' => 'Ijazah S2',
        'file_sertifikat_pendidik' => 'Sertifikat Pendidik',
        'file_npwp' => 'NPWP',
        'file_nuptk' => 'NUPTK',
        'file_sertifikat_kegiatan' => 'Sertifikat Kegiatan',
        'file_diklat' => 'Sertifikat Diklat',
        'file_sk_cpns' => 'SK CPNS',
        'file_sk_pns' => 'SK PNS',
        'file_gaji_berkala' => 'SK Gaji Berkala',
        'file_sk_pangkat' => 'SK Pangkat',
        'file_akte_kelahiran' => 'Akta Kelahiran',
        'file_karsu_karis' => 'Karis / Karsu',
        'file_kis' => 'Kartu Indonesia Sehat (KIS / BPJS)',
    ];

    /**
     * Load all reference lists, history tables, assignments, and profile completion stats.
     */
    public function loadFormContext(?object $gtk = null): array
    {
        $gtkId = (int) ($gtk->id ?? 0);
        $activeYear = TahunAjaran::where('status', 'Active')->first();
        $school = Schema::hasTable('school_identity') ? DB::table('school_identity')->first() : null;

        $refList = static function (string $table, array $fallback = [], string $orderBy = 'nama') {
            if (Schema::hasTable($table)) {
                $rows = DB::table($table)->orderBy($orderBy)->get();
                if ($rows->isNotEmpty()) {
                    return $rows;
                }
            }
            return collect($fallback)->map(fn ($name) => (object) ['id' => $name, 'nama' => $name]);
        };

        $historyRows = static fn (string $table) => ($gtkId && Schema::hasTable($table))
            ? DB::table($table)->where('gtk_id', $gtkId)->get()
            : collect();

        $assignedTasks = [];
        if ($gtkId && $activeYear && Schema::hasTable('gtk_tugas')) {
            $assignedTasks = DB::table('gtk_tugas')
                ->where('gtk_id', $gtkId)
                ->where('tahun_ajaran_id', $activeYear->id)
                ->pluck('tugas_tambahan_id')
                ->map(fn ($id) => (string) $id)
                ->all();
        }

        $assignedMapel = collect();
        if ($gtkId && $activeYear && Schema::hasTable('guru_mapel')) {
            $assignedMapel = DB::table('guru_mapel')
                ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
                ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
                ->where('guru_mapel.gtk_id', $gtkId)
                ->where('guru_mapel.tahun_ajaran_id', $activeYear->id)
                ->select(
                    'guru_mapel.id',
                    'guru_mapel.mata_pelajaran_id',
                    'guru_mapel.kelas_id',
                    'mata_pelajaran.nama as nama_mapel',
                    'kelas.nama as nama_kelas'
                )
                ->get();
        }

        $account = ($gtkId && Schema::hasTable('users'))
            ? DB::table('users')->where('id_gtk', $gtkId)->first()
            : null;

        $mapelList = Schema::hasTable('mata_pelajaran')
            ? DB::table('mata_pelajaran')->orderBy('nama')->get()
            : collect();

        $kelasList = Schema::hasTable('kelas')
            ? DB::table('kelas')
                ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                ->orderBy('nama')
                ->get()
            : collect();

        $tugasTambahanList = Schema::hasTable('tugas_tambahan')
            ? DB::table('tugas_tambahan')->orderBy('nama_tugas')->get()
                ->map(fn ($t) => (object) ['id' => (string) $t->id, 'nama' => $t->nama_tugas])
            : collect();

        $agamaList = $refList('agama', ['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu']);
        $statusKawinList = $refList('status_kawin', ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati']);
        $pekerjaanList = $refList('pekerjaan', ['Tidak Bekerja', 'PNS/TNI/Polri', 'Karyawan Swasta', 'Wiraswasta', 'Petani', 'Lainnya']);
        $statusPegawaiList = $refList('status_pegawai', ['PNS', 'PPPK', 'GTY/PTY', 'Guru Honor Sekolah', 'Tenaga Honor Sekolah']);
        $jenjangPendidikanList = $refList('jenjang_pendidikan', ['SD / Sederajat', 'SMP / Sederajat', 'SMA / Sederajat', 'D1', 'D2', 'D3', 'S1 / D4', 'S2', 'S3']);
        $jenisPtkList = $refList('jenis_ptk', ['Guru Mapel', 'Guru BK', 'Guru Kelas', 'Tenaga Administrasi Sekolah', 'Tenaga Perpustakaan', 'Kepala Sekolah']);
        $lembagaAngkatList = $refList('lembaga_angkat', ['Pemerintah Pusat', 'Pemerintah Provinsi', 'Pemerintah Kab/Kota', 'Ketua Yayasan', 'Kepala Sekolah']);
        $pangkatGolonganList = $refList('pangkat_golongan', ['III/a - Penata Muda', 'III/b - Penata Muda Tk.I', 'III/c - Penata', 'III/d - Penata Tk.I', 'IV/a - Pembina', 'IV/b - Pembina Tk.I', 'IX - PPPK']);
        $sumberGajiList = $refList('sumber_gaji', ['APBN', 'APBD Provinsi', 'APBD Kab/Kota', 'Yayasan', 'Sekolah / BOS', 'Komite']);
        $bankList = $refList('bank', ['Bank NTT', 'BRI', 'BNI', 'Mandiri', 'BCA', 'BSI']);

        $displayGtk = $gtk ? clone $gtk : null;
        if ($displayGtk) {
            $displayGtk->agama = \App\Support\ReferenceMatcher::matchAgama($displayGtk->agama ?? null, $agamaList);
            $displayGtk->kewarganegaraan = \App\Support\ReferenceMatcher::matchKewarganegaraan($displayGtk->kewarganegaraan ?? null);
            $displayGtk->status_perkawinan = \App\Support\ReferenceMatcher::matchOption($displayGtk->status_perkawinan ?? null, $statusKawinList, [
                'janda/duda' => 'Janda / Duda',
            ]);
            $displayGtk->pekerjaan_suami_istri = \App\Support\ReferenceMatcher::matchOption($displayGtk->pekerjaan_suami_istri ?? null, $pekerjaanList, [
                'wiraswasta' => 'Wirausaha',
            ]);
            $displayGtk->status_kepegawaian = \App\Support\ReferenceMatcher::matchOption($displayGtk->status_kepegawaian ?? null, $statusPegawaiList);
            $displayGtk->jenis_ptk = \App\Support\ReferenceMatcher::matchOption($displayGtk->jenis_ptk ?? null, $jenisPtkList);
            $displayGtk->pangkat_golongan = \App\Support\ReferenceMatcher::matchPangkatGolongan($displayGtk->pangkat_golongan ?? null, $pangkatGolonganList);
            $displayGtk->lembaga_pengangkatan = \App\Support\ReferenceMatcher::matchOption($displayGtk->lembaga_pengangkatan ?? null, $lembagaAngkatList, [
                'pemerintah propinsi' => 'Pemerintah Provinsi',
            ]);
            $displayGtk->sumber_gaji = \App\Support\ReferenceMatcher::matchOption($displayGtk->sumber_gaji ?? null, $sumberGajiList, [
                'apbd kabupaten/kota' => 'APBD Kab/Kota',
                'apbd kabupaten kota' => 'APBD Kab/Kota',
            ]);
            $displayGtk->bank = \App\Support\ReferenceMatcher::matchOption($displayGtk->bank ?? null, $bankList);
        }

        return [
            'gtk' => $displayGtk,
            'account' => $account,
            'school' => $school,
            'active_year' => $activeYear,
            'dokumenList' => self::DOKUMEN_FIELDS,
            'agamaList' => $agamaList,
            'statusKawinList' => $statusKawinList,
            'pekerjaanList' => $pekerjaanList,
            'statusPegawaiList' => $statusPegawaiList,
            'jenjangPendidikanList' => $jenjangPendidikanList,
            'jenisPtkList' => $jenisPtkList,
            'lembagaAngkatList' => $lembagaAngkatList,
            'pangkatGolonganList' => $pangkatGolonganList,
            'sumberGajiList' => $sumberGajiList,
            'bankList' => $bankList,
            'kebutuhanKhususList' => $refList('kebutuhan_khusus', ['Tidak', 'Netra (A)', 'Rungu (B)', 'Grahita Sedang (C1)', 'Grahita Ringan (C)', 'Daksa Ringan (D)', 'Laras (E)', 'Wicara (F)', 'Tuna Ganda (G)', 'Hiper Aktif (H)', 'Cerdas Istimewa (i)', 'Bakat Istimewa (J)', 'Kesulitan Belajar (K)', 'Narkoba (N)', 'Indigo (O)', 'Down Sindrome (P)', 'Autis (Q)']),
            'kategoriKaryaTulisList' => $refList('kategori_karya_tulis', ['Buku', 'Artikel Jurnal', 'Artikel Ilmiah', 'Modul / Diktat', 'Penelitian / PTK']),
            'tugasTambahanList' => $tugasTambahanList,
            'assignedTasks' => $assignedTasks,
            'assignedMapel' => $assignedMapel,
            'mapelList' => $mapelList,
            'kelasList' => $kelasList,
            'riwayatPendidikan' => $historyRows('gtk_pendidikan'),
            'riwayatSertifikasi' => $historyRows('gtk_sertifikasi'),
            'riwayatKepangkatan' => $historyRows('gtk_kepangkatan'),
            'riwayatBeasiswa' => $historyRows('gtk_beasiswa'),
            'riwayatDiklat' => $historyRows('gtk_diklat'),
            'riwayatKaryaTulis' => $historyRows('gtk_karya_tulis'),
            'riwayatPenghargaan' => $historyRows('gtk_penghargaan'),
            'riwayatGajiBerkala' => $historyRows('gtk_gaji_berkala'),
            'riwayatBuku' => $historyRows('gtk_buku'),
            'riwayatTunjangan' => $historyRows('gtk_tunjangan'),
            'dataAnak' => $historyRows('gtk_anak'),
            'riwayatStruktural' => $historyRows('gtk_jabatan_struktural'),
            'riwayatFungsional' => $historyRows('gtk_jabatan_fungsional'),
            'riwayatKarir' => $historyRows('gtk_riwayat_karir'),
            'completion' => $gtk ? $this->calculateCompletion($gtk) : ['percent' => 0, 'filled' => 0, 'total' => 14, 'missing' => []],
        ];
    }

    /**
     * Save or create a GTK record with all Dapodik fields, uploads, sub-tables & account sync.
     */
    public function saveProfile(Request $request, ?int $gtkId = null, bool $isAdmin = false): Gtk
    {
        $gtk = $gtkId ? Gtk::findOrFail($gtkId) : new Gtk();
        $activeYear = TahunAjaran::where('status', 'Active')->first();
        $gtkColumns = Schema::hasTable('gtk') ? Schema::getColumnListing('gtk') : [];

        $candidateFields = [
            'nama_sekolah', 'npsn', 'alamat_sekolah', 'tahun_ajaran_id',
            'nama', 'nik', 'no_kk', 'jk', 'tempat_lahir', 'tanggal_lahir', 'nama_ibu_kandung',
            'agama', 'kewarganegaraan', 'kewarganegaraan_negara', 'nama_negara',
            'status_perkawinan', 'nama_suami_istri', 'nip_suami_istri', 'pekerjaan_suami_istri',
            'npwp', 'nama_wajib_pajak',
            'alamat_jalan', 'rt', 'rw', 'nama_dusun', 'desa_kelurahan', 'kecamatan', 'kode_pos',
            'telepon', 'hp', 'email', 'lintang', 'bujur',
            'status_kepegawaian', 'nip', 'niy_nigk', 'nuptk', 'jenis_ptk', 'allow_outside_attendance',
            'sk_cpns', 'tanggal_cpns', 'sk_pengangkatan', 'tmt_pengangkatan', 'lembaga_pengangkatan',
            'pangkat_golongan', 'sumber_gaji', 'tmt_pns', 'karpeg', 'karis_karsu',
            'bank', 'nomor_rekening_bank', 'rekening_atas_nama',
            'sudah_lisensi_kepala_sekolah', 'pernah_diklat_kepengawasan', 'nuks',
            'keahlian_laboratorium', 'keahlian_braille', 'keahlian_bahasa_isyarat',
            'no_surat_tugas', 'tanggal_surat_tugas', 'tmt_tugas', 'status_sekolah_induk',
            'keluar_karena', 'tanggal_keluar', 'username',
        ];

        $payload = [];
        foreach ($candidateFields as $field) {
            if ($request->has($field) && in_array($field, $gtkColumns, true)) {
                $val = $request->input($field);
                $payload[$field] = ($val === '') ? null : $val;
            }
        }

        if ($request->has('mampu_menangani_kebutuhan_khusus') && in_array('mampu_menangani_kebutuhan_khusus', $gtkColumns, true)) {
            $mk = $request->input('mampu_menangani_kebutuhan_khusus');
            $payload['mampu_menangani_kebutuhan_khusus'] = is_array($mk) ? implode(',', array_filter($mk)) : ($mk ?: null);
        }

        if ($request->filled('password') && in_array('password', $gtkColumns, true)) {
            $payload['password'] = Hash::make($request->input('password'));
        }

        if (!$gtk->exists && empty($payload['tahun_ajaran_id']) && $activeYear && in_array('tahun_ajaran_id', $gtkColumns, true)) {
            $payload['tahun_ajaran_id'] = $activeYear->id;
        }

        if (in_array('allow_outside_attendance', $gtkColumns, true) && $isAdmin && $request->has('_form_submitted')) {
            $payload['allow_outside_attendance'] = $request->boolean('allow_outside_attendance') ? 1 : 0;
        }

        // Handle photo upload
        if ($request->hasFile('foto') && $request->file('foto')->isValid()) {
            $dir = public_path('uploads/gtk');
            $photoName = \App\Services\ImageOptimizationService::store($request->file('foto'), $dir, time() . '_' . Str::random(10), 800, 82);
            if (in_array('foto', $gtkColumns, true)) {
                $payload['foto'] = $photoName;
            }
            if (!empty($gtk->foto) && file_exists($dir . DIRECTORY_SEPARATOR . $gtk->foto)) {
                @unlink($dir . DIRECTORY_SEPARATOR . $gtk->foto);
            }
        }

        // Handle 19 berkas documents
        $berkasDir = public_path('uploads/gtk/berkas');
        if (!is_dir($berkasDir)) {
            mkdir($berkasDir, 0755, true);
        }
        foreach (array_keys(self::DOKUMEN_FIELDS) as $field) {
            if (!in_array($field, $gtkColumns, true)) {
                continue;
            }
            if ($request->hasFile($field) && $request->file($field)->isValid()) {
                $file = $request->file($field);
                $docName = $field . '_' . ($gtk->id ?: 'new') . '_' . time() . '.' . $file->getClientOriginalExtension();
                $file->move($berkasDir, $docName);
                $payload[$field] = $docName;
                if (!empty($gtk->{$field}) && file_exists($berkasDir . DIRECTORY_SEPARATOR . $gtk->{$field})) {
                    @unlink($berkasDir . DIRECTORY_SEPARATOR . $gtk->{$field});
                }
            }
        }

        $gtk->fill($payload);
        $gtk->save();

        // Prepare uploaded repeater files before syncing history tables
        $historyFileUploads = [
            'riwayat_pendidikan' => ['input' => 'riwayat_pendidikan_file', 'col' => 'file_ijazah'],
            'riwayat_sertifikasi' => ['input' => 'riwayat_sertifikasi_file', 'col' => 'file_sertifikat'],
            'riwayat_kepangkatan' => ['input' => 'riwayat_kepangkatan_file', 'col' => 'file_sk'],
            'riwayat_diklat' => ['input' => 'riwayat_diklat_file', 'col' => 'sertifikat'],
            'riwayat_gaji_berkala' => ['input' => 'riwayat_gaji_berkala_file', 'col' => 'file_sk'],
        ];

        $resolvedRows = [];
        foreach ($historyFileUploads as $key => $cfg) {
            $rows = $request->input($key);
            if (!is_array($rows)) {
                continue;
            }
            $files = $request->file($cfg['input'], []);
            foreach ($rows as $idx => &$row) {
                if (!is_array($row)) {
                    continue;
                }
                if (isset($files[$idx]) && $files[$idx] && $files[$idx]->isValid()) {
                    $ext = $files[$idx]->getClientOriginalExtension() ?: 'pdf';
                    $newName = $key . '_' . $gtk->id . '_' . $idx . '_' . time() . '.' . $ext;
                    $files[$idx]->move($berkasDir, $newName);
                    $row[$cfg['col']] = $newName;
                } elseif (!empty($row['existing_file'])) {
                    $row[$cfg['col']] = $row['existing_file'];
                }
                unset($row['existing_file']);
            }
            $resolvedRows[$key] = $rows;
        }

        $historySpecs = [
            'riwayat_pendidikan' => ['gtk_pendidikan', 'satuan_pendidikan', ['jenjang_pendidikan', 'satuan_pendidikan', 'fakultas', 'bidang_studi', 'tahun_masuk', 'tahun_lulus', 'nim_nisn', 'semester', 'ipk_nilai_akhir', 'gelar_akademik', 'kependidikan_lptk', 'file_ijazah']],
            'riwayat_sertifikasi' => ['gtk_sertifikasi', 'nomor_sertifikat', ['jenis_sertifikasi', 'nomor_sertifikat', 'tahun_sertifikasi', 'bidang_studi', 'nrg', 'nomor_peserta', 'file_sertifikat']],
            'riwayat_kepangkatan' => ['gtk_kepangkatan', 'pangkat_golongan', ['pangkat_golongan', 'nomor_sk', 'tanggal_sk', 'tmt_pangkat', 'masa_kerja_tahun', 'masa_kerja_bulan', 'file_sk']],
            'riwayat_beasiswa' => ['gtk_beasiswa', 'jenis_beasiswa', ['jenis_beasiswa', 'keterangan', 'tahun_mulai', 'tahun_selesai', 'masih_menerima']],
            'riwayat_diklat' => ['gtk_diklat', 'nama_diklat', ['jenis_diklat', 'nama_diklat', 'penyelenggara', 'tahun', 'peran', 'tingkat', 'jumlah_jam', 'sertifikat']],
            'riwayat_karya_tulis' => ['gtk_karya_tulis', 'judul', ['judul', 'kategori', 'tahun', 'keterangan']],
            'riwayat_penghargaan' => ['gtk_penghargaan', 'nama_penghargaan', ['jenis_penghargaan', 'nama_penghargaan', 'tahun', 'instansi']],
            'riwayat_gaji_berkala' => ['gtk_gaji_berkala', 'nomor_sk', ['pangkat_golongan', 'nomor_sk', 'tanggal_sk', 'tmt_kgb', 'masa_kerja_tahun', 'masa_kerja_bulan', 'gaji_pokok']],
            'riwayat_buku' => ['gtk_buku', 'judul', ['judul', 'tahun', 'penerbit', 'isbn']],
            'riwayat_tunjangan' => ['gtk_tunjangan', 'nama_tunjangan', ['jenis_tunjangan', 'nama_tunjangan', 'instansi', 'sk_tunjangan', 'tanggal_sk', 'semester', 'nominal']],
            'data_anak' => ['gtk_anak', 'nama', ['status_anak', 'nama', 'jk', 'tempat_lahir', 'tanggal_lahir', 'jenjang_pendidikan', 'nisn', 'tahun_masuk']],
            'riwayat_struktural' => ['gtk_jabatan_struktural', 'jabatan', ['jabatan', 'sk_struktural', 'tmt_jabatan']],
            'riwayat_fungsional' => ['gtk_jabatan_fungsional', 'jabatan_fungsional', ['jabatan_fungsional', 'sk_jabatan_fungsional', 'tmt_jabatan']],
            'riwayat_karir' => ['gtk_riwayat_karir', 'tempat_kerja', ['jenjang_pendidikan', 'jenis_lembaga', 'status_kepegawaian', 'jenis_ptk', 'lembaga_pengangkat', 'no_sk_kerja', 'tgl_sk_kerja', 'tmt_kerja', 'tst_kerja', 'tempat_kerja', 'ttd_sk_kerja', 'mapel_diajarkan']],
        ];

        foreach ($historySpecs as $inputKey => [$tableName, $requiredField, $cols]) {
            if ($request->has($inputKey . '_present') || $request->has($inputKey)) {
                $rows = $resolvedRows[$inputKey] ?? $request->input($inputKey, []);
                $this->syncHistoryTable($gtk->id, $tableName, is_array($rows) ? $rows : [], $requiredField, $cols);
            }
        }

        // Admin-only assignments: tugas tambahan + guru mapel
        if ($isAdmin && $activeYear) {
            if ($request->has('tugas_tambahan_present') || $request->has('tugas_tambahan')) {
                DB::table('gtk_tugas')
                    ->where('gtk_id', $gtk->id)
                    ->where('tahun_ajaran_id', $activeYear->id)
                    ->delete();
                foreach ((array) $request->input('tugas_tambahan', []) as $ttId) {
                    if ($ttId !== '' && $ttId !== null) {
                        DB::table('gtk_tugas')->insert([
                            'gtk_id' => $gtk->id,
                            'tugas_tambahan_id' => (int) $ttId,
                            'tahun_ajaran_id' => $activeYear->id,
                        ]);
                    }
                }
            }

            if ($request->has('guru_mapel_present') || $request->has('guru_mapel')) {
                DB::table('guru_mapel')
                    ->where('gtk_id', $gtk->id)
                    ->where('tahun_ajaran_id', $activeYear->id)
                    ->delete();
                foreach ((array) $request->input('guru_mapel', []) as $gm) {
                    if (!empty($gm['mata_pelajaran_id']) && !empty($gm['kelas_id'])) {
                        DB::table('guru_mapel')->insert([
                            'gtk_id' => $gtk->id,
                            'mata_pelajaran_id' => (int) $gm['mata_pelajaran_id'],
                            'kelas_id' => (int) $gm['kelas_id'],
                            'tahun_ajaran_id' => $activeYear->id,
                        ]);
                    }
                }
            }
        }

        // Sync linked user account
        $this->syncUserAccount($request, $gtk, $payload['foto'] ?? null, $isAdmin);

        return $gtk->fresh();
    }

    private function syncHistoryTable(
        int $gtkId,
        string $tableName,
        array $rows,
        string $requiredField,
        array $allowedColumns
    ): void {
        if (!Schema::hasTable($tableName)) {
            return;
        }

        $tableColumns = Schema::getColumnListing($tableName);
        DB::table($tableName)->where('gtk_id', $gtkId)->delete();

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $hasRequired = !empty(trim((string) ($row[$requiredField] ?? '')));
            $hasAny = count(array_filter($row, static fn ($v) => $v !== null && $v !== '')) > 0;
            if (!$hasRequired && !$hasAny) {
                continue;
            }

            $insert = ['gtk_id' => $gtkId];
            foreach ($allowedColumns as $col) {
                if (in_array($col, $tableColumns, true) && array_key_exists($col, $row)) {
                    $val = $row[$col];
                    $insert[$col] = ($val === '') ? null : $val;
                }
            }
            DB::table($tableName)->insert($insert);
        }
    }

    private function syncUserAccount(Request $request, Gtk $gtk, ?string $newPhoto, bool $isAdmin): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        $account = DB::table('users')->where('id_gtk', $gtk->id)->first();
        $username = trim((string) $request->input('username', $gtk->email ?? ''));

        if ($account) {
            $userUpdate = ['name' => $gtk->nama];
            if ($username !== '') {
                $userUpdate['email'] = $username;
            }
            if ($request->filled('password')) {
                $userUpdate['password'] = Hash::make($request->input('password'));
            }
            if ($newPhoto) {
                $userUpdate['photo'] = $newPhoto;
            }
            DB::table('users')->where('id', $account->id)->update($userUpdate);
        } elseif ($isAdmin && $request->boolean('create_account') && $username !== '') {
            $existsEmail = DB::table('users')->where('email', $username)->exists();
            if (!$existsEmail) {
                DB::table('users')->insert([
                    'name' => $gtk->nama,
                    'email' => $username,
                    'password' => Hash::make($request->input('password') ?: '123456'),
                    'role' => 'gtk',
                    'id_gtk' => $gtk->id,
                    'photo' => $newPhoto ?? $gtk->foto,
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function calculateCompletion(object $gtk): array
    {
        $fields = [
            'nama' => 'Nama Lengkap',
            'nik' => 'NIK',
            'jk' => 'Jenis Kelamin',
            'tempat_lahir' => 'Tempat Lahir',
            'tanggal_lahir' => 'Tanggal Lahir',
            'agama' => 'Agama',
            'nama_ibu_kandung' => 'Nama Ibu Kandung',
            'alamat_jalan' => 'Alamat Jalan',
            'hp' => 'Nomor HP',
            'email' => 'Email',
            'status_kepegawaian' => 'Status Kepegawaian',
            'jenis_ptk' => 'Jenis PTK',
            'npwp' => 'NPWP',
            'bank' => 'Nama Bank',
        ];

        $filled = 0;
        $missing = [];
        foreach ($fields as $key => $label) {
            $val = $gtk->{$key} ?? null;
            if (!empty(trim((string) $val)) && $val !== '0000-00-00') {
                $filled++;
            } else {
                $missing[] = $label;
            }
        }

        $total = count($fields);

        return [
            'filled' => $filled,
            'total' => $total,
            'percent' => $total > 0 ? (int) round(($filled / $total) * 100) : 0,
            'missing' => $missing,
        ];
    }
}
