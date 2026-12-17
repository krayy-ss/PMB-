<?php

namespace App\Providers;

use App\Mail\Transport\GmailApiTransport;
use Google\Client as GoogleClient;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Mail;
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
        Paginator::useBootstrapFive();

        Mail::extend('gmail-api', function (array $config): GmailApiTransport {
            $client = new GoogleClient;
            $client->setClientId((string) ($config['client_id'] ?? ''));
            $client->setClientSecret((string) ($config['client_secret'] ?? ''));
            $client->setAccessType('offline');
            $client->setPrompt('consent');
            $client->setScopes([(string) ($config['scope'] ?? 'https://www.googleapis.com/auth/gmail.send')]);
            $client->setRedirectUri((string) ($config['redirect_uri'] ?? ''));

            return new GmailApiTransport(
                $client,
                (string) ($config['sender_email'] ?? config('mail.from.address')),
                (string) config('mail.from.name', 'PMB MIC'),
                (string) ($config['refresh_token'] ?? ''),
            );
        });
    }
}
