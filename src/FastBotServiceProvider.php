<?php

namespace Rashidli\FastBot;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Rashidli\FastBot\Console\Commands\FastBotDaily;
use Rashidli\FastBot\Console\Commands\FastBotImportHistory;
use Rashidli\FastBot\Console\Commands\FastBotSyncAccounts;

class FastBotServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/fastbot.php', 'fastbot');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'fastbot');
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        if (config('fastbot.public.enabled')) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/public.php');
        }
        $this->loadRoutesFrom(__DIR__ . '/../routes/admin.php');

        if ($this->app->runningInConsole()) {
            $this->commands([
                FastBotDaily::class,
                FastBotSyncAccounts::class,
                FastBotImportHistory::class,
            ]);

            $this->publishes([__DIR__ . '/../config/fastbot.php' => config_path('fastbot.php')], 'fastbot-config');
            $this->publishes([__DIR__ . '/../resources/views' => resource_path('views/vendor/fastbot')], 'fastbot-views');
        }
    }
}
