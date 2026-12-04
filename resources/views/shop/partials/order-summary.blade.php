{{-- Rincian item + subtotal/ongkir/total sebuah pesanan. --}}
<ul class="space-y-1 text-sm">
    @foreach ($order->items as $item)
        <li class="flex justify-between gap-3">
            <span>{{ $item->jumlah }}&times; {{ $item->nama_menu }} <span class="text-stone-400">@ {{ rupiah($item->harga_satuan) }}</span></span>
            <span>{{ rupiah($item->subtotal) }}</span>
        </li>
    @endforeach
</ul>
<dl class="mt-3 space-y-1 border-t border-stone-200 pt-3 text-sm">
    <div class="flex justify-between"><dt class="text-stone-600">Subtotal</dt><dd>{{ rupiah($order->subtotal) }}</dd></div>
    <div class="flex justify-between">
        <dt class="text-stone-600">
            Ongkir
            @if ($order->jarak_km !== null)
                <span class="text-stone-400">(±{{ str_replace('.', ',', rtrim(rtrim($order->jarak_km, '0'), '.')) }} km)</span>
            @endif
        </dt>
        <dd>{{ $order->metode === \App\Enums\OrderMethod::Diantar && $order->ongkir === 0 ? 'Gratis' : rupiah($order->ongkir) }}</dd>
    </div>
    <div class="flex justify-between pt-1 text-base font-bold"><dt>Total</dt><dd class="text-brand-700">{{ rupiah($order->total) }}</dd></div>
</dl>
