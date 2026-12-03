<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SeoRobotsHeader
{
    /**
     * Enforce strict search-engine indexing boundaries:
     * - Backend / Portal / Auth / API / Mobile / Print routes -> ALWAYS X-Robots-Tag: noindex, nofollow, noarchive
     * - Public frontend HTML pages -> X-Robots-Tag: index, follow, max-image-preview:large (unless thin search query)
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $route = $request->route();
        $routeMiddlewares = $route ? $route->gatherMiddleware() : [];
        $requiresAuth = in_array('auth', $routeMiddlewares, true)
            || in_array(\Illuminate\Auth\Middleware\Authenticate::class, $routeMiddlewares, true);

        $isPrivatePath = $request->is(
            'admin',
            'admin/*',
            'gtk/*',
            'siswa/*',
            'app',
            'app/*',
            'chat',
            'chat/*',
            'api/*',
            'signin',
            'login',
            'logout',
            'register',
            'dashboard',
            'notifications',
            'notifications/*',
            'buka-aplikasi',
            'download-apk/file',
            'ppdb/cetak/*',
            'ppdb/cari',
            'polling/*'
        );

        // Exception: /siswa/detail/{id} is a legacy public route, keep private only if authenticated backend
        if ($request->is('siswa/detail/*') && !$requiresAuth) {
            $isPrivatePath = false;
        }

        if ($requiresAuth || $isPrivatePath) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive', true);
            return $response;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($request->isMethod('GET') && str_contains(strtolower($contentType), 'text/html')) {
            if ($request->filled('keyword') || $request->filled('q') || $request->filled('search')) {
                $response->headers->set('X-Robots-Tag', 'noindex, follow', true);
            } else {
                $response->headers->set('X-Robots-Tag', 'index, follow, max-image-preview:large', true);
            }
        }

        return $response;
    }
}
