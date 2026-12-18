<?php

namespace App\Providers;

use App\Services\Frontol\FrontolConnection;
use App\Services\Frontol\SettingsStore;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(FrontolConnection::class, function () {
            return new FrontolConnection(config('frontol'));
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Values saved on /settings override FRONTOL_* from .env.
        SettingsStore::applyToConfig();

        // Display language chosen on /settings.
        $this->app->setLocale(\App\Support\Appearance::locale());
    }
}
