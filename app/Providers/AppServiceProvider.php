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

        // dompdf memakai base_path('public') jika dompdf.public_path kosong. Di hosting folder itu
        // tidak ada (isi public ada di htdocs/, diatur usePublicPath di htdocs/index.php), sehingga
        // Ekspor PDF gagal "Cannot resolve public path". Nilainya diisi saat dompdf dibuat, supaya
        // selalu mengikuti lokasi public yang berlaku.
        $this->app->beforeResolving('dompdf', function (): void {
            config(['dompdf.public_path' => $this->app->publicPath()]);
        });
    }
}
