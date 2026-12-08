<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\AbsensiService;
use App\Services\FaceRecognitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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

        $record = $isGtk
            ? DB::table('gtk')->where('id', $gtkId)->first(['id', 'nama', 'face_descriptor', 'allow_outside_attendance'])
            : ($siswaId ? DB::table('siswa')->where('id', $siswaId)->first(['id', 'nama', 'face_descriptor']) : null);

        $storedVec = $record ? $this->faceService->parseDescriptor($record->face_descriptor ?? null) : null;

        $todayLogs = Schema::hasTable('absensi')
            ? DB::table('absensi')
                ->where('tanggal', $today)
                ->when($isGtk, fn ($q) => $q->where('id_gtk', $gtkId))
                ->when(!$isGtk && $siswaId, fn ($q) => $q->where('id_siswa', $siswaId))
                ->orderByDesc('jam')
                ->get(['id', 'jenis', 'status', 'jam', 'jarak', 'status_konfirmasi'])
            : collect();

        return $this->ok([
            'server_date' => $today,
            'server_time' => now()->format('H:i:s'),
            'school_location' => [
                'latitude' => (float) ($settings->latitude ?? 0),
                'longitude' => (float) ($settings->longitude ?? 0),
                'radius_meters' => (float) ($settings->radius ?? 100),
            ],
            'face_config' => [
                'enabled' => $faceCfg['enabled'],
                'liveness' => $faceCfg['liveness'],
                'threshold' => $faceCfg['threshold'],
                'enrolled' => $storedVec !== null,
            ],
            'today_logs' => $todayLogs,
        ]);
    }
}
