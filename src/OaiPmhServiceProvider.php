<?php

namespace Ottosmops\OaiPmh;

use Illuminate\Support\ServiceProvider;

class OaiPmhServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/oai-pmh.php', 'oai-pmh');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'oai-pmh');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/oai-pmh.php' => config_path('oai-pmh.php'),
            ], 'oai-pmh-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/oai-pmh'),
            ], 'oai-pmh-views');
        }
    }
}
