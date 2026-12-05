{{-- Stiker "N× di keranjang" di pojok foto menu. --}}
@if ($jumlah > 0)
    <span class="absolute right-2 top-2 animate-pop-in">
        <span class="sticker rotate-3 bg-brand-700 text-white">{{ $jumlah }}× di keranjang</span>
    </span>
@endif
