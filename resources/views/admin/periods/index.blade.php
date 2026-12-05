@extends('layouts.admin')

@section('title', 'Periode PO')

@section('content')
    <div class="mb-4 flex items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Periode PO</h1>
        <a href="{{ route('admin.periods.create') }}" class="rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">+ Periode baru</a>
    </div>
    <p class="mb-4 text-sm text-stone-600">Hanya satu periode yang bisa aktif. Pembeli hanya bisa memesan jika periode aktif <strong>dan</strong> waktu sekarang berada di antara tanggal buka dan tutup.</p>

    @if ($periods->isEmpty())
        <p class="rounded-2xl bg-white p-8 text-center text-stone-500 shadow-sm">Belum ada periode PO.</p>
    @else
        <div class="space-y-3">
            @foreach ($periods as $p)
                @php
                    $terpakai = $p->porsiTerpakai();
                    $kuota = $p->statusKuota();
                    [$label, $class] = match (true) {
                        $p->isOpen() => ['Dibuka', 'bg-emerald-100 text-emerald-800'],
                        $p->is_active && now()->lt($p->tanggal_buka) => ['Aktif · belum mulai', 'bg-sky-100 text-sky-800'],
                        $p->is_active => ['Aktif · lewat jadwal', 'bg-brand-100 text-brand-800'],
                        default => ['Ditutup', 'bg-stone-200 text-stone-600'],
                    };
                @endphp
                <article @class(['rounded-2xl bg-white p-4 shadow-sm', 'ring-2 ring-emerald-500' => $p->is_active])>
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="font-semibold">{{ $p->nama }}</h2>
                            <p class="text-xs text-stone-500">{{ $p->orders_count }} pesanan</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $class }}">{{ $label }}</span>
                    </div>

                    <dl class="mt-3 grid grid-cols-1 gap-2 text-sm sm:grid-cols-3">
                        <div><dt class="text-stone-500">Buka</dt><dd>{{ $p->tanggal_buka->translatedFormat('d M Y, H:i') }}</dd></div>
                        <div><dt class="text-stone-500">Tutup</dt><dd>{{ $p->tanggal_tutup->translatedFormat('d M Y, H:i') }}</dd></div>
                        <div><dt class="text-stone-500">Kirim</dt><dd>{{ $p->tanggal_kirim->translatedFormat('l, d M Y') }}</dd></div>
                    </dl>

                    <div class="mt-3">
                        <div class="flex justify-between text-xs text-stone-500"><span>Kuota terpakai</span><span class="font-semibold {{ $kuota['teks'] }}">{{ $terpakai }} / {{ $p->kuota }} porsi ({{ $kuota['persen'] }}%)</span></div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-stone-100">
                            <div class="h-full animate-grow rounded-full {{ $kuota['bar'] }}" style="width: {{ $kuota['persen'] }}%"></div>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-1 text-xs font-semibold">
                        <form method="POST" action="{{ route('admin.periods.toggle', $p) }}">
                            @csrf @method('PATCH')
                            <button type="submit" @class([
                                'rounded-lg px-3 py-1.5',
                                'bg-stone-100 hover:bg-stone-200' => $p->is_active,
                                'bg-emerald-600 text-white hover:bg-emerald-700' => ! $p->is_active,
                            ])>{{ $p->is_active ? 'Tutup periode' : 'Aktifkan' }}</button>
                        </form>
                        <a href="{{ route('admin.periods.edit', $p) }}" class="rounded-lg bg-stone-100 px-3 py-1.5 hover:bg-stone-200">Edit</a>
                        <a href="{{ route('admin.orders.index', ['periode' => $p->id]) }}" class="rounded-lg bg-stone-100 px-3 py-1.5 hover:bg-stone-200">Lihat pesanan</a>
                        @if ($p->orders_count === 0)
                            <form method="POST" action="{{ route('admin.periods.destroy', $p) }}" data-confirm="Hapus periode {{ $p->nama }}?" data-confirm-ok="Hapus" data-confirm-tone="danger">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-lg px-3 py-1.5 text-red-700 hover:bg-red-50">Hapus</button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
