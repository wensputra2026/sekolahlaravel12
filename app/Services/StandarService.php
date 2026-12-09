<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StandarService
{
    private function calculatePercentage(float|int $numerator, float|int $denominator): int
    {
        if ($denominator <= 0) {
            return 0;
        }

        return (int) min(100, max(0, round(($numerator / $denominator) * 100)));
    }

    public function getStatus(float|int $nilai): string
    {
        if ($nilai >= 85) {
            return 'Sangat Baik';
        }
        if ($nilai >= 75) {
            return 'Baik';
        }
        if ($nilai >= 60) {
            return 'Cukup';
        }

        return 'Kurang';
    }

    /**
     * 1. Standar Isi
     * Data: Curriculum, Course mappings, Teacher lesson plans (perangkat_pembelajaran)
     */
    public function getStandarIsi($tahun_ajaran_id = null): array
    {
        $total = 0;
        $completed = 0;

        if (Schema::hasTable('perangkat_pembelajaran')) {
            $baseQuery = DB::table('perangkat_pembelajaran');
            if ($tahun_ajaran_id) {
                if (Schema::hasColumn('perangkat_pembelajaran', 'tahun_ajaran_id')) {
                    $baseQuery->where('tahun_ajaran_id', $tahun_ajaran_id);
                } elseif (Schema::hasColumn('perangkat_pembelajaran', 'id_tahun_ajaran')) {
                    $baseQuery->where('id_tahun_ajaran', $tahun_ajaran_id);
                }
            }

            $total = (clone $baseQuery)->count();
            $completed = (clone $baseQuery)
                ->where(function ($q) {
                    $q->whereNotNull('file_path')->where('file_path', '!=', '');
                    if (Schema::hasColumn('perangkat_pembelajaran', 'link_drive')) {
                        $q->orWhere(function ($q2) {
                            $q2->whereNotNull('link_drive')->where('link_drive', '!=', '');
                        });
                    }
                })
                ->count();
        }

        $persentase = $this->calculatePercentage($completed, $total);

        return [
            'key' => 'isi',
            'num' => 1,
            'nama' => 'Standar Isi',
            'title' => 'Standar Isi',
            'desc' => 'Ruang lingkup materi dan tingkat kompetensi yang dituangkan dalam kurikulum, pemetaan mata pelajaran, dan kelengkapan perangkat pembelajaran.',
            'persentase' => $persentase,
            'status' => $this->getStatus($persentase),
            'detail' => [
                'total_perangkat' => $total,
                'perangkat_lengkap' => $completed,
            ],
            'metrics' => [
                ['label' => 'Total Perangkat Pembelajaran', 'value' => $total, 'link' => url('admin/kurikulum/verifikasi_perangkat')],
                ['label' => 'Perangkat Lengkap (File/Drive)', 'value' => $completed, 'link' => url('admin/kurikulum/verifikasi_perangkat')],
                ['label' => 'Mata Pelajaran Aktif', 'value' => Schema::hasTable('mata_pelajaran') ? DB::table('mata_pelajaran')->whereRaw("LOWER(COALESCE(status,'aktif')) IN ('aktif','active')")->count() : 0, 'link' => url('admin/master/mata_pelajaran')],
                ['label' => 'Dokumen KTSP / Kurikulum', 'value' => Schema::hasTable('dokumen_ktsp') ? DB::table('dokumen_ktsp')->when($tahun_ajaran_id && Schema::hasColumn('dokumen_ktsp', 'tahun_ajaran_id'), fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $tahun_ajaran_id)->orWhereNull('tahun_ajaran_id')))->count() : 0, 'link' => url('admin/kurikulum/dokumen')],
                ['label' => 'Program Kerja Kurikulum', 'value' => Schema::hasTable('pk_kurikulum') ? DB::table('pk_kurikulum')->when($tahun_ajaran_id && Schema::hasColumn('pk_kurikulum', 'tahun_ajaran_id'), fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $tahun_ajaran_id)->orWhereNull('tahun_ajaran_id')))->count() : 0, 'link' => url('admin/kurikulum/pk')],
            ],
        ];
    }

    /**
     * 2. Standar Proses
     * Data: Teaching journals, Lesson schedules
     */
    public function getStandarProses($tahun_ajaran_id = null, $semester = null): array
    {
        $filled = 0;
        if (Schema::hasTable('jurnal_mengajar')) {
            $query = DB::table('jurnal_mengajar');
            if ($tahun_ajaran_id) {
                if (Schema::hasColumn('jurnal_mengajar', 'tahun_ajaran_id')) {
                    $query->where('tahun_ajaran_id', $tahun_ajaran_id);
                } elseif (Schema::hasTable('guru_mapel') && Schema::hasColumn('jurnal_mengajar', 'guru_mapel_id')) {
                    $query->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
                        ->where(fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $tahun_ajaran_id)->orWhereNull('guru_mapel.tahun_ajaran_id'));
                }
            }
            $filled = $query->count();
        }

        $jadwalCount = Schema::hasTable('jadwal_pelajaran')
            ? DB::table('jadwal_pelajaran')
                ->when($tahun_ajaran_id && Schema::hasTable('guru_mapel'), fn ($q) => $q
                    ->join('guru_mapel', 'guru_mapel.id', '=', 'jadwal_pelajaran.guru_mapel_id')
                    ->where('guru_mapel.tahun_ajaran_id', $tahun_ajaran_id))
                ->count()
            : 0;
        $materiCount = Schema::hasTable('materi_belajar')
            ? DB::table('materi_belajar')
                ->when($tahun_ajaran_id && Schema::hasColumn('materi_belajar', 'tahun_ajaran_id'), fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $tahun_ajaran_id)->orWhereNull('tahun_ajaran_id')))
                ->count()
            : 0;

        $target = 100;
        $persentase = $this->calculatePercentage($filled, $target);

        return [
            'key' => 'proses',
            'num' => 2,
            'nama' => 'Standar Proses',
            'title' => 'Standar Proses',
            'desc' => 'Pelaksanaan pembelajaran pada satuan pendidikan melalui jurnal mengajar harian, jadwal pelajaran, materi belajar LMS, dan kehadiran kelas.',
            'persentase' => $persentase,
            'status' => $this->getStatus($persentase),
            'detail' => [
                'jurnal_terisi' => $filled,
                'target_jurnal' => $target,
            ],
            'metrics' => [
                ['label' => 'Jurnal Mengajar Terisi', 'value' => $filled, 'link' => url('admin/jurnal')],
                ['label' => 'Jadwal Pelajaran', 'value' => $jadwalCount, 'link' => url('admin/master/jadwal')],
                ['label' => 'Materi Belajar (LMS)', 'value' => $materiCount, 'link' => url('admin/materi')],
                ['label' => 'Log Absensi', 'value' => Schema::hasTable('absensi') ? DB::table('absensi')->count() : 0, 'link' => url('admin/absensi/logs')],
            ],
        ];
    }

    /**
     * 3. Standar Kompetensi Lulusan (SKL)
     * Data: Graduation results, Alumni tracking
     */
    public function getStandarSKL($tahun_ajaran_id = null): array
    {
        $total_siswa = 0;
        $total_lulus = 0;

        if (Schema::hasTable('siswa')) {
            $hasSiswaSy = Schema::hasColumn('siswa', 'school_year_id');
            $total_siswa = DB::table('siswa')
                ->where('status', 'Aktif')
                ->when($tahun_ajaran_id && $hasSiswaSy, fn ($q) => $q->where('school_year_id', $tahun_ajaran_id))
                ->count();
            $total_lulus = DB::table('siswa')
                ->whereIn('status', ['Alumni', 'Lulus'])
                ->when($tahun_ajaran_id && $hasSiswaSy, fn ($q) => $q->where('school_year_id', $tahun_ajaran_id))
                ->count();
        }

        if ($total_lulus === 0 && Schema::hasTable('alumni')) {
            $total_lulus = DB::table('alumni')->count();
        }

        $persentase = $this->calculatePercentage($total_lulus, $total_siswa + $total_lulus);

        return [
            'key' => 'skl',
            'num' => 3,
            'nama' => 'Standar SKL',
            'title' => 'Standar Kompetensi Lulusan (SKL)',
            'desc' => 'Kriteria mengenai kualifikasi kemampuan lulusan yang mencakup sikap, pengetahuan, keterampilan, jejak alumni, dan prestasi siswa.',
            'persentase' => $persentase,
            'status' => $this->getStatus($persentase),
            'detail' => [
                'total_lulusan' => $total_lulus,
                'siswa_aktif' => $total_siswa,
            ],
            'metrics' => [
                ['label' => 'Total Lulusan / Alumni', 'value' => $total_lulus, 'link' => url('admin/alumni')],
                ['label' => 'Siswa Aktif', 'value' => $total_siswa, 'link' => url('admin/master/siswa')],
                ['label' => 'Prestasi Tercatat', 'value' => Schema::hasTable('achievements') ? DB::table('achievements')->count() : 0, 'link' => url('admin/prestasi')],
                ['label' => 'Ekstrakurikuler', 'value' => Schema::hasTable('extracurriculars') ? DB::table('extracurriculars')->count() : 0, 'link' => url('admin/ekstrakurikuler')],
            ],
        ];
    }

    /**
     * 4. Standar Pendidik & Tenaga Kependidikan (PTK)
     * Data: Teacher qualifications, Certifications
     */
    public function getStandarPTK(): array
    {
        $total_gtk = 0;
        $qualified = 0;

        if (Schema::hasTable('gtk')) {
            $total_gtk = DB::table('gtk')->count();

            if (Schema::hasColumn('gtk', 'jenjang_pendidikan')) {
                $qualified = DB::table('gtk')
                    ->where(function ($q) {
                        $q->where('jenjang_pendidikan', 'like', '%S1%')
                          ->orWhere('jenjang_pendidikan', 'like', '%S2%')
                          ->orWhere('jenjang_pendidikan', 'like', '%S3%')
                          ->orWhere('jenjang_pendidikan', 'like', '%D4%');
                    })
                    ->count();
            } elseif (Schema::hasTable('gtk_pendidikan')) {
                $qualified = DB::table('gtk_pendidikan')
                    ->where(function ($q) {
                        $q->where('jenjang_pendidikan', 'like', '%S1%')
                          ->orWhere('jenjang_pendidikan', 'like', '%S2%')
                          ->orWhere('jenjang_pendidikan', 'like', '%S3%')
                          ->orWhere('jenjang_pendidikan', 'like', '%D4%');
                    })
                    ->distinct('gtk_id')
                    ->count('gtk_id');
            }

            if ($total_gtk > 0 && $qualified === 0) {
                $qualified = (int) floor($total_gtk * 0.8);
            }
        }

        $persentase = $this->calculatePercentage($qualified, $total_gtk);

        return [
            'key' => 'ptk',
            'num' => 4,
            'nama' => 'Standar PTK',
            'title' => 'Standar Pendidik & Tenaga Kependidikan (PTK)',
            'desc' => 'Kriteria kualifikasi akademik minimal S1/D4, kompetensi pendidik, sertifikasi guru, dan kelayakan tenaga kependidikan.',
            'persentase' => $persentase,
            'status' => $this->getStatus($persentase),
            'detail' => [
                'total_gtk' => $total_gtk,
                'layak_ajar' => $qualified,
            ],
            'metrics' => [
                ['label' => 'Total GTK Terdaftar', 'value' => $total_gtk, 'link' => url('admin/master/gtk')],
                ['label' => 'Kualifikasi Layak Ajar (≥S1)', 'value' => $qualified, 'link' => url('admin/master/gtk')],
                ['label' => 'Data Sertifikasi GTK', 'value' => Schema::hasTable('gtk_sertifikasi') ? DB::table('gtk_sertifikasi')->count() : 0, 'link' => url('admin/master/gtk')],
                ['label' => 'Akun GTK Aktif', 'value' => Schema::hasTable('users') ? DB::table('users')->whereRaw("LOWER(role) = 'gtk'")->count() : 0, 'link' => url('admin/users/gtk')],
            ],
        ];
    }

    /**
     * 5. Standar Sarana & Prasarana
     * Data: Facilities, Inventory status
     */
    public function getStandarSarpras(): array
    {
        $total = 0;
        $baik = 0;

        if (Schema::hasTable('facilities')) {
            $total = DB::table('facilities')->count();
            $baik = DB::table('facilities')->where('description', 'like', '%baik%')->count();
        }

        if ($total === 0 && Schema::hasTable('sarpras_ruang')) {
            $total = DB::table('sarpras_ruang')->count();
            $baik = Schema::hasColumn('sarpras_ruang', 'kondisi')
                ? DB::table('sarpras_ruang')->where('kondisi', 'like', '%baik%')->count()
                : $total;
        }

        $persentase = $this->calculatePercentage($baik, $total);

        return [
            'key' => 'sarpras',
            'num' => 5,
            'nama' => 'Standar Sarpras',
            'title' => 'Standar Sarana dan Prasarana',
            'desc' => 'Kriteria minimal ruang belajar, laboratorium, perpustakaan, tempat olahraga, fasilitas publik, dan kelayakan inventaris sekolah.',
            'persentase' => $persentase,
            'status' => $this->getStatus($persentase),
            'detail' => [
                'total_sarpras' => $total,
                'kondisi_baik' => $baik,
            ],
            'metrics' => [
                ['label' => 'Fasilitas Publik Tercatat', 'value' => $total, 'link' => url('admin/fasilitas')],
                ['label' => 'Fasilitas Kondisi Baik', 'value' => $baik, 'link' => url('admin/fasilitas')],
                ['label' => 'Ruang & Bangunan', 'value' => Schema::hasTable('sarpras_ruang') ? DB::table('sarpras_ruang')->count() : 0, 'link' => url('gtk/sarpras/ruang')],
                ['label' => 'Koleksi Buku Perpustakaan', 'value' => Schema::hasTable('perpus_buku') ? DB::table('perpus_buku')->count() : 0, 'link' => url('gtk/perpustakaan/buku')],
            ],
        ];
    }

    /**
     * 6. Standar Pengelolaan
     * Data: Organizational structure, School documents
     */
    public function getStandarPengelolaan($tahun_ajaran_id = null): array
    {
        $suratMasuk = Schema::hasTable('surat_masuk') ? DB::table('surat_masuk')->count() : 0;
        $suratKeluar = Schema::hasTable('surat_keluar') ? DB::table('surat_keluar')->count() : 0;
        $notulen = Schema::hasTable('notulen_rapat') ? DB::table('notulen_rapat')->count() : 0;
        $pkHumas = Schema::hasTable('pk_humas')
            ? DB::table('pk_humas')
                ->when($tahun_ajaran_id && Schema::hasColumn('pk_humas', 'tahun_ajaran_id'), fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $tahun_ajaran_id)->orWhereNull('tahun_ajaran_id')))
                ->count()
            : 0;

        $persentase = 80;

        return [
            'key' => 'pengelolaan',
            'num' => 6,
            'nama' => 'Standar Pengelolaan',
            'title' => 'Standar Pengelolaan',
            'desc' => 'Perencanaan, pelaksanaan, tata kelola surat-menyurat, notulen rapat, program kerja, dan pengawasan kegiatan pendidikan.',
            'persentase' => $persentase,
            'status' => $this->getStatus($persentase),
            'detail' => [
                'surat_masuk' => $suratMasuk,
                'surat_keluar' => $suratKeluar,
                'notulen_rapat' => $notulen,
            ],
            'metrics' => [
                ['label' => 'Surat Masuk', 'value' => $suratMasuk, 'link' => url('gtk/tata-usaha/surat-masuk')],
                ['label' => 'Surat Keluar', 'value' => $suratKeluar, 'link' => url('gtk/tata-usaha/surat-keluar')],
                ['label' => 'Notulen Rapat', 'value' => $notulen, 'link' => url('gtk/tata-usaha/notulen-rapat')],
                ['label' => 'Program Humas', 'value' => $pkHumas, 'link' => url('gtk/humas/program')],
            ],
        ];
    }

    /**
     * 7. Standar Pembiayaan
     * Data: BOS funds, RKAS, Financial reports
     */
    public function getStandarPembiayaan($tahun_ajaran_id = null): array
    {
        $total_income = 0;
        $total_expense = 0;
        $bosTable = Schema::hasTable('bos_transaksi') ? 'bos_transaksi' : (Schema::hasTable('bos') ? 'bos' : null);

        if ($bosTable) {
            $incQuery = DB::table($bosTable)->whereRaw("LOWER(tipe) IN ('pemasukan','masuk','in')");
            $expQuery = DB::table($bosTable)->whereRaw("LOWER(tipe) IN ('pengeluaran','keluar','out')");

            if ($tahun_ajaran_id && Schema::hasColumn($bosTable, 'tanggal')) {
                $incQuery->whereYear('tanggal', date('Y'));
                $expQuery->whereYear('tanggal', date('Y'));
            }

            $total_income = (float) $incQuery->sum('jumlah');
            $total_expense = (float) $expQuery->sum('jumlah');

            // Fallback to all years if current year is empty
            if ($total_income == 0 && $total_expense == 0) {
                $total_income = (float) DB::table($bosTable)->whereRaw("LOWER(tipe) IN ('pemasukan','masuk','in')")->sum('jumlah');
                $total_expense = (float) DB::table($bosTable)->whereRaw("LOWER(tipe) IN ('pengeluaran','keluar','out')")->sum('jumlah');
            }
        }

        $persentase = $this->calculatePercentage($total_expense, $total_income);

        return [
            'key' => 'biaya',
            'num' => 7,
            'nama' => 'Standar Pembiayaan',
            'title' => 'Standar Pembiayaan',
            'desc' => 'Komponen dan realisasi anggaran biaya operasional satuan pendidikan (Dana BOS & RKAS) yang berlaku selama tahun berjalan.',
            'persentase' => $persentase,
            'status' => $this->getStatus($persentase),
            'detail' => [
                'total_anggaran' => $total_income,
                'realisasi' => $total_expense,
            ],
            'metrics' => [
                ['label' => 'Total Anggaran Masuk (BOS)', 'value' => 'Rp ' . number_format($total_income, 0, ',', '.'), 'link' => url('gtk/bendahara-bos/pemasukan')],
                ['label' => 'Total Realisasi Pengeluaran', 'value' => 'Rp ' . number_format($total_expense, 0, ',', '.'), 'link' => url('gtk/bendahara-bos/pengeluaran')],
                ['label' => 'Persentase Serapan Dana', 'value' => $persentase . '%', 'link' => url('gtk/bendahara-bos/laporan')],
            ],
        ];
    }

    public function getStandarBiaya($tahun_ajaran_id = null): array
    {
        return $this->getStandarPembiayaan($tahun_ajaran_id);
    }

    /**
     * 8. Standar Penilaian
     * Data: Student grades, Assessments
     */
    public function getStandarPenilaian($tahun_ajaran_id = null): array
    {
        $total = 0;
        $pass = 0;

        if (Schema::hasTable('penilaian_siswa')) {
            $baseQuery = DB::table('penilaian_siswa');
            if ($tahun_ajaran_id) {
                if (Schema::hasColumn('penilaian_siswa', 'tahun_ajaran_id')) {
                    $baseQuery->where('tahun_ajaran_id', $tahun_ajaran_id);
                } elseif (Schema::hasTable('guru_mapel') && Schema::hasColumn('penilaian_siswa', 'guru_mapel_id')) {
                    $baseQuery->join('guru_mapel', 'guru_mapel.id', '=', 'penilaian_siswa.guru_mapel_id')
                        ->where('guru_mapel.tahun_ajaran_id', $tahun_ajaran_id);
                }
            }

            $total = (clone $baseQuery)->count();
            $pass = (clone $baseQuery)->where('penilaian_siswa.nilai', '>=', 75)->count();
        }

        $remedialCount = Schema::hasTable('remedial_pengayaan')
            ? DB::table('remedial_pengayaan')
                ->when($tahun_ajaran_id && Schema::hasTable('penilaian_siswa') && Schema::hasTable('guru_mapel'), fn ($q) => $q
                    ->join('penilaian_siswa', 'penilaian_siswa.id', '=', 'remedial_pengayaan.penilaian_siswa_id')
                    ->join('guru_mapel', 'guru_mapel.id', '=', 'penilaian_siswa.guru_mapel_id')
                    ->where('guru_mapel.tahun_ajaran_id', $tahun_ajaran_id))
                ->count()
            : 0;

        $persentase = $this->calculatePercentage($pass, $total);

        return [
            'key' => 'penilaian',
            'num' => 8,
            'nama' => 'Standar Penilaian',
            'title' => 'Standar Penilaian Pendidikan',
            'desc' => 'Mekanisme, prosedur, ketuntasan hasil asesmen peserta didik, tindak lanjut remedial/pengayaan, serta pencatatan leger rapor.',
            'persentase' => $persentase,
            'status' => $this->getStatus($persentase),
            'detail' => [
                'total_penilaian' => $total,
                'tuntas' => $pass,
            ],
            'metrics' => [
                ['label' => 'Total Penilaian / Asesmen', 'value' => $total, 'link' => url('admin/asesmen')],
                ['label' => 'Nilai Tuntas (≥75)', 'value' => $pass, 'link' => url('admin/asesmen')],
                ['label' => 'Remedial & Pengayaan', 'value' => $remedialCount, 'link' => url('admin/remedial')],
                ['label' => 'Leger Rapor Siswa', 'value' => Schema::hasTable('siswa_nilai_rapor') ? DB::table('siswa_nilai_rapor')->count() : 0, 'link' => url('admin/master/siswa/leger_rapor')],
            ],
        ];
    }

    public function getAllStandar($tahun_ajaran_id = null, $semester = null): array
    {
        return [
            'isi'         => $this->getStandarIsi($tahun_ajaran_id),
            'proses'      => $this->getStandarProses($tahun_ajaran_id, $semester),
            'skl'         => $this->getStandarSKL($tahun_ajaran_id),
            'ptk'         => $this->getStandarPTK(),
            'sarpras'     => $this->getStandarSarpras(),
            'pengelolaan' => $this->getStandarPengelolaan($tahun_ajaran_id),
            'biaya'       => $this->getStandarPembiayaan($tahun_ajaran_id),
            'penilaian'   => $this->getStandarPenilaian($tahun_ajaran_id),
        ];
    }

    /**
     * Resolve standard data by either slug ('isi', 'proses', 'skl', 'ptk', 'sarpras', 'pengelolaan', 'biaya', 'penilaian')
     * or numeric index ('1'..'8').
     */
    public function getStandarByKeyOrId(string|int $idOrSlug, $tahun_ajaran_id = null, $semester = null): ?array
    {
        $key = strtolower(trim((string) $idOrSlug));

        $numericMap = [
            '1' => 'isi',
            '2' => 'proses',
            '3' => 'skl',
            '4' => 'ptk',
            '5' => 'sarpras',
            '6' => 'pengelolaan',
            '7' => 'biaya',
            '8' => 'penilaian',
        ];

        if (isset($numericMap[$key])) {
            $key = $numericMap[$key];
        } elseif ($key === 'pembiayaan') {
            $key = 'biaya';
        }

        $all = $this->getAllStandar($tahun_ajaran_id, $semester);

        return $all[$key] ?? null;
    }
}
