<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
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
        VerifyEmail::toMailUsing(static function (object $notifiable, string $url): MailMessage {
            return (new MailMessage)
                ->subject('Confirmez votre adresse e-mail')
                ->greeting('Bonjour,')
                ->line('Merci de vous être inscrit(e) sur Élégance Noce.')
                ->line('Confirmez votre adresse e-mail pour activer votre compte.')
                ->action('Confirmer mon adresse e-mail', $url)
                ->line('Si vous n’avez pas créé de compte, ignorez ce message.');
        });
    }
}
