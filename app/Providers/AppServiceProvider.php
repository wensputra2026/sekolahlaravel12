<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (file_exists(app_path('Helpers/helpers.php'))) {
            require_once app_path('Helpers/helpers.php');
        }
        if (file_exists(app_path('Helpers/frontend_helper.php'))) {
            require_once app_path('Helpers/frontend_helper.php');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.tailwind');

        // Indonesian Locale for Carbon & Time
        \Illuminate\Support\Carbon::setLocale('id');
        @setlocale(LC_TIME, 'id_ID.utf8', 'indonesia', 'id_ID', 'id');

        // Force HTTPS in production
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // Blade Component Aliases for main feature modules
        $paths = [
            'dashboard' => 'views/components/main/dashboard',
            'finance' => 'views/components/main/dashboard/finance',
            'hr' => 'views/components/main/dashboard/hr',
            'logistics' => 'views/components/main/dashboard/logistics',
            'sales' => 'views/components/main/dashboard/sales',
            'ai-dashboard' => 'views/components/main/dashboard/ai',
            'ai' => 'views/components/main/ai-assistant',
            'ecommerce' => 'views/components/main/e-commerce',
            'form' => 'views/components/main/forms',
            'profile' => 'views/components/main/profile',
            'tables' => 'views/components/main/tables',
            'task' => 'views/components/main/task',
            'faq' => 'views/components/main/pages/faq',
            'file-manager' => 'views/components/main/pages/file-manager',
            'pricing' => 'views/components/main/pages/pricing-tables',
            'integration' => 'views/components/main/pages/integrations',
        ];

        foreach ($paths as $prefix => $relPath) {
            $fullPath = resource_path($relPath);
            if (is_dir($fullPath)) {
                Blade::anonymousComponentPath($fullPath, $prefix);
            }
        }
    }
}