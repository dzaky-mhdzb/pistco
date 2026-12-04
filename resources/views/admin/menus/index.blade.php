@extends('layouts.admin')

@section('title', 'Menu')

@section('content')
    <div class="mb-4 flex items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Menu</h1>
        <a href="{{ route('admin.menus.create') }}" class="rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">+ Tambah menu</a>
    </div>

    @if ($menus->isEmpty())
        <p class="rounded-2xl bg-white p-8 text-center text-stone-500 shadow-sm">Belum ada menu.</p>
    @else
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($menus as $menu)
                <article @class(['flex gap-3 rounded-2xl bg-white p-3 shadow-sm', 'opacity-60' => ! $menu->is_active])>
                    @include('shop.partials.menu-photo', ['menu' => $menu, 'class' => 'size-20 shrink-0 rounded-xl'])
                    <div class="flex min-w-0 flex-1 flex-col">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="font-semibold leading-tight">{{ $menu->nama }}</h2>
                            <span @class([
                                'shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                'bg-emerald-100 text-emerald-800' => $menu->is_active,
                                'bg-stone-200 text-stone-600' => ! $menu->is_active,
                            ])>{{ $menu->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                        <p class="text-sm font-bold text-brand-700">{{ rupiah($menu->harga) }}
                            @if ($menu->kategori) <span class="font-normal text-stone-500">&middot; {{ $menu->kategori }}</span> @endif
                        </p>
                        <p class="text-xs text-stone-500">Dipesan di {{ $menu->order_items_count }} pesanan</p>
                        <div class="mt-auto flex flex-wrap gap-1 pt-2 text-xs font-semibold">
                            <a href="{{ route('admin.menus.edit', $menu) }}" class="rounded-lg bg-stone-100 px-2.5 py-1.5 hover:bg-stone-200">Edit</a>
                            <form method="POST" action="{{ route('admin.menus.toggle', $menu) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="rounded-lg bg-stone-100 px-2.5 py-1.5 hover:bg-stone-200">{{ $menu->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                            @if ($menu->order_items_count === 0)
                                <form method="POST" action="{{ route('admin.menus.destroy', $menu) }}" data-confirm="Hapus menu {{ $menu->nama }}?" data-confirm-ok="Hapus" data-confirm-tone="danger">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-lg px-2.5 py-1.5 text-red-700 hover:bg-red-50">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
