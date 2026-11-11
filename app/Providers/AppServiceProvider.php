<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Laravels Standard-Provider für eigene Dienste beim Start der Anwendung. Die Anwendung braucht hier nichts.
 */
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
        //
    }
}
