<?php

namespace App\Services;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Models\PoPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private ShippingService $shipping) {}

    /**
     * Simpan pesanan baru.
     *
     * Semua langkah dijalankan dalam satu transaksi. Baris periode PO dikunci
     * (lockForUpdate) supaya dua checkout yang bersamaan tidak bisa membuat
     * kuota terlampaui atau mendapat nomor urut kode yang sama.
     *
     * @param  array{nama_pembeli: string, no_hp: string, metode: string, alamat?: ?string, catatan?: ?string, latitude?: ?float, longitude?: ?float}  $data
     * @param  Collection<int, object{menu: \App\Models\Menu, jumlah: int, subtotal: int}>  $items
     *
     * @throws CheckoutException
     */
    public function create(array $data, Collection $items): Order
    {
        if ($items->isEmpty()) {
            throw new CheckoutException('Keranjang masih kosong.');
        }

        return DB::transaction(function () use ($data, $items) {
            $period = PoPeriod::where('is_active', true)->latest('id')->lockForUpdate()->first();

            if (! $period || ! $period->isOpen()) {
                throw new CheckoutException('Maaf, PO sedang ditutup. Pesanan tidak dapat diproses.');
            }

            $porsi = $items->sum('jumlah');
            $sisa = $period->sisaKuota();
            if ($porsi > $sisa) {
                throw new CheckoutException($sisa === 0
                    ? 'Maaf, kuota PO periode ini sudah penuh.'
                    : "Maaf, kuota PO tinggal {$sisa} porsi. Kurangi jumlah pesanan kamu ({$porsi} porsi).");
            }

            $metode = OrderMethod::from($data['metode']);
            $lokasi = ['alamat' => null, 'latitude' => null, 'longitude' => null, 'jarak_km' => null, 'ongkir' => 0];

            if ($metode === OrderMethod::Diantar) {
                $jarak = $this->shipping->distanceKm((float) $data['latitude'], (float) $data['longitude']);
                if (! $this->shipping->isWithinRange($jarak)) {
                    throw new CheckoutException(sprintf(
                        'Lokasi kamu berjarak %s km, di luar jangkauan pengiriman (maks %s km). Silakan pilih "Ambil Sendiri".',
                        number_format($jarak, 1, ',', '.'),
                        config('pist.ongkir.max_km'),
                    ));
                }

                $lokasi = [
                    'alamat' => $data['alamat'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'jarak_km' => $jarak,
                    'ongkir' => $this->shipping->cost($jarak),
                ];
            }

            $subtotal = $items->sum('subtotal');

            $order = Order::create([
                'kode' => $this->generateKode(),
                'po_period_id' => $period->id,
                'nama_pembeli' => $data['nama_pembeli'],
                'no_hp' => $data['no_hp'],
                'metode' => $metode,
                'catatan' => $data['catatan'] ?? null,
                'subtotal' => $subtotal,
                'total' => $subtotal + $lokasi['ongkir'],
                'status' => OrderStatus::MenungguPembayaran,
            ] + $lokasi);

            foreach ($items as $item) {
                $order->items()->create([
                    'menu_id' => $item->menu->id,
                    'nama_menu' => $item->menu->nama,
                    'harga_satuan' => $item->menu->harga,
                    'jumlah' => $item->jumlah,
                    'subtotal' => $item->subtotal,
                ]);
            }

            return $order;
        });
    }

    /** Kode unik format PIST-YYYYMMDD-NNNN, nomor urut mulai dari 0001 setiap hari. */
    private function generateKode(): string
    {
        $prefix = 'PIST-'.now()->format('Ymd').'-';

        $last = Order::where('kode', 'like', $prefix.'%')
            ->orderByDesc('kode')
            ->lockForUpdate()
            ->value('kode');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
