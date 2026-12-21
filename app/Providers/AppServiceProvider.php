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

        // Connection with values typed on /settings that may not be saved yet.
        $this->app->bind('frontol.connect', function ($app, array $with) {
            return new FrontolConnection($with['config']);
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Settings live in the database, see SettingsStore. Tests load them themselves.
        if (!$this->app->runningUnitTests()) {
            $this->createSqliteFile();
            SettingsStore::applyToConfig();
        }

        // Display language chosen on /settings.
        $this->app->setLocale(\App\Support\Appearance::locale());
    }

    /** Laravel does not create the SQLite file itself, so even `migrate` would fail on a new PC. */
    private function createSqliteFile()
    {
        $connection = config('database.connections.' . config('database.default'));

        if (($connection['driver'] ?? '') === 'sqlite' && $connection['database'] !== ':memory:' && !file_exists($connection['database'])) {
            @touch($connection['database']);
        }
    }
}
