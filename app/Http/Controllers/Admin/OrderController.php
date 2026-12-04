<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PoPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'periode' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $orders = Order::query()
            ->with('poPeriod')
            ->withSum('items as total_porsi', 'jumlah')
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['periode'] ?? null, fn ($q, $p) => $q->where('po_period_id', $p))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where(fn ($w) => $w
                    ->where('kode', 'like', "%{$term}%")
                    ->orWhere('nama_pembeli', 'like', "%{$term}%")
                    ->orWhere('no_hp', 'like', "%{$term}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'periods' => PoPeriod::latest('tanggal_buka')->get(['id', 'nama']),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load('items', 'poPeriod');

        return view('admin.orders.show', ['order' => $order]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);
        $target = OrderStatus::from($data['status']);

        if (! $order->status->canTransitionTo($target)) {
            return back()->with('error', "Status tidak bisa diubah dari {$order->status->label()} ke {$target->label()}.");
        }

        $order->update(['status' => $target]);

        return back()->with('success', "Status {$order->kode} diubah menjadi {$target->label()}.");
    }
}
