<?php

namespace App\Http\Controllers;

use App\Http\Requests\CekStatusRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderStatusController extends Controller
{
    public function create(): View
    {
        return view('shop.status');
    }

    public function show(CekStatusRequest $request): View|RedirectResponse
    {
        $order = Order::with('items', 'poPeriod')
            ->where('kode', $request->validated('kode'))
            ->where('no_hp', $request->validated('no_hp'))
            ->first();

        if (! $order) {
            // Pesan sengaja umum supaya tidak membocorkan apakah kodenya ada.
            return back()->withInput()->withErrors(['kode' => 'Pesanan tidak ditemukan. Periksa kembali kode pesanan dan no. HP.']);
        }

        return view('shop.status', ['order' => $order]);
    }
}
