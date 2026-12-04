<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuRequest;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        return view('admin.menus.index', [
            'menus' => Menu::withCount('orderItems')->orderByDesc('is_active')->orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.menus.form', ['menu' => new Menu(['is_active' => true])]);
    }

    public function store(MenuRequest $request): RedirectResponse
    {
        $data = $this->payload($request);
        $data['slug'] = $this->uniqueSlug($data['nama']);

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('menus', 'public');
        }

        $menu = Menu::create($data);

        return redirect()->route('admin.menus.index')->with('success', "Menu {$menu->nama} ditambahkan.");
    }

    public function edit(Menu $menu): View
    {
        return view('admin.menus.form', ['menu' => $menu]);
    }

    public function update(MenuRequest $request, Menu $menu): RedirectResponse
    {
        $data = $this->payload($request);
        if ($data['nama'] !== $menu->nama) {
            $data['slug'] = $this->uniqueSlug($data['nama'], $menu->id);
        }

        // Ganti atau hapus foto lama.
        if ($request->hasFile('foto') || $request->boolean('hapus_foto')) {
            $this->deletePhoto($menu);
            $data['foto'] = $request->hasFile('foto') ? $request->file('foto')->store('menus', 'public') : null;
        }

        $menu->update($data);

        return redirect()->route('admin.menus.index')->with('success', "Menu {$menu->nama} diperbarui.");
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        // Menu yang sudah pernah dipesan tidak boleh dihapus (riwayat pesanan harus utuh).
        if ($menu->orderItems()->exists()) {
            return back()->with('error', "Menu {$menu->nama} sudah pernah dipesan sehingga tidak bisa dihapus. Nonaktifkan saja.");
        }

        $this->deletePhoto($menu);
        $menu->delete();

        return redirect()->route('admin.menus.index')->with('success', "Menu {$menu->nama} dihapus.");
    }

    public function toggle(Menu $menu): RedirectResponse
    {
        $menu->update(['is_active' => ! $menu->is_active]);

        return back()->with('success', "Menu {$menu->nama} ".($menu->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    private function payload(MenuRequest $request): array
    {
        return [
            'nama' => $request->validated('nama'),
            'kategori' => $request->validated('kategori'),
            'deskripsi' => $request->validated('deskripsi'),
            'harga' => (int) $request->validated('harga'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function uniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama) ?: 'menu';
        $slug = $base;
        $i = 2;
        while (Menu::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function deletePhoto(Menu $menu): void
    {
        if ($menu->foto) {
            Storage::disk('public')->delete($menu->foto);
        }
    }
}
