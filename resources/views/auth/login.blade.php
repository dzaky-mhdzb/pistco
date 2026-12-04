<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Login Admin · {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-cream-50 px-4 text-ink antialiased">
    <main class="w-full max-w-sm">
        <div class="mb-6 text-center">
            <span class="mx-auto grid size-12 place-items-center -rotate-6 rounded-2xl border-2 border-ink bg-brand-300 font-display font-extrabold text-ink shadow-pop-sm">P&amp;C</span>
            <h1 class="mt-3 text-xl font-bold">Admin PIST &amp; CO</h1>
        </div>

        @include('partials.flash')

        <form method="POST" action="{{ route('admin.login.store') }}" class="card space-y-4 p-5">
            @csrf
            <div>
                <label for="login" class="text-sm font-medium">Username atau email</label>
                <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus maxlength="100"
                       autocomplete="username" autocapitalize="none" spellcheck="false" class="field">
            </div>
            <div>
                <label for="password" class="text-sm font-medium">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="field">
            </div>
            @if ($errors->any())
                <p class="text-sm text-red-600" role="alert">{{ $errors->first() }}</p>
            @endif
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" class="rounded border-stone-300 text-brand-700"> Ingat saya
            </label>
            <button type="submit" class="btn-primary btn-lg">Masuk</button>
        </form>

        <a href="{{ route('home') }}" class="mt-4 block text-center text-sm text-stone-500 hover:text-brand-700">&larr; Kembali ke toko</a>
    </main>
</body>
</html>
