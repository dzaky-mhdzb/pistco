{{-- Foto menu, atau ilustrasi placeholder (emoji sesuai nama menu) jika belum ada foto. --}}
@if ($menu->foto_url)
    <img src="{{ $menu->foto_url }}" alt="{{ $menu->nama }}" loading="lazy" class="{{ $class }} object-cover">
@else
    @php
        $nama = strtolower($menu->nama);
        $emoji = collect([
            'cheesecake' => '🍰', 'croissant' => '🥐', 'brownie' => '🍪', 'cookie' => '🍪',
            'latte' => '☕', 'milk' => '🥛', 'berry' => '🍓',
            'kopi' => '☕', 'teh' => '🧋', 'es ' => '🥤', 'jus' => '🧃',
            'pisang' => '🍌', 'dimsum' => '🥟', 'rice' => '🍚', 'nasi' => '🍚',
            'ayam' => '🍗', 'mie' => '🍜', 'roti' => '🍞', 'kue' => '🍰', 'donat' => '🍩',
            'sate' => '🍢', 'burger' => '🍔', 'pizza' => '🍕', 'salad' => '🥗',
        ])->first(fn ($e, $kata) => str_contains($nama, $kata), '🍽️');
    @endphp
    <div class="{{ $class }} relative grid place-items-center overflow-hidden bg-gradient-to-br from-brand-100 via-brand-200 to-cream" aria-hidden="true">
        <div class="absolute -right-4 -top-4 size-1/2 rounded-full bg-white/40"></div>
        <div class="absolute -bottom-6 -left-6 size-2/3 rounded-full bg-brand-200/40"></div>
        <span class="relative drop-shadow-sm {{ $emojiClass ?? 'text-4xl' }}">{{ $emoji }}</span>
    </div>
@endif
