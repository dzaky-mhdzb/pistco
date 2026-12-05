@extends('layouts.admin')

@section('title', 'Dashboard')

@php use App\Enums\OrderStatus; @endphp

@section('content')
    <h1 class="mb-4 text-2xl font-bold">Dashboard</h1>

    {{-- Kartu ringkasan --}}
    <div class="grid gap-3 sm:grid-cols-3" data-reveal-group>
        <div class="rounded-2xl bg-brand-700 p-4 text-white shadow-sm sm:col-span-1">
            <p class="text-sm text-white/80">Total pendapatan (lunas)</p>
            <p class="mt-1 text-2xl font-bold">{{ rupiah($pendapatan) }}</p>
            <p class="mt-1 text-xs text-white/70">Status lunas, diproses, dikirim &amp; selesai</p>
        </div>
        <div class="rounded-2xl bg-white p-4 shadow-sm">
            <p class="text-sm text-stone-500">Perlu diverifikasi</p>
            <p class="mt-1 text-2xl font-bold text-orange-600">{{ $statusCounts['menunggu_verifikasi'] }}</p>
            <a href="{{ route('admin.orders.index', ['status' => 'menunggu_verifikasi']) }}" class="text-xs text-brand-700 hover:underline">Lihat semua &rarr;</a>
        </div>
        <div class="rounded-2xl bg-white p-4 shadow-sm">
            <p class="text-sm text-stone-500">Periode aktif</p>
            @if ($period)
                <p class="mt-1 font-bold">{{ $period->nama }}</p>
                <p class="text-xs {{ $period->isOpen() ? 'text-emerald-700' : 'text-stone-500' }}">
                    {{ $period->isOpen() ? 'Sedang dibuka' : 'Di luar jadwal buka' }} &middot; kuota {{ $period->porsiTerpakai() }}/{{ $period->kuota }}
                </p>
            @else
                <p class="mt-1 text-sm text-stone-500">Tidak ada periode aktif.</p>
            @endif
        </div>
    </div>

    {{-- Jumlah per status --}}
    <h2 class="mb-2 mt-6 font-semibold">Pesanan per status</h2>
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7" data-reveal-group>
        @foreach (OrderStatus::cases() as $s)
            <a href="{{ route('admin.orders.index', ['status' => $s->value]) }}" class="rounded-xl bg-white p-3 shadow-sm hover:ring-2 hover:ring-brand-600/30">
                <span class="inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $s->badgeClass() }}">{{ $s->label() }}</span>
                <p class="mt-1 text-xl font-bold">{{ $statusCounts[$s->value] }}</p>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2" data-reveal-group>
        {{-- Perlu verifikasi --}}
        <section class="rounded-2xl bg-white p-4 shadow-sm">
            <h2 class="mb-3 font-semibold">Menunggu verifikasi pembayaran</h2>
            @forelse ($perluVerifikasi as $o)
                <a href="{{ route('admin.orders.show', $o) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-2 hover:bg-stone-50">
                    <div>
                        <p class="font-mono text-sm font-semibold">{{ $o->kode }}</p>
                        <p class="text-xs text-stone-500">{{ $o->nama_pembeli }} &middot; klik bayar {{ $o->dibayar_diklik_at?->diffForHumans() }}</p>
                    </div>
                    <span class="font-semibold">{{ rupiah($o->total) }}</span>
                </a>
            @empty
                <p class="text-sm text-stone-500">Tidak ada pesanan yang perlu diverifikasi. 🎉</p>
            @endforelse
        </section>

        {{-- Rekap produksi --}}
        <section class="rounded-2xl bg-white p-4 shadow-sm">
            <h2 class="font-semibold">Rekap produksi</h2>
            <p class="mb-3 text-xs text-stone-500">
                {{ $period ? $period->nama.' · kirim '.$period->tanggal_kirim->translatedFormat('d M Y') : 'Tidak ada periode aktif' }}
            </p>
            @if ($rekap->isEmpty())
                <p class="text-sm text-stone-500">Belum ada pesanan pada periode ini.</p>
            @else
                <table class="w-full text-sm">
                    <thead class="text-left text-xs text-stone-500">
                        <tr><th class="py-1 font-medium">Menu</th><th class="py-1 text-right font-medium">Lunas</th><th class="py-1 text-right font-medium">Total dipesan*</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($rekap as $r)
                            <tr>
                                <td class="py-2">{{ $r->nama_menu }}</td>
                                <td class="py-2 text-right font-bold">{{ $r->lunas }} porsi</td>
                                <td class="py-2 text-right text-stone-500">{{ $r->dipesan }} porsi</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-stone-200 font-semibold">
                        <tr><td class="py-2">Total</td><td class="py-2 text-right">{{ $rekap->sum('lunas') }} porsi</td><td class="py-2 text-right text-stone-500">{{ $rekap->sum('dipesan') }} porsi</td></tr>
                    </tfoot>
                </table>
                <p class="mt-2 text-xs text-stone-500">*Semua pesanan yang tidak dibatalkan, termasuk yang belum dibayar.</p>
            @endif
        </section>
    </div>
@endsection
