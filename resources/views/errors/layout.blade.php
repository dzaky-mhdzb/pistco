{{-- Layout halaman error: sengaja tidak memakai database/session supaya tetap tampil walau server bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') · PIST &amp; CO</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @if (file_exists(public_path('build/manifest.json')))
        @fonts
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="grid min-h-screen place-items-center bg-cream-50 px-4 text-ink antialiased">
    <main class="w-full max-w-sm text-center">
        <p class="text-6xl" aria-hidden="true">@yield('emoji')</p>
        <p class="mt-4 text-sm font-semibold tracking-widest text-brand-700">ERROR @yield('code')</p>
        <h1 class="mt-1 font-display text-3xl font-extrabold">@yield('title')</h1>
        <p class="mt-2 text-stone-600">@yield('message')</p>
        <div class="mt-6 flex flex-col gap-2">
            @yield('actions')
            <a href="/" class="btn-primary btn-lg">Kembali ke beranda</a>
        </div>
    </main>
</body>
</html>
