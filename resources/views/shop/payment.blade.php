@extends('layouts.app')

@section('title', 'Pembayaran '.$order->kode)

@php use App\Enums\OrderStatus; @endphp

@section('content')
    <div class="mx-auto max-w-xl" data-reveal-group>
        <div class="card text-center">
            <p class="text-sm font-semibold text-stone-500">Kode pesanan</p>
            <p class="mt-1 select-all font-mono text-2xl font-bold tracking-wide">{{ $order->kode }}</p>
            <p class="mt-1 text-xs text-stone-500">Cek status kapan saja cukup pakai no. HP-mu.</p>
            <span class="mt-3 inline-block rounded-full border-2 border-ink px-3 py-1 text-xs font-bold {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
        </div>

        @if ($order->status === OrderStatus::MenungguPembayaran)
            {{-- QRIS SIMULASI --}}
            <section class="card mt-5 border-dashed p-5 text-center">
                <p class="rounded-2xl border-2 border-ink bg-red-600 px-3 py-2 text-sm font-bold text-white">
                    QRIS simulasi untuk keperluan tugas &ndash; bukan pembayaran asli
                </p>

                <p class="mt-4 text-sm font-semibold text-stone-600">Total bayar</p>
                <p class="font-display text-4xl font-extrabold text-brand-700">{{ rupiah($order->total) }}</p>

                <img src="{{ asset('images/qris-dummy.svg') }}" alt="Gambar QRIS simulasi (bukan pembayaran asli)"
                     class="mx-auto mt-4 w-64 max-w-full animate-pop-in [animation-delay:350ms]" width="296" height="425">

                <ol class="mx-auto mt-4 max-w-sm list-decimal space-y-1 pl-5 text-left text-sm text-stone-600">
                    <li>Anggap kamu memindai QRIS di atas dan membayar <strong>{{ rupiah($order->total) }}</strong>.</li>
                    <li>Tekan tombol <strong>Sudah Bayar</strong> di bawah.</li>
                    <li>Admin akan memverifikasi dan mengubah status menjadi <em>Lunas</em>.</li>
                </ol>

                <form method="POST" action="{{ $sudahBayarUrl }}" class="mt-5"
                      data-confirm="Tandai pesanan {{ $order->kode }} sudah dibayar?" data-confirm-ok="Ya, sudah bayar">
                    @csrf
                    <button type="submit" class="btn-success btn-lg">✅ Sudah Bayar</button>
                </form>
                <p class="mt-2 text-xs text-stone-500">Tidak ada uang yang berpindah. Halaman ini hanya simulasi.</p>
            </section>
        @elseif ($order->status === OrderStatus::MenungguVerifikasi)
            <section class="card mt-5 bg-cream p-5 text-center">
                <p class="text-3xl" aria-hidden="true">⏳</p>
                <h2 class="mt-1 font-display text-xl font-extrabold">Menunggu verifikasi admin</h2>
                <p class="mt-1 text-sm text-stone-600">
                    Konfirmasi pembayaran diterima {{ $order->dibayar_diklik_at?->translatedFormat('l, d F Y · H:i') }}.
                    Cek status pesanan secara berkala lewat menu "Cek Pesanan" dengan no. HP-mu.
                </p>
            </section>
        @elseif ($order->status === OrderStatus::Dibatalkan)
            <p class="card mt-5 bg-red-50 text-center text-sm font-semibold text-red-700">Pesanan ini dibatalkan.</p>
        @else
            <p class="card mt-5 bg-brand-200 text-center text-sm font-semibold">Pembayaran sudah diverifikasi. Terima kasih! 🙏</p>
        @endif

        <div class="card mt-5">
            <h2 class="mb-3 font-display text-lg font-extrabold">Rincian pesanan</h2>
            @include('shop.partials.order-summary', ['order' => $order])
            <p class="mt-3 text-xs text-stone-500">
                {{ $order->metode->label() }} &middot; dikirim {{ $order->poPeriod->tanggal_kirim->translatedFormat('l, d F Y') }}
            </p>
        </div>

        <a href="{{ route('status.create') }}" class="mt-4 block py-2 text-center text-sm font-bold text-brand-700 hover:underline">Cek status pesanan &rarr;</a>
    </div>

    {{-- ===== Pop-up terima kasih (muncul sekali, tepat setelah tombol "Sudah Bayar" ditekan) ===== --}}
    @if (session('terima_kasih'))
        <dialog id="terima-kasih" aria-labelledby="terima-kasih-judul"
                class="m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-[2rem] border-2 border-ink bg-brand-700 p-0 text-white shadow-pop-lg backdrop:bg-ink/60 backdrop:backdrop-blur-sm">
            {{-- Konfeti --}}
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                @foreach (['💚', '🎉', '✨', '🥐', '💚', '🍓', '✨', '🎉', '☕', '💚', '✨', '🍰'] as $i => $c)
                    <span class="absolute -top-8 animate-confetti text-xl"
                          style="left: {{ 4 + $i * 8 }}%; animation-delay: {{ ($i % 4) * 0.35 }}s; animation-duration: {{ 2.6 + ($i % 3) * 0.6 }}s">{{ $c }}</span>
                @endforeach
            </div>

            <div class="relative px-6 pb-6 pt-8 text-center">
                <div class="mx-auto grid size-20 -rotate-6 place-items-center rounded-3xl border-2 border-ink bg-brand-300 text-4xl shadow-pop">🥳</div>
                <h2 id="terima-kasih-judul" class="mt-5 font-display text-3xl font-extrabold leading-tight">
                    Terima kasih sudah membeli!
                </h2>
                <p class="mt-2 text-brand-50/90">
                    Makasih banyak, <strong class="text-brand-200">{{ $order->nama_pembeli }}</strong>, udah jajan di PIST &amp; CO 💚
                    Pembayaranmu lagi dicek admin, abis itu pesananmu langsung kami siapkan.
                </p>

                <div class="mt-5 rounded-2xl border-2 border-ink bg-cream-50 p-4 text-left text-ink">
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="text-stone-500">Kode pesanan</span>
                        <span class="font-mono font-bold">{{ $order->kode }}</span>
                    </div>
                    <div class="mt-1 flex items-center justify-between gap-3 text-sm">
                        <span class="text-stone-500">Total</span>
                        <span class="font-bold">{{ rupiah($order->total) }}</span>
                    </div>
                    <div class="mt-1 flex items-center justify-between gap-3 text-sm">
                        <span class="text-stone-500">Dikirim</span>
                        <span class="font-bold">{{ $order->poPeriod->tanggal_kirim->translatedFormat('D, d M Y') }}</span>
                    </div>
                </div>

                <div class="mt-5 grid gap-2">
                    <form method="dialog">
                        <button type="submit" class="btn btn-lg bg-brand-300 text-ink" autofocus>Oke, siap! 🙌</button>
                    </form>
                    <a href="{{ route('home') }}" class="btn btn-lg bg-white text-ink">Kembali ke beranda</a>
                </div>
                <p class="mt-3 text-xs text-brand-100/70">Cek status nanti cukup pakai no. HP-mu di menu "Cek Pesanan" 📱</p>
            </div>
        </dialog>

        @push('scripts')
            <script>
                document.getElementById('terima-kasih')?.showModal();
            </script>
        @endpush
    @endif
@endsection
