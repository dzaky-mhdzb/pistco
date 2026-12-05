{{--
    Tombol keranjang di kartu menu: "+ Keranjang" atau "− jumlah +".
    Dipakai saat render awal dan dikirim ulang lewat AJAX (CartController::respond).
    Form ber-data-cart-form ditangani resources/js/cart.js tanpa refresh halaman;
    tanpa JS, form tetap bekerja seperti biasa.
--}}
@if ($isOpen && $jumlah > 0)
    <div class="flex items-center rounded-full border-2 border-ink bg-brand-700 text-white shadow-pop-sm" data-cart-stepper>
        <form method="POST" action="{{ route('cart.update', $menu) }}" data-cart-form>
            @csrf @method('PATCH')
            <input type="hidden" name="jumlah" value="{{ $jumlah - 1 }}">
            <button type="submit" class="rounded-l-full px-3.5 py-2 text-lg font-bold leading-none transition hover:bg-brand-800 active:scale-90" aria-label="Kurangi {{ $menu->nama }}">&minus;</button>
        </form>
        <span class="inline-block min-w-7 text-center font-extrabold" aria-live="polite" data-cart-qty>{{ $jumlah }}</span>
        <form method="POST" action="{{ route('cart.store', $menu) }}" data-cart-form data-cart-add>
            @csrf
            <button type="submit" class="rounded-r-full px-3.5 py-2 text-lg font-bold leading-none transition hover:bg-brand-800 active:scale-90 disabled:opacity-40" aria-label="Tambah {{ $menu->nama }}"
                @disabled($jumlah >= \App\Services\CartService::MAX_PER_ITEM)>+</button>
        </form>
    </div>
@elseif ($isOpen)
    <form method="POST" action="{{ route('cart.store', $menu) }}" data-cart-form data-cart-add>
        @csrf
        <button type="submit" class="btn-primary">+ Keranjang</button>
    </form>
@endif
