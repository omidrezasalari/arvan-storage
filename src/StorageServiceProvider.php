<?php

namespace Omidrezasalari\ArvanStorage;

use Illuminate\Support\ServiceProvider;

class StorageServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/config/arvan_config.php', 'arvan_config');

        // Bind the main service to both the class name and a string accessor for the facade
        $this->app->singleton(ArvanStorage::class, function ($app) {
            return new ArvanStorage();
        });

        $this->app->alias(ArvanStorage::class, 'arvan-storage');

    }

    public function boot()
    {
        $this->publishes([
            __DIR__ . '/config/arvan_config.php' => config_path('arvan_config.php')
        ], 'arvan_config');
    }
}
