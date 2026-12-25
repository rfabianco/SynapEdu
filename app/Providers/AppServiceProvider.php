<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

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
        if ($this->app->environment('production') && !in_array(request()->getHost(), ['localhost', '127.0.0.1'], true)) {
            URL::forceScheme('https');
        }
        // Optimización de rendimiento para SQLite en Windows/Hostinger (WAL + memoria RAM para índices)
        if (config('database.default') === 'sqlite') {
            try {
                $pdo = DB::connection()->getPdo();
                $pdo->exec('PRAGMA journal_mode = WAL;');
                $pdo->exec('PRAGMA synchronous = NORMAL;');
                $pdo->exec('PRAGMA temp_store = MEMORY;');
                $pdo->exec('PRAGMA cache_size = -32000;');
                $pdo->exec('PRAGMA busy_timeout = 5000;');
            } catch (\Throwable $e) {
                // Ignorar si la base de datos aún no existe durante instalación inicial
            }
        }
    }
}
