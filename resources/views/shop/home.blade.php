@extends('layouts.app')

@php
    use Carbon\CarbonInterface;
    $heroMenus = $menus->filter(fn ($m) => $m->foto)->take(3)->values();
    $tilt = ['-rotate-6', 'rotate-3', '-rotate-2'];
@endphp

@section('content')
    {{-- ================= HERO ================= --}}
    <section class="relative overflow-hidden rounded-[2rem] border-2 border-ink bg-brand-700 px-5 pb-6 pt-7 text-white shadow-pop-lg sm:px-8 sm:py-10">
        {{-- Lingkaran dekorasi yang melayang pelan --}}
        <div class="pointer-events-none absolute -right-16 -top-16 size-56 animate-float-slow rounded-full bg-brand-500/50"></div>
        <div class="pointer-events-none absolute -bottom-20 left-1/3 size-48 animate-float-slow rounded-full bg-brand-300/20 [animation-delay:-4s]"></div>

        <div class="relative grid items-center gap-8 md:grid-cols-[1.15fr_1fr]">
            <div>
                {{-- Teks hero muncul bergiliran saat halaman dibuka --}}
                <div class="animate-fade-up">
                    @if ($isOpen)
                        <span class="sticker bg-brand-300">
                            <span class="size-2 animate-pulse rounded-full bg-brand-700"></span> PO DIBUKA
                        </span>
                    @else
                        <span class="sticker bg-cream">🔒 PO DITUTUP</span>
                    @endif
                </div>

                <h1 class="mt-4 animate-fade-up font-display text-[2.6rem] font-extrabold leading-[0.95] tracking-tight [animation-delay:120ms] sm:text-6xl">
                    Pistachio<br>
                    <span class="text-brand-300">everything.</span>
                    <span class="inline-block origin-bottom animate-wiggle">💚</span>
                </h1>
                <p class="mt-4 max-w-md animate-fade-up text-base text-brand-50/90 [animation-delay:240ms]">
                    Dessert &amp; minuman pistachio-kunafa yang bikin nagih. Pre-order dulu, kami bikin fresh &amp; antar ke sekitar {{ config('pist.toko.nama') }}.
                </p>

                <div class="mt-6 flex animate-fade-up flex-wrap gap-3 [animation-delay:360ms]">
                    <a href="#menu" class="btn bg-brand-300 text-ink">Lihat menu &darr;</a>
                    <a href="{{ route('status.create') }}" class="btn bg-white text-ink">Cek pesanan</a>
                </div>
            </div>

            {{-- Foto produk "melayang" --}}
            @if ($heroMenus->isNotEmpty())
                <div class="relative flex justify-center gap-0 md:h-80 md:block" aria-hidden="true">
                    @foreach ($heroMenus as $i => $m)
                        {{-- Polaroid "meletup" masuk bergiliran, lalu melayang naik-turun --}}
                        <div @class([
                            'w-1/3 max-w-40 animate-pop-in md:absolute md:w-44 md:max-w-none',
                            '-mr-3 md:mr-0 md:left-0 md:top-6' => $i === 0,
                            'z-10 -mt-3 md:mt-0 md:left-1/3 md:top-0' => $i === 1,
                            '-ml-3 md:ml-0 md:right-0 md:top-24' => $i === 2,
                        ]) style="animation-delay: {{ 350 + $i * 160 }}ms">
                            <div class="animate-float" style="animation-delay: {{ -$i * 1.6 }}s">
                                <div class="{{ $tilt[$i] }} rounded-3xl border-2 border-ink bg-white p-1.5 shadow-pop transition duration-300 hover:rotate-0 hover:scale-105">
                                    <img src="{{ $m->foto_url }}" alt="" class="aspect-[4/5] w-full rounded-[1.25rem] object-cover">
                                    <p class="truncate px-1 pt-1 text-center text-[11px] font-bold text-ink">{{ $m->nama }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- ================= MARQUEE ================= --}}
    <div class="relative -mx-4 my-6 -rotate-1 overflow-hidden border-y-2 border-ink bg-brand-300 py-2.5" aria-hidden="true">
        <div class="flex w-max animate-marquee gap-6 whitespace-nowrap font-display text-lg font-extrabold uppercase tracking-tight">
            @for ($r = 0; $r < 2; $r++)
                @foreach (['Pistachio', '✦', 'Kunafa', '✦', 'Pre-order', '✦', 'Gratis ongkir '.config('pist.ongkir.gratis_km').' km', '✦', 'Fresh tiap batch', '✦', 'Bayar pakai QRIS', '✦'] as $t)
                    <span>{{ $t }}</span>
                @endforeach
            @endfor
        </div>
    </div>

    {{-- ================= INFO PO ================= --}}
    @if ($isOpen)
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="Info periode PO" data-reveal-group>
            <div class="card col-span-2 bg-brand-200 sm:col-span-1">
                <p class="text-xs font-bold uppercase tracking-wide text-brand-800">Batch</p>
                <p class="mt-1 font-display text-lg font-extrabold leading-tight">{{ $period->nama }}</p>
                <p class="mt-1 text-xs font-semibold text-brand-800">⏰ Tutup {{ $period->tanggal_tutup->diffForHumans(['parts' => 2, 'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW]) }}</p>
            </div>
            <div class="card">
                <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Tutup PO</p>
                <p class="mt-1 font-display text-lg font-extrabold leading-tight">{{ $period->tanggal_tutup->translatedFormat('D, d M') }}</p>
                <p class="text-xs text-stone-500">pukul {{ $period->tanggal_tutup->format('H:i') }}</p>
            </div>
            <div class="card">
                <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Dikirim</p>
                <p class="mt-1 font-display text-lg font-extrabold leading-tight">{{ $period->tanggal_kirim->translatedFormat('D, d M') }}</p>
                <p class="text-xs text-stone-500">{{ $period->tanggal_kirim->translatedFormat('Y') }}</p>
            </div>
            <div class="card col-span-2 sm:col-span-1">
                <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Sisa kuota</p>
                <p class="mt-1 font-display text-lg font-extrabold leading-tight"><strong data-countup>{{ $sisaKuota }} porsi</strong></p>
                {{-- Warna bar & teks berubah sesuai persen terisi: <50 hijau, 50–89 kuning, ≥90 merah (PoPeriod::statusKuota) --}}
                <div class="mt-2 h-3 overflow-hidden rounded-full border-2 border-ink bg-cream" role="progressbar"
                     aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $kuota['persen'] }}" aria-label="Kuota terisi">
                    <div @class(['h-full animate-grow', $kuota['bar'], 'animate-pulse' => $kuota['level'] === 'kritis'])
                         style="width: {{ $kuota['persen'] }}%" data-kuota-level="{{ $kuota['level'] }}"></div>
                </div>
                <p class="mt-1 text-xs font-semibold {{ $kuota['teks'] }}"><span data-countup>{{ $kuota['persen'] }}%</span> terisi &middot; {{ $kuota['pesan'] }}</p>
            </div>
        </section>
    @else
        <section class="card bg-cream p-6 text-center" data-reveal>
            <p class="text-4xl" aria-hidden="true">🔒</p>
            <h2 class="mt-2 font-display text-2xl font-extrabold">PO sedang ditutup</h2>
            <p class="mt-1 text-sm text-stone-600">
                @if ($period && $period->is_active && now()->lt($period->tanggal_buka))
                    PO berikutnya dibuka {{ $period->tanggal_buka->translatedFormat('l, d F Y · H:i') }}. Pasang alarm ya! ⏰
                @else
                    Nantikan batch berikutnya. Sambil nunggu, intip dulu menunya di bawah 👀
                @endif
            </p>
        </section>
    @endif

    {{-- ================= CARA PESAN ================= --}}
    <section class="mt-10">
        <h2 class="font-display text-3xl font-extrabold tracking-tight" data-reveal>Cara pesan <span class="text-brand-600">gampang.</span></h2>
        <ol class="mt-4 grid gap-3 sm:grid-cols-3" data-reveal-group>
            @foreach ([
                ['🛒', 'Pilih menu', 'Masukin menu favoritmu ke keranjang.', 'bg-white'],
                ['📱', 'Bayar QRIS', 'Scan QRIS, lalu tekan tombol "Sudah Bayar".', 'bg-brand-200'],
                ['🛵', 'Terima pesanan', 'Diantar ke tempatmu atau ambil sendiri.', 'bg-cream'],
            ] as $i => [$ikon, $judul, $ket, $bg])
                <li class="card group flex items-start gap-3 transition hover:-translate-y-1 hover:shadow-pop-lg {{ $bg }}">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl border-2 border-ink bg-white text-2xl transition duration-300 group-hover:-rotate-12 group-hover:scale-110" aria-hidden="true">{{ $ikon }}</span>
                    <div>
                        <p class="font-display text-lg font-extrabold">{{ $i + 1 }}. {{ $judul }}</p>
                        <p class="text-sm text-stone-600">{{ $ket }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
        <p class="mt-4 flex items-start gap-2 rounded-2xl border-2 border-dashed border-brand-700 bg-brand-50 px-4 py-3 text-sm" data-reveal>
            <span class="inline-block origin-bottom animate-wiggle" aria-hidden="true">🎉</span>
            <span>
                <strong>Gratis ongkir</strong> radius {{ config('pist.ongkir.gratis_km') }} km dari {{ config('pist.toko.nama') }}.
                Lebih dari itu {{ rupiah(config('pist.ongkir.per_km')) }}/km (maks. {{ config('pist.ongkir.max_km') }} km).
            </span>
        </p>
    </section>

    {{-- ================= MENU ================= --}}
    <section id="menu" class="mt-12 scroll-mt-24">
        <div class="flex flex-wrap items-end justify-between gap-2" data-reveal>
            <h2 class="font-display text-3xl font-extrabold tracking-tight">Menu <span class="inline-block animate-wiggle text-brand-600">✨</span></h2>
            <p class="text-sm text-stone-500">{{ $menus->count() }} menu pistachio, semua bikin nagih.</p>
        </div>

        @if ($menus->isEmpty())
            <p class="card mt-4 p-6 text-center text-stone-500">Belum ada menu tersedia.</p>
        @else
            <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($menus as $menu)
                    @php $diKeranjang = $cart[$menu->id] ?? 0; @endphp
                    {{-- data-in-cart mengatur warna kartu; diperbarui lewat AJAX tanpa refresh --}}
                    <article id="menu-{{ $menu->id }}" data-menu-card="{{ $menu->id }}" data-in-cart="{{ $diKeranjang > 0 ? 'true' : 'false' }}"
                             class="group flex scroll-mt-24 flex-col rounded-3xl border-2 border-ink p-3 transition-all duration-500 hover:-translate-y-1 data-[in-cart=false]:bg-white data-[in-cart=false]:shadow-pop data-[in-cart=false]:hover:shadow-pop-lg data-[in-cart=true]:bg-brand-200 data-[in-cart=true]:shadow-pop-lg">
                        <div class="relative overflow-hidden rounded-2xl border-2 border-ink">
                            @include('shop.partials.menu-photo', ['menu' => $menu, 'class' => 'aspect-[4/3] w-full transition duration-300 group-hover:scale-105', 'emojiClass' => 'text-7xl'])
                            @if ($menu->kategori)
                                <span class="sticker absolute left-2 top-2 -rotate-3 bg-cream">{{ $menu->kategori }}</span>
                            @endif
                            <span class="contents" data-cart-sticker>
                                @include('shop.partials.cart-sticker', ['jumlah' => $diKeranjang])
                            </span>
                        </div>
                        <div class="flex flex-1 flex-col px-1 pb-1 pt-3">
                            <h3 class="font-display text-xl font-extrabold leading-tight">{{ $menu->nama }}</h3>
                            <p class="mt-1 flex-1 text-sm text-stone-600">{{ $menu->deskripsi }}</p>
                            <div class="mt-4 flex items-center justify-between gap-3">
                                <span class="rounded-full border-2 border-ink bg-cream px-3 py-1 font-display text-lg font-extrabold">{{ rupiah($menu->harga) }}</span>

                                <div class="transition-opacity duration-200" data-cart-controls>
                                    @include('shop.partials.cart-controls', ['menu' => $menu, 'jumlah' => $diKeranjang, 'isOpen' => $isOpen])
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- ================= FAQ ================= --}}
    <section id="faq" class="mt-14 scroll-mt-24">
        <h2 class="font-display text-3xl font-extrabold tracking-tight" data-reveal>FAQ <span class="text-brand-600">🤔</span></h2>
        <div class="mt-4 space-y-3" data-reveal-group>
            @foreach ([
                ['Kapan pesananku dikirim?', 'Semua pesanan dalam satu batch PO dibuat fresh dan dikirim pada tanggal kirim batch tersebut'.($period ? ' ('.$period->tanggal_kirim->translatedFormat('l, d F Y').').' : '.')],
                ['Bayarnya gimana?', 'Setelah checkout kamu akan melihat QRIS. Catatan: di proyek tugas ini QRIS-nya hanya simulasi, jadi cukup tekan tombol "Sudah Bayar" dan admin akan memverifikasi.'],
                ['Berapa ongkirnya?', 'Gratis untuk jarak sampai '.config('pist.ongkir.gratis_km').' km dari '.config('pist.toko.nama').'. Selebihnya '.rupiah(config('pist.ongkir.per_km')).' per km, maksimal '.config('pist.ongkir.max_km').' km. Ongkir dihitung otomatis dari titik lokasi di peta saat checkout.'],
                ['Gimana cara cek status pesanan?', 'Buka menu "Cek Pesanan", lalu masukkan no. HP yang kamu pakai saat memesan. Semua pesananmu dengan nomor itu langsung muncul.'],
                ['Kalau kuota sudah penuh?', 'Checkout otomatis ditolak kalau kuota batch sudah habis. Tunggu batch berikutnya ya!'],
            ] as [$tanya, $jawab])
                <details class="group rounded-2xl border-2 border-ink bg-white shadow-pop-sm open:bg-brand-50">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 font-bold [&::-webkit-details-marker]:hidden">
                        {{ $tanya }}
                        <span class="grid size-7 shrink-0 place-items-center rounded-full border-2 border-ink bg-brand-300 text-lg leading-none transition group-open:rotate-45" aria-hidden="true">+</span>
                    </summary>
                    <p class="px-4 pb-4 text-sm text-stone-700">{{ $jawab }}</p>
                </details>
            @endforeach
        </div>
    </section>

    {{-- Bar keranjang melayang (diperbarui lewat AJAX oleh resources/js/cart.js) --}}
    <div data-cart-bar>
        @include('shop.partials.cart-bar', ['bump' => (bool) session('success')])
    </div>
@endsection
