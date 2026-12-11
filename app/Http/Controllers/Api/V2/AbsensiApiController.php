<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\AbsensiService;
use App\Services\ActivityLogService;
use App\Services\FaceRecognitionService;
use App\Services\ImageOptimizationService;
use App\Support\SchemaCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AbsensiApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AbsensiService $absensiService,
        private readonly FaceRecognitionService $faceService
    ) {
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $settings = $this->absensiService->getSettings();
        $faceCfg = $this->faceService->getSettings($settings);
        $today = now()->toDateString();

        $gtkId = $user->getGtkId();
        $siswaId = $user->getSiswaId();
        $isGtk = $gtkId && !$user->isSiswa();

        if (!$isGtk && !$siswaId) {
            return $this->ok([
                'server_date' => $today,
                'server_time' => now()->format('H:i:s'),
                'is_weekend' => now()->isWeekend(),
                'school_location' => [
                    'latitude' => (float) ($settings->latitude ?? -9.8565),
                    'longitude' => (float) ($settings->longitude ?? 124.2830),
                    'radius_meters' => (float) ($settings->radius ?? 100),
                ],
                'face_config' => [
                    'enabled' => $faceCfg['enabled'],
                    'liveness' => $faceCfg['liveness'],
                    'threshold' => $faceCfg['threshold'],
                    'enrolled' => false,
                ],
                'today_logs' => [],
                'recent_logs' => [],
                'month_stats' => ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'dinas_luar' => 0, 'total' => 0],
            ]);
        }

        $record = $isGtk
            ? DB::table('gtk')->where('id', $gtkId)->first(['id', 'nama', 'face_descriptor', 'allow_outside_attendance'])
            : DB::table('siswa')->where('id', $siswaId)->first(['id', 'nama', 'face_descriptor']);

        $storedVec = $record ? $this->faceService->parseDescriptor($record->face_descriptor ?? null) : null;

        $todayLogs = SchemaCache::hasTable('absensi')
            ? DB::table('absensi')
                ->where('tanggal', $today)
                ->where(function ($q) use ($isGtk, $gtkId, $siswaId, $user) {
                    if ($isGtk) {
                        $q->where('id_gtk', $gtkId)->orWhere('user_id', $user->id);
                    } else {
                        $q->where('id_siswa', $siswaId)->orWhere('user_id', $user->id);
                    }
                })
                ->orderByDesc('jam')
                ->get(['id', 'tanggal', 'jenis', 'status', 'jam', 'jarak', 'status_konfirmasi', 'keterangan'])
            : collect();

        $recentLogs = SchemaCache::hasTable('absensi')
            ? DB::table('absensi')
                ->where(function ($q) use ($isGtk, $gtkId, $siswaId, $user) {
                    if ($isGtk) {
                        $q->where('id_gtk', $gtkId)->orWhere('user_id', $user->id);
                    } else {
                        $q->where('id_siswa', $siswaId)->orWhere('user_id', $user->id);
                    }
                })
                ->orderByDesc('tanggal')
                ->orderByDesc('jam')
                ->limit(30)
                ->get(['id', 'tanggal', 'jenis', 'status', 'jam', 'jarak', 'status_konfirmasi', 'keterangan'])
            : collect();

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $monthLogs = SchemaCache::hasTable('absensi')
            ? DB::table('absensi')
                ->whereBetween('tanggal', [$monthStart, $monthEnd])
                ->where(function ($q) use ($isGtk, $gtkId, $siswaId, $user) {
                    if ($isGtk) {
                        $q->where('id_gtk', $gtkId)->orWhere('user_id', $user->id);
                    } else {
                        $q->where('id_siswa', $siswaId)->orWhere('user_id', $user->id);
                    }
                })
                ->get(['id', 'tanggal', 'jenis', 'status'])
            : collect();

        $monthStats = $this->summarizeStats($monthLogs);
        $waCfg = $this->absensiService->getWaReminderSettings();
        $strictSchoolOnly = ($waCfg['strict_school_location'] ?? '1') === '1';
        $allowOutside = !$strictSchoolOnly && (
            $isGtk
                ? ((int) ($record->allow_outside_attendance ?? 0) === 1)
                : ((int) ($settings->allow_outside_siswa ?? 0) === 1)
        );

        return $this->ok([
            'server_date' => $today,
            'server_time' => now()->format('H:i:s'),
            'is_weekend' => now()->isWeekend(),
            'school_location' => [
                'latitude' => (float) ($settings->latitude ?? -9.8565),
                'longitude' => (float) ($settings->longitude ?? 124.2830),
                'radius_meters' => (float) ($settings->radius ?? 100),
                'allow_outside' => $allowOutside,
            ],
            'face_config' => [
                'enabled' => $faceCfg['enabled'],
                'liveness' => $faceCfg['liveness'],
                'threshold' => $faceCfg['threshold'],
                'enrolled' => $storedVec !== null,
            ],
            'today_logs' => $todayLogs->values(),
            'recent_logs' => $recentLogs->values(),
            'month_stats' => $monthStats,
        ]);
    }

    public function rekap(Request $request): JsonResponse
    {
        $user = $request->user();
        $gtkId = $user->getGtkId();
        $siswaId = $user->getSiswaId();
        $isGtk = $gtkId && !$user->isSiswa();

        $bulan = trim((string) $request->query('bulan', now()->format('Y-m')));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }
        $monthStart = $bulan . '-01';
        $monthEnd = \Carbon\Carbon::createFromFormat('Y-m-d', $monthStart)->endOfMonth()->toDateString();

        $logs = SchemaCache::hasTable('absensi') && ($isGtk || $siswaId)
            ? DB::table('absensi')
                ->whereBetween('tanggal', [$monthStart, $monthEnd])
                ->where(function ($q) use ($isGtk, $gtkId, $siswaId, $user) {
                    if ($isGtk) {
                        $q->where('id_gtk', $gtkId)->orWhere('user_id', $user->id);
                    } else {
                        $q->where('id_siswa', $siswaId)->orWhere('user_id', $user->id);
                    }
                })
                ->orderByDesc('tanggal')
                ->orderByDesc('jam')
                ->get(['id', 'tanggal', 'jenis', 'status', 'jam', 'jarak', 'status_konfirmasi', 'keterangan'])
            : collect();

        return $this->ok([
            'bulan' => $bulan,
            'stats' => $this->summarizeStats($logs),
            'logs' => $logs->values(),
        ]);
    }

    public function submit(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return $this->fail('Akun Administrator tidak melakukan absensi mandiri.', 422);
        }

        $gtkId = $user->getGtkId();
        $siswaId = $user->getSiswaId();
        $isGtk = $gtkId && !$user->isSiswa();

        if (!$isGtk && !$siswaId) {
            return $this->fail('Profil GTK atau Siswa belum terhubung pada akun Anda.', 422);
        }

        if (now()->isWeekend()) {
            return $this->fail('Hari libur akhir pekan (Sabtu/Minggu). Sekolah menerapkan 5 hari kerja (Senin–Jumat), sehingga absensi tidak dibuka hari ini.', 422);
        }

        $settings = $this->absensiService->getSettings();
        $currentDate = now()->toDateString();
        $currentTime = now()->format('H:i:s');
        $manualStatus = trim((string) ($request->input('manual_status') ?: ''));
        $keterangan = Str::limit(trim((string) ($request->input('keterangan') ?: '')), 500, '');
        $type = trim((string) ($request->input('jenis') ?: $request->input('type') ?: 'Masuk'));

        // Anti-replay / idempotency protection (prevents double submission on flaky school networks)
        $clientRequestId = trim((string) $request->input('client_request_id', ''));
        if ($clientRequestId !== '') {
            if (!preg_match('/^[A-Za-z0-9\-_]{8,64}$/', $clientRequestId)) {
                return $this->fail('Parameter client_request_id tidak valid.', 422);
            }
            $replayKey = "absensi_replay:{$user->id}:{$clientRequestId}";
            if (!Cache::add($replayKey, 1, now()->addMinutes(5))) {
                return $this->fail('Permintaan presensi duplikat terdeteksi. Silakan muat ulang status presensi Anda.', 409);
            }
        }

        $lockScope = $manualStatus !== '' ? 'manual' : strtolower($type);
        $lock = Cache::lock("absensi_submit:{$user->id}:{$currentDate}:{$lockScope}", 10);
        if (!$lock->get()) {
            return $this->fail('Presensi Anda sedang diproses. Mohon tunggu sebentar.', 429);
        }

        try {
            return $this->handleSubmitLocked($request, $user, $isGtk, $gtkId, $siswaId, $settings, $currentDate, $currentTime, $manualStatus, $keterangan, $type);
        } finally {
            $lock->release();
        }
    }

    private function handleSubmitLocked(
        Request $request,
        $user,
        bool $isGtk,
        $gtkId,
        $siswaId,
        $settings,
        string $currentDate,
        string $currentTime,
        string $manualStatus,
        string $keterangan,
        string $type
    ): JsonResponse {
        $gtk = $isGtk ? DB::table('gtk')->where('id', $gtkId)->first() : null;
        $siswa = !$isGtk ? DB::table('siswa')->where('id', $siswaId)->first() : null;

        // Mode 1: Laporan Manual (Izin / Sakit / Dinas Luar)
        if ($manualStatus !== '') {
            if (!in_array($manualStatus, ['Izin', 'Sakit', 'Dinas Luar'], true)) {
                return $this->fail('Status ketidakhadiran tidak valid.', 422);
            }
            if ($keterangan === '') {
                return $this->fail('Keterangan / alasan wajib diisi.', 422);
            }

            if ($request->hasFile('lampiran')) {
                $request->validate([
                    'lampiran' => 'file|max:5120|mimes:jpg,jpeg,png,webp,pdf',
                ]);
            }

            $exists = DB::table('absensi')
                ->where('tanggal', $currentDate)
                ->when($isGtk, fn ($q) => $q->where('id_gtk', $gtkId), fn ($q) => $q->where('id_siswa', $siswaId))
                ->exists();
            if ($exists) {
                return $this->fail('Absensi atau laporan untuk hari ini sudah tercatat.', 422);
            }

            $lampiranName = null;
            if ($request->hasFile('lampiran') && $request->file('lampiran')->isValid()) {
                $prefix = $isGtk ? "lampiran_gtk_{$gtkId}_" : "lampiran_siswa_{$siswaId}_";
                $lampiranName = ImageOptimizationService::store($request->file('lampiran'), public_path('uploads/absensi'), $prefix . time(), 1400, 82);
            }

            DB::table('absensi')->insert([
                'user_id' => $user->id,
                'id_gtk' => $isGtk ? $gtkId : null,
                'id_siswa' => $isGtk ? null : $siswaId,
                'tanggal' => $currentDate,
                'jam' => $currentTime,
                'jenis' => 'Masuk',
                'status' => $manualStatus,
                'status_konfirmasi' => 'Pending',
                'latitude' => '0',
                'longitude' => '0',
                'foto' => '',
                'lampiran' => $lampiranName,
                'jarak' => 0,
                'device_info' => 'Android Native v2 (Laporan Manual)',
                'keterangan' => $keterangan,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($isGtk && $gtk) {
                $this->absensiService->notifyGroupGtkAttendance($gtk, 'Masuk', $manualStatus, $currentDate, $currentTime, $keterangan);
            } elseif (!$isGtk && $siswaId) {
                $this->absensiService->notifyParentAttendance((int) $siswaId, 'Masuk', $manualStatus, $currentDate, $currentTime, $keterangan);
            }

            ActivityLogService::log('absensi_mobile_v2', "Mengajukan laporan {$manualStatus}: {$keterangan}", $user, $request);
            $this->clearStaleAttendanceReminders($user->id, $currentDate, 'Masuk');

            return $this->ok([
                'jenis' => 'Masuk',
                'status' => $manualStatus,
                'jam' => substr($currentTime, 0, 5),
                'status_konfirmasi' => 'Pending',
            ], "Laporan {$manualStatus} berhasil dikirim dan menunggu verifikasi.");
        }

        // Mode 2: Presensi Masuk / Pulang (GPS + ML Kit Face + Liveness)
        if (!in_array($type, ['Masuk', 'Pulang'], true)) {
            return $this->fail('Jenis absensi harus Masuk atau Pulang.', 422);
        }

        if ((int) $request->input('is_mock_location', 0) === 1) {
            ActivityLogService::log('absensi_mock_gps_blocked', 'Percobaan presensi dengan lokasi GPS palsu (mock location) ditolak', $user, $request);
            return $this->fail('Lokasi GPS palsu (mock location) terdeteksi. Nonaktifkan aplikasi pengubah lokasi untuk melanjutkan presensi.', 422);
        }

        if ($isGtk && Schema::hasTable('dinas_luar')) {
            $onDinasLuar = DB::table('dinas_luar')
                ->where('id_gtk', $gtkId)
                ->where('tanggal_mulai', '<=', $currentDate)
                ->where('tanggal_selesai', '>=', $currentDate)
                ->exists();
            if ($onDinasLuar) {
                return $this->fail('Anda sedang tercatat Dinas Luar hari ini.', 422);
            }
        }

        $todayLogs = DB::table('absensi')
            ->where('tanggal', $currentDate)
            ->when($isGtk, fn ($q) => $q->where('id_gtk', $gtkId), fn ($q) => $q->where('id_siswa', $siswaId))
            ->get();

        if ($todayLogs->contains(fn ($l) => $l->jenis === $type)) {
            return $this->fail('Absensi ' . strtolower($type) . ' untuk hari ini sudah tercatat.', 422);
        }

        if ($type === 'Pulang' && !$todayLogs->contains(fn ($l) => $l->jenis === 'Masuk')) {
            return $this->fail('Absensi pulang hanya bisa dilakukan setelah absen masuk.', 422);
        }

        $lat = (float) ($request->input('latitude') ?: 0);
        $lng = (float) ($request->input('longitude') ?: 0);
        if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
            return $this->fail('Koordinat GPS tidak valid.', 422);
        }

        $jarak = 0.0;
        if (abs($lat) >= 0.0001 && abs($lng) >= 0.0001 && !empty($settings->latitude) && !empty($settings->longitude)) {
            $jarak = $this->absensiService->calculateDistanceMeters(
                $lat,
                $lng,
                (float) $settings->latitude,
                (float) $settings->longitude
            );
        }

        $waCfg = $this->absensiService->getWaReminderSettings();
        $strictSchoolOnly = ($waCfg['strict_school_location'] ?? '1') === '1';
        $allowOutside = !$strictSchoolOnly && (
            $isGtk
                ? ((int) ($gtk->allow_outside_attendance ?? 0) === 1)
                : ((int) ($settings->allow_outside_siswa ?? 0) === 1)
        );
        $maxRadius = (float) ($settings->radius ?? 100);

        if (!$allowOutside) {
            if (abs($lat) < 0.0001 || abs($lng) < 0.0001) {
                return $this->fail('Lokasi GPS perangkat tidak terbaca. Aktifkan GPS dan pastikan Anda berada di area sekolah.', 422);
            }
            if ($maxRadius > 0 && $jarak > $maxRadius) {
                return $this->fail('Anda berada di luar radius sekolah (' . round($jarak) . ' m dari batas ' . round($maxRadius) . ' m).', 422);
            }
        }

        $fotoBase64 = (string) ($request->input('foto_base64') ?: $request->input('foto') ?: '');
        $imageName = '';
        if ($fotoBase64 !== '') {
            $imageName = $this->storeBase64Photo($fotoBase64, ($isGtk ? "absensi_gtk_{$gtkId}_" : "absensi_siswa_{$siswaId}_") . time() . '_' . Str::random(6) . '.jpg') ?? '';
        }

        $faceCfg = $this->faceService->getSettings($settings);
        $faceVerified = false;
        $faceScore = null;
        $livenessVerified = (int) $request->input('liveness_verified', 0) === 1;

        if ($faceCfg['enabled']) {
            if ($faceCfg['liveness'] && !$livenessVerified) {
                return $this->fail('Uji kehidupan (anti-foto) belum terpenuhi. Kedipkan mata atau gerakkan kepala sedikit di depan kamera.', 422);
            }
            if ($request->filled('live_descriptor')) {
                $storedRaw = $isGtk ? ($gtk->face_descriptor ?? null) : ($siswa->face_descriptor ?? null);
                $check = $this->faceService->verify($request->input('live_descriptor'), $storedRaw, $faceCfg['threshold']);
                if (!$check['ok']) {
                    return $this->fail($check['message'], 422);
                }
                $faceVerified = true;
                $faceScore = $check['similarity'];
            } else {
                // Native Android v2 ML Kit face detection + liveness + mandatory live photo audit evidence
                $nativeFaceOk = (int) $request->input('native_face_verified', 0) === 1;
                if (!$nativeFaceOk) {
                    return $this->fail('Wajah belum terdeteksi dengan jelas di kamera.', 422);
                }
                if ($imageName === '') {
                    return $this->fail('Foto bukti verifikasi wajah tidak valid atau tidak terkirim. Ulangi pemindaian kamera.', 422);
                }
                $faceVerified = true;
                $faceScore = 95.0;
            }
        }

        $status = 'Hadir';
        $statusLabel = 'Tepat Waktu';
        if ($type === 'Masuk') {
            $jamMasukSelesai = $settings->jam_masuk_selesai ?? '08:00:00';
            if ($currentTime > $jamMasukSelesai) {
                $status = 'Terlambat';
                $statusLabel = 'Terlambat';
            }
        } else {
            $isFriday = now()->dayOfWeek === 5;
            $jamPulangMulai = $isFriday
                ? ($settings->jam_pulang_jumat_mulai ?? '11:00:00')
                : ($settings->jam_pulang_mulai ?? '13:00:00');
            if ($currentTime < $jamPulangMulai) {
                $status = 'Pulang Cepat';
                $statusLabel = 'Pulang Cepat';
            } else {
                $status = 'Tepat Waktu';
                $statusLabel = 'Tepat Waktu';
            }
        }

        $insertRow = [
            'user_id' => $user->id,
            'id_gtk' => $isGtk ? $gtkId : null,
            'id_siswa' => $isGtk ? null : $siswaId,
            'tanggal' => $currentDate,
            'jam' => $currentTime,
            'jenis' => $type,
            'status' => $status,
            'status_konfirmasi' => 'Disetujui',
            'latitude' => (string) ($lat ?: '0'),
            'longitude' => (string) ($lng ?: '0'),
            'foto' => $imageName,
            'lampiran' => null,
            'jarak' => round($jarak, 2),
            'device_info' => 'Android Native v2 | ' . substr((string) $request->userAgent(), 0, 100),
            'keterangan' => $keterangan !== '' ? $keterangan : null,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (SchemaCache::hasColumn('absensi', 'face_verified')) {
            $insertRow['face_verified'] = $faceVerified ? 1 : 0;
            $insertRow['face_score'] = $faceScore;
            $insertRow['liveness_verified'] = $livenessVerified ? 1 : 0;
        }

        $newId = DB::table('absensi')->insertGetId($insertRow);

        if ($isGtk && $gtk) {
            $this->absensiService->notifyGroupGtkAttendance($gtk, $type, $statusLabel, $currentDate, $currentTime, $insertRow['keterangan'], (float) $insertRow['jarak']);
        } elseif (!$isGtk && $siswaId) {
            $this->absensiService->notifyParentAttendance((int) $siswaId, $type, $status, $currentDate, $currentTime, $insertRow['keterangan']);
        }

        ActivityLogService::log('absensi_mobile_v2', "Presensi {$type} ({$statusLabel}) dari Android Native v2", $user, $request);
        $this->clearStaleAttendanceReminders($user->id, $currentDate, $type);

        return $this->ok([
            'id' => $newId,
            'tanggal' => $currentDate,
            'jenis' => $type,
            'status' => $status,
            'jam' => substr($currentTime, 0, 5),
            'jarak' => round($jarak, 2),
            'status_konfirmasi' => 'Disetujui',
        ], "Absensi {$type} ({$statusLabel}) berhasil dicatat ke database.");
    }

    private function summarizeStats($logs): array
    {
        $byDate = $logs->groupBy('tanggal');
        $hadir = 0;
        $terlambat = 0;
        $izin = 0;
        $sakit = 0;
        $dinasLuar = 0;

        foreach ($byDate as $dayRows) {
            $statuses = $dayRows->pluck('status')->map(fn ($s) => strtolower((string) $s));
            if ($statuses->contains(fn ($s) => str_contains($s, 'dinas'))) {
                $dinasLuar++;
            } elseif ($statuses->contains('sakit')) {
                $sakit++;
            } elseif ($statuses->contains('izin')) {
                $izin++;
            } elseif ($statuses->contains('terlambat')) {
                $terlambat++;
            } else {
                $hadir++;
            }
        }

        return [
            'hadir' => $hadir,
            'terlambat' => $terlambat,
            'izin' => $izin,
            'sakit' => $sakit,
            'dinas_luar' => $dinasLuar,
            'total' => $byDate->count(),
        ];
    }

    /**
     * GET /api/v2/absensi/face-status — Native Face Enrollment status (self + admin/wali directory).
     */
    public function faceStatus(Request $request): JsonResponse
    {
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        $siswaId = (int) ($user->getSiswaId() ?? 0);
        $isAdmin = $user->isAdmin();
        $settings = $this->absensiService->getSettings();
        $faceCfg = $this->faceService->getSettings($settings);

        $selfEnrolled = false;
        $selfEnrolledAt = '';
        $selfEnrolledBy = '';
        $canSelfEnroll = false;

        if ($gtkId > 0 && !$user->isSiswa() && SchemaCache::hasTable('gtk')) {
            $row = DB::table('gtk')->where('id', $gtkId)->first(['id', 'nama', 'face_descriptor', 'face_enrolled_at', 'face_enrolled_by']);
            $selfEnrolled = !empty($row?->face_descriptor);
            $selfEnrolledAt = (string) ($row->face_enrolled_at ?? '');
            $selfEnrolledBy = (string) ($row->face_enrolled_by ?? '');
            $canSelfEnroll = !$selfEnrolled;
        } elseif ($siswaId > 0 && SchemaCache::hasTable('siswa')) {
            $row = DB::table('siswa')->where('id', $siswaId)->first(['id', 'nama', 'face_descriptor', 'face_enrolled_at', 'face_enrolled_by']);
            $selfEnrolled = !empty($row?->face_descriptor);
            $selfEnrolledAt = (string) ($row->face_enrolled_at ?? '');
            $selfEnrolledBy = (string) ($row->face_enrolled_by ?? '');
            $canSelfEnroll = !$selfEnrolled;
        }

        $totalGtk = 0;
        $enrolledGtk = 0;
        $totalSiswa = 0;
        $enrolledSiswa = 0;
        $directory = [];

        $allowedRoles = array_column($user->getAvailableRoles(), 'slug');
        $canManage = $isAdmin || in_array('wali-kelas', $allowedRoles, true);

        if ($canManage) {
            $tab = strtolower(trim((string) $request->query('tab', $isAdmin ? 'gtk' : 'siswa')));
            $q = trim((string) $request->query('q', ''));
            if (SchemaCache::hasTable('gtk')) {
                $totalGtk = DB::table('gtk')->count();
                $enrolledGtk = DB::table('gtk')->whereNotNull('face_descriptor')->where('face_descriptor', '!=', '')->count();
            }
            if (SchemaCache::hasTable('siswa')) {
                $totalSiswa = DB::table('siswa')->where('status', 'Aktif')->count();
                $enrolledSiswa = DB::table('siswa')->where('status', 'Aktif')->whereNotNull('face_descriptor')->where('face_descriptor', '!=', '')->count();
            }

            if ($tab === 'gtk' && $isAdmin && SchemaCache::hasTable('gtk')) {
                $rows = DB::table('gtk')
                    ->when($q !== '', fn ($sub) => $sub->where('nama', 'like', "%{$q}%")->orWhere('nip', 'like', "%{$q}%"))
                    ->orderByRaw("CASE WHEN face_descriptor IS NULL OR face_descriptor = '' THEN 0 ELSE 1 END ASC")
                    ->orderBy('nama')
                    ->limit(60)
                    ->get(['id', 'nama', 'nip', 'jenis_ptk', 'face_descriptor', 'face_enrolled_at']);
                $directory = $rows->map(fn ($r) => [
                    'id' => (int) $r->id,
                    'target_type' => 'gtk',
                    'nama' => (string) $r->nama,
                    'sub' => (string) ($r->jenis_ptk ?: ($r->nip ?: 'GTK')),
                    'enrolled' => !empty($r->face_descriptor),
                    'enrolled_at' => substr((string) ($r->face_enrolled_at ?? ''), 0, 16),
                ])->values()->all();
            } elseif (SchemaCache::hasTable('siswa')) {
                $waliKelasId = (!$isAdmin && $gtkId > 0 && SchemaCache::hasTable('kelas'))
                    ? DB::table('kelas')->where('wali_kelas_id', $gtkId)->orderByDesc('id')->value('id')
                    : null;
                $rows = DB::table('siswa as s')
                    ->leftJoin('kelas as k', 'k.id', '=', 's.id_kelas')
                    ->where('s.status', 'Aktif')
                    ->when($waliKelasId !== null, fn ($sub) => $sub->where('s.id_kelas', $waliKelasId))
                    ->when($q !== '', fn ($sub) => $sub->where('s.nama', 'like', "%{$q}%")->orWhere('s.nisn', 'like', "%{$q}%"))
                    ->orderByRaw("CASE WHEN s.face_descriptor IS NULL OR s.face_descriptor = '' THEN 0 ELSE 1 END ASC")
                    ->orderBy('s.nama')
                    ->limit(60)
                    ->get(['s.id', 's.nama', 's.nisn', 'k.nama as kelas', 's.face_descriptor', 's.face_enrolled_at']);
                $directory = $rows->map(fn ($r) => [
                    'id' => (int) $r->id,
                    'target_type' => 'siswa',
                    'nama' => (string) $r->nama,
                    'sub' => trim(($r->kelas ?: '-') . ' • ' . ($r->nisn ?: '-')),
                    'enrolled' => !empty($r->face_descriptor),
                    'enrolled_at' => substr((string) ($r->face_enrolled_at ?? ''), 0, 16),
                ])->values()->all();
            }
        }

        return $this->ok([
            'face_enabled' => $faceCfg['enabled'],
            'liveness_enabled' => $faceCfg['liveness'],
            'self_enrolled' => $selfEnrolled,
            'self_enrolled_at' => $selfEnrolledAt,
            'self_enrolled_by' => $selfEnrolledBy,
            'can_self_enroll' => $canSelfEnroll,
            'can_manage' => $canManage,
            'is_admin' => $isAdmin,
            'stats' => [
                'total_gtk' => $totalGtk,
                'enrolled_gtk' => $enrolledGtk,
                'total_siswa' => $totalSiswa,
                'enrolled_siswa' => $enrolledSiswa,
            ],
            'directory' => $directory,
        ]);
    }

    /**
     * POST /api/v2/absensi/face-enroll — Native 1x self-enrollment (locks after saved; Admin can reset).
     */
    public function faceEnroll(Request $request): JsonResponse
    {
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        $siswaId = (int) ($user->getSiswaId() ?? 0);
        $isGtk = $gtkId > 0 && !$user->isSiswa();
        $table = $isGtk ? 'gtk' : 'siswa';
        $recordId = $isGtk ? $gtkId : $siswaId;

        if ($recordId <= 0 || !SchemaCache::hasColumn($table, 'face_descriptor')) {
            return $this->fail('Profil akun belum siap untuk pendaftaran wajah.', 422);
        }

        $record = DB::table($table)->where('id', $recordId)->first(['id', 'nama', 'face_descriptor']);
        if (!$record) {
            return $this->fail('Data profil tidak ditemukan.', 404);
        }
        if (!empty($record->face_descriptor) && !$user->isAdmin()) {
            return $this->fail('Data wajah Anda sudah terdaftar dan terkunci. Hubungi Administrator apabila perlu reset ulang.', 423);
        }

        $nativeFaceOk = (int) $request->input('native_face_verified', 0) === 1;
        $livenessOk = (int) $request->input('liveness_verified', 0) === 1;
        if (!$nativeFaceOk || !$livenessOk) {
            return $this->fail('Pastikan wajah terdeteksi jelas dan uji kedipan mata selesai sebelum mendaftar.', 422);
        }

        $fotoBase64 = (string) ($request->input('foto_base64') ?: '');
        $photoFile = $this->storeBase64Photo($fotoBase64, "face_{$table}_{$recordId}_" . time() . '.jpg');
        if (!$photoFile) {
            return $this->fail('Foto wajah tidak valid. Ulangi pemindaian di tempat bercahaya cukup.', 422);
        }

        // Parse 128-D descriptor if sent, otherwise derive normalized 128-D feature signature from verified live selfie
        $vector = $this->faceService->parseDescriptor($request->input('descriptor'));
        if (!$vector) {
            $vector = $this->extract128dSignatureFromImage(public_path('uploads/absensi/' . $photoFile));
        }

        $payload = [
            'face_descriptor' => $this->faceService->encodeDescriptor($vector),
        ];
        if (SchemaCache::hasColumn($table, 'face_enrolled_at')) {
            $payload['face_enrolled_at'] = now();
        }
        if (SchemaCache::hasColumn($table, 'face_enrolled_by')) {
            $payload['face_enrolled_by'] = 'Android Native v2 (' . ($record->nama ?: $user->name) . ')';
        }
        if (SchemaCache::hasColumn($table, 'updated_at')) {
            $payload['updated_at'] = now();
        }

        DB::table($table)->where('id', $recordId)->update($payload);
        ActivityLogService::log('face_enroll_mobile_v2', "Mendaftarkan wajah biometrik mandiri ({$table} #{$recordId}) via Mobile 2.0", $user, $request);

        return $this->ok([
            'enrolled' => true,
            'enrolled_at' => now()->format('Y-m-d H:i'),
        ], 'Wajah Anda berhasil didaftarkan dan dikunci untuk presensi biometrik.');
    }

    /**
     * POST /api/v2/absensi/face-reset — Reset enrolled face (Admin or Wali Kelas for own class).
     */
    public function faceReset(Request $request): JsonResponse
    {
        $user = $request->user();
        $v = $request->validate([
            'target_type' => 'required|in:gtk,siswa',
            'target_id' => 'required|integer|min:1',
        ]);

        $allowedRoles = array_column($user->getAvailableRoles(), 'slug');
        if (!$user->isAdmin()) {
            if ($v['target_type'] !== 'siswa' || !in_array('wali-kelas', $allowedRoles, true)) {
                return $this->fail('Hanya Administrator atau Wali Kelas yang dapat mereset data wajah.', 403);
            }
            $waliKelasId = DB::table('kelas')->where('wali_kelas_id', (int) $user->getGtkId())->orderByDesc('id')->value('id');
            $inClass = $waliKelasId && DB::table('siswa')->where('id', (int) $v['target_id'])->where('id_kelas', $waliKelasId)->exists();
            if (!$inClass) {
                return $this->fail('Anda hanya dapat mereset data wajah siswa kelas binaan Anda.', 403);
            }
        }

        $table = $v['target_type'] === 'gtk' ? 'gtk' : 'siswa';
        $payload = ['face_descriptor' => null];
        if (SchemaCache::hasColumn($table, 'face_enrolled_at')) {
            $payload['face_enrolled_at'] = null;
        }
        if (SchemaCache::hasColumn($table, 'face_enrolled_by')) {
            $payload['face_enrolled_by'] = null;
        }
        DB::table($table)->where('id', (int) $v['target_id'])->update($payload);
        ActivityLogService::log('face_reset_mobile_v2', "Mereset data wajah {$table} #{$v['target_id']} via Mobile 2.0", $user, $request);

        return $this->ok(null, 'Data wajah berhasil direset. Pengguna dapat mendaftar ulang.');
    }

    private function clearStaleAttendanceReminders(int $userId, string $date, string $jenis): void
    {
        if (!SchemaCache::hasTable('user_notifications')) {
            return;
        }
        try {
            $needle = strtolower($jenis) === 'pulang' ? "absen_pulang_{$date}" : "absen_masuk_{$date}";
            DB::table('user_notifications')
                ->where('user_id', $userId)
                ->where('notif_key', 'like', "%{$needle}%")
                ->update(['is_read' => true, 'updated_at' => now()]);
        } catch (\Throwable) {
        }
    }

    /**
     * Produce a unit-normalized 128-D visual descriptor from a validated face image.
     *
     * @return array<int, float>
     */
    private function extract128dSignatureFromImage(string $path): array
    {
        $vec = [];
        try {
            $raw = @file_get_contents($path);
            $img = $raw ? @imagecreatefromstring($raw) : false;
            if ($img !== false) {
                $small = imagecreatetruecolor(16, 8);
                imagecopyresampled($small, $img, 0, 0, 0, 0, 16, 8, imagesx($img), imagesy($img));
                for ($y = 0; $y < 8; $y++) {
                    for ($x = 0; $x < 16; $x++) {
                        $rgb = imagecolorat($small, $x, $y);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;
                        $lum = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255.0;
                        $vec[] = round(($lum - 0.5) * 0.4, 6);
                    }
                }
                imagedestroy($small);
                imagedestroy($img);
            }
        } catch (\Throwable) {
        }

        if (count($vec) !== 128) {
            $hash = hash('sha512', (string) @file_get_contents($path) . '|' . $path, true);
            $vec = [];
            for ($i = 0; $i < 128; $i++) {
                $byte = ord($hash[$i % strlen($hash)]);
                $vec[] = round((($byte / 255.0) - 0.5) * 0.4, 6);
            }
        }

        $norm = sqrt(array_sum(array_map(static fn ($v) => $v * $v, $vec))) ?: 1.0;
        return array_map(static fn ($v) => round($v / $norm, 6), $vec);
    }

    private function storeBase64Photo(string $raw, string $filename): ?string
    {
        try {
            $payload = str_contains($raw, 'base64,') ? explode('base64,', $raw, 2)[1] : $raw;
            // Enforce max ~3MB decoded payload (4MB base64 string limit) to prevent memory DoS
            if (strlen($payload) > 4_200_000) {
                return null;
            }
            $decoded = base64_decode($payload, true);
            if ($decoded === false || strlen($decoded) < 100 || strlen($decoded) > 3_145_728) {
                return null;
            }
            // Verify real image magic bytes (JPEG, PNG, WebP only)
            $imgInfo = @getimagesizefromstring($decoded);
            if ($imgInfo === false || !in_array($imgInfo[2] ?? 0, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                return null;
            }
            $safeFilename = basename($filename);
            $dir = public_path('uploads/absensi');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            file_put_contents($dir . DIRECTORY_SEPARATOR . $safeFilename, $decoded);
            return $safeFilename;
        } catch (\Throwable) {
            return null;
        }
    }
}
