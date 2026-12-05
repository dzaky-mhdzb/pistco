{{-- Badge jumlah porsi di ikon keranjang (header). $bump = beri animasi memantul. --}}
@if (($cartCount ?? 0) > 0)
    <span @class([
        'absolute -right-2 -top-2 grid min-w-6 place-items-center rounded-full border-2 border-ink bg-brand-700 px-1 text-[11px] font-extrabold text-white',
        'animate-bump [animation-delay:250ms]' => $bump ?? false,
    ]) data-cart-count>{{ $cartCount }}</span>
@endif
