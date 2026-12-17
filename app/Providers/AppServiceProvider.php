<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // SSL hosting dipasang di proxy, jadi semua URL dipaksa https agar CSS/JS tidak diblokir
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
