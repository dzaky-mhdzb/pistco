@extends('layouts.admin')

@php
    $editing = $period->exists;
@endphp

@section('title', $editing ? 'Edit '.$period->nama : 'Periode baru')

@section('content')
    <a href="{{ route('admin.periods.index') }}" class="text-sm text-stone-500 hover:text-brand-700">&larr; Daftar periode</a>
    <h1 class="mb-4 mt-2 text-2xl font-bold">{{ $editing ? 'Edit periode' : 'Periode PO baru' }}</h1>

    <form method="POST" action="{{ $editing ? route('admin.periods.update', $period) : route('admin.periods.store') }}"
          class="max-w-xl space-y-4 rounded-2xl bg-white p-5 shadow-sm">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div>
            <label for="nama" class="text-sm font-medium">Nama periode</label>
            <input id="nama" name="nama" value="{{ old('nama', $period->nama) }}" required maxlength="100" placeholder="PO Batch Januari 2027" class="field">
            @error('nama') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="tanggal_buka" class="text-sm font-medium">Tanggal &amp; jam buka</label>
                <input id="tanggal_buka" name="tanggal_buka" type="datetime-local" required class="field"
                       value="{{ old('tanggal_buka', $period->tanggal_buka?->format('Y-m-d\TH:i')) }}">
                @error('tanggal_buka') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tanggal_tutup" class="text-sm font-medium">Tanggal &amp; jam tutup</label>
                <input id="tanggal_tutup" name="tanggal_tutup" type="datetime-local" required class="field"
                       value="{{ old('tanggal_tutup', $period->tanggal_tutup?->format('Y-m-d\TH:i')) }}">
                @error('tanggal_tutup') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tanggal_kirim" class="text-sm font-medium">Tanggal kirim</label>
                <input id="tanggal_kirim" name="tanggal_kirim" type="date" required class="field"
                       value="{{ old('tanggal_kirim', $period->tanggal_kirim?->format('Y-m-d')) }}">
                @error('tanggal_kirim') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="kuota" class="text-sm font-medium">Kuota (porsi)</label>
                <input id="kuota" name="kuota" type="number" min="1" required inputmode="numeric" class="field"
                       value="{{ old('kuota', $period->kuota) }}">
                @error('kuota') <p class="field-error">{{ $message }}</p> @enderror
                @if ($editing)
                    <p class="mt-1 text-xs text-stone-500">Sudah dipesan: {{ $period->porsiTerpakai() }} porsi.</p>
                @endif
            </div>
        </div>

        <label class="flex items-start gap-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="mt-0.5 size-4 rounded border-stone-300" @checked(old('is_active', $period->is_active))>
            <span class="text-sm">
                <span class="font-medium">Jadikan periode aktif</span><br>
                <span class="text-stone-500">Periode lain yang sedang aktif akan otomatis dinonaktifkan.</span>
            </span>
        </label>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="btn-primary">Simpan</button>
            <a href="{{ route('admin.periods.index') }}" class="btn text-stone-600 hover:bg-stone-100">Batal</a>
        </div>
    </form>
@endsection
