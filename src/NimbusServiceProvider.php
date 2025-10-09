<?php

namespace Nimbus\Laravel;

use Illuminate\Support\ServiceProvider;

class NimbusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/nimbus.php', 'nimbus');

        $this->app->singleton(NimbusManager::class, function ($app) {
            return new NimbusManager($app);
        });

        $this->app->singleton(JwtManager::class, function ($app) {
            return new JwtManager(config('nimbus.jwt'));
        });

        $this->app->singleton(ProviderRegistry::class, function ($app) {
            return new ProviderRegistry(config('nimbus.providers', []));
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/nimbus.php' => config_path('nimbus.php'),
            ], 'nimbus-config');

        }

        $this->loadRoutesFrom(__DIR__.'/../routes/nimbus.php');
    }
}

