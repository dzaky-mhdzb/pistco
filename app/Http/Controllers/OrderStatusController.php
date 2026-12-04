<?php

namespace App\Http\Controllers;

use App\Http\Requests\CekStatusRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderStatusController extends Controller
{
    /** Jumlah pesanan maksimal yang ditampilkan untuk satu no. HP. */
    private const MAX_PESANAN = 20;

    public function create(): View
    {
        return view('shop.status');
    }

    /**
     * Cek status cukup memakai no. HP: tampilkan semua pesanan dengan nomor itu.
     * Karena tidak butuh kode pesanan, halaman ini sengaja TIDAK menampilkan
     * alamat dan nama lengkap (lihat view shop.status).
     */
    public function show(CekStatusRequest $request): View|RedirectResponse
    {
        $noHp = $request->validated('no_hp');

        $orders = Order::with('items', 'poPeriod')
            ->where('no_hp', $noHp)
            ->latest()
            ->limit(self::MAX_PESANAN)
            ->get();

        if ($orders->isEmpty()) {
            return back()->withInput()->withErrors(['no_hp' => 'Belum ada pesanan dengan no. HP ini.']);
        }

        return view('shop.status', ['orders' => $orders, 'noHp' => $noHp]);
    }
}
