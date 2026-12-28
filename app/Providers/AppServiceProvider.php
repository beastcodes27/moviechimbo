<?php

namespace App\Providers;

use App\Models\Genre;
use App\Payments\GatewayManager;
use App\Payments\PaymentGateway;
use Illuminate\Auth\Events\Login;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {

        // The gateway checkout uses is the one the admin activated (Admin → Payments).
        $this->app->bind(PaymentGateway::class, fn ($app) => $app->make(GatewayManager::class)->active());
    }

    public function boot(): void
    {
        // Track sign-ins (login, registration and "remember me" all fire this).
        Event::listen(Login::class, function ($event) {
            $user = $event->user;
            $user::withoutTimestamps(fn () => $user->forceFill(['last_login_at' => now(), 'last_seen_at' => now()])->saveQuietly());
        });

        Paginator::useTailwind();

        View::composer('layouts.app', function ($view) {
            $view->with('navGenres', Genre::orderBy('name')->get(['name', 'slug']));
        });
    }
}
