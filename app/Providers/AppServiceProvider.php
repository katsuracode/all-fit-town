<?php

namespace App\Providers;

use App\Mail\Transport\MailtrapSandboxTransport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Mail::extend('mailtrap_sandbox', function (array $config): MailtrapSandboxTransport {
            return new MailtrapSandboxTransport(
                apiToken: (string) ($config['api_token'] ?? config('services.mailtrap.api_token', '')),
                inboxId: (string) ($config['inbox_id'] ?? config('services.mailtrap.inbox_id', '')),
            );
        });
    }
}
