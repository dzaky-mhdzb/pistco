@extends('layouts.app')

@section('title', 'Cek Pesanan')

@php
    use App\Enums\OrderStatus;
    $alur = [OrderStatus::MenungguPembayaran, OrderStatus::MenungguVerifikasi, OrderStatus::Lunas, OrderStatus::Diproses, OrderStatus::Dikirim, OrderStatus::Selesai];
@endphp

@section('content')
    <h1 class="mb-4 font-display text-3xl font-extrabold tracking-tight">Cek Status Pesanan</h1>

    <form method="POST" action="{{ route('status.show') }}" class="card">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="kode" class="text-sm font-medium">Kode pesanan</label>
                <input id="kode" name="kode" value="{{ old('kode', $order->kode ?? '') }}" required maxlength="20" placeholder="PIST-20261204-0001" class="field font-mono uppercase">
            </div>
            <div>
                <label for="no_hp" class="text-sm font-medium">No. HP saat memesan</label>
                <input id="no_hp" name="no_hp" type="tel" inputmode="tel" value="{{ old('no_hp', $order->no_hp ?? '') }}" required maxlength="20" placeholder="081234567890" class="field">
            </div>
        </div>
        @if ($errors->any())
            <p class="mt-3 text-sm text-red-600">{{ $errors->first() }}</p>
        @endif
        <button type="submit" class="btn-primary btn-lg mt-4">Cek Status</button>
    </form>

    @isset($order)
        <section class="mt-6 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <p class="font-mono text-lg font-bold">{{ $order->kode }}</p>
                    <p class="text-sm text-stone-500">a.n. {{ $order->nama_pembeli }} &middot; {{ $order->created_at->translatedFormat('d M Y, H:i') }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
            </div>

            {{-- Timeline status --}}
            @if ($order->status === OrderStatus::Dibatalkan)
                <p class="mt-4 rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">Pesanan ini dibatalkan. Hubungi admin jika ada pertanyaan.</p>
            @else
                @php $posisi = array_search($order->status, $alur, true); @endphp
                <ol class="mt-5 space-y-3">
                    @foreach ($alur as $i => $s)
                        <li class="flex items-center gap-3 text-sm">
                            <span @class([
                                'grid size-6 shrink-0 place-items-center rounded-full text-xs font-bold',
                                'bg-brand-700 text-white' => $i <= $posisi,
                                'bg-stone-200 text-stone-500' => $i > $posisi,
                            ])>{{ $i < $posisi ? '✓' : $i + 1 }}</span>
                            <span @class(['font-semibold' => $i === $posisi, 'text-stone-400' => $i > $posisi])>{{ $s->label() }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif

            <dl class="mt-5 grid grid-cols-2 gap-3 rounded-xl bg-stone-50 p-3 text-sm">
                <div><dt class="text-stone-500">Metode</dt><dd class="font-medium">{{ $order->metode->label() }}</dd></div>
                <div><dt class="text-stone-500">Tanggal kirim</dt><dd class="font-medium">{{ $order->poPeriod->tanggal_kirim->translatedFormat('D, d M Y') }}</dd></div>
                @if ($order->dibayar_diklik_at)
                    <div class="col-span-2"><dt class="text-stone-500">Konfirmasi bayar</dt><dd class="font-medium">{{ $order->dibayar_diklik_at->translatedFormat('d M Y, H:i') }}</dd></div>
                @endif
                @if ($order->alamat)
                    <div class="col-span-2"><dt class="text-stone-500">Alamat</dt><dd>{{ $order->alamat }}</dd></div>
                @endif
            </dl>

            <div class="mt-4">
                @include('shop.partials.order-summary', ['order' => $order])
            </div>

            @if ($order->status === OrderStatus::MenungguPembayaran)
                <a href="{{ URL::signedRoute('pesanan.bayar', $order) }}" class="btn-primary btn-lg mt-4">
                    Lanjutkan Pembayaran
                </a>
            @endif
        </section>
    @endisset
@endsection
