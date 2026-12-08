<?php

use App\Models\GuruWaliPenugasan;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\GuruWaliService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    // Prepare minimal base tables in SQLite :memory: matching production columns
    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('GTK');
            $table->string('status')->default('active');
            $table->string('photo')->nullable();
            $table->unsignedBigInteger('id_gtk')->nullable();
            $table->unsignedBigInteger('id_siswa')->nullable();
            $table->string('password_plain')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('settings')) {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('school_years')) {
        Schema::create('school_years', function (Blueprint $table) {
            $table->id();
            $table->string('year');
            $table->string('semester');
            $table->string('status')->default('Inactive');
        });
    }

    if (!Schema::hasTable('gtk')) {
        Schema::create('gtk', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('nip')->nullable();
            $table->string('nuptk')->nullable();
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('jenis_ptk')->default('Guru');
            $table->string('tugas_tambahan')->nullable();
            $table->string('status_kepegawaian')->nullable();
            $table->string('foto')->nullable();
            $table->string('hp')->nullable();
            $table->text('face_descriptor')->nullable();
            $table->boolean('allow_outside_attendance')->default(false);
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tahun_ajaran_id')->nullable();
            $table->string('nama');
            $table->string('tingkat')->nullable();
            $table->unsignedBigInteger('wali_kelas_id')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('siswa')) {
        Schema::create('siswa', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('school_year_id')->nullable();
            $table->unsignedBigInteger('guru_wali_id')->nullable();
            $table->string('nama');
            $table->string('nisn')->nullable();
            $table->string('nipd')->nullable();
            $table->string('jk')->nullable();
            $table->string('status')->default('Aktif');
            $table->string('hp')->nullable();
            $table->string('no_wa_ortu')->nullable();
            $table->string('nama_ayah')->nullable();
            $table->string('foto')->nullable();
            $table->text('face_descriptor')->nullable();
            $table->timestamps();
        });
    }

    foreach (['absensi', 'absensi_settings', 'bk_pelanggaran', 'bk_konseling', 'remedial_pengayaan', 'activity_logs', 'user_notifications', 'school_identity', 'catatan_pendampingan'] as $tbl) {
        if ($tbl === 'absensi' && !Schema::hasTable('absensi')) {
            Schema::create('absensi', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('id_gtk')->nullable();
                $table->unsignedBigInteger('id_siswa')->nullable();
                $table->date('tanggal');
                $table->string('jam')->nullable();
                $table->string('jenis')->default('Masuk');
                $table->string('status')->default('Hadir');
                $table->string('latitude')->nullable();
                $table->string('longitude')->nullable();
                $table->string('foto')->nullable();
                $table->string('lampiran')->nullable();
                $table->decimal('jarak', 8, 2)->default(0);
                $table->string('status_konfirmasi')->nullable();
                $table->string('device_info')->nullable();
                $table->text('keterangan')->nullable();
                $table->boolean('face_verified')->default(false);
                $table->decimal('face_score', 5, 2)->nullable();
                $table->boolean('liveness_verified')->default(false);
                $table->timestamps();
            });
        } elseif ($tbl === 'absensi_settings' && !Schema::hasTable('absensi_settings')) {
            Schema::create('absensi_settings', function (Blueprint $table) {
                $table->id();
                $table->decimal('latitude', 10, 7)->default(-9.800000);
                $table->decimal('longitude', 10, 7)->default(124.200000);
                $table->integer('radius')->default(100);
                $table->boolean('face_recognition_enabled')->default(true);
                $table->boolean('face_liveness_enabled')->default(true);
                $table->decimal('face_threshold', 4, 2)->default(0.50);
            });
            DB::table('absensi_settings')->insert(['latitude' => -9.8, 'longitude' => 124.2, 'radius' => 100]);
        } elseif ($tbl === 'bk_pelanggaran' && !Schema::hasTable('bk_pelanggaran')) {
            Schema::create('bk_pelanggaran', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('siswa_id');
                $table->integer('poin')->default(0);
                $table->date('tanggal')->nullable();
            });
        } elseif ($tbl === 'bk_konseling' && !Schema::hasTable('bk_konseling')) {
            Schema::create('bk_konseling', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('siswa_id');
                $table->text('permasalahan')->nullable();
            });
        } elseif ($tbl === 'remedial_pengayaan' && !Schema::hasTable('remedial_pengayaan')) {
            Schema::create('remedial_pengayaan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('siswa_id');
            });
        } elseif ($tbl === 'activity_logs' && !Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('role')->nullable();
                $table->string('action');
                $table->text('description')->nullable();
                $table->string('ip_address')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        } elseif ($tbl === 'user_notifications' && !Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('notif_key')->nullable();
                $table->string('type')->nullable();
                $table->string('tag')->nullable();
                $table->string('title');
                $table->text('body')->nullable();
                $table->string('url')->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamps();
            });
        } elseif ($tbl === 'school_identity' && !Schema::hasTable('school_identity')) {
            Schema::create('school_identity', function (Blueprint $table) {
                $table->id();
                $table->string('nama_sekolah')->default('SMA Negeri Benlutu');
                $table->string('npsn')->default('50300592');
                $table->string('alamat')->nullable();
                $table->string('telepon')->nullable();
                $table->string('email')->nullable();
            });
            DB::table('school_identity')->insert(['nama_sekolah' => 'SMA Negeri Benlutu', 'npsn' => '50300592']);
        }
    }

    // Run our real migrations cleanly
    (require base_path('database/migrations/2026_12_08_220000_upgrade_guru_wali_system_tables.php'))->up();
    (require base_path('database/migrations/2026_12_08_224634_create_personal_access_tokens_table.php'))->up();
});

it('normalizes legacy english activity descriptions at display time without mutating db', function () {
    $parsedLogin = ActivityLogService::parseDescription('User logged in');
    $parsedLogout = ActivityLogService::parseDescription('User logged out');

    expect($parsedLogin['text'])->toBe('Pengguna masuk (login) ke sistem')
        ->and($parsedLogout['text'])->toBe('Pengguna keluar (logout) dari sistem');

    DB::table('activity_logs')->insert([
        'role' => 'Siswa',
        'action' => 'login',
        'description' => 'User logged in',
        'created_at' => now(),
    ]);

    // DB remains untouched
    expect(DB::table('activity_logs')->where('description', 'User logged in')->count())->toBe(1);
});

it('supports hybrid annual and semester assignments plus continuous mentoring inheritance', function () {
    $syGanjil = DB::table('school_years')->insertGetId(['year' => '2026/2027', 'semester' => 'Ganjil', 'status' => 'Active']);
    $syGenap = DB::table('school_years')->insertGetId(['year' => '2026/2027', 'semester' => 'Genap', 'status' => 'Inactive']);

    $guruA = DB::table('gtk')->insertGetId(['nama' => 'Guru A', 'jenis_ptk' => 'Guru']);
    $guruB = DB::table('gtk')->insertGetId(['nama' => 'Guru B', 'jenis_ptk' => 'Guru BK']);
    $kepsek = DB::table('gtk')->insertGetId(['nama' => 'Kepsek X', 'jenis_ptk' => 'Kepala Sekolah']);

    $gwService = app(GuruWaliService::class);
    $eligibleIds = $gwService->eligibleGuruQuery()->pluck('id')->all();
    expect($eligibleIds)->toContain($guruA, $guruB)->not->toContain($kepsek);

    $kelasX = DB::table('kelas')->insertGetId(['tahun_ajaran_id' => $syGanjil, 'nama' => 'X-1']);
    $siswaGanjilId = DB::table('siswa')->insertGetId([
        'nama' => 'Siswa Budi',
        'nisn' => '0099887766',
        'id_kelas' => $kelasX,
        'school_year_id' => $syGanjil,
        'status' => 'Aktif',
    ]);

    // Assign in Mode Tahunan during Ganjil
    $yearGanjil = \App\Models\TahunAjaran::find($syGanjil);
    $gwService->assignStudentsToGuru($guruA, [$siswaGanjilId], $yearGanjil, ['periode_type' => 'tahunan']);

    expect((int) DB::table('siswa')->where('id', $siswaGanjilId)->value('guru_wali_id'))->toBe($guruA)
        ->and(GuruWaliPenugasan::where('gtk_id', $guruA)->where('status', 'aktif')->count())->toBe(1);

    // Move to Genap row for same student -> inheritContinuity preserves Guru A!
    $siswaGenapId = DB::table('siswa')->insertGetId([
        'nama' => 'Siswa Budi',
        'nisn' => '0099887766',
        'id_kelas' => $kelasX,
        'school_year_id' => $syGenap,
        'status' => 'Aktif',
        'guru_wali_id' => null,
    ]);

    $yearGenap = \App\Models\TahunAjaran::find($syGenap);
    $inheritRes = $gwService->inheritContinuityForYear($yearGenap);
    expect($inheritRes['inherited'])->toBe(1)
        ->and((int) DB::table('siswa')->where('id', $siswaGenapId)->value('guru_wali_id'))->toBe($guruA);

    // Switch to Mode Semester & reassign Genap to Guru B -> Ganjil record under Guru A stays 'aktif'/'selesai' without deleting history
    $gwService->assignStudentsToGuru($guruB, [$siswaGenapId], $yearGenap, ['periode_type' => 'semester', 'alasan_perubahan' => 'Mutasi tugas semester genap']);
    expect((int) DB::table('siswa')->where('id', $siswaGenapId)->value('guru_wali_id'))->toBe($guruB)
        ->and(GuruWaliPenugasan::where('gtk_id', $guruA)->where('school_year_id', $syGanjil)->exists())->toBeTrue()
        ->and(GuruWaliPenugasan::where('gtk_id', $guruB)->where('school_year_id', $syGenap)->where('status', 'aktif')->exists())->toBeTrue();
});

it('enforces access control, soft archive, siswa visibility, and sanctum api v2 flow', function () {
    $sy = DB::table('school_years')->insertGetId(['year' => '2026/2027', 'semester' => 'Ganjil', 'status' => 'Active']);
    $guruA = DB::table('gtk')->insertGetId(['nama' => 'Guru Wali A', 'jenis_ptk' => 'Guru', 'nip' => '19800101']);
    $guruOther = DB::table('gtk')->insertGetId(['nama' => 'Guru Lain', 'jenis_ptk' => 'Guru', 'nip' => '19850101']);

    $userGuruA = User::create([
        'name' => 'Guru Wali A',
        'email' => 'gurua@smanben.sch.id',
        'password' => Hash::make('secret123'),
        'role' => 'GTK',
        'status' => 'active',
        'id_gtk' => $guruA,
    ]);
    $userGuruOther = User::create([
        'name' => 'Guru Lain',
        'email' => 'guruother@smanben.sch.id',
        'password' => Hash::make('secret123'),
        'role' => 'GTK',
        'status' => 'active',
        'id_gtk' => $guruOther,
    ]);

    $kelasId = DB::table('kelas')->insertGetId(['tahun_ajaran_id' => $sy, 'nama' => 'XI-2']);
    $siswaId = DB::table('siswa')->insertGetId([
        'nama' => 'Ani Murid',
        'nisn' => '0011223344',
        'id_kelas' => $kelasId,
        'school_year_id' => $sy,
        'guru_wali_id' => $guruA,
        'status' => 'Aktif',
    ]);
    $userSiswa = User::create([
        'name' => 'Ani Murid',
        'email' => '0011223344@smanben.sch.id',
        'password' => Hash::make('0011223344'),
        'role' => 'Siswa',
        'status' => 'active',
        'id_siswa' => $siswaId,
    ]);

    // 1. Test API v2 Login -> Bearer Token
    $loginRes = $this->postJson('/api/v2/auth/login', [
        'login' => '19800101',
        'password' => 'secret123',
        'device_name' => 'PestDevice',
    ]);
    $loginRes->assertOk()->assertJsonPath('success', true);
    $token = $loginRes->json('data.access_token');
    expect($token)->not->toBeEmpty();

    // 1b. Test /api/v2/bootstrap, /dashboard, /jadwal, /informasi, /absensi/status, /absensi/rekap & /auth/web-token
    $this->withToken($token)->getJson('/api/v2/bootstrap')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['school', 'user' => ['avatar_url', 'role_label', 'identity_label'], 'quick_menus', 'menu_sections']]);

    $this->withToken($token)->getJson('/api/v2/dashboard')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.active_role', 'gtk')
        ->assertJsonStructure(['data' => ['role_kpis', 'quick_menus', 'menu_sections', 'today_attendance']]);

    $this->withToken($token)->getJson('/api/v2/absensi/status')
        ->assertOk()
        ->assertJsonStructure(['data' => ['today_logs', 'recent_logs', 'month_stats']]);

    $this->withToken($token)->getJson('/api/v2/absensi/rekap')
        ->assertOk()
        ->assertJsonStructure(['data' => ['bulan', 'stats', 'logs']]);

    $this->withToken($token)->getJson('/api/v2/jadwal')->assertOk();
    $this->getJson('/api/v2/informasi')->assertOk();

    $ssoRes = $this->withToken($token)->postJson('/api/v2/auth/web-token', ['redirect' => '/gtk/jurnal'])
        ->assertOk()
        ->assertJsonStructure(['data' => ['sso_url', 'target_url']]);
    expect($ssoRes->json('data.sso_url'))->toContain('/mobile-sso/');

    // 2. Test /api/v2/school-services includes confirmed CBT subdomain
    $this->getJson('/api/v2/school-services')
        ->assertOk()
        ->assertJsonFragment(['url' => 'https://cbt.smanben.sch.id/']);

    // 3. Test Guru A creates 2 catatan (1 visible to siswa, 1 internal-only)
    $this->withToken($token)->postJson('/api/v2/guru-wali/catatan', [
        'siswa_id' => $siswaId,
        'tanggal' => date('Y-m-d'),
        'tugas_ke' => 3,
        'topik' => 'Pendampingan 7 Kebiasaan',
        'solusi_tindakan' => 'Jadwal olahraga & belajar rutin',
        'visibilitas_siswa' => true,
    ])->assertCreated();

    $hiddenRes = $this->withToken($token)->postJson('/api/v2/guru-wali/catatan', [
        'siswa_id' => $siswaId,
        'tanggal' => date('Y-m-d'),
        'tugas_ke' => 5,
        'topik' => 'Catatan Internal Observasi',
        'visibilitas_siswa' => false,
    ])->assertCreated();
    $hiddenId = $hiddenRes->json('data.id');

    // 4. Test Guru Lain is blocked (403) from reading or writing Ani Murid's notes
    \Illuminate\Support\Facades\Auth::forgetGuards();
    $otherToken = $userGuruOther->createToken('TestOther')->plainTextToken;
    $this->withToken($otherToken)->getJson("/api/v2/guru-wali/students/{$siswaId}/catatan")->assertForbidden();
    \Illuminate\Support\Facades\Auth::forgetGuards();
    $this->withToken($otherToken)->postJson('/api/v2/guru-wali/catatan', [
        'siswa_id' => $siswaId,
        'tanggal' => date('Y-m-d'),
        'topik' => 'Akses Ilegal',
    ])->assertForbidden();

    // 5. Test Siswa only sees visibilitas_siswa = 1 notes
    \Illuminate\Support\Facades\Auth::forgetGuards();
    $siswaToken = $userSiswa->createToken('TestSiswa')->plainTextToken;
    $siswaBimbingan = $this->withToken($siswaToken)->getJson('/api/v2/siswa/bimbingan')->assertOk();
    expect($siswaBimbingan->json('data.notes'))->toHaveCount(1)
        ->and($siswaBimbingan->json('data.notes.0.topik'))->toBe('Pendampingan 7 Kebiasaan');

    // 6. Test Soft Archive preserves row in DB
    \Illuminate\Support\Facades\Auth::forgetGuards();
    $this->withToken($token)->postJson("/api/v2/guru-wali/catatan/{$hiddenId}/archive", ['alasan' => 'Selesai'])
        ->assertOk();
    expect(DB::table('catatan_pendampingan')->where('id', $hiddenId)->whereNotNull('archived_at')->exists())->toBeTrue();

    // 7. Test Logout revokes token
    \Illuminate\Support\Facades\Auth::forgetGuards();
    $this->withToken($token)->postJson('/api/v2/auth/logout')->assertOk();

    // 8. Test Strict BK Isolation & Historical Read-Only Access for Previous Guru Wali
    DB::table('bk_konseling')->insert(['siswa_id' => $siswaId, 'permasalahan' => 'RAHASIA_KONSELING_PRIVAT_BK']);
    $gwService = app(GuruWaliService::class);
    $summaries = $gwService->buildMenteeSummaries($guruA);
    expect(json_encode($summaries))->not->toContain('RAHASIA_KONSELING_PRIVAT_BK');

    // Reassign Ani Murid to Guru Other -> Guru A still has read-only access to notes they authored, but cannot write new notes!
    $yearObj = \App\Models\TahunAjaran::find($sy);
    $gwService->assignStudentsToGuru($guruOther, [$siswaId], $yearObj, ['periode_type' => 'semester', 'alasan_perubahan' => 'Alih wali']);
    $stUpdated = DB::table('siswa')->where('id', $siswaId)->first();
    expect($gwService->canGtkAccessStudentHistory($guruA, $stUpdated))->toBeTrue()
        ->and($gwService->canGtkMentorActively($guruA, $stUpdated, $yearObj))->toBeFalse();
});
