<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@hasSection('title')@yield('title') · @endif Admin {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @include('partials.animation-boot')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 text-stone-800 antialiased">
    @php
        $nav = [
            ['admin.dashboard', 'admin.dashboard', 'Dashboard'],
            ['admin.orders.index', 'admin.orders.*', 'Pesanan'],
            ['admin.menus.index', 'admin.menus.*', 'Menu'],
            ['admin.periods.index', 'admin.periods.*', 'Periode PO'],
        ];
    @endphp
    <header class="sticky top-0 z-50 border-b-2 border-ink bg-brand-950 text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 font-semibold">
                <span class="grid size-8 place-items-center rounded-lg bg-brand-300 text-xs font-extrabold text-ink">P&amp;C</span>
                <span>Admin</span>
            </a>
            <div class="flex items-center gap-2 text-sm">
                <a href="{{ route('home') }}" target="_blank" class="hidden rounded-lg px-3 py-1.5 text-stone-300 hover:bg-white/10 sm:inline">Lihat toko ↗</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-1.5 text-stone-300 hover:bg-white/10">Keluar</button>
                </form>
            </div>
        </div>
        <nav class="mx-auto flex max-w-6xl gap-1 overflow-x-auto px-2 pb-2 text-sm" aria-label="Menu admin">
            @foreach ($nav as [$route, $pattern, $label])
                <a href="{{ route($route) }}" @class([
                    'shrink-0 rounded-lg px-3 py-1.5 font-medium',
                    'bg-white text-stone-900' => request()->routeIs($pattern),
                    'text-stone-300 hover:bg-white/10' => ! request()->routeIs($pattern),
                ])>{{ $label }}</a>
            @endforeach
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
        @include('partials.flash')
        @yield('content')
    </main>
</body>
</html>
