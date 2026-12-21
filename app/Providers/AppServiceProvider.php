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
        // Settings live in SQLite, see SettingsStore. Tests must not touch the real file.
        if (!$this->app->runningUnitTests()) {
            SettingsStore::applyToConfig();
        }

        // Display language chosen on /settings.
        $this->app->setLocale(\App\Support\Appearance::locale());
    }
}
