<?php

namespace App\Services;

use App\Models\Gtk;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\ExcelHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DapodikImportService
{
    /**
     * Detect which Dapodik workbook type was uploaded based on sheets and top banner/headers.
     */
    public function detectType(string $filePath, ?string $ext = null): string
    {
        $sheets = array_map(fn ($s) => mb_strtolower(trim($s)), ExcelHelper::readSheetNames($filePath, $ext));

        if (in_array('profil sman benlutu', $sheets, true) || (in_array('ptk', $sheets, true) && in_array('rombongan belajar', $sheets, true))) {
            return 'profil_sekolah';
        }

        if (in_array('daftar guru', $sheets, true)) {
            return 'gtk';
        }

        if (in_array('daftar peserta didik', $sheets, true)) {
            return 'siswa';
        }

        if (in_array('formulir ptk', $sheets, true)) {
            return 'formulir_ptk';
        }

        $rows = ExcelHelper::readRows($filePath, $ext);
        $banner = mb_strtolower(implode(' ', array_slice(array_map(fn ($r) => implode(' ', $r), array_slice($rows, 0, 7)), 0, 7)));

        if (str_contains($banner, 'formulir pendidik dan tenaga kependidikan') || str_contains($banner, 'f-ptk')) {
            return 'formulir_ptk';
        }

        if (str_contains($banner, 'peserta didik keluar') || str_contains($banner, 'keluar karena')) {
            return 'siswa_keluar';
        }
        if (str_contains($banner, 'daftar guru') || (str_contains($banner, 'nuptk') && str_contains($banner, 'jenis ptk'))) {
            return 'gtk';
        }
        if (str_contains($banner, 'peserta didik') || (str_contains($banner, 'nisn') && str_contains($banner, 'rombel saat ini'))) {
            return 'siswa';
        }

        return 'unknown';
    }

    /**
     * Auto-dispatch import based on requested mode or detected workbook type.
     */
    public function run(string $filePath, ?string $ext = null, string $mode = 'auto', array $options = []): array
    {
        $resolvedMode = ($mode === 'auto' || $mode === '') ? $this->detectType($filePath, $ext) : $mode;

        $dryRun = !empty($options['dry_run']);

        $executor = function () use ($resolvedMode, $filePath, $ext, $options) {
            return match ($resolvedMode) {
                'gtk'            => $this->importGtk($filePath, $ext, $options),
                'formulir_ptk'   => $this->importFormulirPtk($filePath, $ext, $options),
                'siswa'          => $this->importSiswa($filePath, $ext, $options['school_year_id'] ?? null, $options),
                'siswa_keluar'   => $this->importSiswaKeluar($filePath, $ext, $options),
                'profil_sekolah' => $this->importProfilSekolah($filePath, $ext, $options),
                default          => throw new \InvalidArgumentException('Format file Excel tidak dikenali sebagai export Dapodik maupun template GTK/Peserta Didik.'),
            };
        };

        if ($dryRun) {
            DB::beginTransaction();
            try {
                $result = $executor();
                $result['dry_run'] = true;
                return $result;
            } finally {
                DB::rollBack();
            }
        }

        $result = DB::transaction($executor);
        $result['dry_run'] = false;
        return $result;
    }

    /**
     * Import & update GTK from Dapodik `daftar-guru-*.xlsx` (or simple GTK template).
     * Match priority (non-destructive upsert): NIP -> NUPTK -> NIK -> Exact lowercase Nama.
     */
    public function importGtk(string $filePath, ?string $ext = null, array $options = []): array
    {
        $sheets = ExcelHelper::readSheetNames($filePath, $ext);
        $sheetToRead = null;
        foreach ($sheets as $s) {
            if (mb_strtolower(trim($s)) === 'daftar guru') {
                $sheetToRead = $s;
                break;
            }
        }

        $rows = ExcelHelper::readRows($filePath, $ext, $sheetToRead);
        [$headerIdx, $headerMap, $dataStartIdx] = $this->resolveHeaderMap($rows, ['nama', 'nuptk', 'nip', 'nik', 'nama lengkap']);

        if ($headerIdx === null || !isset($headerMap['nama'])) {
            throw new \RuntimeException('Header kolom "Nama" / GTK tidak ditemukan dalam file Excel.');
        }

        $activeYear = TahunAjaran::where('status', 'Active')->first();
        $overwriteEmpty = !empty($options['overwrite_empty']);
        $createUsers = !empty($options['create_users']);
        $gtkColumns = array_flip(Schema::getColumnListing('gtk'));

        $stats = $this->initStats('gtk', $sheetToRead ?: 'Daftar GTK');
        $sekolahNama = trim((string) ($rows[1][0] ?? 'SMAN BENLUTU'));

        for ($i = $dataStartIdx; $i < count($rows); $i++) {
            $row = $rows[$i];
            $nama = $this->cleanStr($this->colVal($row, $headerMap, ['nama', 'nama lengkap']));
            if (!$nama || mb_strtolower($nama) === 'nama' || str_starts_with(mb_strtolower($nama), 'total')) {
                $stats['skipped']++;
                continue;
            }

            $nip   = $this->cleanId($this->colVal($row, $headerMap, ['nip']));
            $nuptk = $this->cleanId($this->colVal($row, $headerMap, ['nuptk']));
            $nik   = $this->cleanId($this->colVal($row, $headerMap, ['nik']));
            $jk    = $this->normalizeJk($this->colVal($row, $headerMap, ['jk', 'jk l/p', 'jenis kelamin']));

            $rawMap = [
                'nama'                           => $nama,
                'nuptk'                          => $nuptk,
                'jk'                             => $jk,
                'tempat_lahir'                   => $this->cleanStr($this->colVal($row, $headerMap, ['tempat lahir'])),
                'tanggal_lahir'                  => $this->normalizeDate($this->colVal($row, $headerMap, ['tanggal lahir'])),
                'nip'                            => $nip,
                'status_kepegawaian'             => $this->cleanStr($this->colVal($row, $headerMap, ['status kepegawaian'])),
                'jenis_ptk'                      => $this->cleanStr($this->colVal($row, $headerMap, ['jenis ptk'])),
                'agama'                          => $this->cleanStr($this->colVal($row, $headerMap, ['agama'])),
                'alamat_jalan'                   => $this->cleanStr($this->colVal($row, $headerMap, ['alamat jalan', 'alamat'])),
                'rt'                             => $this->cleanStr($this->colVal($row, $headerMap, ['rt'])),
                'rw'                             => $this->cleanStr($this->colVal($row, $headerMap, ['rw'])),
                'nama_dusun'                     => $this->cleanStr($this->colVal($row, $headerMap, ['nama dusun', 'dusun'])),
                'desa_kelurahan'                 => $this->cleanStr($this->colVal($row, $headerMap, ['desa/kelurahan', 'kelurahan'])),
                'kecamatan'                      => $this->cleanStr($this->colVal($row, $headerMap, ['kecamatan'])),
                'kode_pos'                       => $this->cleanStr($this->colVal($row, $headerMap, ['kode pos'])),
                'telepon'                        => $this->cleanStr($this->colVal($row, $headerMap, ['telepon'])),
                'hp'                             => $this->cleanStr($this->colVal($row, $headerMap, ['hp', 'no hp'])),
                'email'                          => $this->cleanStr($this->colVal($row, $headerMap, ['email', 'e-mail'])),
                'tugas_tambahan'                 => $this->cleanStr($this->colVal($row, $headerMap, ['tugas tambahan'])),
                'sk_cpns'                        => $this->cleanStr($this->colVal($row, $headerMap, ['sk cpns'])),
                'tanggal_cpns'                   => $this->normalizeDate($this->colVal($row, $headerMap, ['tanggal cpns'])),
                'sk_pengangkatan'                => $this->cleanStr($this->colVal($row, $headerMap, ['sk pengangkatan'])),
                'tmt_pengangkatan'               => $this->normalizeDate($this->colVal($row, $headerMap, ['tmt pengangkatan'])),
                'lembaga_pengangkatan'           => $this->cleanStr($this->colVal($row, $headerMap, ['lembaga pengangkatan'])),
                'pangkat_golongan'               => $this->cleanStr($this->colVal($row, $headerMap, ['pangkat golongan', 'pangkat/golongan'])),
                'sumber_gaji'                    => $this->cleanStr($this->colVal($row, $headerMap, ['sumber gaji'])),
                'nama_ibu_kandung'               => $this->cleanStr($this->colVal($row, $headerMap, ['nama ibu kandung'])),
                'status_perkawinan'              => $this->cleanStr($this->colVal($row, $headerMap, ['status perkawinan'])),
                'nama_suami_istri'               => $this->cleanStr($this->colVal($row, $headerMap, ['nama suami/istri'])),
                'nip_suami_istri'                => $this->cleanId($this->colVal($row, $headerMap, ['nip suami/istri'])),
                'pekerjaan_suami_istri'          => $this->cleanStr($this->colVal($row, $headerMap, ['pekerjaan suami/istri'])),
                'tmt_pns'                        => $this->normalizeDate($this->colVal($row, $headerMap, ['tmt pns'])),
                'sudah_lisensi_kepala_sekolah'   => $this->cleanStr($this->colVal($row, $headerMap, ['sudah lisensi kepala sekolah'])),
                'pernah_diklat_kepengawasan'     => $this->cleanStr($this->colVal($row, $headerMap, ['pernah diklat kepengawasan'])),
                'keahlian_braille'               => $this->cleanStr($this->colVal($row, $headerMap, ['keahlian braille'])),
                'keahlian_bahasa_isyarat'        => $this->cleanStr($this->colVal($row, $headerMap, ['keahlian bahasa isyarat'])),
                'npwp'                           => $this->cleanId($this->colVal($row, $headerMap, ['npwp'])),
                'nama_wajib_pajak'               => $this->cleanStr($this->colVal($row, $headerMap, ['nama wajib pajak'])),
                'kewarganegaraan'                => $this->cleanStr($this->colVal($row, $headerMap, ['kewarganegaraan'])),
                'bank'                           => $this->cleanStr($this->colVal($row, $headerMap, ['bank'])),
                'nomor_rekening_bank'            => $this->cleanStr($this->colVal($row, $headerMap, ['nomor rekening bank'])),
                'rekening_atas_nama'             => $this->cleanStr($this->colVal($row, $headerMap, ['rekening atas nama'])),
                'nik'                            => $nik,
                'no_kk'                          => $this->cleanId($this->colVal($row, $headerMap, ['no kk'])),
                'karpeg'                         => $this->cleanStr($this->colVal($row, $headerMap, ['karpeg'])),
                'karis_karsu'                    => $this->cleanStr($this->colVal($row, $headerMap, ['karis/karsu'])),
                'lintang'                        => $this->cleanStr($this->colVal($row, $headerMap, ['lintang'])),
                'bujur'                          => $this->cleanStr($this->colVal($row, $headerMap, ['bujur'])),
                'nuks'                           => $this->cleanStr($this->colVal($row, $headerMap, ['nuks'])),
                'nama_sekolah'                   => $sekolahNama !== '' ? $sekolahNama : null,
            ];

            $existing = $this->findExistingGtk($nip, $nuptk, $nik, $nama);

            $payload = [];
            foreach ($rawMap as $col => $val) {
                if (!isset($gtkColumns[$col])) {
                    continue;
                }
                if ($val !== null && $val !== '') {
                    $payload[$col] = $val;
                } elseif ($overwriteEmpty && !$existing) {
                    $payload[$col] = null;
                }
            }

            if ($existing) {
                $changedFields = [];
                foreach ($payload as $k => $v) {
                    if ((string) ($existing->{$k} ?? '') !== (string) $v) {
                        $changedFields[] = $k;
                    }
                }

                if (empty($existing->tahun_ajaran_id) && $activeYear && isset($gtkColumns['tahun_ajaran_id'])) {
                    $payload['tahun_ajaran_id'] = $activeYear->id;
                }

                if (!empty($changedFields)) {
                    $archivedHistory = $this->archiveGtkCareerChanges($existing, $payload);
                    $existing->fill($payload);
                    $existing->save();
                    $stats['updated']++;
                    $extra = $archivedHistory > 0 ? " + {$archivedHistory} riwayat pangkat/KGB diarsipkan" : '';
                    $this->pushSample($stats, 'updated_samples', "{$nama} (" . count($changedFields) . ' kolom diperbarui: ' . implode(', ', array_slice($changedFields, 0, 5)) . $extra . ')');
                } else {
                    $stats['unchanged']++;
                }

                if ($createUsers) {
                    $this->ensureGtkUser($existing);
                }
            } else {
                if ($activeYear && isset($gtkColumns['tahun_ajaran_id'])) {
                    $payload['tahun_ajaran_id'] = $activeYear->id;
                }
                if (isset($gtkColumns['qr_token']) && empty($payload['qr_token'])) {
                    $payload['qr_token'] = Str::random(24);
                }
                $created = Gtk::create($payload);
                $stats['created']++;
                $this->pushSample($stats, 'created_samples', $nama . ($nip ? " (NIP: {$nip})" : ''));

                if ($createUsers) {
                    $this->ensureGtkUser($created);
                }
            }
        }

        return $stats;
    }

    /**
     * Import & update Peserta Didik from Dapodik `daftar_pd-*.xlsx` (with 2-row merged Ayah/Ibu/Wali headers)
     * or custom student Excel template.
     */
    public function importSiswa(string $filePath, ?string $ext = null, ?int $schoolYearId = null, array $options = []): array
    {
        $sheets = ExcelHelper::readSheetNames($filePath, $ext);
        $sheetToRead = null;
        foreach ($sheets as $s) {
            if (mb_strtolower(trim($s)) === 'daftar peserta didik') {
                $sheetToRead = $s;
                break;
            }
        }

        $rows = ExcelHelper::readRows($filePath, $ext, $sheetToRead);
        [$headerIdx, $headerMap, $dataStartIdx] = $this->resolveHeaderMap($rows, ['nama', 'nisn', 'nipd', 'nama siswa']);

        if ($headerIdx === null || (!isset($headerMap['nama']) && !isset($headerMap['nama siswa']))) {
            throw new \RuntimeException('Header kolom Peserta Didik ("Nama" / "NISN") tidak ditemukan dalam file Excel.');
        }

        $activeYear = $schoolYearId ? TahunAjaran::find($schoolYearId) : TahunAjaran::where('status', 'Active')->first();
        $targetYearId = $activeYear?->id;
        $overwriteEmpty = !empty($options['overwrite_empty']);
        $createUsers = !empty($options['create_users']);
        $autoCreateKelas = !array_key_exists('auto_create_kelas', $options) || !empty($options['auto_create_kelas']);
        $siswaColumns = array_flip(Schema::getColumnListing('siswa'));

        // Preload class map for active school year
        $kelasCache = Kelas::query()
            ->when($targetYearId, fn ($q) => $q->where('tahun_ajaran_id', $targetYearId))
            ->get()
            ->mapWithKeys(fn ($k) => [mb_strtolower(trim($k->nama)) => $k])
            ->all();

        $stats = $this->initStats('siswa', $sheetToRead ?: 'Daftar Peserta Didik');

        for ($i = $dataStartIdx; $i < count($rows); $i++) {
            $row = $rows[$i];
            $nama = $this->cleanStr($this->colVal($row, $headerMap, ['nama', 'nama siswa']));
            if (!$nama || mb_strtolower($nama) === 'nama' || str_starts_with(mb_strtolower($nama), 'total')) {
                $stats['skipped']++;
                continue;
            }

            $nisn = $this->cleanId($this->colVal($row, $headerMap, ['nisn']));
            $nipd = $this->cleanId($this->colVal($row, $headerMap, ['nipd']));
            $nik  = $this->cleanId($this->colVal($row, $headerMap, ['nik']));
            $jk   = $this->normalizeJk($this->colVal($row, $headerMap, ['jk', 'jk l/p', 'jenis kelamin']));

            $rombel = $this->cleanStr($this->colVal($row, $headerMap, ['rombel saat ini', 'nama kelas', 'kelas', 'rombel']));
            $kelasObj = null;
            if ($rombel) {
                $rombelKey = mb_strtolower($rombel);
                if (isset($kelasCache[$rombelKey])) {
                    $kelasObj = $kelasCache[$rombelKey];
                } elseif ($autoCreateKelas && $targetYearId) {
                    $tingkat = $this->inferTingkatFromRombel($rombel);
                    $kelasObj = Kelas::create([
                        'tahun_ajaran_id' => $targetYearId,
                        'kode'            => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rombel)),
                        'nama'            => $rombel,
                        'tingkat'         => $tingkat,
                        'status'          => 'aktif',
                    ]);
                    $kelasCache[$rombelKey] = $kelasObj;
                    $stats['classes_created']++;
                }
            }

            $statusVal = $this->cleanStr($this->colVal($row, $headerMap, ['status']));

            $rawMap = [
                'nama'                       => $nama,
                'nipd'                       => $nipd,
                'jk'                         => $jk,
                'nisn'                       => $nisn,
                'tempat_lahir'               => $this->cleanStr($this->colVal($row, $headerMap, ['tempat lahir'])),
                'tanggal_lahir'              => $this->normalizeDate($this->colVal($row, $headerMap, ['tanggal lahir'])),
                'nik'                        => $nik,
                'agama'                      => $this->cleanStr($this->colVal($row, $headerMap, ['agama'])),
                'alamat'                     => $this->cleanStr($this->colVal($row, $headerMap, ['alamat', 'alamat jalan'])),
                'alamat_jalan'               => $this->cleanStr($this->colVal($row, $headerMap, ['alamat jalan', 'alamat'])),
                'rt'                         => $this->cleanStr($this->colVal($row, $headerMap, ['rt'])),
                'rw'                         => $this->cleanStr($this->colVal($row, $headerMap, ['rw'])),
                'dusun'                      => $this->cleanStr($this->colVal($row, $headerMap, ['dusun', 'nama dusun'])),
                'kelurahan'                  => $this->cleanStr($this->colVal($row, $headerMap, ['kelurahan', 'keluarahan', 'desa/kelurahan'])),
                'kecamatan'                  => $this->cleanStr($this->colVal($row, $headerMap, ['kecamatan'])),
                'kode_pos'                   => $this->cleanStr($this->colVal($row, $headerMap, ['kode pos'])),
                'jenis_tinggal'              => $this->cleanStr($this->colVal($row, $headerMap, ['jenis tinggal'])),
                'alat_transportasi'          => $this->cleanStr($this->colVal($row, $headerMap, ['alat transportasi', 'moda transportasi'])),
                'telepon'                    => $this->cleanStr($this->colVal($row, $headerMap, ['telepon'])),
                'hp'                         => $this->cleanStr($this->colVal($row, $headerMap, ['hp', 'no hp'])),
                'email'                      => $this->cleanStr($this->colVal($row, $headerMap, ['e-mail', 'email'])),
                'skhun'                      => $this->cleanStr($this->colVal($row, $headerMap, ['skhun'])),
                'penerima_kps'               => $this->cleanStr($this->colVal($row, $headerMap, ['penerima kps'])),
                'no_kps'                     => $this->cleanStr($this->colVal($row, $headerMap, ['no. kps', 'no kps'])),

                // Data Ayah (prefixed by merged group header Data Ayah)
                'ayah_nama'                  => $this->cleanStr($this->colVal($row, $headerMap, ['data ayah > nama', 'ayah nama', 'nama ayah'])),
                'ayah_tahun_lahir'           => $this->cleanYear($this->colVal($row, $headerMap, ['data ayah > tahun lahir', 'ayah tahun lahir'])),
                'ayah_jenjang_pendidikan'    => $this->cleanStr($this->colVal($row, $headerMap, ['data ayah > jenjang pendidikan', 'ayah pendidikan'])),
                'ayah_pekerjaan'             => $this->cleanStr($this->colVal($row, $headerMap, ['data ayah > pekerjaan', 'ayah pekerjaan'])),
                'ayah_penghasilan'           => $this->cleanStr($this->colVal($row, $headerMap, ['data ayah > penghasilan', 'ayah penghasilan'])),
                'ayah_nik'                   => $this->cleanId($this->colVal($row, $headerMap, ['data ayah > nik', 'ayah nik'])),

                // Data Ibu
                'ibu_nama'                   => $this->cleanStr($this->colVal($row, $headerMap, ['data ibu > nama', 'ibu nama', 'nama ibu'])),
                'ibu_tahun_lahir'            => $this->cleanYear($this->colVal($row, $headerMap, ['data ibu > tahun lahir', 'ibu tahun lahir'])),
                'ibu_jenjang_pendidikan'     => $this->cleanStr($this->colVal($row, $headerMap, ['data ibu > jenjang pendidikan', 'ibu pendidikan'])),
                'ibu_pekerjaan'              => $this->cleanStr($this->colVal($row, $headerMap, ['data ibu > pekerjaan', 'ibu pekerjaan'])),
                'ibu_penghasilan'            => $this->cleanStr($this->colVal($row, $headerMap, ['data ibu > penghasilan', 'ibu penghasilan'])),
                'ibu_nik'                    => $this->cleanId($this->colVal($row, $headerMap, ['data ibu > nik', 'ibu nik'])),

                // Data Wali
                'wali_nama'                  => $this->cleanStr($this->colVal($row, $headerMap, ['data wali > nama', 'wali nama', 'nama wali'])),
                'wali_tahun_lahir'           => $this->cleanYear($this->colVal($row, $headerMap, ['data wali > tahun lahir', 'wali tahun lahir'])),
                'wali_jenjang_pendidikan'    => $this->cleanStr($this->colVal($row, $headerMap, ['data wali > jenjang pendidikan', 'wali pendidikan'])),
                'wali_pekerjaan'             => $this->cleanStr($this->colVal($row, $headerMap, ['data wali > pekerjaan', 'wali pekerjaan'])),
                'wali_penghasilan'           => $this->cleanStr($this->colVal($row, $headerMap, ['data wali > penghasilan', 'wali penghasilan'])),
                'wali_nik'                   => $this->cleanId($this->colVal($row, $headerMap, ['data wali > nik', 'wali nik'])),

                'rombel_saat_ini'            => $rombel !== '' ? $rombel : null,
                'class_id'                   => $kelasObj?->id,
                'id_kelas'                   => $kelasObj?->id,
                'tingkat'                    => $kelasObj?->tingkat ?: ($rombel !== '' ? $this->inferTingkatFromRombel($rombel) : null),
                'no_peserta_ujian_nasional'  => $this->cleanStr($this->colVal($row, $headerMap, ['no peserta ujian nasional', 'no peserta un'])),
                'no_seri_ijazah'             => $this->cleanStr($this->colVal($row, $headerMap, ['no seri ijazah'])),
                'penerima_kip'               => $this->cleanStr($this->colVal($row, $headerMap, ['penerima kip'])),
                'nomor_kip'                  => $this->cleanStr($this->colVal($row, $headerMap, ['nomor kip', 'no kip'])),
                'nama_di_kip'                => $this->cleanStr($this->colVal($row, $headerMap, ['nama di kip'])),
                'nomor_kks'                  => $this->cleanStr($this->colVal($row, $headerMap, ['nomor kks', 'no kks'])),
                'no_registrasi_akta_lahir'   => $this->cleanStr($this->colVal($row, $headerMap, ['no registrasi akta lahir'])),
                'bank'                       => $this->cleanStr($this->colVal($row, $headerMap, ['bank'])),
                'nomor_rekening_bank'        => $this->cleanStr($this->colVal($row, $headerMap, ['nomor rekening bank'])),
                'rekening_atas_nama'         => $this->cleanStr($this->colVal($row, $headerMap, ['rekening atas nama'])),
                'layak_pip'                  => $this->cleanStr($this->colVal($row, $headerMap, ['layak pip (usulan dari sekolah)', 'layak pip'])),
                'alasan_layak_pip'           => $this->cleanStr($this->colVal($row, $headerMap, ['alasan layak pip'])),
                'kebutuhan_khusus'           => $this->cleanStr($this->colVal($row, $headerMap, ['kebutuhan khusus'])),
                'sekolah_asal'               => $this->cleanStr($this->colVal($row, $headerMap, ['sekolah asal'])),
                'anak_ke'                    => $this->cleanInt($this->colVal($row, $headerMap, ['anak ke-berapa', 'anak ke'])),
                'lintang'                    => $this->cleanStr($this->colVal($row, $headerMap, ['lintang'])),
                'bujur'                      => $this->cleanStr($this->colVal($row, $headerMap, ['bujur'])),
                'no_kk'                      => $this->cleanId($this->colVal($row, $headerMap, ['no kk'])),
                'berat_badan'                => $this->cleanNumeric($this->colVal($row, $headerMap, ['berat badan'])),
                'tinggi_badan'               => $this->cleanNumeric($this->colVal($row, $headerMap, ['tinggi badan'])),
                'lingkar_kepala'             => $this->cleanNumeric($this->colVal($row, $headerMap, ['lingkar kepala'])),
                'jml_saudara_kandung'        => $this->cleanInt($this->colVal($row, $headerMap, ['jml. saudara kandung', 'jml saudara kandung'])),
                'jarak_rumah_ke_sekolah_km'  => $this->cleanNumeric($this->colVal($row, $headerMap, ['jarak rumah ke sekolah (km)', 'jarak rumah ke sekolah'])),
                'status'                     => $statusVal !== '' ? $statusVal : null,
            ];

            $existing = $this->findExistingSiswa($nisn, $nipd, $nik, $nama, $targetYearId);

            $payload = [];
            foreach ($rawMap as $col => $val) {
                if (!isset($siswaColumns[$col])) {
                    continue;
                }
                if ($val !== null && $val !== '') {
                    $payload[$col] = $val;
                } elseif ($overwriteEmpty && !$existing) {
                    $payload[$col] = null;
                }
            }

            if ($existing) {
                if ($targetYearId && isset($siswaColumns['school_year_id'])) {
                    $payload['school_year_id'] = $targetYearId;
                }
                if (empty($payload['status']) && empty($existing->status)) {
                    $payload['status'] = 'Aktif';
                }

                $changedFields = [];
                foreach ($payload as $k => $v) {
                    if ((string) ($existing->{$k} ?? '') !== (string) $v) {
                        $changedFields[] = $k;
                    }
                }

                if (!empty($changedFields)) {
                    $existing->fill($payload);
                    $existing->save();
                    $stats['updated']++;
                    $this->pushSample($stats, 'updated_samples', "{$nama} (" . ($rombel ?: '-') . ' · ' . count($changedFields) . ' kolom diperbarui)');
                } else {
                    $stats['unchanged']++;
                }

                if ($createUsers) {
                    $this->ensureSiswaUser($existing);
                }
            } else {
                $payload['status'] = $payload['status'] ?? 'Aktif';
                if ($targetYearId && isset($siswaColumns['school_year_id'])) {
                    $payload['school_year_id'] = $targetYearId;
                }
                if (isset($siswaColumns['qr_token']) && empty($payload['qr_token'])) {
                    $payload['qr_token'] = Str::random(24);
                }

                $created = Siswa::create($payload);
                $stats['created']++;
                $this->pushSample($stats, 'created_samples', "{$nama}" . ($rombel ? " ({$rombel})" : ''));

                if ($createUsers) {
                    $this->ensureSiswaUser($created);
                }
            }
        }

        return $stats;
    }

    /**
     * Import & update Peserta Didik Keluar / Lulusan (`Daftar Peserta Didik Keluar - *.xls` or `.xlsx`).
     * Updates matching `siswa` status + upserts into `alumni` table safely without duplicates.
     */
    public function importSiswaKeluar(string $filePath, ?string $ext = null, array $options = []): array
    {
        $rows = ExcelHelper::readRows($filePath, $ext);
        [$headerIdx, $headerMap, $dataStartIdx] = $this->resolveHeaderMap($rows, ['nipd', 'nama', 'nisn', 'keluar karena']);

        if ($headerIdx === null || !isset($headerMap['nama'])) {
            throw new \RuntimeException('Header Peserta Didik Keluar tidak ditemukan dalam file.');
        }

        $stats = $this->initStats('siswa_keluar', 'Peserta Didik Keluar / Alumni');
        $alumniCols = array_flip(Schema::getColumnListing('alumni'));

        // Preload lookup maps into memory so 1,500+ rows run in <0.5s instead of 10,000+ SQL queries
        $alumniByNisn = [];
        $alumniByNipd = [];
        $alumniByNik = [];
        $alumniByNama = [];
        foreach (DB::table('alumni')->select('id', 'nisn', 'nipd', 'nik', 'nama')->get() as $a) {
            if (!empty($a->nisn)) $alumniByNisn[trim($a->nisn)] = $a->id;
            if (!empty($a->nipd)) $alumniByNipd[trim($a->nipd)] = $a->id;
            if (!empty($a->nik))  $alumniByNik[trim($a->nik)] = $a->id;
            if (!empty($a->nama)) $alumniByNama[mb_strtolower(trim($a->nama))] = $a->id;
        }

        $siswaByNisn = [];
        $siswaByNipd = [];
        $siswaByNik = [];
        foreach (Siswa::select('id', 'nisn', 'nipd', 'nik')->get() as $s) {
            if (!empty($s->nisn)) $siswaByNisn[trim($s->nisn)] = $s->id;
            if (!empty($s->nipd)) $siswaByNipd[trim($s->nipd)] = $s->id;
            if (!empty($s->nik))  $siswaByNik[trim($s->nik)] = $s->id;
        }

        for ($i = $dataStartIdx; $i < count($rows); $i++) {
            $row = $rows[$i];
            $nama = $this->cleanStr($this->colVal($row, $headerMap, ['nama']));
            if (!$nama || mb_strtolower($nama) === 'nama') {
                $stats['skipped']++;
                continue;
            }

            $nipd = $this->cleanId($this->colVal($row, $headerMap, ['nipd']));
            $nisn = $this->cleanId($this->colVal($row, $headerMap, ['nisn']));
            $nik  = $this->cleanId($this->colVal($row, $headerMap, ['nik']));
            $jk   = $this->normalizeJk($this->colVal($row, $headerMap, ['jk']));
            $keluarKarena = $this->cleanStr($this->colVal($row, $headerMap, ['keluar karena']));
            $tglKeluar    = $this->normalizeDate($this->colVal($row, $headerMap, ['tanggal keluar']));
            $tahunLulus   = $tglKeluar ? substr($tglKeluar, 0, 4) : date('Y');

            $alumniRaw = [
                'nipd'                    => $nipd,
                'nama'                    => $nama,
                'jk'                      => $jk,
                'nisn'                    => $nisn,
                'tempat_lahir'            => $this->cleanStr($this->colVal($row, $headerMap, ['tempat lahir'])),
                'tanggal_lahir'           => $this->normalizeDate($this->colVal($row, $headerMap, ['tanggal lahir'])),
                'nik'                     => $nik,
                'agama'                   => $this->cleanStr($this->colVal($row, $headerMap, ['agama'])),
                'kebutuhan_khusus'        => $this->cleanStr($this->colVal($row, $headerMap, ['kebutuhan khusus'])),
                'alamat'                  => $this->cleanStr($this->colVal($row, $headerMap, ['alamat'])),
                'rt'                      => $this->cleanStr($this->colVal($row, $headerMap, ['rt'])),
                'rw'                      => $this->cleanStr($this->colVal($row, $headerMap, ['rw'])),
                'dusun'                   => $this->cleanStr($this->colVal($row, $headerMap, ['dusun'])),
                'kelurahan'               => $this->cleanStr($this->colVal($row, $headerMap, ['kelurahan', 'keluarahan'])),
                'kecamatan'               => $this->cleanStr($this->colVal($row, $headerMap, ['kecamatan'])),
                'kode_pos'                => $this->cleanStr($this->colVal($row, $headerMap, ['kode pos'])),
                'jenis_tinggal'           => $this->cleanStr($this->colVal($row, $headerMap, ['jenis tinggal'])),
                'alat_transportasi'       => $this->cleanStr($this->colVal($row, $headerMap, ['alat transportasi'])),
                'telepon'                 => $this->cleanStr($this->colVal($row, $headerMap, ['telepon'])),
                'hp'                      => $this->cleanStr($this->colVal($row, $headerMap, ['hp'])),
                'email'                   => $this->cleanStr($this->colVal($row, $headerMap, ['e-mail', 'email'])),
                'skhun'                   => $this->cleanStr($this->colVal($row, $headerMap, ['skhun'])),
                'penerima_kps'            => $this->cleanStr($this->colVal($row, $headerMap, ['penerima kps'])),
                'no_kps'                  => $this->cleanStr($this->colVal($row, $headerMap, ['no. kps', 'no kps'])),
                'ayah_nama'               => $this->cleanStr($this->colVal($row, $headerMap, ['data ayah > nama'])),
                'ayah_tahun_lahir'        => $this->cleanYear($this->colVal($row, $headerMap, ['data ayah > tahun lahir'])),
                'ayah_jenjang_pendidikan' => $this->cleanStr($this->colVal($row, $headerMap, ['data ayah > jenjang pendidikan'])),
                'ayah_pekerjaan'          => $this->cleanStr($this->colVal($row, $headerMap, ['data ayah > pekerjaan'])),
                'ayah_penghasilan'        => $this->cleanStr($this->colVal($row, $headerMap, ['data ayah > penghasilan'])),
                'ayah_kebutuhan_khusus'   => $this->cleanStr($this->colVal($row, $headerMap, ['data ayah > kebutuhan khusus'])),
                'ibu_nama'                => $this->cleanStr($this->colVal($row, $headerMap, ['data ibu > nama'])),
                'ibu_tahun_lahir'         => $this->cleanYear($this->colVal($row, $headerMap, ['data ibu > tahun lahir'])),
                'ibu_jenjang_pendidikan'  => $this->cleanStr($this->colVal($row, $headerMap, ['data ibu > jenjang pendidikan'])),
                'ibu_pekerjaan'           => $this->cleanStr($this->colVal($row, $headerMap, ['data ibu > pekerjaan'])),
                'ibu_penghasilan'         => $this->cleanStr($this->colVal($row, $headerMap, ['data ibu > penghasilan'])),
                'ibu_kebutuhan_khusus'    => $this->cleanStr($this->colVal($row, $headerMap, ['data ibu > kebutuhan khusus'])),
                'wali_nama'               => $this->cleanStr($this->colVal($row, $headerMap, ['data wali > nama'])),
                'wali_tahun_lahir'        => $this->cleanYear($this->colVal($row, $headerMap, ['data wali > tahun lahir'])),
                'wali_jenjang_pendidikan' => $this->cleanStr($this->colVal($row, $headerMap, ['data wali > jenjang pendidikan'])),
                'wali_pekerjaan'          => $this->cleanStr($this->colVal($row, $headerMap, ['data wali > pekerjaan'])),
                'wali_penghasilan'        => $this->cleanStr($this->colVal($row, $headerMap, ['data wali > penghasilan'])),
                'keluar_karena'           => $keluarKarena ?: 'Lulus',
                'tanggal_keluar'          => $tglKeluar,
                'tahun_lulus'             => $tahunLulus,
            ];

            $payload = [];
            foreach ($alumniRaw as $col => $val) {
                if (isset($alumniCols[$col]) && $val !== null && $val !== '') {
                    $payload[$col] = $val;
                }
            }

            // Upsert alumni by nisn -> nipd -> nik -> exact nama (in-memory index)
            $matchId = ($nisn ? ($alumniByNisn[$nisn] ?? null) : null)
                ?? ($nipd ? ($alumniByNipd[$nipd] ?? null) : null)
                ?? ($nik  ? ($alumniByNik[$nik] ?? null) : null)
                ?? ($alumniByNama[mb_strtolower($nama)] ?? null);

            if ($matchId) {
                $payload['updated_at'] = now();
                DB::table('alumni')->where('id', $matchId)->update($payload);
                $stats['updated']++;
                $this->pushSample($stats, 'updated_samples', "{$nama} ({$keluarKarena})");
            } else {
                $payload['created_at'] = now();
                $payload['updated_at'] = now();
                $newId = DB::table('alumni')->insertGetId($payload);
                if ($nisn) $alumniByNisn[$nisn] = $newId;
                if ($nipd) $alumniByNipd[$nipd] = $newId;
                if ($nik)  $alumniByNik[$nik] = $newId;
                $alumniByNama[mb_strtolower($nama)] = $newId;
                $stats['created']++;
                $this->pushSample($stats, 'created_samples', "{$nama} ({$keluarKarena})");
            }

            // Sync matching Siswa status if present in siswa table
            $siswaMatchId = ($nisn ? ($siswaByNisn[$nisn] ?? null) : null)
                ?? ($nipd ? ($siswaByNipd[$nipd] ?? null) : null)
                ?? ($nik  ? ($siswaByNik[$nik] ?? null) : null);
            if ($siswaMatchId) {
                $kkLower = mb_strtolower((string) $keluarKarena);
                $newStatus = str_contains($kkLower, 'lulus') ? 'Lulus' : (str_contains($kkLower, 'pindah') || str_contains($kkLower, 'mutasi') ? 'Pindah' : 'Keluar');
                Siswa::where('id', $siswaMatchId)->update([
                    'status'         => $newStatus,
                    'keluar_karena'  => $keluarKarena ?: $newStatus,
                    'tanggal_keluar' => $tglKeluar,
                ]);
            }
        }

        return $stats;
    }

    /**
     * Multi-sheet sync from `profil-SMAN BENLUTU-*.xlsx`:
     * - Sheet `PTK`: updates GTK education (`jenjang_pendidikan`, `gelar_akademik`, `bidang_studi_pendidikan`, `bidang_studi_sertifikasi`, `tugas_tambahan`).
     * - Sheet `Rombongan Belajar`: upserts `kelas` + maps `wali_kelas_id` by matched GTK name.
     * - Sheet `Prasarana`: upserts `sarpras_ruang`.
     */
    public function importProfilSekolah(string $filePath, ?string $ext = null, array $options = []): array
    {
        $activeYear = TahunAjaran::where('status', 'Active')->first();
        $stats = $this->initStats('profil_sekolah', 'Profil Sekolah Multi-Sheet');

        // 1. Sheet PTK -> enrich GTK academic & assignment data
        $ptkRows = ExcelHelper::readRows($filePath, $ext, 'PTK');
        if ($ptkRows) {
            [$hIdx, $hMap, $start] = $this->resolveHeaderMap($ptkRows, ['nama', 'nuptk', 'nip', 'nik']);
            if ($hIdx !== null && isset($hMap['nama'])) {
                $gtkCols = array_flip(Schema::getColumnListing('gtk'));
                for ($i = $start; $i < count($ptkRows); $i++) {
                    $row = $ptkRows[$i];
                    $nama = $this->cleanStr($this->colVal($row, $hMap, ['nama']));
                    if (!$nama) continue;

                    $nip   = $this->cleanId($this->colVal($row, $hMap, ['nip']));
                    $nuptk = $this->cleanId($this->colVal($row, $hMap, ['nuptk']));
                    $nik   = $this->cleanId($this->colVal($row, $hMap, ['nik']));
                    $gtk = $this->findExistingGtk($nip, $nuptk, $nik, $nama);
                    if (!$gtk) {
                        $stats['skipped']++;
                        continue;
                    }

                    $gelarDepan = $this->cleanStr($this->colVal($row, $hMap, ['keterangan > gelar depan', 'gelar depan']));
                    $gelarBelakang = $this->cleanStr($this->colVal($row, $hMap, ['gelar belakang']));
                    $gelar = trim(($gelarDepan ? $gelarDepan . ' ' : '') . $gelarBelakang);
                    $upd = array_filter([
                        'jenjang_pendidikan'        => $this->cleanStr($this->colVal($row, $hMap, ['jenjang'])),
                        'bidang_studi_pendidikan'   => $this->cleanStr($this->colVal($row, $hMap, ['jurusan/prodi'])),
                        'bidang_studi_sertifikasi'  => $this->cleanStr($this->colVal($row, $hMap, ['sertifikasi'])),
                        'tugas_tambahan'            => $this->cleanStr($this->colVal($row, $hMap, ['tugas tambahan'])),
                        'gelar_akademik'            => $gelar !== '' ? $gelar : null,
                    ], fn ($v) => $v !== null && $v !== '');

                    $filtered = array_intersect_key($upd, $gtkCols);
                    if ($filtered) {
                        $gtk->update($filtered);
                        $stats['updated']++;
                        $this->pushSample($stats, 'updated_samples', "PTK: {$nama}");
                    }
                }
            }
        }

        // 2. Sheet Rombongan Belajar -> upsert Kelas + Wali Kelas
        $rombelRows = ExcelHelper::readRows($filePath, $ext, 'Rombongan Belajar');
        if ($rombelRows && $activeYear) {
            [$hIdx, $hMap, $start] = $this->resolveHeaderMap($rombelRows, ['nama rombel', 'tingkat kelas', 'wali kelas']);
            if ($hIdx !== null && isset($hMap['nama rombel'])) {
                $gtkByName = Gtk::select('id', 'nama')->get()->mapWithKeys(fn ($g) => [mb_strtolower(trim($g->nama)) => $g->id])->all();
                for ($i = $start; $i < count($rombelRows); $i++) {
                    $row = $rombelRows[$i];
                    $rombel = $this->cleanStr($this->colVal($row, $hMap, ['nama rombel']));
                    if (!$rombel) continue;

                    $tingkatRaw = $this->cleanStr($this->colVal($row, $hMap, ['tingkat kelas']));
                    $tingkat = $this->normalizeTingkatNumber($tingkatRaw) ?: $this->inferTingkatFromRombel($rombel);
                    $waliNama = $this->cleanStr($this->colVal($row, $hMap, ['wali kelas']));
                    $waliId = $waliNama ? ($gtkByName[mb_strtolower($waliNama)] ?? null) : null;
                    $ruangan = $this->cleanStr($this->colVal($row, $hMap, ['ruangan']));
                    $kurikulum = $this->cleanStr($this->colVal($row, $hMap, ['kurikulum']));

                    $existingKelas = Kelas::where('tahun_ajaran_id', $activeYear->id)
                        ->whereRaw('LOWER(nama) = ?', [mb_strtolower($rombel)])
                        ->first();

                    $kPayload = [
                        'tahun_ajaran_id' => $activeYear->id,
                        'kode'            => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rombel)),
                        'nama'            => $rombel,
                        'tingkat'         => $tingkat,
                        'status'          => 'aktif',
                        'keterangan'      => trim(($kurikulum ?: '') . ($ruangan ? ' | Ruang: ' . $ruangan : '')) ?: null,
                    ];
                    if ($waliId) {
                        $kPayload['wali_kelas_id'] = $waliId;
                    }

                    if ($existingKelas) {
                        $existingKelas->update($kPayload);
                        $stats['classes_updated']++;
                    } else {
                        Kelas::create($kPayload);
                        $stats['classes_created']++;
                    }
                }
            }
        }

        // 3. Sheet Prasarana -> upsert sarpras_ruang
        if (Schema::hasTable('sarpras_ruang')) {
            $praRows = ExcelHelper::readRows($filePath, $ext, 'Prasarana');
            if ($praRows) {
                [$hIdx, $hMap, $start] = $this->resolveHeaderMap($praRows, ['nama prasarana', 'keterangan']);
                if ($hIdx !== null && isset($hMap['nama prasarana'])) {
                    for ($i = $start; $i < count($praRows); $i++) {
                        $row = $praRows[$i];
                        $namaPra = $this->cleanStr($this->colVal($row, $hMap, ['nama prasarana']));
                        if (!$namaPra) continue;
                        $kodeRuang = $this->cleanStr($this->colVal($row, $hMap, ['keterangan'])) ?: Str::slug($namaPra);
                        $p = (float) str_replace(',', '.', (string) $this->colVal($row, $hMap, ['panjang']));
                        $l = (float) str_replace(',', '.', (string) $this->colVal($row, $hMap, ['lebar']));
                        $luas = ($p > 0 && $l > 0) ? round($p * $l, 2) : null;

                        $exists = DB::table('sarpras_ruang')->whereRaw('LOWER(nama) = ?', [mb_strtolower($namaPra)])->first();
                        if ($exists) {
                            DB::table('sarpras_ruang')->where('id', $exists->id)->update([
                                'kode_ruang' => $kodeRuang,
                                'luas'       => $luas ?? $exists->luas,
                                'updated_at' => now(),
                            ]);
                        } else {
                            DB::table('sarpras_ruang')->insert([
                                'nama'        => $namaPra,
                                'kode_ruang'  => $kodeRuang,
                                'jenis_ruang' => str_contains(mb_strtolower($namaPra), 'lab') ? 'Laboratorium' : (str_contains(mb_strtolower($namaPra), 'perpus') ? 'Perpustakaan' : 'Ruang Belajar'),
                                'luas'        => $luas,
                                'kondisi'     => 'Baik',
                                'created_at'  => now(),
                                'updated_at'  => now(),
                            ]);
                        }
                    }
                }
            }
        }

        return $stats;
    }

    /**
     * Link `siswa.rombel_saat_ini` -> `kelas` table for the active school year.
     */
    public function syncClassesFromSiswa(?int $schoolYearId = null): array
    {
        $activeYear = $schoolYearId ? TahunAjaran::find($schoolYearId) : TahunAjaran::where('status', 'Active')->first();
        if (!$activeYear) {
            throw new \RuntimeException('Tahun Ajaran aktif belum ditentukan.');
        }

        $siswas = Siswa::where(function ($q) use ($activeYear) {
            $q->where('school_year_id', $activeYear->id)->orWhereNull('school_year_id');
        })->where('status', 'Aktif')->get();

        $kelasMap = Kelas::where('tahun_ajaran_id', $activeYear->id)
            ->get()
            ->mapWithKeys(fn ($k) => [mb_strtolower(trim($k->nama)) => $k])
            ->all();

        $classesCreated = 0;
        $studentsLinked = 0;

        foreach ($siswas as $s) {
            $rombel = trim((string) ($s->rombel_saat_ini ?? ''));
            if ($rombel === '') continue;

            $key = mb_strtolower($rombel);
            if (!isset($kelasMap[$key])) {
                $kelasMap[$key] = Kelas::create([
                    'tahun_ajaran_id' => $activeYear->id,
                    'kode'            => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rombel)),
                    'nama'            => $rombel,
                    'tingkat'         => $this->inferTingkatFromRombel($rombel),
                    'status'          => 'aktif',
                ]);
                $classesCreated++;
            }

            $k = $kelasMap[$key];
            if ((int) $s->id_kelas !== (int) $k->id || (int) $s->class_id !== (int) $k->id || (int) $s->school_year_id !== (int) $activeYear->id) {
                $s->update([
                    'id_kelas'       => $k->id,
                    'class_id'       => $k->id,
                    'school_year_id' => $activeYear->id,
                    'tingkat'        => $k->tingkat,
                ]);
                $studentsLinked++;
            }
        }

        return [
            'classes_created' => $classesCreated,
            'students_linked' => $studentsLinked,
            'year'            => $activeYear->year,
        ];
    }

    /**
     * Find header row automatically and build a case-insensitive column map.
     * Supports 2-row merged Dapodik group headers (`Data Ayah` + `Nama` => `data ayah > nama`).
     */
    private function resolveHeaderMap(array $rows, array $probes): array
    {
        $maxScan = min(15, count($rows));
        for ($r = 0; $r < $maxScan; $r++) {
            $normalizedCells = array_map(fn ($c) => $this->normalizeHeader((string) $c), $rows[$r]);
            $hits = 0;
            foreach ($probes as $probe) {
                if (in_array($probe, $normalizedCells, true)) {
                    $hits++;
                }
            }
            if ($hits >= 2 || ($hits === 1 && in_array('nama', $normalizedCells, true) && count($normalizedCells) >= 4)) {
                $nextRow = $rows[$r + 1] ?? [];
                $hasSubHeader = $this->rowLooksLikeSubHeader($nextRow);

                $map = [];
                $currentGroup = '';
                $colCount = max(count($rows[$r]), count($nextRow));

                for ($c = 0; $c < $colCount; $c++) {
                    $top = $this->normalizeHeader((string) ($rows[$r][$c] ?? ''));
                    $sub = $hasSubHeader ? $this->normalizeHeader((string) ($nextRow[$c] ?? '')) : '';

                    if ($top !== '') {
                        if (str_starts_with($top, 'data ayah') || str_starts_with($top, 'data ibu') || str_starts_with($top, 'data wali') || $top === 'keterangan') {
                            $currentGroup = $top;
                        } elseif ($sub === '') {
                            $currentGroup = '';
                        }
                    }

                    if ($hasSubHeader && $sub !== '') {
                        $key = $currentGroup !== '' ? ($currentGroup . ' > ' . $sub) : $sub;
                        if (!isset($map[$key])) {
                            $map[$key] = $c;
                        }
                        if (!isset($map[$sub])) {
                            $map[$sub] = $c;
                        }
                    } elseif ($top !== '' && !isset($map[$top])) {
                        $map[$top] = $c;
                    }
                }

                return [$r, $map, $hasSubHeader ? ($r + 2) : ($r + 1)];
            }
        }

        return [null, [], 1];
    }

    private function rowLooksLikeSubHeader(array $row): bool
    {
        if (empty($row)) return false;
        $first = trim((string) ($row[0] ?? ''));
        if ($first !== '' && is_numeric($first)) {
            return false; // First data row starts with No = 1
        }
        $joined = mb_strtolower(implode(' ', $row));
        return str_contains($joined, 'tahun lahir') || str_contains($joined, 'gelar depan') || str_contains($joined, 'jenjang pendidikan');
    }

    private function normalizeHeader(string $val): string
    {
        $val = preg_replace('/\s+/u', ' ', trim(mb_strtolower($val)));
        return $val ?? '';
    }

    private function colVal(array $row, array $map, array $aliases): ?string
    {
        foreach ($aliases as $key) {
            if (isset($map[$key])) {
                $idx = $map[$key];
                if (array_key_exists($idx, $row)) {
                    return (string) $row[$idx];
                }
            }
        }
        return null;
    }

    private function findExistingGtk(?string $nip, ?string $nuptk, ?string $nik, string $nama): ?Gtk
    {
        if ($nip && strlen($nip) >= 8) {
            if ($g = Gtk::where('nip', $nip)->first()) return $g;
        }
        if ($nuptk && strlen($nuptk) >= 6) {
            if ($g = Gtk::where('nuptk', $nuptk)->first()) return $g;
        }
        if ($nik && strlen($nik) >= 8) {
            if ($g = Gtk::where('nik', $nik)->first()) return $g;
        }
        return Gtk::whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower(trim($nama))])->first();
    }

    private function findExistingSiswa(?string $nisn, ?string $nipd, ?string $nik, string $nama, ?int $yearId): ?Siswa
    {
        if ($nisn && strlen($nisn) >= 5) {
            if ($yearId) {
                $s = Siswa::where('nisn', $nisn)->where('school_year_id', $yearId)->first();
                if ($s) return $s;
            }
            if ($s = Siswa::where('nisn', $nisn)->first()) return $s;
        }
        if ($nipd && strlen($nipd) >= 2) {
            if ($yearId) {
                $s = Siswa::where('nipd', $nipd)->where('school_year_id', $yearId)->first();
                if ($s) return $s;
            }
            if ($s = Siswa::where('nipd', $nipd)->first()) return $s;
        }
        if ($nik && strlen($nik) >= 8) {
            if ($s = Siswa::where('nik', $nik)->first()) return $s;
        }

        $q = Siswa::whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower(trim($nama))]);
        if ($yearId) {
            $q->where(function ($sub) use ($yearId) {
                $sub->where('school_year_id', $yearId)->orWhereNull('school_year_id');
            });
        }
        return $q->first();
    }

    private function ensureGtkUser(Gtk $gtk): void
    {
        $username = $gtk->nip ?: ($gtk->nuptk ?: ($gtk->nik ?: Str::slug($gtk->nama, '.')));
        if (!$username) return;
        $exists = User::where('id_gtk', $gtk->id)->orWhere('username', $username)->first();
        if (!$exists) {
            User::create([
                'name'      => $gtk->nama,
                'username'  => $username,
                'email'     => $gtk->email ?: ($username . '@smanben.sch.id'),
                'password'  => Hash::make($username),
                'role'      => 'gtk',
                'id_gtk'    => $gtk->id,
                'status'    => 'Active',
            ]);
        } elseif (empty($exists->id_gtk)) {
            $exists->update(['id_gtk' => $gtk->id]);
        }
    }

    private function ensureSiswaUser(Siswa $siswa): void
    {
        $nisn = trim((string) ($siswa->nisn ?: ($siswa->nipd ?: '')));
        if ($nisn === '') {
            return;
        }

        $emailPrimary = $nisn . '@smanben.sch.id';
        $exists = ($siswa->user_id ? User::find($siswa->user_id) : null)
            ?: User::where('id_siswa', $siswa->id)->first()
            ?: User::where('email', $emailPrimary)->orWhere('email', $nisn . '@siswa.smanben.sch.id')->first();

        if (!$exists) {
            $payload = [
                'id_siswa' => $siswa->id,
                'name' => $siswa->nama,
                'email' => $emailPrimary,
                'password' => Hash::make($nisn),
                'role' => 'Siswa',
                'status' => 'active',
            ];
            if (Schema::hasColumn('users', 'password_plain')) {
                $payload['password_plain'] = $nisn;
            }
            if (Schema::hasColumn('users', 'must_change_password')) {
                $payload['must_change_password'] = 1;
            }
            $user = User::create($payload);
            if (Schema::hasColumn('siswa', 'user_id')) {
                $siswa->update(['user_id' => $user->id]);
            }
        } else {
            if (empty($exists->id_siswa)) {
                $exists->id_siswa = $siswa->id;
                $exists->save();
            }
            if (Schema::hasColumn('siswa', 'user_id') && (int) $siswa->user_id !== (int) $exists->id) {
                $siswa->update(['user_id' => $exists->id]);
            }
        }
    }

    private function cleanStr(?string $val): ?string
    {
        if ($val === null) return null;
        $v = trim(preg_replace('/\s+/u', ' ', $val) ?? $val);
        if ($v === '' || $v === '-' || $v === '0' && false) {
            return null;
        }
        return $v === '-' ? null : $v;
    }

    private function cleanId(?string $val): ?string
    {
        if ($val === null) return null;
        $v = trim($val);
        if ($v === '' || $v === '-' || $v === '0') {
            return null;
        }
        // Fix trailing spaces from Dapodik NPWP/NIK fields while preserving spaces inside karpeg/karis
        return preg_replace('/\s{2,}/', ' ', $v) ?: null;
    }

    private function cleanYear(?string $val): ?string
    {
        $v = $this->cleanStr($val);
        if (!$v || $v === '0') return null;
        if (preg_match('/^(\d{4})/', $v, $m)) {
            $y = (int) $m[1];
            return ($y >= 1900 && $y <= (int) date('Y') + 1) ? (string) $y : null;
        }
        return null;
    }

    private function cleanInt(?string $val): ?int
    {
        $v = $this->cleanStr($val);
        if ($v === null || !is_numeric($v)) return null;
        return (int) $v;
    }

    private function cleanNumeric(?string $val): ?float
    {
        $v = $this->cleanStr($val);
        if ($v === null) return null;
        $v = str_replace(',', '.', $v);
        return is_numeric($v) ? (float) $v : null;
    }

    private function normalizeJk(?string $val): string
    {
        $v = strtoupper(trim((string) $val));
        if ($v === 'P' || str_starts_with($v, 'PEREMPUAN')) return 'P';
        return 'L';
    }

    private function normalizeDate(?string $val): ?string
    {
        $v = trim((string) $val);
        if ($v === '' || $v === '-' || $v === '0000-00-00') return null;

        // Excel numeric serial date
        if (is_numeric($v) && (float) $v > 1000 && (float) $v < 100000) {
            $unix = ((int) floor((float) $v) - 25569) * 86400;
            return gmdate('Y-m-d', $unix);
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }
        if (preg_match('/^(\d{2})[\/\-](\d{2})[\/\-](\d{4})$/', $v, $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }
        $ts = strtotime($v);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private function inferTingkatFromRombel(string $rombel): string
    {
        $up = strtoupper(trim($rombel));
        if (preg_match('/^(XII|12)\b/', $up)) return 'XII';
        if (preg_match('/^(XI|11)\b/', $up)) return 'XI';
        if (preg_match('/^(X|10)\b/', $up)) return 'X';
        return 'X';
    }

    private function normalizeTingkatNumber(?string $val): ?string
    {
        $v = trim((string) $val);
        return match ($v) {
            '10' => 'X',
            '11' => 'XI',
            '12' => 'XII',
            'X', 'XI', 'XII' => $v,
            default => null,
        };
    }

    private function initStats(string $type, string $label): array
    {
        return [
            'type'            => $type,
            'label'           => $label,
            'created'         => 0,
            'updated'         => 0,
            'unchanged'       => 0,
            'skipped'         => 0,
            'classes_created' => 0,
            'classes_updated' => 0,
            'created_samples' => [],
            'updated_samples' => [],
        ];
    }

    private function pushSample(array &$stats, string $key, string $entry): void
    {
        if (count($stats[$key]) < 25) {
            $stats[$key][] = $entry;
        }
    }

    /**
     * Import & update a single GTK + all 14 history tables from Dapodik `formulir_ptk_*.xlsx` (F-PTK).
     */
    public function importFormulirPtk(string $filePath, ?string $ext = null, array $options = []): array
    {
        $sheets = ExcelHelper::readSheetNames($filePath, $ext);
        $sheetToRead = null;
        foreach ($sheets as $s) {
            if (mb_strtolower(trim($s)) === 'formulir ptk') {
                $sheetToRead = $s;
                break;
            }
        }

        $rows = ExcelHelper::readRows($filePath, $ext, $sheetToRead);
        $stats = $this->initStats('formulir_ptk', 'Formulir PTK (F-PTK)');
        $activeYear = TahunAjaran::where('status', 'Active')->first();
        $gtkColumns = array_flip(Schema::getColumnListing('gtk'));

        $joinDigits = static function (array $row, int $from, int $to): ?string {
            $buf = '';
            for ($c = $from; $c <= $to; $c++) {
                $v = trim((string) ($row[$c] ?? ''));
                if ($v !== '') {
                    $buf .= $v;
                }
            }
            return $buf !== '' ? $buf : null;
        };

        $parseSplitDate = static function (?string $raw): ?string {
            if (!$raw) return null;
            $digits = preg_replace('/[^0-9]/', '', $raw);
            if (strlen($digits) === 8) {
                $d = substr($digits, 0, 2);
                $m = substr($digits, 2, 2);
                $y = substr($digits, 4, 4);
                if ((int) $y > 1900 && (int) $m >= 1 && (int) $m <= 12 && (int) $d >= 1 && (int) $d <= 31) {
                    return "{$y}-{$m}-{$d}";
                }
            }
            return null;
        };

        $rawMap = [];
        foreach ($rows as $r) {
            $c1 = mb_strtolower(trim((string) ($r[1] ?? '')));
            $c2 = mb_strtolower(trim((string) ($r[2] ?? '')));
            $label = $c1 !== '' ? $c1 : $c2;
            $normLabel = preg_replace('/\s+/', '', $label);
            $val9 = $this->cleanStr($r[9] ?? null);

            if ($normLabel === 'namasekolah') $rawMap['nama_sekolah'] = $val9;
            elseif ($normLabel === 'nss' && isset($r[25])) $rawMap['npsn'] = $this->cleanId($r[25]);
            elseif ($normLabel === 'alamatsekolah') $rawMap['alamat_sekolah'] = $val9;
            elseif ($normLabel === 'namalengkap') $rawMap['nama'] = $val9;
            elseif ($normLabel === 'nik') $rawMap['nik'] = $this->cleanId($val9);
            elseif ($normLabel === 'jeniskelamin') $rawMap['jk'] = $this->normalizeJk($val9);
            elseif (str_contains($normLabel, 'tempat,tanggallahir')) {
                $rawMap['tempat_lahir'] = $val9;
                $rawMap['tanggal_lahir'] = $parseSplitDate($joinDigits($r, 30, 39));
            } elseif ($normLabel === 'namaibukandung') $rawMap['nama_ibu_kandung'] = $val9;
            elseif ($normLabel === 'alamattempattinggal') $rawMap['alamat_jalan'] = $val9;
            elseif ($normLabel === 'dusun') {
                $rawMap['nama_dusun'] = $val9;
                $rawMap['rt'] = $joinDigits($r, 33, 34);
                $rawMap['rw'] = $joinDigits($r, 37, 38);
            } elseif (str_contains($normLabel, 'kelurahan/desa')) {
                $rawMap['desa_kelurahan'] = $val9;
                $rawMap['kode_pos'] = $joinDigits($r, 34, 38);
            } elseif ($normLabel === 'kecamatan') $rawMap['kecamatan'] = $val9;
            elseif ($normLabel === 'lintang') {
                $rawMap['lintang'] = $val9;
                $rawMap['bujur'] = $this->cleanStr($r[24] ?? null);
            } elseif ($normLabel === 'agama') $rawMap['agama'] = $val9;
            elseif ($normLabel === 'npwp') $rawMap['npwp'] = $joinDigits($r, 9, 28);
            elseif ($normLabel === 'namawajibpajak') $rawMap['nama_wajib_pajak'] = $val9;
            elseif ($normLabel === 'kewarganegaraan') $rawMap['kewarganegaraan'] = $val9;
            elseif ($normLabel === 'statuskawin') $rawMap['status_perkawinan'] = $val9;
            elseif ($normLabel === 'namasuami/istri') $rawMap['nama_suami_istri'] = $val9;
            elseif ($normLabel === 'pekerjaansuami/istri') $rawMap['pekerjaan_suami_istri'] = $val9;
            elseif ($normLabel === 'statuspegawai') $rawMap['status_kepegawaian'] = $val9;
            elseif (str_contains($normLabel, 'jikapns,') && preg_replace('/\s+/', '', mb_strtolower((string) ($r[7] ?? ''))) === 'nip') {
                $nipCandidate = $this->cleanId($val9);
                if ($nipCandidate) {
                    $rawMap[isset($rawMap['status_kepegawaian']) ? 'nip' : 'nip_suami_istri'] = $nipCandidate;
                }
            } elseif ($normLabel === 'niy/nigk') $rawMap['niy_nigk'] = $this->cleanId($val9);
            elseif ($normLabel === 'nuptk') $rawMap['nuptk'] = $this->cleanId($val9);
            elseif ($normLabel === 'jenisptk') $rawMap['jenis_ptk'] = $val9;
            elseif ($normLabel === 'skpengangkatan') $rawMap['sk_pengangkatan'] = $val9;
            elseif ($normLabel === 'tmtpengangkatan') $rawMap['tmt_pengangkatan'] = $parseSplitDate($joinDigits($r, 9, 18));
            elseif ($normLabel === 'lembagapengangkat') $rawMap['lembaga_pengangkatan'] = $val9;
            elseif ($normLabel === 'skcpns') $rawMap['sk_cpns'] = $val9;
            elseif ($normLabel === 'tmtcpns') $rawMap['tanggal_cpns'] = $parseSplitDate($joinDigits($r, 9, 18));
            elseif ($normLabel === 'tmtpns') $rawMap['tmt_pns'] = $parseSplitDate($joinDigits($r, 9, 18));
            elseif ($normLabel === 'pangkat/golongan') $rawMap['pangkat_golongan'] = $val9;
            elseif ($normLabel === 'sumbergaji') $rawMap['sumber_gaji'] = $val9;
            elseif ($normLabel === 'kartupegawai') $rawMap['karpeg'] = $val9;
            elseif ($normLabel === 'karis/karsu') $rawMap['karis_karsu'] = $val9;
            elseif ($normLabel === 'nosurattugas') $rawMap['no_surat_tugas'] = $val9;
            elseif ($normLabel === 'tglsurattugas') $rawMap['tanggal_surat_tugas'] = $parseSplitDate($joinDigits($r, 9, 18));
            elseif ($normLabel === 'tmttugas') $rawMap['tmt_tugas'] = $parseSplitDate($joinDigits($r, 9, 18));
            elseif ($normLabel === 'sekolahinduk') $rawMap['status_sekolah_induk'] = $val9;
            elseif ($normLabel === 'lisensikepalasekolah') {
                $v = $this->cleanStr($r[10] ?? null);
                $rawMap['sudah_lisensi_kepala_sekolah'] = ($v && str_contains(mb_strtolower($v), 'tidak')) ? 'Tidak' : ($v ? 'Ya' : null);
            } elseif ($normLabel === 'kodeprogramkeahlian') {
                $v = $this->cleanStr($r[10] ?? null);
                if ($v && !str_contains(mb_strtolower($v), 'tidak ada')) {
                    $rawMap['keahlian_laboratorium'] = $v;
                }
            } elseif ($normLabel === 'no.telepon') {
                $rawMap['hp'] = $joinDigits($r, 8, 25);
            } elseif ($normLabel === 'e-mail') {
                $rawMap['email'] = $this->cleanStr($r[8] ?? null);
            }
        }

        $nama = $rawMap['nama'] ?? null;
        if (!$nama) {
            throw new \RuntimeException('Nama PTK tidak ditemukan di dalam sheet Formulir PTK.');
        }

        $existing = $this->findExistingGtk($rawMap['nip'] ?? null, $rawMap['nuptk'] ?? null, $rawMap['nik'] ?? null, $nama);
        $payload = [];
        foreach ($rawMap as $col => $val) {
            if (isset($gtkColumns[$col]) && $val !== null && $val !== '') {
                $payload[$col] = $val;
            }
        }

        if ($existing) {
            $changed = [];
            foreach ($payload as $k => $v) {
                if ((string) ($existing->{$k} ?? '') !== (string) $v) {
                    $changed[] = $k;
                }
            }
            if (!empty($changed)) {
                $existing->fill($payload);
                $existing->save();
                $stats['updated']++;
                $this->pushSample($stats, 'updated_samples', "{$nama} (" . count($changed) . ' kolom diperbarui)');
            } else {
                $stats['unchanged']++;
            }
            $gtk = $existing;
        } else {
            if ($activeYear && isset($gtkColumns['tahun_ajaran_id'])) {
                $payload['tahun_ajaran_id'] = $activeYear->id;
            }
            $gtk = Gtk::create($payload);
            $stats['created']++;
            $this->pushSample($stats, 'created_samples', $nama);
        }

        if (!empty($options['create_users'])) {
            $this->ensureGtkUser($gtk);
        }

        // Sync repeater sections found in F-PTK
        $sectionSpecs = [
            'ANAK' => ['gtk_anak', [2 => 'status_anak', 6 => 'jenjang_pendidikan', 11 => 'nisn', 16 => 'nama', 26 => 'jk', 28 => 'tempat_lahir', 34 => 'tanggal_lahir', 38 => 'tahun_masuk']],
            'BEASISWA' => ['gtk_beasiswa', [2 => 'jenis_beasiswa', 17 => 'keterangan', 28 => 'tahun_mulai', 32 => 'tahun_selesai', 36 => 'masih_menerima']],
            'BUKU' => ['gtk_buku', [2 => 'judul', 19 => 'tahun', 23 => 'penerbit']],
            'DIKLAT' => ['gtk_diklat', [2 => 'jenis_diklat', 12 => 'nama_diklat', 22 => 'penyelenggara', 31 => 'tahun', 35 => 'peran']],
            'KARYA TULIS' => ['gtk_karya_tulis', [2 => 'judul', 18 => 'tahun', 22 => 'kategori', 32 => 'keterangan']],
            'TUNJANGAN' => ['gtk_tunjangan', [2 => 'jenis_tunjangan', 8 => 'nama_tunjangan', 14 => 'instansi', 34 => 'nominal']],
            'PENGHARGAAN' => ['gtk_penghargaan', [10 => 'jenis_penghargaan', 20 => 'nama_penghargaan', 28 => 'tahun', 32 => 'instansi']],
            'RIWAYAT GAJI BERKALA' => ['gtk_gaji_berkala', [2 => 'pangkat_golongan', 6 => 'nomor_sk', 16 => 'tanggal_sk', 22 => 'tmt_kgb', 28 => 'masa_kerja_tahun', 32 => 'masa_kerja_bulan', 36 => 'gaji_pokok']],
            'RIWAYAT JABATAN STRUKTURAL' => ['gtk_jabatan_struktural', [2 => 'jabatan', 13 => 'sk_struktural', 27 => 'tmt_jabatan']],
            'RIWAYAT KEPANGKATAN' => ['gtk_kepangkatan', [2 => 'pangkat_golongan', 9 => 'nomor_sk', 18 => 'tanggal_sk', 25 => 'tmt_pangkat', 31 => 'masa_kerja_tahun', 36 => 'masa_kerja_bulan']],
            'RIWAYAT PENDIDIKAN FORMAL' => ['gtk_pendidikan', [2 => 'bidang_studi', 6 => 'jenjang_pendidikan', 10 => 'gelar_akademik', 13 => 'satuan_pendidikan', 17 => 'fakultas', 20 => 'kependidikan_lptk', 25 => 'tahun_masuk', 28 => 'tahun_lulus', 31 => 'nim_nisn', 36 => 'semester', 39 => 'ipk_nilai_akhir']],
            'RIWAYAT SERTIFIKASI' => ['gtk_sertifikasi', [2 => 'jenis_sertifikasi', 9 => 'nomor_sertifikat', 16 => 'tahun_sertifikasi', 20 => 'bidang_studi', 28 => 'nrg', 35 => 'nomor_peserta']],
            'RIWAYAT JABATAN FUNGSIONAL' => ['gtk_jabatan_fungsional', [2 => 'jabatan_fungsional', 15 => 'sk_jabatan_fungsional', 29 => 'tmt_jabatan']],
            'RIWAYAT KARIR GURU' => ['gtk_riwayat_karir', [2 => 'jenjang_pendidikan', 5 => 'jenis_lembaga', 8 => 'status_kepegawaian', 11 => 'jenis_ptk', 14 => 'lembaga_pengangkat', 17 => 'no_sk_kerja', 20 => 'tgl_sk_kerja', 23 => 'tmt_kerja', 26 => 'tst_kerja', 29 => 'tempat_kerja', 32 => 'ttd_sk_kerja', 35 => 'mapel_diajarkan']],
        ];

        $totalSubRows = 0;
        $totalRows = count($rows);
        for ($i = 0; $i < $totalRows; $i++) {
            $title = strtoupper(trim((string) ($rows[$i][0] ?? '')));
            if (!isset($sectionSpecs[$title])) {
                continue;
            }
            [$tableName, $colMap] = $sectionSpecs[$title];
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            $tableCols = array_flip(Schema::getColumnListing($tableName));
            $parsed = [];
            for ($j = $i + 2; $j < $totalRows; $j++) {
                $rowTitle = strtoupper(trim((string) ($rows[$j][0] ?? '')));
                if ($rowTitle !== '' && !is_numeric($rowTitle)) {
                    break;
                }
                if (!is_numeric(trim((string) ($rows[$j][0] ?? '')))) {
                    continue;
                }
                $entry = ['gtk_id' => $gtk->id];
                $hasData = false;
                foreach ($colMap as $colIdx => $fieldName) {
                    if (!isset($tableCols[$fieldName])) {
                        continue;
                    }
                    $val = $this->cleanStr($rows[$j][$colIdx] ?? null);
                    if ($fieldName === 'tahun_sertifikasi' && $val && preg_match('/^(\d{4})-/', $val, $ym)) {
                        $val = $ym[1];
                    }
                    $entry[$fieldName] = $val;
                    if ($val !== null) {
                        $hasData = true;
                    }
                }
                if ($hasData) {
                    $parsed[] = $entry;
                }
            }
            if (!empty($parsed)) {
                $totalSubRows += $this->upsertHistoryRows($tableName, (int) $gtk->id, $parsed, $tableCols);
            }
        }

        if ($totalSubRows > 0) {
            $this->pushSample($stats, 'updated_samples', "Riwayat F-PTK disinkronkan aman (tanpa hapus lama): {$totalSubRows} baris");
        }

        return $stats;
    }

    /**
     * Auto-archive GTK promotion (kepangkatan) & KGB history when Dapodik sync updates pangkat/KGB
     * so historical career progression is preserved and never lost.
     */
    private function archiveGtkCareerChanges(Gtk $existing, array $payload): int
    {
        $archived = 0;

        $oldPangkat = trim((string) ($existing->pangkat_golongan ?? ''));
        $newPangkat = trim((string) ($payload['pangkat_golongan'] ?? ''));

        if ($newPangkat !== '' && strcasecmp($oldPangkat, $newPangkat) !== 0 && Schema::hasTable('gtk_kepangkatan')) {
            $cols = array_flip(Schema::getColumnListing('gtk_kepangkatan'));

            if ($oldPangkat !== '') {
                $existsOld = DB::table('gtk_kepangkatan')
                    ->where('gtk_id', $existing->id)
                    ->whereRaw('LOWER(TRIM(pangkat_golongan)) = ?', [strtolower($oldPangkat)])
                    ->exists();
                if (!$existsOld) {
                    $row = ['gtk_id' => $existing->id, 'pangkat_golongan' => $oldPangkat];
                    if (isset($cols['tmt_pangkat']) && !empty($existing->tmt_pangkat)) {
                        $row['tmt_pangkat'] = $existing->tmt_pangkat;
                    }
                    if (isset($cols['created_at'])) $row['created_at'] = now();
                    if (isset($cols['updated_at'])) $row['updated_at'] = now();
                    DB::table('gtk_kepangkatan')->insert($row);
                    $archived++;
                }
            }

            $newTmt = $payload['tmt_pangkat'] ?? $existing->tmt_pangkat ?? null;
            $existsNew = DB::table('gtk_kepangkatan')
                ->where('gtk_id', $existing->id)
                ->whereRaw('LOWER(TRIM(pangkat_golongan)) = ?', [strtolower($newPangkat)])
                ->when($newTmt && isset($cols['tmt_pangkat']), fn ($q) => $q->where('tmt_pangkat', $newTmt))
                ->exists();
            if (!$existsNew) {
                $row = ['gtk_id' => $existing->id, 'pangkat_golongan' => $newPangkat];
                if (isset($cols['tmt_pangkat']) && $newTmt) $row['tmt_pangkat'] = $newTmt;
                if (isset($cols['nomor_sk']) && !empty($payload['sk_pengangkatan'])) $row['nomor_sk'] = $payload['sk_pengangkatan'];
                if (isset($cols['created_at'])) $row['created_at'] = now();
                if (isset($cols['updated_at'])) $row['updated_at'] = now();
                DB::table('gtk_kepangkatan')->insert($row);
                $archived++;
            }
        }

        $newTmtKgb = trim((string) ($payload['tmt_kgb'] ?? ''));
        if ($newTmtKgb !== '' && Schema::hasTable('gtk_gaji_berkala')) {
            $cols = array_flip(Schema::getColumnListing('gtk_gaji_berkala'));
            $existsKgb = DB::table('gtk_gaji_berkala')
                ->where('gtk_id', $existing->id)
                ->where('tmt_kgb', $newTmtKgb)
                ->exists();
            if (!$existsKgb) {
                $row = ['gtk_id' => $existing->id, 'tmt_kgb' => $newTmtKgb];
                if (isset($cols['pangkat_golongan']) && ($newPangkat ?: $oldPangkat)) {
                    $row['pangkat_golongan'] = $newPangkat ?: $oldPangkat;
                }
                if (isset($cols['created_at'])) $row['created_at'] = now();
                if (isset($cols['updated_at'])) $row['updated_at'] = now();
                DB::table('gtk_gaji_berkala')->insert($row);
                $archived++;
            }
        }

        return $archived;
    }

    /**
     * Non-destructive smart upsert for GTK history tables (Kepangkatan, Gaji Berkala, etc.).
     * Never deletes existing historical entries; updates matching entries and appends new ones.
     */
    private function upsertHistoryRows(string $tableName, int $gtkId, array $rows, array $tableCols): int
    {
        $keyMap = [
            'gtk_kepangkatan' => ['pangkat_golongan', 'tmt_pangkat', 'nomor_sk'],
            'gtk_gaji_berkala' => ['tmt_kgb', 'nomor_sk', 'pangkat_golongan'],
            'gtk_pendidikan' => ['jenjang_pendidikan', 'tahun_lulus', 'satuan_pendidikan'],
            'gtk_sertifikasi' => ['nomor_sertifikat', 'tahun_sertifikasi'],
            'gtk_diklat' => ['nama_diklat', 'tahun'],
            'gtk_riwayat_karir' => ['tmt_kerja', 'no_sk_kerja', 'tempat_kerja'],
            'gtk_jabatan_struktural' => ['jabatan', 'tmt_jabatan'],
            'gtk_jabatan_fungsional' => ['jabatan_fungsional', 'tmt_jabatan'],
        ];

        $matchKeys = $keyMap[$tableName] ?? [];
        $affected = 0;

        foreach ($rows as $entry) {
            $q = DB::table($tableName)->where('gtk_id', $gtkId);
            $criteriaUsed = 0;

            foreach ($matchKeys as $keyCol) {
                if (isset($tableCols[$keyCol]) && isset($entry[$keyCol]) && trim((string) $entry[$keyCol]) !== '') {
                    $q->whereRaw("LOWER(TRIM(COALESCE({$keyCol}, ''))) = ?", [strtolower(trim((string) $entry[$keyCol]))]);
                    $criteriaUsed++;
                }
            }

            if ($criteriaUsed === 0) {
                foreach ($entry as $k => $v) {
                    if ($k === 'gtk_id' || $v === null || trim((string) $v) === '') continue;
                    $q->where($k, $v);
                    $criteriaUsed++;
                    if ($criteriaUsed >= 2) break;
                }
            }

            $existing = $criteriaUsed > 0 ? $q->first() : null;
            if ($existing) {
                $updates = [];
                foreach ($entry as $k => $v) {
                    if ($k === 'gtk_id') continue;
                    if ($v !== null && trim((string) $v) !== '' && (string) ($existing->{$k} ?? '') !== (string) $v) {
                        $updates[$k] = $v;
                    }
                }
                if (!empty($updates)) {
                    if (isset($tableCols['updated_at'])) $updates['updated_at'] = now();
                    DB::table($tableName)->where('id', $existing->id)->update($updates);
                    $affected++;
                }
            } else {
                if (isset($tableCols['created_at'])) $entry['created_at'] = now();
                if (isset($tableCols['updated_at'])) $entry['updated_at'] = now();
                DB::table($tableName)->insert($entry);
                $affected++;
            }
        }

        return $affected;
    }
}
