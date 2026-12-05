{{-- Bar keranjang melayang di bawah layar (beranda). --}}
@if (($cartCount ?? 0) > 0)
    <div class="h-20"></div>
    <a href="{{ route('cart.index') }}"
       class="fixed inset-x-4 bottom-4 z-[1000] mx-auto flex max-w-xl animate-fade-up items-center justify-between rounded-full border-2 border-ink bg-ink px-5 py-3.5 text-white shadow-[4px_4px_0_0_#9dc08b] transition hover:-translate-y-0.5 [animation-delay:200ms]">
        <span class="flex items-center gap-2 text-sm font-semibold">
            <span @class(['grid size-7 place-items-center rounded-full bg-brand-300 text-xs font-extrabold text-ink', 'animate-bump [animation-delay:500ms]' => $bump ?? false]) data-cart-count>{{ $cartCount }}</span>
            porsi di keranjang
        </span>
        <span class="font-display font-extrabold">Lihat keranjang &rarr;</span>
    </a>
@endif
