@extends('layouts.admin')

@php
    $editing = $menu->exists;
@endphp

@section('title', $editing ? 'Edit '.$menu->nama : 'Tambah menu')

@section('content')
    <a href="{{ route('admin.menus.index') }}" class="text-sm text-stone-500 hover:text-brand-700">&larr; Daftar menu</a>
    <h1 class="mb-4 mt-2 text-2xl font-bold">{{ $editing ? 'Edit menu' : 'Tambah menu' }}</h1>

    <form method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('admin.menus.update', $menu) : route('admin.menus.store') }}"
          class="max-w-xl space-y-4 rounded-2xl bg-white p-5 shadow-sm">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div>
            <label for="nama" class="text-sm font-medium">Nama menu</label>
            <input id="nama" name="nama" value="{{ old('nama', $menu->nama) }}" required maxlength="100" class="field">
            @error('nama') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="kategori" class="text-sm font-medium">Kategori</label>
            <input id="kategori" name="kategori" list="daftar-kategori" value="{{ old('kategori', $menu->kategori) }}" maxlength="50" placeholder="Pastry, Dessert, Beverage…" class="field">
            <datalist id="daftar-kategori">
                @foreach (\App\Models\Menu::KATEGORI as $k)
                    <option value="{{ $k }}">
                @endforeach
            </datalist>
            @error('kategori') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="harga" class="text-sm font-medium">Harga (Rp)</label>
            <input id="harga" name="harga" type="number" min="0" step="500" inputmode="numeric" value="{{ old('harga', $menu->harga) }}" required class="field">
            @error('harga') <p class="field-error">{{ $message }}</p> @enderror
            @if ($editing)
                <p class="mt-1 text-xs text-stone-500">Mengubah harga tidak memengaruhi pesanan lama (harga satuan sudah tersimpan).</p>
            @endif
        </div>

        <div>
            <label for="deskripsi" class="text-sm font-medium">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000" class="field">{{ old('deskripsi', $menu->deskripsi) }}</textarea>
            @error('deskripsi') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <span class="text-sm font-medium">Foto</span>
            <div class="mt-1 flex items-center gap-3">
                @include('shop.partials.menu-photo', ['menu' => $menu->exists ? $menu : new \App\Models\Menu(['nama' => 'Menu Baru']), 'class' => 'size-20 shrink-0 rounded-xl'])
                <div class="flex-1 space-y-2">
                    <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp"
                           class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-stone-100 file:px-3 file:py-2 file:text-sm file:font-semibold hover:file:bg-stone-200">
                    <p class="text-xs text-stone-500">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                    @if ($menu->foto)
                        <label class="flex items-center gap-2 text-sm text-red-700">
                            <input type="checkbox" name="hapus_foto" value="1" class="rounded border-stone-300"> Hapus foto saat ini
                        </label>
                    @endif
                </div>
            </div>
            @error('foto') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="size-4 rounded border-stone-300" @checked(old('is_active', $menu->is_active))>
            <span class="text-sm font-medium">Aktif (tampil di halaman pembeli)</span>
        </label>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="btn-primary">Simpan</button>
            <a href="{{ route('admin.menus.index') }}" class="btn text-stone-600 hover:bg-stone-100">Batal</a>
        </div>
    </form>
@endsection
