<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PoPeriodRequest;
use App\Models\PoPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PoPeriodController extends Controller
{
    public function index(): View
    {
        return view('admin.periods.index', [
            'periods' => PoPeriod::withCount('orders')->orderByDesc('is_active')->latest('tanggal_buka')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.periods.form', ['period' => new PoPeriod([
            'tanggal_buka' => now()->startOfHour(),
            'tanggal_tutup' => now()->addDays(7)->setTime(21, 0),
            'tanggal_kirim' => now()->addDays(10),
            'kuota' => 100,
        ])]);
    }

    public function store(PoPeriodRequest $request): RedirectResponse
    {
        $period = PoPeriod::create($request->safe()->except('is_active') + ['is_active' => false]);

        if ($request->boolean('is_active')) {
            $period->activate(); // otomatis menonaktifkan periode lain
        }

        return redirect()->route('admin.periods.index')->with('success', "Periode {$period->nama} dibuat.");
    }

    public function edit(PoPeriod $period): View
    {
        return view('admin.periods.form', ['period' => $period]);
    }

    public function update(PoPeriodRequest $request, PoPeriod $period): RedirectResponse
    {
        $period->update($request->safe()->except('is_active'));

        $request->boolean('is_active') ? $period->activate() : $period->update(['is_active' => false]);

        return redirect()->route('admin.periods.index')->with('success', "Periode {$period->nama} diperbarui.");
    }

    public function destroy(PoPeriod $period): RedirectResponse
    {
        if ($period->orders()->exists()) {
            return back()->with('error', "Periode {$period->nama} sudah memiliki pesanan sehingga tidak bisa dihapus.");
        }

        $period->delete();

        return redirect()->route('admin.periods.index')->with('success', "Periode {$period->nama} dihapus.");
    }

    /** Buka/tutup periode. Membuka satu periode otomatis menutup periode lain. */
    public function toggle(PoPeriod $period): RedirectResponse
    {
        if ($period->is_active) {
            $period->update(['is_active' => false]);

            return back()->with('success', "Periode {$period->nama} ditutup.");
        }

        $period->activate();

        return back()->with('success', "Periode {$period->nama} diaktifkan. Periode lain otomatis dinonaktifkan.");
    }
}
