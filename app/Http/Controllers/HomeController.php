<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\PoPeriod;
use App\Services\CartService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(CartService $cart): View
    {
        $period = PoPeriod::current();

        return view('shop.home', [
            'menus' => Menu::active()->orderBy('kategori')->orderBy('nama')->get(),
            'period' => $period,
            'isOpen' => $period?->isOpen() ?? false,
            'sisaKuota' => $period?->sisaKuota(),
            'kuota' => $period?->statusKuota(), // persen, warna bar & teks sesuai tingkat keterisian
            'cart' => $cart->raw(), // [menu_id => jumlah] untuk tombol +/− di kartu menu
        ]);
    }
}
