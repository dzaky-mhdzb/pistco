<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\PoPeriod;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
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

    public function store(Request $request, Menu $menu): RedirectResponse|JsonResponse
    {
        abort_unless($menu->is_active, 404);

        if (! (PoPeriod::current()?->isOpen())) {
            return $this->respond($request, $menu, 'PO sedang ditutup, belum bisa menambah pesanan.', ok: false);
        }

        $data = $request->validate([
            'jumlah' => ['nullable', 'integer', 'min:1', 'max:'.CartService::MAX_PER_ITEM],
        ]);

        $this->cart->add($menu, $data['jumlah'] ?? 1);

        return $this->respond($request, $menu, "{$menu->nama} ditambahkan ke keranjang.");
    }

    public function update(Request $request, Menu $menu): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:0', 'max:'.CartService::MAX_PER_ITEM],
        ]);

        $this->cart->update($menu, $data['jumlah']);

        return $this->respond($request, $menu, $data['jumlah'] === 0 ? "{$menu->nama} dihapus dari keranjang." : null);
    }

    /**
     * Form biasa → redirect kembali ke kartu menu.
     * Permintaan AJAX (Accept: application/json) → JSON berisi potongan HTML
     * yang dipakai resources/js/cart.js untuk memperbarui kartu tanpa refresh.
     */
    private function respond(Request $request, Menu $menu, ?string $message, bool $ok = true): RedirectResponse|JsonResponse
    {
        if (! $request->expectsJson()) {
            $redirect = $this->backToMenu($menu);

            return $message ? $redirect->with($ok ? 'success' : 'error', $message) : $redirect;
        }

        $jumlah = $this->cart->raw()[$menu->id] ?? 0;
        $cartCount = $this->cart->count();
        $isOpen = PoPeriod::current()?->isOpen() ?? false;

        return response()->json([
            'ok' => $ok,
            'message' => $message,
            'menu_id' => $menu->id,
            'jumlah' => $jumlah,
            'count' => $cartCount,
            'controls' => view('shop.partials.cart-controls', compact('menu', 'jumlah', 'isOpen'))->render(),
            'sticker' => view('shop.partials.cart-sticker', compact('jumlah'))->render(),
            'badge' => view('shop.partials.cart-badge', ['cartCount' => $cartCount, 'bump' => true])->render(),
            'bar' => view('shop.partials.cart-bar', ['cartCount' => $cartCount, 'bump' => true])->render(),
        ], $ok ? 200 : 422);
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
