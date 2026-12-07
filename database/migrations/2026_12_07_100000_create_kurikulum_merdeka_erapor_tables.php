<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tujuan_pembelajaran')) {
            Schema::create('tujuan_pembelajaran', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->index();
                $table->unsignedBigInteger('mata_pelajaran_id')->index();
                $table->unsignedBigInteger('gtk_id')->nullable()->index();
                $table->unsignedTinyInteger('tingkat')->default(10); // 10, 11, 12
                $table->string('fase', 5)->default('E'); // E, F
                $table->unsignedTinyInteger('semester')->default(1); // 1, 2
                $table->string('kode_tp', 30)->nullable(); // e.g. TP.1011
                $table->string('erapor_tp_uuid', 64)->nullable()->index();
                $table->string('deskripsi', 100); // Official e-Rapor max 100 chars (LEN(E4)<=100)
                $table->unsignedSmallInteger('urutan')->default(1);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('erapor_templates')) {
            Schema::create('erapor_templates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->index();
                $table->unsignedBigInteger('guru_mapel_id')->nullable()->index();
                $table->unsignedBigInteger('mata_pelajaran_id')->nullable()->index();
                $table->unsignedBigInteger('kelas_id')->nullable()->index();
                $table->string('template_type', 20)->default('nilai'); // 'nilai' | 'tp'
                $table->string('original_filename', 255);
                $table->string('storage_path', 255);
                $table->string('erapor_rombel_uuid', 64)->nullable();
                $table->string('erapor_mapel_code', 40)->nullable();
                $table->string('erapor_title', 255)->nullable();
                $table->unsignedSmallInteger('total_students')->default(0);
                $table->longText('tp_meta_json')->nullable();
                $table->longText('students_meta_json')->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('penilaian_skema')) {
            Schema::create('penilaian_skema', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->index();
                $table->unsignedBigInteger('guru_mapel_id')->index();
                $table->unsignedTinyInteger('kktp')->default(75);
                $table->string('mode_hitung', 20)->default('rata_rata'); // 'rata_rata' | 'pembobotan'
                $table->unsignedTinyInteger('bobot_sumatif')->default(60);
                $table->unsignedTinyInteger('bobot_sts')->default(20);
                $table->unsignedTinyInteger('bobot_sas')->default(20);
                $table->boolean('include_sts')->default(true);
                $table->string('remedial_policy', 20)->default('terbaik'); // 'terbaik' | 'maks_kktp'
                $table->timestamps();

                $table->unique(['tahun_ajaran_id', 'guru_mapel_id'], 'penilaian_skema_ta_gm_unique');
            });
        }

        if (Schema::hasTable('penilaian_siswa')) {
            Schema::table('penilaian_siswa', function (Blueprint $table) {
                if (!Schema::hasColumn('penilaian_siswa', 'kategori')) {
                    $table->string('kategori', 30)->nullable()->after('jenis_nilai'); // formatif, sumatif_lm, sts, sas
                }
                if (!Schema::hasColumn('penilaian_siswa', 'teknik')) {
                    $table->string('teknik', 40)->nullable()->after('kategori'); // tes_tertulis, praktik, proyek, produk, portofolio, kuis, tugas, observasi
                }
                if (!Schema::hasColumn('penilaian_siswa', 'tujuan_pembelajaran_id')) {
                    $table->unsignedBigInteger('tujuan_pembelajaran_id')->nullable()->index()->after('teknik');
                }
                if (!Schema::hasColumn('penilaian_siswa', 'judul_asesmen')) {
                    $table->string('judul_asesmen', 160)->nullable()->after('tujuan_pembelajaran_id');
                }
                if (!Schema::hasColumn('penilaian_siswa', 'tanggal_asesmen')) {
                    $table->date('tanggal_asesmen')->nullable()->after('judul_asesmen');
                }
                if (!Schema::hasColumn('penilaian_siswa', 'nilai_remedial')) {
                    $table->decimal('nilai_remedial', 5, 2)->nullable()->after('nilai');
                }
                if (!Schema::hasColumn('penilaian_siswa', 'nilai_final')) {
                    $table->decimal('nilai_final', 5, 2)->nullable()->after('nilai_remedial');
                }
            });
        }

        if (!Schema::hasTable('rapor_nilai_akhir')) {
            Schema::create('rapor_nilai_akhir', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->index();
                $table->unsignedBigInteger('guru_mapel_id')->index();
                $table->unsignedBigInteger('kelas_id')->nullable()->index();
                $table->unsignedBigInteger('mata_pelajaran_id')->nullable()->index();
                $table->unsignedBigInteger('siswa_id')->index();
                $table->unsignedBigInteger('gtk_id')->nullable()->index();
                $table->decimal('rata_formatif', 5, 2)->nullable();
                $table->decimal('rata_sumatif_lm', 5, 2)->nullable();
                $table->decimal('nilai_sts', 5, 2)->nullable();
                $table->decimal('nilai_sas', 5, 2)->nullable();
                $table->unsignedTinyInteger('nilai_akhir')->nullable(); // 1..100 integer
                $table->longText('tp_capaian_json')->nullable(); // {"<tp_id>": "T"|"R"|""}
                $table->text('deskripsi_tertinggi')->nullable();
                $table->text('deskripsi_terendah')->nullable();
                $table->boolean('is_validated')->default(false);
                $table->timestamp('validated_at')->nullable();
                $table->unsignedBigInteger('validated_by')->nullable();
                $table->timestamps();

                $table->unique(['guru_mapel_id', 'siswa_id', 'tahun_ajaran_id'], 'rapor_nilai_akhir_gm_siswa_ta_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rapor_nilai_akhir');
        Schema::dropIfExists('penilaian_skema');
        Schema::dropIfExists('erapor_templates');
        Schema::dropIfExists('tujuan_pembelajaran');

        if (Schema::hasTable('penilaian_siswa')) {
            Schema::table('penilaian_siswa', function (Blueprint $table) {
                foreach (['kategori', 'teknik', 'tujuan_pembelajaran_id', 'judul_asesmen', 'tanggal_asesmen', 'nilai_remedial', 'nilai_final'] as $col) {
                    if (Schema::hasColumn('penilaian_siswa', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
