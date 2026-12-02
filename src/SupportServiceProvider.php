<?php

namespace Hibira\FilamentSupport;

use Hibira\FilamentSupport\Console\WebhookCommand;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class SupportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/hibira-support.php', 'hibira-support');
        $this->app->singleton(Realtime::class);
        $this->app->singleton(LiveChatApi::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'hibira-support');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'hibira-support');

        if (! $this->app->routesAreCached()) {
            // Outside the web middleware: Hibira signs the request instead of a CSRF token.
            Route::post(trim((string) config('hibira-support.webhook_path', 'hibira-support/webhook'), '/'), Webhook::class)
                ->name('hibira-support.webhook');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([WebhookCommand::class]);

            $this->publishes([
                __DIR__.'/../config/hibira-support.php' => config_path('hibira-support.php'),
            ], 'hibira-support-config');

            $this->publishes([
                __DIR__.'/../resources/lang' => $this->app->langPath('vendor/hibira-support'),
            ], 'hibira-support-translations');
        }
    }
}
