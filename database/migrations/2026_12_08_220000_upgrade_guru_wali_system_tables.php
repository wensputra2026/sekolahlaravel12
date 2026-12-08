<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('guru_wali_sk')) {
            Schema::create('guru_wali_sk', function (Blueprint $table) {
                $table->id();
                $table->string('nomor_sk', 120);
                $table->date('tanggal_sk');
                $table->unsignedBigInteger('school_year_id')->nullable()->index();
                $table->string('tahun_pelajaran', 30)->index();
                $table->string('periode_type', 20)->default('tahunan'); // tahunan | semester
                $table->string('judul', 255);
                $table->string('file_sk_path', 255)->nullable();
                $table->unsignedTinyInteger('ekuivalensi_jtm')->default(2);
                $table->text('catatan')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('master_program_prioritas')) {
            Schema::create('master_program_prioritas', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 40)->unique();
                $table->string('nama_program', 160);
                $table->string('kategori', 80);
                $table->text('deskripsi')->nullable();
                $table->text('indikator_capaian')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('urutan')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('guru_wali_penugasan')) {
            Schema::create('guru_wali_penugasan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('gtk_id')->index();
                $table->unsignedBigInteger('siswa_id')->index();
                $table->string('student_key', 64)->index();
                $table->unsignedBigInteger('school_year_id')->nullable()->index();
                $table->string('tahun_pelajaran', 30)->index();
                $table->string('semester', 20)->nullable();
                $table->string('periode_type', 20)->default('tahunan'); // tahunan | semester
                $table->unsignedBigInteger('sk_id')->nullable()->index();
                $table->string('status', 20)->default('aktif')->index(); // aktif | selesai | diganti | lulus
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->string('sumber', 40)->default('manual'); // manual | dapodik_excel | bdc_sync | warisan_berkelanjutan | legacy_snapshot
                $table->text('alasan_perubahan')->nullable();
                $table->unsignedBigInteger('assigned_by')->nullable();
                $table->timestamps();

                $table->index(['gtk_id', 'status'], 'gw_penugasan_gtk_status_idx');
                $table->index(['siswa_id', 'status'], 'gw_penugasan_siswa_status_idx');
                $table->index(['student_key', 'tahun_pelajaran'], 'gw_penugasan_key_ta_idx');
                $table->index(['school_year_id', 'status'], 'gw_penugasan_sy_status_idx');
            });
        }

        if (!Schema::hasTable('catatan_pendampingan')) {
            Schema::create('catatan_pendampingan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('guru_wali_id')->nullable()->index();
                $table->unsignedBigInteger('siswa_id')->index();
                $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->index();
                $table->date('tanggal');
                $table->string('topik', 200);
                $table->text('permasalahan')->nullable();
                $table->text('solusi_tindakan')->nullable();
                $table->text('catatan')->nullable();
                $table->unsignedBigInteger('penugasan_id')->nullable()->index();
                $table->string('student_key', 64)->nullable()->index();
                $table->unsignedTinyInteger('tugas_ke')->default(1)->index();
                $table->string('kategori_bidang', 50)->default('akademik');
                $table->unsignedBigInteger('program_prioritas_id')->nullable()->index();
                $table->string('metode', 40)->default('tatap_muka');
                $table->text('rencana_tindak_lanjut')->nullable();
                $table->date('target_tanggal_tindak_lanjut')->nullable();
                $table->string('status_tindak_lanjut', 20)->default('selesai');
                $table->boolean('visibilitas_siswa')->default(true);
                $table->string('lampiran_path', 255)->nullable();
                $table->timestamp('archived_at')->nullable()->index();
                $table->unsignedBigInteger('archived_by')->nullable();
                $table->string('alasan_arsip', 255)->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('catatan_pendampingan', function (Blueprint $table) {
                if (!Schema::hasColumn('catatan_pendampingan', 'penugasan_id')) {
                    $table->unsignedBigInteger('penugasan_id')->nullable()->index()->after('tahun_ajaran_id');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'student_key')) {
                    $table->string('student_key', 64)->nullable()->index()->after('penugasan_id');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'tugas_ke')) {
                    $table->unsignedTinyInteger('tugas_ke')->default(1)->index()->after('topik');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'kategori_bidang')) {
                    $table->string('kategori_bidang', 50)->default('akademik')->after('tugas_ke');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'program_prioritas_id')) {
                    $table->unsignedBigInteger('program_prioritas_id')->nullable()->index()->after('kategori_bidang');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'metode')) {
                    $table->string('metode', 40)->default('tatap_muka')->after('program_prioritas_id');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'rencana_tindak_lanjut')) {
                    $table->text('rencana_tindak_lanjut')->nullable()->after('solusi_tindakan');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'target_tanggal_tindak_lanjut')) {
                    $table->date('target_tanggal_tindak_lanjut')->nullable()->after('rencana_tindak_lanjut');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'status_tindak_lanjut')) {
                    $table->string('status_tindak_lanjut', 20)->default('selesai')->after('target_tanggal_tindak_lanjut');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'visibilitas_siswa')) {
                    $table->boolean('visibilitas_siswa')->default(true)->after('status_tindak_lanjut');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'lampiran_path')) {
                    $table->string('lampiran_path', 255)->nullable()->after('catatan');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'archived_at')) {
                    $table->timestamp('archived_at')->nullable()->index()->after('lampiran_path');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'archived_by')) {
                    $table->unsignedBigInteger('archived_by')->nullable()->after('archived_at');
                }
                if (!Schema::hasColumn('catatan_pendampingan', 'alasan_arsip')) {
                    $table->string('alasan_arsip', 255)->nullable()->after('archived_by');
                }
            });

            if (!Schema::hasIndex('catatan_pendampingan', 'catatan_pendampingan_siswa_id_index')) {
                Schema::table('catatan_pendampingan', fn (Blueprint $t) => $t->index('siswa_id'));
            }
            if (!Schema::hasIndex('catatan_pendampingan', 'catatan_pendampingan_tahun_ajaran_id_index')) {
                Schema::table('catatan_pendampingan', fn (Blueprint $t) => $t->index('tahun_ajaran_id'));
            }
        }

        if (!Schema::hasTable('guru_wali_rencana')) {
            Schema::create('guru_wali_rencana', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('gtk_id')->index();
                $table->unsignedBigInteger('school_year_id')->nullable()->index();
                $table->string('tahun_pelajaran', 30)->index();
                $table->string('periode_type', 20)->default('tahunan');
                $table->string('judul', 200);
                $table->text('target_akademik')->nullable();
                $table->text('target_karakter')->nullable();
                $table->text('target_prioritas_nasional')->nullable();
                $table->text('jadwal_pertemuan_berkala')->nullable();
                $table->string('status', 20)->default('draft'); // draft | disetujui | berjalan
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('guru_wali_kolaborasi')) {
            Schema::create('guru_wali_kolaborasi', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('penugasan_id')->nullable()->index();
                $table->unsignedBigInteger('catatan_id')->nullable()->index();
                $table->unsignedBigInteger('guru_wali_id')->index();
                $table->unsignedBigInteger('siswa_id')->index();
                $table->string('student_key', 64)->nullable()->index();
                $table->unsignedBigInteger('school_year_id')->nullable()->index();
                $table->string('pihak_tujuan', 30)->index(); // wali_kelas | guru_mapel | guru_bk | kepala_sekolah | kesiswaan
                $table->unsignedBigInteger('target_gtk_id')->nullable()->index();
                $table->string('topik', 200);
                $table->text('ringkasan_koordinasi');
                $table->string('status_rujukan', 20)->default('terkirim')->index(); // terkirim | diproses | selesai
                $table->text('catatan_balasan')->nullable();
                $table->unsignedBigInteger('ditindaklanjuti_oleh')->nullable();
                $table->timestamp('ditindaklanjuti_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('guru_wali_komunikasi_ortu')) {
            Schema::create('guru_wali_komunikasi_ortu', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('penugasan_id')->nullable()->index();
                $table->unsignedBigInteger('guru_wali_id')->index();
                $table->unsignedBigInteger('siswa_id')->index();
                $table->string('student_key', 64)->nullable()->index();
                $table->unsignedBigInteger('school_year_id')->nullable()->index();
                $table->date('tanggal');
                $table->string('kanal', 30)->default('whatsapp'); // whatsapp | telepon | tatap_muka_sekolah | home_visit | surat
                $table->string('nama_orang_tua_wali', 150)->nullable();
                $table->string('hubungan', 60)->nullable();
                $table->text('ringkasan_pembicaraan');
                $table->text('kesepakatan_bersama')->nullable();
                $table->string('lampiran_path', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('guru_wali_laporan')) {
            Schema::create('guru_wali_laporan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('gtk_id')->index();
                $table->unsignedBigInteger('school_year_id')->nullable()->index();
                $table->string('tahun_pelajaran', 30)->index();
                $table->string('jenis_laporan', 20)->default('bulanan'); // bulanan | semester | tahunan
                $table->unsignedTinyInteger('bulan')->nullable();
                $table->text('ringkasan_capaian')->nullable();
                $table->text('kendala_umum')->nullable();
                $table->text('rekomendasi')->nullable();
                $table->string('status', 30)->default('draft'); // draft | dikirim | divalidasi_kepsek
                $table->timestamp('submitted_at')->nullable();
                $table->unsignedBigInteger('validated_by')->nullable();
                $table->timestamp('validated_at')->nullable();
                $table->text('catatan_kepsek')->nullable();
                $table->timestamps();
            });
        }

        // Safely index `siswa` columns used heavily by Guru Wali
        if (Schema::hasTable('siswa')) {
            Schema::table('siswa', function (Blueprint $table) {
                if (Schema::hasColumn('siswa', 'guru_wali_id') && !Schema::hasIndex('siswa', 'siswa_guru_wali_id_idx')) {
                    $table->index('guru_wali_id', 'siswa_guru_wali_id_idx');
                }
                if (Schema::hasColumn('siswa', 'school_year_id') && !Schema::hasIndex('siswa', 'siswa_school_year_id_idx')) {
                    $table->index('school_year_id', 'siswa_school_year_id_idx');
                }
            });

            if (Schema::hasColumn('siswa', 'nisn') && !Schema::hasIndex('siswa', 'siswa_nisn_idx')) {
                if (DB::getDriverName() === 'mysql') {
                    DB::statement('ALTER TABLE `siswa` ADD INDEX `siswa_nisn_idx` (`nisn`(32))');
                } else {
                    Schema::table('siswa', function (Blueprint $table) {
                        $table->index('nisn', 'siswa_nisn_idx');
                    });
                }
            }
        }

        $this->seedDefaultPrograms();
        $this->seedDefaultSettings();
        $this->backfillLegacyAssignments();
    }

    private function seedDefaultPrograms(): void
    {
        if (!Schema::hasTable('master_program_prioritas')) {
            return;
        }

        $programs = [
            ['kode' => '7_KEBIASAAN', 'nama_program' => '7 Kebiasaan Anak Indonesia Hebat', 'kategori' => 'Karakter & Pembiasaan', 'deskripsi' => 'Bangun pagi, beribadah, berolahraga, makan sehat & bergizi, gemar belajar, bermasyarakat, dan tidur cepat.', 'indikator_capaian' => 'Jurnal kebiasaan harian siswa dan konfirmasi orang tua.', 'urutan' => 1],
            ['kode' => 'ANTI_KEKERASAN', 'nama_program' => 'Pencegahan 3 Dosa Besar Pendidikan', 'kategori' => 'Anti-Perundungan & Perlindungan', 'deskripsi' => 'Pencegahan perundungan (bullying), kekerasan seksual, dan intoleransi di lingkungan sekolah.', 'indikator_capaian' => 'Tidak ada pelanggaran kekerasan & ruang aman bimbingan aktif.', 'urutan' => 2],
            ['kode' => 'LITERASI_NUMERASI', 'nama_program' => 'Penguatan Literasi & Numerasi', 'kategori' => 'Akademik & Rapor Pendidikan', 'deskripsi' => 'Pendampingan kebiasaan membaca, pemahaman teks, dan pemecahan masalah numerasi.', 'indikator_capaian' => 'Peningkatan keterlibatan membaca & capaian asesmen formatif.', 'urutan' => 3],
            ['kode' => 'SEKOLAH_SEHAT', 'nama_program' => 'Gerakan Sekolah Sehat & Gizi Remaja', 'kategori' => 'Kesehatan Fisik & Mental', 'deskripsi' => 'Pemantauan kesehatan, kebersihan diri, konsumsi gizi seimbang, dan kesehatan mental peserta didik.', 'indikator_capaian' => 'Partisipasi kegiatan kebugaran & skrining kesehatan siswa.', 'urutan' => 4],
            ['kode' => 'ADIWIYATA', 'nama_program' => 'Peduli & Berbudaya Lingkungan (Adiwiyata)', 'kategori' => 'Lingkungan & Kebersihan', 'deskripsi' => 'Pengurangan sampah plastik, pemilahan sampah, dan perawatan ruang belajar hijau.', 'indikator_capaian' => 'Keterlibatan siswa dalam aksi peduli lingkungan sekolah.', 'urutan' => 5],
            ['kode' => 'MODERASI_KEBINEKAAN', 'nama_program' => 'Moderasi Beragama, Kebinekaan, & Pancasila', 'kategori' => 'Sosial & Kewargaan', 'deskripsi' => 'Penguatan toleransi lintas latar belakang, gotong royong, dan Projek Penguatan Profil Pelajar Pancasila.', 'indikator_capaian' => 'Sikap inklusif, kolaborasi antar siswa, dan keaktifan kokurikuler.', 'urutan' => 6],
            ['kode' => 'ANTI_NAPZA_JUDOL', 'nama_program' => 'Pencegahan NAPZA, Rokok, & Judi Online', 'kategori' => 'Disiplin & Keamanan Digital', 'deskripsi' => 'Edukasi bahaya narkoba, rokok/vape, judi online, pinjaman online ilegal, dan literasi digital sehat.', 'indikator_capaian' => 'Kesadaran digital aman dan bebas kasus penyalahgunaan.', 'urutan' => 7],
            ['kode' => 'KARIER_STUDI', 'nama_program' => 'Perencanaan Studi Lanjut & Kesiapan Karier', 'kategori' => 'Minat Bakat & Masa Depan', 'deskripsi' => 'Pemetaan minat jurusan, SNBP/SNBT, vokasi, beasiswa, dan kesiapan dunia kerja sejak kelas X–XII.', 'indikator_capaian' => 'Peta rencana studi lanjut / karier terdokumentasi per semester.', 'urutan' => 8],
        ];

        $now = now();
        foreach ($programs as $p) {
            DB::table('master_program_prioritas')->updateOrInsert(
                ['kode' => $p['kode']],
                array_merge($p, ['is_active' => true, 'created_at' => $now, 'updated_at' => $now])
            );
        }
    }

    private function seedDefaultSettings(): void
    {
        if (!Schema::hasTable('settings') || !Schema::hasColumn('settings', 'setting_key')) {
            return;
        }

        $defaults = [
            'guru_wali_assignment_mode' => 'tahunan',
            'guru_wali_default_jtm' => '2',
            'guru_wali_early_warning_alpha' => '3',
            'guru_wali_early_warning_terlambat' => '5',
        ];

        foreach ($defaults as $key => $val) {
            $exists = DB::table('settings')->where('setting_key', $key)->exists();
            if (!$exists) {
                $payload = ['setting_key' => $key, 'value' => $val];
                if (Schema::hasColumn('settings', 'updated_at')) {
                    $payload['updated_at'] = now();
                }
                DB::table('settings')->insert($payload);
            }
        }
    }

    private function backfillLegacyAssignments(): void
    {
        if (!Schema::hasTable('siswa') || !Schema::hasColumn('siswa', 'guru_wali_id') || !Schema::hasTable('guru_wali_penugasan')) {
            return;
        }

        $years = Schema::hasTable('school_years')
            ? DB::table('school_years')->get()->keyBy('id')
            : collect();
        $activeYear = $years->firstWhere('status', 'Active') ?? $years->sortByDesc('id')->first();

        $rows = DB::table('siswa')
            ->whereNotNull('guru_wali_id')
            ->get(['id', 'nisn', 'nipd', 'guru_wali_id', 'school_year_id', 'status']);

        $now = now();
        foreach ($rows as $row) {
            $sy = $row->school_year_id ? $years->get($row->school_year_id) : $activeYear;
            $tahunPelajaran = $sy->year ?? '2026/2027';
            $semester = $sy->semester ?? 'Ganjil';
            $nisn = trim((string) ($row->nisn ?? ''));
            $nipd = trim((string) ($row->nipd ?? ''));
            $studentKey = $nisn !== '' ? 'NISN:' . $nisn : ($nipd !== '' ? 'NIPD:' . $nipd : 'ROW:' . $row->id);

            $lowerStatus = strtolower(trim((string) ($row->status ?? 'aktif')));
            $isActiveRow = $lowerStatus === 'aktif' && ($activeYear && (int) $row->school_year_id === (int) $activeYear->id);
            $assignStatus = $lowerStatus === 'lulus' ? 'lulus' : ($isActiveRow ? 'aktif' : 'selesai');

            $alreadyExists = DB::table('guru_wali_penugasan')
                ->where('siswa_id', $row->id)
                ->where('gtk_id', $row->guru_wali_id)
                ->where('sumber', 'legacy_snapshot')
                ->exists();

            if (!$alreadyExists) {
                DB::table('guru_wali_penugasan')->insert([
                    'gtk_id' => (int) $row->guru_wali_id,
                    'siswa_id' => (int) $row->id,
                    'student_key' => $studentKey,
                    'school_year_id' => $row->school_year_id,
                    'tahun_pelajaran' => $tahunPelajaran,
                    'semester' => $semester,
                    'periode_type' => 'tahunan',
                    'sk_id' => null,
                    'status' => $assignStatus,
                    'tanggal_mulai' => $now->toDateString(),
                    'tanggal_selesai' => $assignStatus === 'aktif' ? null : $now->toDateString(),
                    'sumber' => 'legacy_snapshot',
                    'alasan_perubahan' => 'Snapshot otomatis data Guru Wali yang sudah ada sebelum upgrade modul',
                    'assigned_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Backfill student_key & default metadata for any existing catatan_pendampingan rows
        if (Schema::hasTable('catatan_pendampingan')) {
            $notes = DB::table('catatan_pendampingan')->whereNull('student_key')->get(['id', 'siswa_id']);
            foreach ($notes as $n) {
                $st = DB::table('siswa')->where('id', $n->siswa_id)->first(['id', 'nisn', 'nipd']);
                if ($st) {
                    $nisn = trim((string) ($st->nisn ?? ''));
                    $nipd = trim((string) ($st->nipd ?? ''));
                    $sKey = $nisn !== '' ? 'NISN:' . $nisn : ($nipd !== '' ? 'NIPD:' . $nipd : 'ROW:' . $st->id);
                    DB::table('catatan_pendampingan')->where('id', $n->id)->update(['student_key' => $sKey]);
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive policy: do not drop existing core data tables on rollback.
        Schema::dropIfExists('guru_wali_laporan');
        Schema::dropIfExists('guru_wali_komunikasi_ortu');
        Schema::dropIfExists('guru_wali_kolaborasi');
        Schema::dropIfExists('guru_wali_rencana');
        Schema::dropIfExists('guru_wali_penugasan');
        Schema::dropIfExists('master_program_prioritas');
        Schema::dropIfExists('guru_wali_sk');
    }
};
