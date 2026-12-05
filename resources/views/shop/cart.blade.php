@extends('layouts.app')

@section('title', 'Keranjang')

@section('content')
    <h1 class="mb-4 font-display text-3xl font-extrabold tracking-tight">Keranjang</h1>

    @if ($items->isEmpty())
        <div class="rounded-2xl border border-stone-200 bg-white p-8 text-center shadow-sm">
            <p class="text-4xl" aria-hidden="true">🛒</p>
            <p class="mt-2 text-stone-600">Keranjang kamu masih kosong.</p>
            <a href="{{ route('home') }}" class="btn-primary mt-4">Lihat menu</a>
        </div>
    @else
        <ul class="divide-y-2 divide-ink overflow-hidden rounded-3xl border-2 border-ink bg-white shadow-pop" data-reveal-group>
            @foreach ($items as $item)
                <li class="flex gap-3 p-4">
                    @include('shop.partials.menu-photo', ['menu' => $item->menu, 'class' => 'size-20 shrink-0 rounded-xl'])
                    <div class="flex min-w-0 flex-1 flex-col">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="font-semibold">{{ $item->menu->nama }}</h2>
                            <form method="POST" action="{{ route('cart.destroy', $item->menu) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-lg p-1 text-stone-400 hover:bg-red-50 hover:text-red-600" aria-label="Hapus {{ $item->menu->nama }}">
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.35 9m-4.78 0L9.26 9m9.97-3.21c.34.05.68.11 1.02.17m-1.02-.17L18.16 19.67A2.25 2.25 0 0 1 15.92 21.75H8.08a2.25 2.25 0 0 1-2.24-2.08L4.77 5.79m14.46 0a48.1 48.1 0 0 0-3.48-.4m-12 .57c.34-.06.68-.11 1.02-.17m0 0a48.1 48.1 0 0 1 3.48-.4m7.5 0v-.92c0-1.18-.91-2.16-2.09-2.2a51.96 51.96 0 0 0-3.32 0c-1.18.04-2.09 1.02-2.09 2.2v.92m7.5 0a48.67 48.67 0 0 0-7.5 0" /></svg>
                                </button>
                            </form>
                        </div>
                        <p class="text-sm text-stone-500">{{ rupiah($item->menu->harga) }} / porsi</p>
                        <div class="mt-auto flex items-center justify-between pt-2">
                            <div class="flex items-center rounded-full border-2 border-ink bg-white">
                                <form method="POST" action="{{ route('cart.update', $item->menu) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="jumlah" value="{{ $item->jumlah - 1 }}">
                                    <button type="submit" class="px-3 py-1.5 text-lg leading-none hover:bg-stone-100" aria-label="Kurangi">&minus;</button>
                                </form>
                                <span class="min-w-8 text-center font-semibold">{{ $item->jumlah }}</span>
                                <form method="POST" action="{{ route('cart.update', $item->menu) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="jumlah" value="{{ $item->jumlah + 1 }}">
                                    <button type="submit" class="px-3 py-1.5 text-lg leading-none hover:bg-stone-100 disabled:opacity-30" aria-label="Tambah"
                                        @disabled($item->jumlah >= \App\Services\CartService::MAX_PER_ITEM)>+</button>
                                </form>
                            </div>
                            <span class="font-semibold">{{ rupiah($item->subtotal) }}</span>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-4 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-stone-600">Subtotal</span>
                <span class="text-xl font-bold">{{ rupiah($subtotal) }}</span>
            </div>
            <p class="mt-1 text-xs text-stone-500">Ongkir dihitung di halaman checkout berdasarkan lokasi kamu.</p>

            @if ($isOpen)
                <a href="{{ route('checkout.create') }}" class="btn-primary btn-lg mt-4">
                    Lanjut ke Checkout
                </a>
            @else
                <p class="mt-4 rounded-xl bg-stone-100 py-3 text-center text-sm font-medium text-stone-500">PO sedang ditutup &mdash; checkout tidak tersedia</p>
            @endif
            <a href="{{ route('home') }}" class="mt-2 block py-2 text-center text-sm text-brand-700 hover:underline">+ Tambah menu lain</a>
        </div>
    @endif
@endsection
