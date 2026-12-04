@extends('layouts.admin')

@section('title', 'Pesanan')

@php
    use App\Enums\OrderStatus;
    $field = 'rounded-xl border border-stone-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20';
@endphp

@section('content')
    <h1 class="mb-4 text-2xl font-bold">Pesanan</h1>

    {{-- Filter --}}
    <form method="GET" class="mb-4 grid gap-2 rounded-2xl bg-white p-3 shadow-sm sm:grid-cols-[1fr_auto_auto_auto]">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari kode, nama, atau no. HP" class="{{ $field }}">
        <select name="status" class="{{ $field }}" aria-label="Filter status">
            <option value="">Semua status</option>
            @foreach (OrderStatus::cases() as $s)
                <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
            @endforeach
        </select>
        <select name="periode" class="{{ $field }}" aria-label="Filter periode">
            <option value="">Semua periode</option>
            @foreach ($periods as $p)
                <option value="{{ $p->id }}" @selected((string) ($filters['periode'] ?? '') === (string) $p->id)>{{ $p->nama }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-xl bg-stone-900 px-4 py-2 text-sm font-semibold text-white hover:bg-stone-700">Terapkan</button>
            @if (array_filter($filters))
                <a href="{{ route('admin.orders.index') }}" class="rounded-xl px-3 py-2 text-sm text-stone-500 hover:bg-stone-100">Reset</a>
            @endif
        </div>
    </form>

    @if ($orders->isEmpty())
        <p class="rounded-2xl bg-white p-8 text-center text-stone-500 shadow-sm">Tidak ada pesanan yang cocok.</p>
    @else
        {{-- Tabel (layar lebar) --}}
        <div class="hidden overflow-hidden rounded-2xl bg-white shadow-sm md:block">
            <table class="w-full text-sm">
                <thead class="bg-stone-50 text-left text-xs uppercase tracking-wide text-stone-500">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Pembeli</th>
                        <th class="px-4 py-3">Metode</th>
                        <th class="px-4 py-3 text-right">Porsi</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Dibuat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($orders as $o)
                        <tr class="hover:bg-brand-50/50">
                            <td class="px-4 py-3"><a href="{{ route('admin.orders.show', $o) }}" class="font-mono font-semibold text-brand-800 hover:underline">{{ $o->kode }}</a></td>
                            <td class="px-4 py-3">{{ $o->nama_pembeli }}<br><span class="text-xs text-stone-500">{{ $o->no_hp }}</span></td>
                            <td class="px-4 py-3">{{ $o->metode->label() }}</td>
                            <td class="px-4 py-3 text-right">{{ $o->total_porsi }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ rupiah($o->total) }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $o->status->badgeClass() }}">{{ $o->status->label() }}</span></td>
                            <td class="px-4 py-3 text-stone-500">{{ $o->created_at->translatedFormat('d M, H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Kartu (layar HP) --}}
        <div class="space-y-2 md:hidden">
            @foreach ($orders as $o)
                <a href="{{ route('admin.orders.show', $o) }}" class="block rounded-2xl bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-mono text-sm font-semibold">{{ $o->kode }}</span>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold {{ $o->status->badgeClass() }}">{{ $o->status->label() }}</span>
                    </div>
                    <p class="mt-1 text-sm">{{ $o->nama_pembeli }} &middot; {{ $o->metode->label() }}</p>
                    <p class="mt-1 flex justify-between text-sm text-stone-500">
                        <span>{{ $o->total_porsi }} porsi &middot; {{ $o->created_at->translatedFormat('d M, H:i') }}</span>
                        <span class="font-semibold text-stone-800">{{ rupiah($o->total) }}</span>
                    </p>
                </a>
            @endforeach
        </div>

        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
@endsection
