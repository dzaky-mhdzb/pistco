<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PoPeriodController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman pembeli (publik)
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');

Route::prefix('keranjang')->name('cart.')->controller(CartController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/{menu}', 'store')->name('store');
    Route::patch('/{menu}', 'update')->name('update');
    Route::delete('/{menu}', 'destroy')->name('destroy');
});

Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');

// Halaman pembayaran (simulasi) hanya bisa dibuka lewat signed URL.
Route::middleware('signed')->controller(PaymentController::class)->group(function () {
    Route::get('/pesanan/{order}/bayar', 'show')->name('pesanan.bayar');
    Route::post('/pesanan/{order}/sudah-bayar', 'confirm')->middleware('throttle:10,1')->name('pesanan.sudah-bayar');
});

Route::get('/cek-pesanan', [OrderStatusController::class, 'create'])->name('status.create');
Route::post('/cek-pesanan', [OrderStatusController::class, 'show'])->middleware('throttle:10,1')->name('status.show');

/*
|--------------------------------------------------------------------------
| Admin (prefix /admin)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [LoginController::class, 'create'])->name('login');
        Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    });

    // Semua halaman di bawah ini wajib login.
    Route::middleware('auth')->group(function () {
        Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('/pesanan/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');

        Route::resource('menu', MenuController::class)->except('show')->names('menus');
        Route::patch('/menu/{menu}/toggle', [MenuController::class, 'toggle'])->name('menus.toggle');

        Route::resource('periode', PoPeriodController::class)->except('show')
            ->parameters(['periode' => 'period'])->names('periods');
        Route::patch('/periode/{period}/toggle', [PoPeriodController::class, 'toggle'])->name('periods.toggle');
    });
});
