<?php

namespace App\Providers;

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

        $this->app->bind(PaymentGateway::class, function ($app) {
            $key = config('shop.gateway');
            $class = config("shop.gateways.{$key}")
                ?? throw new \RuntimeException("Unknown payment gateway [{$key}].");

            return $app->make($class);
        });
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
