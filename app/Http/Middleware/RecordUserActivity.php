<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RecordUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        ActivityLogService::recordRequest($request, $response);

        // Prevent Android WebView from serving stale cached HTML (e.g. old avatar on Back button)
        if (
            Auth::check()
            && strtoupper($request->method()) === 'GET'
            && $request->is('app', 'app/*', 'siswa', 'siswa/*', 'gtk', 'gtk/*', 'chat', 'chat/*', 'profile', 'profile/*')
            && !$response->headers->has('Cache-Control')
        ) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
