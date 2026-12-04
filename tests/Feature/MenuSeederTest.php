<?php

namespace Tests\Feature;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Models\Menu;
use App\Models\Order;
use App\Models\PoPeriod;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_memasang_foto_tiap_menu(): void
    {
        Storage::fake('public');

        $this->seed(MenuSeeder::class);

        foreach (Menu::active()->get() as $menu) {
            $this->assertSame("menus/{$menu->slug}.jpg", $menu->foto, $menu->nama);
            Storage::disk('public')->assertExists($menu->foto);
        }
    }

    public function test_seeder_tidak_menimpa_foto_upload_admin(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('menus/upload-admin.jpg', 'x');
        Menu::create(['nama' => 'Pistaberry', 'slug' => 'pistaberry', 'harga' => 1, 'foto' => 'menus/upload-admin.jpg']);

        $this->seed(MenuSeeder::class);

        $this->assertSame('menus/upload-admin.jpg', Menu::where('slug', 'pistaberry')->value('foto'));
    }

    public function test_seeder_menghasilkan_tepat_6_menu_aktif(): void
    {
        Storage::fake('public');
        $this->seed(MenuSeeder::class);

        $this->assertSame(
            ['Browniecookie', 'Kunafa Milk', 'Pistaberry', 'Pistachio Aren Latte', 'Pistachio Kunafa Cheesecake', 'Pistachio Kunafa Croissant'],
            Menu::active()->orderBy('nama')->pluck('nama')->all(),
        );
        $this->assertSame('Beverage', Menu::where('nama', 'Kunafa Milk')->value('kategori'));
    }

    public function test_menu_lama_dihapus_atau_dinonaktifkan(): void
    {
        Storage::fake('public');
        $lamaTanpaPesanan = Menu::create(['nama' => 'Lama A', 'slug' => 'lama-a', 'harga' => 1000, 'is_active' => true]);
        $lamaDipesan = Menu::create(['nama' => 'Lama B', 'slug' => 'lama-b', 'harga' => 1000, 'is_active' => true]);

        $period = PoPeriod::create(['nama' => 'P', 'tanggal_buka' => now(), 'tanggal_tutup' => now()->addDay(), 'tanggal_kirim' => now()->addDays(2)->toDateString(), 'kuota' => 10]);
        $order = Order::create(['kode' => 'PIST-20261205-0001', 'po_period_id' => $period->id, 'nama_pembeli' => 'X', 'no_hp' => '081234567890',
            'metode' => OrderMethod::AmbilSendiri, 'subtotal' => 1000, 'total' => 1000, 'status' => OrderStatus::Lunas]);
        $order->items()->create(['menu_id' => $lamaDipesan->id, 'nama_menu' => 'Lama B', 'harga_satuan' => 1000, 'jumlah' => 1, 'subtotal' => 1000]);

        $this->seed(MenuSeeder::class);

        $this->assertModelMissing($lamaTanpaPesanan);
        $this->assertFalse($lamaDipesan->fresh()->is_active);
        $this->assertSame(6, Menu::active()->count());
    }
}
