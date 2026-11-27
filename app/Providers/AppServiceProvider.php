<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        /*
         * Mencegah N+1 query secara tidak sengaja saat development.
         * Dimatikan di production agar relasi yang belum di-eager load
         * tidak menimbulkan error bagi pengguna.
         */
        Model::preventLazyLoading($this->app->isLocal());

        // Membantu mendeteksi nama atribut yang salah saat pengisian massal.
        Model::preventSilentlyDiscardingAttributes($this->app->isLocal());

        // Shared hosting (InfinityFree) dan Render mengakhiri TLS di proxy.
        // Paksa skema https agar aset tidak mixed-content di produksi.
        if ($this->app->environment('production') && env('FORCE_HTTPS', true)) {
            URL::forceScheme('https');
        }
    }
}
