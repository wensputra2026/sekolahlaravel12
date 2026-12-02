<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceArchiveYearLock
{
    private const EXEMPT_PATHS = [
        'logout',
        'auth/*',
        'signin',
        'signin/*',
        'login',
        'switch-role/*',
        'profile',
        'profile/*',
        'gtk/profile',
        'gtk/profile/*',
        'gtk/wajah-mandiri',
        'gtk/wajah-mandiri/*',
        'admin/master/tahun_ajaran/switch',
        'admin/master/tahun_ajaran/toggle-lock/*',
        'admin/master/tahun_ajaran/set-active/*',
        'admin/master/tahun_ajaran/set_active/*',
        'admin/master/jadwal/check-conflict',
        'admin/utility',
        'admin/utility/*',
        'admin/backup',
        'admin/backup/*',
    ];

    private const LOCKED_ACADEMIC_PATTERNS = [
        'admin/master/*',
        'admin/akademik/*',
        'admin/kelulusan/*',
        'admin/jurnal*',
        'admin/asesmen*',
        'admin/remedial*',
        'admin/materi*',
        'gtk/jurnal*',
        'gtk/asesmen*',
        'gtk/remedial*',
        'gtk/perangkat*',
        'gtk/materi*',
        'gtk/guru-wali*',
        'gtk/guru_wali*',
        'gtk/wali-kelas*',
        'gtk/wali_kelas*',
        'gtk/kurikulum*',
        'gtk/tata-usaha/*',
        'gtk/tata_usaha/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        if (!auth()->check() || !function_exists('is_archive_year_locked') || !is_archive_year_locked()) {
            return $next($request);
        }

        foreach (self::EXEMPT_PATHS as $exempt) {
            if ($request->is($exempt)) {
                return $next($request);
            }
        }

        $isAcademicMutation = false;
        foreach (self::LOCKED_ACADEMIC_PATTERNS as $pattern) {
            if ($request->is($pattern)) {
                $isAcademicMutation = true;
                break;
            }
        }

        if (!$isAcademicMutation) {
            return $next($request);
        }

        $viewed = active_school_year();
        $label = $viewed ? ($viewed->year . ' (' . $viewed->semester . ')') : 'Tahun Ajaran Arsip';
        $message = "Mode Arsip Terkunci: data {$label} hanya dapat dilihat, dicetak, atau diekspor. Kembali ke Tahun Ajaran Aktif atau minta Admin membuka kunci sementara di Master Tahun Ajaran.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'error',
                'ok' => false,
                'message' => $message,
            ], 423);
        }

        return redirect()->back()->with('error', $message);
    }
}
