<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        // Always allow auth endpoints, admin panel, APK auto-update, health check, and static assets
        if ($request->is('signin', 'login', 'logout', 'auth/logout', 'admin', 'admin/*', 'api/mobile/version', 'download-apk/file', 'up', 'build/*', 'public-build/*', 'assets/*', 'uploads/*')) {
            return $next($request);
        }

        // Allow logged-in Administrators to browse freely during maintenance
        if (auth()->check() && auth()->user()?->isAdmin()) {
            return $next($request);
        }

        $settings = Cache::remember('app_maintenance_settings', 60, function () {
            try {
                if (!Schema::hasTable('settings')) {
                    return ['mode' => '0', 'message' => ''];
                }
                $rows = DB::table('settings')
                    ->whereIn('setting_key', ['maintenance_mode', 'maintenance_message'])
                    ->pluck('value', 'setting_key');

                return [
                    'mode' => (string) ($rows['maintenance_mode'] ?? '0'),
                    'message' => (string) ($rows['maintenance_message'] ?? ''),
                ];
            } catch (\Throwable) {
                return ['mode' => '0', 'message' => ''];
            }
        });

        if ($settings['mode'] === '1') {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $settings['message'] ?: 'Situs sedang dalam pemeliharaan sistem.',
                ], 503);
            }

            return response()->view('pages.errors.maintenance', [
                'title' => 'Pemeliharaan Sistem',
                'maintenanceMessage' => $settings['message'] ?: 'Situs web sedang dalam tahap pemeliharaan terjadwal untuk peningkatan performa dan layanan. Kami akan segera kembali!',
            ], 503);
        }

        return $next($request);
    }
}
