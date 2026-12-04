<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Http\Requests\CheckoutRequest;
use App\Models\PoPeriod;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function create(): View|RedirectResponse
    {
        $items = $this->cart->items();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        $period = PoPeriod::current();
        if (! $period?->isOpen()) {
            return redirect()->route('cart.index')->with('error', 'PO sedang ditutup, checkout tidak tersedia.');
        }

        return view('shop.checkout', [
            'items' => $items,
            'subtotal' => $items->sum('subtotal'),
            'period' => $period,
            'toko' => config('pist.toko'),
            'ongkir' => config('pist.ongkir'),
        ]);
    }

    public function store(CheckoutRequest $request, OrderService $orders): RedirectResponse
    {
        try {
            $order = $orders->create($request->validated(), $this->cart->items());
        } catch (CheckoutException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->cart->clear();

        // Signed URL: halaman bayar hanya bisa dibuka lewat link ini (tidak bisa ditebak dari kode pesanan).
        return redirect()->to(URL::signedRoute('pesanan.bayar', $order))
            ->with('success', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran.');
    }
}
