@extends('layouts.admin')

@section('title', $order->kode)

@php
    use App\Enums\OrderStatus;
    $next = $order->status->next();
    $waNumber = '62'.ltrim($order->no_hp, '0');
@endphp

@section('content')
    <a href="{{ route('admin.orders.index') }}" class="text-sm text-stone-500 hover:text-brand-700">&larr; Daftar pesanan</a>

    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-mono text-2xl font-bold">{{ $order->kode }}</h1>
        <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            {{-- Ubah status --}}
            <section class="rounded-2xl bg-white p-4 shadow-sm">
                <h2 class="mb-3 font-semibold">Ubah status</h2>
                @if ($order->status->isFinal())
                    <p class="text-sm text-stone-500">Pesanan sudah {{ strtolower($order->status->label()) }}; status tidak bisa diubah lagi.</p>
                @else
                    <div class="flex flex-wrap gap-2">
                        @if ($next)
                            <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $next->value }}">
                                <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                                    Tandai: {{ $next->label() }} &rarr;
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}"
                              data-confirm="Batalkan pesanan {{ $order->kode }}? Kuota porsinya akan dikembalikan." data-confirm-ok="Ya, batalkan" data-confirm-tone="danger">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ OrderStatus::Dibatalkan->value }}">
                            <button type="submit" class="rounded-xl border border-red-300 px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50">Batalkan pesanan</button>
                        </form>
                    </div>
                    @if ($order->status === OrderStatus::MenungguPembayaran)
                        <p class="mt-2 text-xs text-stone-500">Pembeli belum menekan "Sudah Bayar".</p>
                    @elseif ($order->status === OrderStatus::MenungguVerifikasi)
                        <p class="mt-2 text-xs text-stone-500">Pembeli menekan "Sudah Bayar" {{ $order->dibayar_diklik_at?->translatedFormat('d M Y, H:i') }}. (Simulasi — tidak ada mutasi rekening untuk dicek.)</p>
                    @endif
                @endif

                {{-- Alur status --}}
                <ol class="mt-4 flex flex-wrap gap-1 text-xs">
                    @foreach ([OrderStatus::MenungguPembayaran, OrderStatus::MenungguVerifikasi, OrderStatus::Lunas, OrderStatus::Diproses, OrderStatus::Dikirim, OrderStatus::Selesai] as $s)
                        <li @class([
                            'rounded-full px-2 py-1',
                            'bg-stone-900 text-white' => $s === $order->status,
                            'bg-stone-100 text-stone-500' => $s !== $order->status,
                        ])>{{ $s->label() }}</li>
                    @endforeach
                </ol>
            </section>

            {{-- Item --}}
            <section class="rounded-2xl bg-white p-4 shadow-sm">
                <h2 class="mb-3 font-semibold">Item pesanan</h2>
                @include('shop.partials.order-summary', ['order' => $order])
            </section>
        </div>

        {{-- Data pembeli --}}
        <aside class="space-y-4">
            <section class="rounded-2xl bg-white p-4 shadow-sm">
                <h2 class="mb-3 font-semibold">Pembeli</h2>
                <dl class="space-y-2 text-sm">
                    <div><dt class="text-stone-500">Nama</dt><dd class="font-medium">{{ $order->nama_pembeli }}</dd></div>
                    <div>
                        <dt class="text-stone-500">No. HP</dt>
                        <dd class="font-medium">{{ $order->no_hp }}
                            <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="ml-1 text-xs text-emerald-700 hover:underline">WhatsApp ↗</a>
                        </dd>
                    </div>
                    <div><dt class="text-stone-500">Metode</dt><dd class="font-medium">{{ $order->metode->label() }}</dd></div>
                    @if ($order->alamat)
                        <div><dt class="text-stone-500">Alamat</dt><dd>{{ $order->alamat }}</dd></div>
                    @endif
                    @if ($order->jarak_km !== null)
                        <div><dt class="text-stone-500">Jarak</dt><dd>±{{ $order->jarak_km }} km dari {{ config('pist.toko.nama') }}</dd></div>
                    @endif
                    @if ($order->catatan)
                        <div><dt class="text-stone-500">Catatan</dt><dd class="rounded-lg bg-brand-50 p-2">{{ $order->catatan }}</dd></div>
                    @endif
                </dl>
                @if ($order->mapsUrl())
                    <a href="{{ $order->mapsUrl() }}" target="_blank" rel="noopener"
                       class="mt-3 block rounded-xl border border-stone-300 py-2 text-center text-sm font-semibold hover:bg-stone-50">📍 Buka di Google Maps</a>
                @endif
            </section>

            <section class="rounded-2xl bg-white p-4 text-sm shadow-sm">
                <dl class="space-y-2">
                    <div><dt class="text-stone-500">Periode</dt><dd class="font-medium">{{ $order->poPeriod->nama }}</dd></div>
                    <div><dt class="text-stone-500">Tanggal kirim</dt><dd class="font-medium">{{ $order->poPeriod->tanggal_kirim->translatedFormat('l, d F Y') }}</dd></div>
                    <div><dt class="text-stone-500">Dibuat</dt><dd>{{ $order->created_at->translatedFormat('d M Y, H:i') }}</dd></div>
                </dl>
            </section>
        </aside>
    </div>
@endsection
