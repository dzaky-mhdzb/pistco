<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4a6741">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @include('partials.animation-boot')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-cream-50 text-ink antialiased selection:bg-brand-300">
    <header data-site-header style="view-transition-name: site-header" class="sticky top-0 z-[1000] border-b-2 border-ink bg-cream-50/95 backdrop-blur">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('home') }}" class="group flex items-center gap-2">
                <span class="grid size-10 -rotate-6 place-items-center rounded-2xl border-2 border-ink bg-brand-300 font-display text-sm font-extrabold shadow-pop-sm transition group-hover:rotate-0">P&amp;C</span>
                <span class="font-display text-xl font-extrabold tracking-tight">PIST<span class="text-brand-600">&amp;</span>CO</span>
            </a>
            <nav class="flex items-center gap-2 text-sm font-bold">
                <a href="{{ route('status.create') }}" @class([
                    'rounded-full border-2 px-3 py-1.5 transition',
                    'border-ink bg-brand-200' => request()->routeIs('status.*'),
                    'border-transparent hover:border-ink' => ! request()->routeIs('status.*'),
                ])>Cek Pesanan</a>
                <a href="{{ route('cart.index') }}" aria-label="Keranjang"
                   class="relative grid size-10 place-items-center rounded-full border-2 border-ink bg-white shadow-pop-sm transition hover:-translate-y-0.5 {{ request()->routeIs('cart.*') ? 'bg-brand-200' : '' }}">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z" />
                    </svg>
                    @if (($cartCount ?? 0) > 0)
                        {{-- Badge memantul tepat setelah menu ditambahkan --}}
                        <span @class([
                            'absolute -right-2 -top-2 grid min-w-6 place-items-center rounded-full border-2 border-ink bg-brand-700 px-1 text-[11px] font-extrabold text-white',
                            'animate-bump [animation-delay:250ms]' => session('success'),
                        ])>{{ $cartCount }}</span>
                    @endif
                </a>
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-6">
        @include('partials.flash')
        @yield('content')
    </main>

    <footer class="mt-10 overflow-hidden border-t-2 border-ink bg-brand-700 text-brand-50">
        <div class="mx-auto grid max-w-5xl gap-6 px-4 pt-10 sm:grid-cols-3">
            <div>
                <p class="font-display text-lg font-extrabold">Pistachio everything 💚</p>
                <p class="mt-1 text-sm text-brand-100/80">Pre-order dessert &amp; minuman pistachio di sekitar {{ config('pist.toko.nama') }}.</p>
            </div>
            <div class="text-sm">
                <p class="font-bold">Jelajahi</p>
                <ul class="mt-2 space-y-1 text-brand-100/80">
                    <li><a href="{{ route('home') }}#menu" class="hover:text-white hover:underline">Menu</a></li>
                    <li><a href="{{ route('status.create') }}" class="hover:text-white hover:underline">Cek pesanan</a></li>
                    <li><a href="{{ route('home') }}#faq" class="hover:text-white hover:underline">FAQ</a></li>
                </ul>
            </div>
            <div class="text-sm">
                <p class="font-bold">Info</p>
                <p class="mt-2 text-brand-100/80">Gratis ongkir {{ config('pist.ongkir.gratis_km') }} km pertama.<br>Proyek tugas kuliah &mdash; pembayaran hanya simulasi.</p>
            </div>
        </div>
        <p class="mx-auto max-w-5xl select-none px-2 pt-6 text-center font-display text-[22vw] font-extrabold leading-[0.8] tracking-tighter text-brand-300 sm:text-[11rem]" aria-hidden="true">PIST&amp;CO</p>
        <p class="border-t border-brand-600 py-3 text-center text-xs text-brand-100/70">&copy; {{ date('Y') }} PIST &amp; CO</p>
    </footer>

    @stack('scripts')
</body>
</html>
