<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PoPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $paid = array_map(fn ($s) => $s->value, OrderStatus::paid());

        // Jumlah pesanan per status (status tanpa pesanan tetap tampil 0).
        $perStatus = Order::select('status', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('status')->pluck('jumlah', 'status');
        $statusCounts = collect(OrderStatus::cases())
            ->mapWithKeys(fn ($s) => [$s->value => (int) ($perStatus[$s->value] ?? 0)]);

        $period = PoPeriod::current();

        return view('admin.dashboard', [
            'statusCounts' => $statusCounts,
            'pendapatan' => (int) Order::whereIn('status', $paid)->sum('total'),
            'perluVerifikasi' => Order::where('status', OrderStatus::MenungguVerifikasi)
                ->oldest('dibayar_diklik_at')->limit(10)->get(),
            'period' => $period,
            'rekap' => $period ? $this->rekapProduksi($period, $paid) : collect(),
        ]);
    }

    /**
     * Rekap porsi per menu untuk periode PO aktif.
     * "lunas" = pesanan yang sudah dibayar, "dipesan" = semua pesanan yang tidak dibatalkan.
     */
    private function rekapProduksi(PoPeriod $period, array $paid)
    {
        $placeholders = implode(',', array_fill(0, count($paid), '?'));

        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.po_period_id', $period->id)
            ->where('orders.status', '!=', OrderStatus::Dibatalkan->value)
            ->groupBy('order_items.menu_id', 'order_items.nama_menu')
            ->orderBy('order_items.nama_menu')
            ->select('order_items.nama_menu')
            ->selectRaw('SUM(order_items.jumlah) as dipesan')
            ->selectRaw("SUM(CASE WHEN orders.status IN ($placeholders) THEN order_items.jumlah ELSE 0 END) as lunas", $paid)
            ->get();
    }
}
