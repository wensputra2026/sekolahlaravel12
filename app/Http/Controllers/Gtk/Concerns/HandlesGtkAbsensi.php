<?php

namespace App\Http\Controllers\Gtk\Concerns;

use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesGtkAbsensi
{
    public function absensi(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $gtkId = $gtk->id ?? 0;
        $settings = $this->getActiveAbsensiSettings();
        $today = now()->toDateString();

        $todayLogs = DB::table('absensi')
            ->where('id_gtk', $gtkId)
            ->where('tanggal', $today)
            ->orderBy('jam', 'desc')
            ->get();

        $monthLogs = DB::table('absensi')
            ->where('id_gtk', $gtkId)
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam', 'desc')
            ->get();

        $dinasLuar = null;
        if (Schema::hasTable('dinas_luar')) {
            $dinasLuar = DB::table('dinas_luar')
                ->where('id_gtk', $gtkId)
                ->where('tanggal_mulai', '<=', $today)
                ->where('tanggal_selesai', '>=', $today)
                ->first();
        }

        $absensiSvc = app(\App\Services\AbsensiService::class);
        $waCfg = $absensiSvc->getWaReminderSettings();
        $strictSchoolOnly = ($waCfg['strict_school_location'] ?? '1') === '1';

        $faceService = app(\App\Services\FaceRecognitionService::class);
        $faceCfg = $faceService->getSettings($settings);
        $storedVec = $gtk ? $faceService->parseDescriptor($gtk->face_descriptor ?? null) : null;

        return view('pages.gtk.absensi', [
            'title' => 'Absensi Mandiri GTK',
            'gtk' => $gtk,
            'settings' => $settings,
            'strictSchoolOnly' => $strictSchoolOnly,
            'todayLogs' => $todayLogs,
            'monthLogs' => $monthLogs,
            'dinasLuar' => $dinasLuar,
            'stats' => $this->buildMonthlyAttendanceStats($monthLogs),
            'summary' => $this->buildVerificationSummary($monthLogs),
            'faceConfig' => [
                'enabled' => $faceCfg['enabled'],
                'liveness' => $faceCfg['liveness'],
                'threshold' => $faceCfg['threshold'],
                'enrolled' => $storedVec !== null,
                'descriptor' => $storedVec,
            ],
        ]);
    }

    public function submitAbsensi(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        if (!$gtk) {
            return $this->absensiResponse($request, false, 'Data GTK tidak ditemukan.');
        }

        $settings = $this->getActiveAbsensiSettings();
        $currentDate = now()->toDateString();
        $currentTime = now()->format('H:i:s');

        if (now()->isWeekend()) {
            return $this->absensiResponse(
                $request,
                false,
                'Hari libur akhir pekan (Sabtu/Minggu). Sekolah menerapkan 5 hari kerja (Senin–Jumat), sehingga absensi tidak dibuka hari ini.'
            );
        }

        $manualStatus = trim((string) ($request->input('manual_status') ?: ''));
        $rawStatus = trim((string) ($request->input('status') ?: ''));
        if ($manualStatus === '' && in_array($rawStatus, ['Izin', 'Sakit', 'Dinas Luar'], true)) {
            $manualStatus = $rawStatus;
        }

        $keterangan = trim((string) ($request->input('keterangan') ?: ''));

        // Mode 1: Laporan Ketidakhadiran Manual (Izin / Sakit / Dinas Luar)
        if ($manualStatus !== '') {
            if (!in_array($manualStatus, ['Izin', 'Sakit', 'Dinas Luar'], true)) {
                return $this->absensiResponse($request, false, 'Status ketidakhadiran tidak valid.');
            }
            if ($keterangan === '') {
                return $this->absensiResponse($request, false, 'Keterangan / alasan wajib diisi.');
            }

            $existingToday = DB::table('absensi')
                ->where('id_gtk', $gtk->id)
                ->where('tanggal', $currentDate)
                ->exists();

            if ($existingToday) {
                return $this->absensiResponse($request, false, 'Absensi atau laporan untuk hari ini sudah tercatat.');
            }

            $lampiranName = null;
            if ($request->hasFile('lampiran') && $request->file('lampiran')->isValid()) {
                $dir = public_path('uploads/absensi');
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $ext = strtolower($request->file('lampiran')->getClientOriginalExtension());
                $lampiranName = 'lampiran_gtk_' . $gtk->id . '_' . time() . '.' . $ext;
                $request->file('lampiran')->move($dir, $lampiranName);
            }

            DB::table('absensi')->insert([
                'user_id' => auth()->id(),
                'id_gtk' => $gtk->id,
                'tanggal' => $currentDate,
                'jam' => $currentTime,
                'jenis' => 'Masuk',
                'status' => $manualStatus,
                'status_konfirmasi' => 'Pending',
                'latitude' => 0,
                'longitude' => 0,
                'foto' => '',
                'lampiran' => $lampiranName,
                'jarak' => 0,
                'device_info' => 'Laporan manual GTK',
                'keterangan' => $keterangan,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            app(\App\Services\AbsensiService::class)->notifyGroupGtkAttendance(
                $gtk,
                'Masuk',
                (string) $manualStatus,
                (string) $currentDate,
                (string) $currentTime,
                $keterangan
            );

            $this->logGtkActivity('absensi_manual_gtk', "Mengajukan laporan {$manualStatus}: {$keterangan}");

            return $this->absensiResponse(
                $request,
                true,
                "Laporan {$manualStatus} berhasil dikirim dan menunggu verifikasi (Pending).",
                $manualStatus
            );
        }

        // Mode 2: Presensi Masuk / Pulang (Webcam + GPS / 1-Tap Dashboard)
        $type = trim((string) ($request->input('type') ?: $request->input('jenis') ?: 'Masuk'));
        if (!in_array($type, ['Masuk', 'Pulang'], true)) {
            return $this->absensiResponse($request, false, 'Jenis absensi harus Masuk atau Pulang.');
        }

        if (Schema::hasTable('dinas_luar')) {
            $onDinasLuar = DB::table('dinas_luar')
                ->where('id_gtk', $gtk->id)
                ->where('tanggal_mulai', '<=', $currentDate)
                ->where('tanggal_selesai', '>=', $currentDate)
                ->exists();
            if ($onDinasLuar) {
                return $this->absensiResponse($request, false, 'Anda sedang tercatat Dinas Luar hari ini.');
            }
        }

        $todayLogs = DB::table('absensi')
            ->where('id_gtk', $gtk->id)
            ->where('tanggal', $currentDate)
            ->get();

        if ($todayLogs->contains(fn ($l) => $l->jenis === $type)) {
            return $this->absensiResponse($request, false, 'Absensi ' . strtolower($type) . ' untuk hari ini sudah tercatat.');
        }

        if ($type === 'Pulang' && !$todayLogs->contains(fn ($l) => $l->jenis === 'Masuk')) {
            return $this->absensiResponse($request, false, 'Absensi pulang hanya bisa dilakukan setelah absen masuk.');
        }

        $lat = (float) ($request->input('latitude') ?: 0);
        $lng = (float) ($request->input('longitude') ?: 0);
        $absensiSvc = app(\App\Services\AbsensiService::class);
        $jarak = 0.0;

        if (abs($lat) >= 0.0001 && abs($lng) >= 0.0001 && !empty($settings->latitude) && !empty($settings->longitude)) {
            $jarak = $absensiSvc->calculateDistanceMeters(
                $lat,
                $lng,
                (float) $settings->latitude,
                (float) $settings->longitude
            );
        }

        $waCfg = $absensiSvc->getWaReminderSettings();
        $strictSchoolOnly = ($waCfg['strict_school_location'] ?? '1') === '1';
        $allowOutside = !$strictSchoolOnly && ((int) ($gtk->allow_outside_attendance ?? 0) === 1);
        $maxRadius = (float) ($settings->radius ?? 100);

        if (!$allowOutside) {
            if (abs($lat) < 0.0001 || abs($lng) < 0.0001) {
                return $this->absensiResponse(
                    $request,
                    false,
                    'Lokasi GPS perangkat tidak terbaca. Aktifkan GPS dan pastikan Anda berada di lokasi sekolah.'
                );
            }
            if ($maxRadius > 0 && $jarak > $maxRadius) {
                return $this->absensiResponse(
                    $request,
                    false,
                    'Anda berada di luar lokasi sekolah (' . round($jarak) . ' m dari batas radius ' . round($maxRadius) . ' m). Absensi wajib dilakukan di lokasi sekolah.'
                );
            }
        }

        // Server-side 128-D Face Recognition & Liveness Verification (Anti-Titip Absen)
        $faceService = app(\App\Services\FaceRecognitionService::class);
        $faceCfg = $faceService->getSettings($settings);
        $faceVerified = false;
        $faceScore = null;
        $livenessVerified = false;

        if ($faceCfg['enabled']) {
            if ($faceCfg['liveness'] && (int) $request->input('liveness_verified', 0) !== 1) {
                return $this->absensiResponse(
                    $request,
                    false,
                    'Uji kehidupan (anti-foto) belum terpenuhi. Kedipkan mata atau gerakkan kepala sedikit di depan kamera.'
                );
            }
            $check = $faceService->verify(
                $request->input('live_descriptor'),
                $gtk->face_descriptor ?? null,
                $faceCfg['threshold']
            );
            if (!$check['ok']) {
                return $this->absensiResponse($request, false, $check['message']);
            }
            $faceVerified = true;
            $faceScore = $check['similarity'];
            $livenessVerified = (int) $request->input('liveness_verified', 0) === 1;
        }

        // Time-Window & Auto Status Determination
        $forceStatus = trim((string) $request->input('force_status'));
        $status = 'Hadir';
        $statusLabel = 'Tepat Waktu';

        if ($type === 'Masuk') {
            $jamMasukSelesai = $settings->jam_masuk_selesai ?? '08:00:00';
            if ($currentTime > $jamMasukSelesai || $forceStatus === 'Izin Terlambat') {
                $status = 'Terlambat';
                $statusLabel = $forceStatus === 'Izin Terlambat' ? 'Terlambat (Izin)' : 'Terlambat';
                if ($forceStatus === 'Izin Terlambat' && $keterangan === '') {
                    $keterangan = 'Izin terlambat dilaporkan mandiri.';
                }
            } else {
                $status = 'Hadir';
                $statusLabel = 'Tepat Waktu';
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

        // Photo handling (base64 selfie or file upload)
        $fotoBase64 = (string) ($request->input('foto') ?: $request->input('foto_base64') ?: '');
        $imageName = '';
        if ($fotoBase64 !== '' && str_contains($fotoBase64, 'base64,')) {
            $imageName = $this->storeBase64AbsensiPhoto($fotoBase64, 'absensi_gtk_' . ($gtk->id) . '_' . time() . '.jpg') ?? '';
        } elseif ($request->hasFile('foto_file') && $request->file('foto_file')->isValid()) {
            $dir = public_path('uploads/absensi');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $imageName = 'absensi_gtk_' . ($gtk->id) . '_' . time() . '.' . $request->file('foto_file')->getClientOriginalExtension();
            $request->file('foto_file')->move($dir, $imageName);
        }

        $insertRow = [
            'user_id' => auth()->id(),
            'id_gtk' => $gtk->id,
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
            'device_info' => 'Mandiri GTK | ' . substr((string) $request->userAgent(), 0, 120),
            'keterangan' => $keterangan !== '' ? $keterangan : null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('absensi', 'face_verified')) {
            $insertRow['face_verified'] = $faceVerified ? 1 : 0;
            $insertRow['face_score'] = $faceScore;
            $insertRow['liveness_verified'] = $livenessVerified ? 1 : 0;
        }

        DB::table('absensi')->insert($insertRow);

        app(\App\Services\AbsensiService::class)->notifyGroupGtkAttendance(
            $gtk,
            (string) $type,
            (string) $statusLabel,
            (string) $insertRow['tanggal'],
            (string) $insertRow['jam'],
            $insertRow['keterangan'] ?? null,
            isset($insertRow['jarak']) ? (float) $insertRow['jarak'] : null
        );

        $this->logGtkActivity('absensi_gtk', "Presensi {$type} ({$statusLabel})");

        return $this->absensiResponse(
            $request,
            true,
            "Absensi {$type} ({$statusLabel}) berhasil dicatat.",
            $statusLabel
        );
    }

    public function absensiRekap(Request $request)
    {
        if ($request->get('export') === 'pdf') {
            return $this->absensiRekapPdf($request);
        }

        $gtk = $this->resolveGtk($request);
        $bulan = $this->resolveBulanParam($request);

        $rawLogs = DB::table('absensi')
            ->where('id_gtk', $gtk->id ?? 0)
            ->where('tanggal', 'like', $bulan . '%')
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam', 'desc')
            ->get();

        $processedLogs = $this->processAttendanceLogsWithDuration($rawLogs);

        return view('pages.gtk.absensi_rekap', [
            'title' => 'Rekap Absensi Bulanan GTK',
            'gtk' => $gtk,
            'bulan' => $bulan,
            'logs' => $processedLogs,
            'summary' => $this->buildVerificationSummary($rawLogs),
            'stats' => $this->buildMonthlyAttendanceStats($rawLogs),
            'isPrintMode' => $request->boolean('print'),
        ]);
    }

    public function absensiRekapPdf(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $bulan = $this->resolveBulanParam($request);
        $school = DB::table('school_identity')->first();

        $rawLogs = DB::table('absensi')
            ->where('id_gtk', $gtk->id ?? 0)
            ->where('tanggal', 'like', $bulan . '%')
            ->orderBy('tanggal', 'asc')
            ->orderBy('jam', 'asc')
            ->get();

        $processedLogs = $this->processAttendanceLogsWithDuration($rawLogs);

        return view('pages.gtk.absensi_rekap', [
            'title' => 'Cetak Rekap Absensi GTK — ' . format_bulan_tahun_indo($bulan),
            'gtk' => $gtk,
            'school' => $school,
            'bulan' => $bulan,
            'logs' => $processedLogs,
            'summary' => $this->buildVerificationSummary($rawLogs),
            'stats' => $this->buildMonthlyAttendanceStats($rawLogs),
            'isPrintMode' => true,
        ]);
    }

    public function absensiRekapExcel(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $bulan = $this->resolveBulanParam($request);
        $rawLogs = DB::table('absensi')
            ->where('id_gtk', $gtk->id ?? 0)
            ->where('tanggal', 'like', $bulan . '%')
            ->orderBy('tanggal', 'asc')
            ->orderBy('jam', 'asc')
            ->get();

        $logs = $this->processAttendanceLogsWithDuration($rawLogs);

        $data = $logs->map(fn ($l, $idx) => [
            $idx + 1,
            format_tanggal_indo($l->tanggal),
            substr((string) $l->jam, 0, 5),
            $l->jenis,
            $l->status,
            $l->status_konfirmasi ?: 'Disetujui',
            $l->jam_kerja ?: '-',
            $l->jarak ? round((float) $l->jarak) . ' m' : '-',
            $l->keterangan_full ?: ($l->keterangan ?: '-'),
        ])->all();

        return ExcelHelper::download(
            'rekap_absensi_gtk_' . $bulan . '.xlsx',
            ['No', 'Tanggal', 'Jam', 'Jenis', 'Status', 'Verifikasi', 'Jam Kerja', 'Jarak', 'Keterangan'],
            $data,
            'Rekap Absensi',
            'Rekap Absensi GTK (' . ($gtk->nama ?? '-') . ') — ' . format_bulan_tahun_indo($bulan)
        );
    }

    private function getActiveAbsensiSettings(): object
    {
        $row = Schema::hasTable('absensi_settings') ? DB::table('absensi_settings')->first() : null;

        return $row ?: (object) [
            'latitude' => -9.856500,
            'longitude' => 124.283000,
            'radius' => 150,
            'jam_masuk_mulai' => '06:00:00',
            'jam_masuk_selesai' => '07:30:00',
            'jam_pulang_mulai' => '13:30:00',
            'jam_pulang_selesai' => '18:00:00',
        ];
    }

    private function calculateHaversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * asin(min(1.0, sqrt($a)));

        return $earthRadius * $c;
    }

    private function storeBase64AbsensiPhoto(string $base64, string $filename): ?string
    {
        $parts = explode(',', $base64, 2);
        if (!isset($parts[1])) {
            return null;
        }
        $binary = base64_decode($parts[1], true);
        if ($binary === false) {
            return null;
        }
        $dir = public_path('uploads/absensi');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($dir . DIRECTORY_SEPARATOR . $filename, $binary);

        return $filename;
    }

    private function absensiResponse(Request $request, bool $ok, string $message, ?string $attendanceStatus = null)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => $ok ? 'success' : 'error',
                'message' => $message,
                'attendance_status' => $attendanceStatus,
            ], $ok ? 200 : 422);
        }

        return redirect()->back()->with($ok ? 'success' : 'error', $message);
    }

    private function resolveBulanParam(Request $request): string
    {
        if ($request->filled('bulan')) {
            return (string) $request->get('bulan');
        }
        if ($request->filled('month') && $request->filled('year')) {
            return sprintf('%04d-%02d', (int) $request->get('year'), (int) $request->get('month'));
        }

        return now()->format('Y-m');
    }

    private function buildMonthlyAttendanceStats($logs): array
    {
        $stats = [
            'Hadir' => 0,
            'Terlambat' => 0,
            'Izin' => 0,
            'Sakit' => 0,
            'Dinas Luar' => 0,
        ];

        foreach ($logs as $log) {
            if (($log->jenis ?? '') !== 'Masuk') {
                continue;
            }
            $st = (string) ($log->status ?? '');
            if (in_array($st, ['Hadir', 'Tepat Waktu'], true)) {
                $stats['Hadir']++;
            } elseif (isset($stats[$st])) {
                $stats[$st]++;
            }
        }

        return $stats;
    }

    private function buildVerificationSummary($logs): array
    {
        $summary = [
            'manual_reports' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
        ];

        foreach ($logs as $log) {
            $st = (string) ($log->status ?? '');
            if (!in_array($st, ['Izin', 'Sakit', 'Dinas Luar'], true)) {
                continue;
            }
            $summary['manual_reports']++;
            $conf = (string) ($log->status_konfirmasi ?: 'Pending');
            if ($conf === 'Disetujui') {
                $summary['approved']++;
            } elseif ($conf === 'Ditolak') {
                $summary['rejected']++;
            } else {
                $summary['pending']++;
            }
        }

        return $summary;
    }

    private function processAttendanceLogsWithDuration($logs)
    {
        $grouped = [];
        foreach ($logs as $log) {
            $d = $log->tanggal;
            if (!isset($grouped[$d])) {
                $grouped[$d] = ['masuk' => null, 'pulang' => null, 'reasons' => []];
            }
            if ($log->jenis === 'Masuk' && $grouped[$d]['masuk'] === null) {
                $grouped[$d]['masuk'] = $log;
            }
            if ($log->jenis === 'Pulang') {
                $grouped[$d]['pulang'] = $log;
            }
            if (!empty($log->keterangan)) {
                $grouped[$d]['reasons'][] = $log->keterangan;
            }
        }

        return $logs->map(function ($log) use ($grouped) {
            $g = $grouped[$log->tanggal] ?? null;
            $durasi = '-';
            if ($g && $g['masuk'] && $g['pulang']) {
                try {
                    $start = new \DateTime($g['masuk']->tanggal . ' ' . $g['masuk']->jam);
                    $end = new \DateTime($g['pulang']->tanggal . ' ' . $g['pulang']->jam);
                    if ($end > $start) {
                        $diff = $start->diff($end);
                        $durasi = $diff->format('%h j %i m');
                    }
                } catch (\Throwable $e) {
                    $durasi = '-';
                }
            }
            $isManual = in_array($log->status, ['Izin', 'Sakit', 'Dinas Luar'], true);
            $log->jam_kerja = $durasi;
            $log->is_manual = $isManual;
            $log->status_konfirmasi = $log->status_konfirmasi ?: ($isManual ? 'Pending' : 'Disetujui');
            $log->keterangan_full = $g ? implode(', ', array_unique($g['reasons'])) : ($log->keterangan ?? '');

            return $log;
        });
    }
}
