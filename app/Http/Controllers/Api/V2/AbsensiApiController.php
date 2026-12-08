<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\AbsensiService;
use App\Services\ActivityLogService;
use App\Services\FaceRecognitionService;
use App\Services\ImageOptimizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        $todayLogs = Schema::hasTable('absensi')
            ? DB::table('absensi')
                ->where('tanggal', $today)
                ->when($isGtk, fn ($q) => $q->where('id_gtk', $gtkId), fn ($q) => $q->where('id_siswa', $siswaId))
                ->orderByDesc('jam')
                ->get(['id', 'tanggal', 'jenis', 'status', 'jam', 'jarak', 'status_konfirmasi', 'keterangan'])
            : collect();

        $recentLogs = Schema::hasTable('absensi')
            ? DB::table('absensi')
                ->when($isGtk, fn ($q) => $q->where('id_gtk', $gtkId), fn ($q) => $q->where('id_siswa', $siswaId))
                ->orderByDesc('tanggal')
                ->orderByDesc('jam')
                ->limit(30)
                ->get(['id', 'tanggal', 'jenis', 'status', 'jam', 'jarak', 'status_konfirmasi', 'keterangan'])
            : collect();

        $monthLogs = Schema::hasTable('absensi')
            ? DB::table('absensi')
                ->whereMonth('tanggal', now()->month)
                ->whereYear('tanggal', now()->year)
                ->when($isGtk, fn ($q) => $q->where('id_gtk', $gtkId), fn ($q) => $q->where('id_siswa', $siswaId))
                ->get(['id', 'tanggal', 'jenis', 'status'])
            : collect();

        $monthStats = $this->summarizeStats($monthLogs);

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
        if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $logs = Schema::hasTable('absensi') && ($isGtk || $siswaId)
            ? DB::table('absensi')
                ->where('tanggal', 'like', $bulan . '%')
                ->when($isGtk, fn ($q) => $q->where('id_gtk', $gtkId), fn ($q) => $q->where('id_siswa', $siswaId))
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
        $keterangan = trim((string) ($request->input('keterangan') ?: ''));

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

            return $this->ok([
                'jenis' => 'Masuk',
                'status' => $manualStatus,
                'jam' => substr($currentTime, 0, 5),
                'status_konfirmasi' => 'Pending',
            ], "Laporan {$manualStatus} berhasil dikirim dan menunggu verifikasi.");
        }

        // Mode 2: Presensi Masuk / Pulang (GPS + ML Kit Face + Liveness)
        $type = trim((string) ($request->input('jenis') ?: $request->input('type') ?: 'Masuk'));
        if (!in_array($type, ['Masuk', 'Pulang'], true)) {
            return $this->fail('Jenis absensi harus Masuk atau Pulang.', 422);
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
                // Native Android v2 ML Kit face detection + liveness
                $nativeFaceOk = (int) $request->input('native_face_verified', 0) === 1;
                if (!$nativeFaceOk) {
                    return $this->fail('Wajah belum terdeteksi dengan jelas di kamera.', 422);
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

        $imageName = '';
        $fotoBase64 = (string) ($request->input('foto_base64') ?: $request->input('foto') ?: '');
        if ($fotoBase64 !== '') {
            $imageName = $this->storeBase64Photo($fotoBase64, ($isGtk ? "absensi_gtk_{$gtkId}_" : "absensi_siswa_{$siswaId}_") . time() . '.jpg') ?? '';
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

        if (Schema::hasColumn('absensi', 'face_verified')) {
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

    private function storeBase64Photo(string $raw, string $filename): ?string
    {
        try {
            $payload = str_contains($raw, 'base64,') ? explode('base64,', $raw, 2)[1] : $raw;
            $decoded = base64_decode($payload, true);
            if ($decoded === false || strlen($decoded) < 100) {
                return null;
            }
            $dir = public_path('uploads/absensi');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            file_put_contents($dir . DIRECTORY_SEPARATOR . $filename, $decoded);
            return $filename;
        } catch (\Throwable) {
            return null;
        }
    }
}
