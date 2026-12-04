<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * Pembayaran SIMULASI: hanya menampilkan gambar QRIS dummy.
 * Tidak ada uang yang berpindah dan tidak ada payment gateway.
 */
class PaymentController extends Controller
{
    public function show(Order $order): View
    {
        $order->load('items', 'poPeriod');

        return view('shop.payment', [
            'order' => $order,
            'sudahBayarUrl' => URL::signedRoute('pesanan.sudah-bayar', $order),
        ]);
    }

    /** Pembeli menekan "Sudah Bayar" → status menunggu_verifikasi + catat waktu klik. */
    public function confirm(Order $order): RedirectResponse
    {
        // Update bersyarat: aman jika tombol diklik dua kali atau dari dua tab sekaligus.
        $updated = Order::whereKey($order->id)
            ->where('status', OrderStatus::MenungguPembayaran->value)
            ->update([
                'status' => OrderStatus::MenungguVerifikasi->value,
                'dibayar_diklik_at' => now(),
            ]);

        $back = redirect()->to(URL::signedRoute('pesanan.bayar', $order));

        // "terima_kasih" memunculkan pop-up ucapan terima kasih sekali saja di halaman berikutnya.
        return $updated
            ? $back->with('terima_kasih', true)
            : $back->with('error', 'Status pesanan ini sudah tidak menunggu pembayaran.');
    }
}
