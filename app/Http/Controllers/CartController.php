<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\PoPeriod;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function index(): View
    {
        $items = $this->cart->items();

        return view('shop.cart', [
            'items' => $items,
            'subtotal' => $items->sum('subtotal'),
            'isOpen' => PoPeriod::current()?->isOpen() ?? false,
        ]);
    }

    public function store(Request $request, Menu $menu): RedirectResponse
    {
        abort_unless($menu->is_active, 404);

        if (! (PoPeriod::current()?->isOpen())) {
            return back()->with('error', 'PO sedang ditutup, belum bisa menambah pesanan.');
        }

        $data = $request->validate([
            'jumlah' => ['nullable', 'integer', 'min:1', 'max:'.CartService::MAX_PER_ITEM],
        ]);

        $this->cart->add($menu, $data['jumlah'] ?? 1);

        return $this->backToMenu($menu)->with('success', "{$menu->nama} ditambahkan ke keranjang.");
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:0', 'max:'.CartService::MAX_PER_ITEM],
        ]);

        $this->cart->update($menu, $data['jumlah']);

        return $this->backToMenu($menu);
    }

    /** Kembali ke halaman sebelumnya dan langsung ke kartu menu yang diubah (tidak loncat ke atas). */
    private function backToMenu(Menu $menu): RedirectResponse
    {
        return redirect()->to(strtok(url()->previous(), '#').'#menu-'.$menu->id);
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        $this->cart->remove($menu);

        return redirect()->route('cart.index')->with('success', "{$menu->nama} dihapus dari keranjang.");
    }
}
