<?php

namespace App\Providers;

use App\Payments\GatewayManager;
use App\Payments\PaymentGateway;
use App\Services\Cart;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Cart::class, fn ($app) => new Cart($app['session.store']));

        // The gateway checkout uses is the one the admin activated (Admin → Payments).
        $this->app->bind(PaymentGateway::class, fn ($app) => $app->make(GatewayManager::class)->active());
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        View::composer('layouts.app', function ($view) {
            $view->with('cartCount', app(Cart::class)->count());
            $view->with('navGenres', \App\Models\Genre::orderBy('name')->get(['name', 'slug']));
        });
    }
}
