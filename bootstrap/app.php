<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            \App\Http\Middleware\CheckMaintenanceMode::class,
            \App\Http\Middleware\EnforcePortalAccess::class,
            \App\Http\Middleware\EnforceArchiveYearLock::class,
            \App\Http\Middleware\SeoRobotsHeader::class,
            \App\Http\Middleware\MinifyPublicHtml::class,
            \App\Http\Middleware\RecordUserActivity::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, \Illuminate\Http\Request $request) {
            if ($response->getStatusCode() !== 419) {
                return $response;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi halaman telah berakhir. Silakan muat ulang halaman.',
                ], 419);
            }

            if ($request->is('logout', 'auth/logout')) {
                try {
                    \Illuminate\Support\Facades\Auth::logout();
                    if ($request->hasSession()) {
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();
                    }
                } catch (\Throwable) {
                }

                return redirect()->route('signin')->with('success', 'Sesi Anda telah berakhir. Silakan login kembali.');
            }

            $previous = url()->previous();
            $isInvalidPrevious = ! $previous
                || $previous === $request->fullUrl()
                || str_contains($previous, '/logout');
            $target = $request->is('signin', 'login') || $isInvalidPrevious
                ? route('signin')
                : $previous;

            return redirect()->to($target)
                ->withInput($request->except('password', 'password_confirmation', '_token'))
                ->with('error', 'Sesi halaman telah berakhir karena terlalu lama tidak aktif. Silakan coba lagi.');
        });
    })->create();
