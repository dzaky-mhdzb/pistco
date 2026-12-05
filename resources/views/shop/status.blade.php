@extends('layouts.app')

@section('title', 'Cek Pesanan')

@php
    use App\Enums\OrderStatus;
    $alur = [OrderStatus::MenungguPembayaran, OrderStatus::MenungguVerifikasi, OrderStatus::Lunas, OrderStatus::Diproses, OrderStatus::Dikirim, OrderStatus::Selesai];
@endphp

@section('content')
    <div class="mx-auto max-w-2xl">
        <h1 class="font-display text-3xl font-extrabold tracking-tight">Cek Status Pesanan</h1>
        <p class="mb-4 mt-1 text-sm text-stone-600">Cukup masukkan no. HP yang kamu pakai saat memesan, semua pesananmu akan muncul.</p>

        <form method="POST" action="{{ route('status.show') }}" class="card">
            @csrf
            <label for="no_hp" class="text-sm font-medium">No. HP / WhatsApp saat memesan</label>
            <div class="mt-1 flex flex-col gap-2 sm:flex-row">
                <input id="no_hp" name="no_hp" type="tel" inputmode="tel" value="{{ old('no_hp', $noHp ?? '') }}" required maxlength="20"
                       placeholder="081234567890" autocomplete="tel" class="field mt-0 flex-1">
                <button type="submit" class="btn-primary sm:w-auto">Cek Pesanan</button>
            </div>
            @error('no_hp') <p class="field-error">{{ $message }}</p> @enderror
        </form>

        @isset($orders)
            <div class="mb-3 mt-8 flex items-end justify-between gap-2">
                <h2 class="font-display text-xl font-extrabold">{{ $orders->count() }} pesanan ditemukan</h2>
                <p class="text-xs text-stone-500">terbaru di atas</p>
            </div>

            <div class="space-y-5" data-reveal-group>
                @foreach ($orders as $order)
                    @php
                        $posisi = array_search($order->status, $alur, true);
                        $batal = $order->status === OrderStatus::Dibatalkan;
                    @endphp
                    <article class="card">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="font-mono text-lg font-bold">{{ $order->kode }}</p>
                                <p class="text-xs text-stone-500">a.n. {{ $order->namaTersamar() }} &middot; dipesan {{ $order->created_at->translatedFormat('d M Y, H:i') }}</p>
                            </div>
                            <span class="rounded-full border-2 border-ink px-3 py-1 text-xs font-bold {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
                        </div>

                        {{-- Progress status --}}
                        @if ($batal)
                            <p class="mt-4 rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">Pesanan ini dibatalkan. Hubungi admin jika ada pertanyaan.</p>
                        @else
                            <div class="mt-4">
                                <div class="flex gap-1" aria-hidden="true">
                                    @foreach ($alur as $i => $s)
                                        <span @class(['h-2 flex-1 origin-left animate-grow-x rounded-full border border-ink/20', 'bg-brand-600' => $i <= $posisi, 'bg-stone-100' => $i > $posisi])></span>
                                    @endforeach
                                </div>
                                <p class="mt-1.5 text-xs text-stone-600">
                                    Langkah {{ $posisi + 1 }} dari {{ count($alur) }}:
                                    <strong>{{ $order->status->label() }}</strong>
                                    @if ($next = $order->status->next())
                                        &middot; berikutnya: {{ strtolower($next->label()) }}
                                    @endif
                                </p>
                            </div>
                        @endif

                        <dl class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-brand-50 p-3 text-sm">
                            <div><dt class="text-stone-500">Metode</dt><dd class="font-medium">{{ $order->metode->label() }}</dd></div>
                            <div><dt class="text-stone-500">Tanggal kirim</dt><dd class="font-medium">{{ $order->poPeriod->tanggal_kirim->translatedFormat('D, d M Y') }}</dd></div>
                            @if ($order->dibayar_diklik_at)
                                <div class="col-span-2"><dt class="text-stone-500">Konfirmasi bayar</dt><dd class="font-medium">{{ $order->dibayar_diklik_at->translatedFormat('d M Y, H:i') }}</dd></div>
                            @endif
                        </dl>

                        <div class="mt-4">
                            @include('shop.partials.order-summary', ['order' => $order])
                        </div>

                        @if ($order->status === OrderStatus::MenungguPembayaran)
                            <a href="{{ URL::signedRoute('pesanan.bayar', $order) }}" class="btn-primary btn-lg mt-4">Lanjutkan Pembayaran</a>
                        @endif
                    </article>
                @endforeach
            </div>

            <p class="mt-4 text-center text-xs text-stone-500">Demi privasi, alamat dan nama lengkap tidak ditampilkan di halaman ini.</p>
        @endisset
    </div>
@endsection
