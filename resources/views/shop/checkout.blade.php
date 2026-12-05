@extends('layouts.app')

@section('title', 'Checkout')

@push('head')
    @vite('resources/js/checkout.js')
@endpush

@php
    $metodeLama = old('metode', 'ambil_sendiri');
@endphp

@section('content')
    <h1 class="mb-1 font-display text-3xl font-extrabold tracking-tight">Checkout</h1>
    <p class="mb-5 text-sm text-stone-600">{{ $period->nama }} &middot; dikirim {{ $period->tanggal_kirim->translatedFormat('l, d F Y') }}</p>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            Periksa kembali isian yang ditandai merah.
        </div>
    @endif

    <form method="POST" action="{{ route('checkout.store') }}" id="checkout" class="space-y-5" data-reveal-group
          data-toko-lat="{{ $toko['lat'] }}" data-toko-lng="{{ $toko['lng'] }}" data-toko-nama="{{ $toko['nama'] }}"
          data-gratis-km="{{ $ongkir['gratis_km'] }}" data-per-km="{{ $ongkir['per_km'] }}" data-max-km="{{ $ongkir['max_km'] }}"
          data-subtotal="{{ $subtotal }}">
        @csrf

        {{-- Data pembeli --}}
        <section class="card">
            <h2 class="mb-3 font-semibold">1. Data pemesan</h2>
            <div class="space-y-4">
                <div>
                    <label for="nama_pembeli" class="text-sm font-medium">Nama</label>
                    <input id="nama_pembeli" name="nama_pembeli" value="{{ old('nama_pembeli') }}" required maxlength="100" autocomplete="name" class="field">
                    @error('nama_pembeli') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="no_hp" class="text-sm font-medium">No. HP / WhatsApp</label>
                    <input id="no_hp" name="no_hp" type="tel" inputmode="tel" value="{{ old('no_hp') }}" required maxlength="20" placeholder="081234567890" autocomplete="tel" class="field">
                    @error('no_hp') <p class="field-error">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-stone-500">Dipakai untuk cek status pesanan.</p>
                </div>
            </div>
        </section>

        {{-- Metode --}}
        <section class="card">
            <h2 class="mb-3 font-semibold">2. Metode pengambilan</h2>
            <div class="grid grid-cols-2 gap-3">
                @foreach (\App\Enums\OrderMethod::cases() as $m)
                    <label class="cursor-pointer rounded-2xl border-2 border-ink bg-white p-3 transition has-[:checked]:animate-bump has-[:checked]:bg-brand-200 has-[:checked]:shadow-pop">
                        <input type="radio" name="metode" value="{{ $m->value }}" class="sr-only" @checked($metodeLama === $m->value)>
                        <span class="block text-xl" aria-hidden="true">{{ $m === \App\Enums\OrderMethod::Diantar ? '🛵' : '🏃' }}</span>
                        <span class="block font-semibold">{{ $m->label() }}</span>
                        <span class="block text-xs text-stone-500">
                            {{ $m === \App\Enums\OrderMethod::Diantar ? 'Gratis s.d. '.$ongkir['gratis_km'].' km' : 'Di sekitar '.$toko['nama'] }}
                        </span>
                    </label>
                @endforeach
            </div>
            @error('metode') <p class="field-error">{{ $message }}</p> @enderror

            {{-- Lokasi pengantaran --}}
            <div id="section-antar" class="mt-4 space-y-3" @if ($metodeLama !== 'diantar') hidden @endif>
                <p class="text-sm text-stone-600">Ketuk peta atau geser pin untuk menandai lokasi kamu. Lingkaran hijau = zona gratis ongkir.</p>
                <div id="map" class="h-72 w-full overflow-hidden rounded-xl border border-stone-300 bg-stone-100"></div>
                <button type="button" id="btn-lokasi" class="btn-secondary w-full">
                    📍 Gunakan lokasi saya
                </button>
                <p id="lokasi-info" class="rounded-xl bg-stone-100 px-3 py-2 text-sm text-stone-700" aria-live="polite">Belum ada lokasi yang dipilih.</p>
                <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
                @error('latitude') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                <div>
                    <label for="alamat" class="text-sm font-medium">Alamat lengkap</label>
                    <textarea id="alamat" name="alamat" rows="3" maxlength="500" placeholder="Nama jalan, nama kos/gedung, nomor kamar, patokan" class="field">{{ old('alamat') }}</textarea>
                    @error('alamat') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- Catatan --}}
        <section class="card">
            <label for="catatan" class="mb-1 block font-semibold">3. Catatan <span class="font-normal text-stone-500">(opsional)</span></label>
            <textarea id="catatan" name="catatan" rows="2" maxlength="500" placeholder="Contoh: sambal dipisah" class="field">{{ old('catatan') }}</textarea>
            @error('catatan') <p class="field-error">{{ $message }}</p> @enderror
        </section>

        {{-- Ringkasan --}}
        <section class="card">
            <h2 class="mb-3 font-semibold">Ringkasan pesanan</h2>
            <ul class="space-y-1 text-sm">
                @foreach ($items as $item)
                    <li class="flex justify-between gap-3">
                        <span>{{ $item->jumlah }}&times; {{ $item->menu->nama }}</span>
                        <span>{{ rupiah($item->subtotal) }}</span>
                    </li>
                @endforeach
            </ul>
            <dl class="mt-3 space-y-1 border-t border-stone-200 pt-3 text-sm">
                <div class="flex justify-between"><dt class="text-stone-600">Subtotal</dt><dd>{{ rupiah($subtotal) }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-600">Ongkir</dt><dd id="ongkir-text">Rp0</dd></div>
                <div class="flex justify-between pt-1 text-base font-bold"><dt>Total</dt><dd id="total-text" class="text-brand-700">{{ rupiah($subtotal) }}</dd></div>
            </dl>
            <button type="submit" id="btn-submit" class="btn-primary btn-lg mt-4">
                Buat Pesanan
            </button>
            <p class="mt-2 text-center text-xs text-stone-500">Ongkir final dihitung ulang oleh sistem saat pesanan dibuat.</p>
        </section>
    </form>
@endsection
