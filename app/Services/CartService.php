<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Support\Collection;

/**
 * Keranjang disimpan di session dalam bentuk [menu_id => jumlah].
 * Harga selalu diambil ulang dari database, tidak pernah dari session.
 */
class CartService
{
    public const SESSION_KEY = 'cart';

    public const MAX_PER_ITEM = 50;

    /** @return array<int, int> */
    public function raw(): array
    {
        return session(self::SESSION_KEY, []);
    }

    public function add(Menu $menu, int $jumlah = 1): void
    {
        $cart = $this->raw();
        $cart[$menu->id] = min(self::MAX_PER_ITEM, ($cart[$menu->id] ?? 0) + $jumlah);
        session([self::SESSION_KEY => $cart]);
    }

    public function update(Menu $menu, int $jumlah): void
    {
        if ($jumlah <= 0) {
            $this->remove($menu);

            return;
        }

        $cart = $this->raw();
        $cart[$menu->id] = min(self::MAX_PER_ITEM, $jumlah);
        session([self::SESSION_KEY => $cart]);
    }

    public function remove(Menu $menu): void
    {
        $cart = $this->raw();
        unset($cart[$menu->id]);
        session([self::SESSION_KEY => $cart]);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Isi keranjang lengkap dengan data menu terbaru.
     * Menu yang sudah dihapus/dinonaktifkan otomatis dibuang dari keranjang.
     *
     * @return Collection<int, object{menu: Menu, jumlah: int, subtotal: int}>
     */
    public function items(): Collection
    {
        $cart = $this->raw();
        if ($cart === []) {
            return collect();
        }

        $menus = Menu::active()->whereIn('id', array_keys($cart))->get()->keyBy('id');

        // Bersihkan item yang menunya sudah tidak tersedia.
        $valid = array_intersect_key($cart, $menus->all());
        if (count($valid) !== count($cart)) {
            session([self::SESSION_KEY => $valid]);
        }

        return collect($valid)->map(fn (int $jumlah, int $id) => (object) [
            'menu' => $menus[$id],
            'jumlah' => $jumlah,
            'subtotal' => $menus[$id]->harga * $jumlah,
        ])->values();
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    public function subtotal(): int
    {
        return $this->items()->sum('subtotal');
    }

    public function isEmpty(): bool
    {
        return $this->raw() === [];
    }
}
