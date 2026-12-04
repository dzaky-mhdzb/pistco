<?php

namespace App\Providers;

use App\Services\CartService;
use Carbon\Carbon;
use Illuminate\Support\Facades\View;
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
        // Nama hari/bulan dalam bahasa Indonesia, misalnya "Jumat, 11 Desember 2026".
        Carbon::setLocale(config('app.locale'));

        // Jumlah item keranjang untuk badge di header.
        View::composer(['layouts.app', 'shop.*'], function ($view) {
            $view->with('cartCount', app(CartService::class)->count());
        });
    }
}
