<?php

namespace Tests\Feature;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Models\Menu;
use App\Models\Order;
use App\Models\PoPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private PoPeriod $period;

    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create(['name' => 'Admin', 'username' => 'admin', 'email' => 'admin@tes.test', 'password' => 'rahasia123']);
        $this->period = PoPeriod::create([
            'nama' => 'PO Tes', 'tanggal_buka' => now()->subDay(), 'tanggal_tutup' => now()->addDays(3),
            'tanggal_kirim' => now()->addDays(5)->toDateString(), 'kuota' => 50, 'is_active' => true,
        ]);
        $this->menu = Menu::create(['nama' => 'Dimsum', 'slug' => 'dimsum', 'harga' => 25000, 'is_active' => true]);
    }

    private function makeOrder(OrderStatus $status, int $jumlah = 2, ?PoPeriod $period = null): Order
    {
        static $n = 0;
        $n++;
        $order = Order::create([
            'kode' => sprintf('PIST-20261204-%04d', $n), 'po_period_id' => ($period ?? $this->period)->id,
            'nama_pembeli' => "Pembeli {$n}", 'no_hp' => '081234567890', 'metode' => OrderMethod::AmbilSendiri,
            'subtotal' => 25000 * $jumlah, 'total' => 25000 * $jumlah, 'status' => $status,
            'dibayar_diklik_at' => $status === OrderStatus::MenungguPembayaran ? null : now(),
        ]);
        $order->items()->create([
            'menu_id' => $this->menu->id, 'nama_menu' => 'Dimsum', 'harga_satuan' => 25000,
            'jumlah' => $jumlah, 'subtotal' => 25000 * $jumlah,
        ]);

        return $order;
    }

    // ---------- Autentikasi ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        foreach (['/admin', '/admin/pesanan', '/admin/menu', '/admin/periode'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    public function test_login_dengan_email_berhasil_dan_gagal(): void
    {
        $this->post('/admin/login', ['login' => 'admin@tes.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['login' => 'Username/email atau password salah.']);
        $this->assertGuest();

        $this->post('/admin/login', ['login' => 'admin@tes.test', 'password' => 'rahasia123'])
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_login_dengan_username(): void
    {
        $this->post('/admin/login', ['login' => 'admin', 'password' => 'rahasia123'])
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_login_username_salah_ditolak(): void
    {
        $this->post('/admin/login', ['login' => 'bukan-admin', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_dibatasi_setelah_5_kali_gagal(): void
    {
        $this->freezeTime();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['login' => 'admin', 'password' => 'salah']);
        }

        $this->post('/admin/login', ['login' => 'admin', 'password' => 'rahasia123'])
            ->assertSessionHasErrors(['login' => 'Terlalu banyak percobaan login. Coba lagi dalam 60 detik.']);
        $this->assertGuest();
    }

    public function test_seeder_admin_memakai_username_dan_password_dari_env(): void
    {
        config(['pist.admin' => ['name' => 'Admin PIST', 'username' => 'admin', 'email' => 'admin@pistco.test', 'password' => 'admin']]);
        $this->seed(\Database\Seeders\AdminSeeder::class);

        $this->post('/admin/login', ['login' => 'admin', 'password' => 'admin'])->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_logout(): void
    {
        $this->actingAs($this->admin)->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_tidak_ada_halaman_register(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/admin/register')->assertNotFound();
    }

    // ---------- Dashboard ----------

    public function test_dashboard_menampilkan_ringkasan_dan_rekap_produksi(): void
    {
        $this->makeOrder(OrderStatus::Lunas, 3);           // 75.000
        $this->makeOrder(OrderStatus::Selesai, 1);         // 25.000
        $this->makeOrder(OrderStatus::MenungguVerifikasi, 2);
        $this->makeOrder(OrderStatus::Dibatalkan, 5);

        $this->actingAs($this->admin)->get('/admin')
            ->assertOk()
            ->assertSee('Rp100.000')                          // pendapatan: hanya status lunas dst.
            ->assertSee('PIST-20261204-0003')                 // perlu verifikasi
            ->assertViewHas('statusCounts', fn ($c) => $c['lunas'] === 1 && $c['dibatalkan'] === 1 && $c['diproses'] === 0)
            ->assertViewHas('rekap', fn ($r) => $r->first()->nama_menu === 'Dimsum'
                && (int) $r->first()->lunas === 4               // 3 + 1
                && (int) $r->first()->dipesan === 6);           // 3 + 1 + 2 (batal tidak dihitung)
    }

    // ---------- Pesanan ----------

    public function test_daftar_pesanan_bisa_difilter_dan_dicari(): void
    {
        $a = $this->makeOrder(OrderStatus::Lunas);
        $b = $this->makeOrder(OrderStatus::MenungguVerifikasi);

        $this->actingAs($this->admin)->get('/admin/pesanan?status=lunas')
            ->assertSee($a->kode)->assertDontSee($b->kode);

        $this->actingAs($this->admin)->get('/admin/pesanan?q='.urlencode($b->nama_pembeli))
            ->assertSee($b->kode)->assertDontSee($a->kode);
    }

    public function test_detail_pesanan(): void
    {
        $order = $this->makeOrder(OrderStatus::MenungguVerifikasi);

        $this->actingAs($this->admin)->get("/admin/pesanan/{$order->kode}")
            ->assertOk()->assertSee($order->nama_pembeli)->assertSee('Tandai: Lunas');
    }

    public function test_ubah_status_sesuai_alur(): void
    {
        $order = $this->makeOrder(OrderStatus::MenungguVerifikasi);

        $this->actingAs($this->admin)->patch("/admin/pesanan/{$order->kode}/status", ['status' => 'lunas'])
            ->assertSessionHas('success');
        $this->assertSame(OrderStatus::Lunas, $order->fresh()->status);
    }

    public function test_ubah_status_melompat_ditolak(): void
    {
        $order = $this->makeOrder(OrderStatus::MenungguPembayaran);

        $this->actingAs($this->admin)->patch("/admin/pesanan/{$order->kode}/status", ['status' => 'selesai'])
            ->assertSessionHas('error');
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->fresh()->status);
    }

    public function test_pesanan_selesai_tidak_bisa_dibatalkan(): void
    {
        $order = $this->makeOrder(OrderStatus::Selesai);

        $this->actingAs($this->admin)->patch("/admin/pesanan/{$order->kode}/status", ['status' => 'dibatalkan'])
            ->assertSessionHas('error');
        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);
    }

    public function test_status_tidak_valid_ditolak(): void
    {
        $order = $this->makeOrder(OrderStatus::Lunas);

        $this->actingAs($this->admin)->patch("/admin/pesanan/{$order->kode}/status", ['status' => 'ngawur'])
            ->assertSessionHasErrors('status');
    }

    // ---------- Menu ----------

    public function test_tambah_menu_dengan_foto(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post('/admin/menu', [
            'nama' => 'Dimsum', 'harga' => 20000, 'deskripsi' => 'Varian baru', 'is_active' => '1',
            'foto' => UploadedFile::fake()->image('dimsum.jpg', 600, 400),
        ])->assertRedirect('/admin/menu');

        $menu = Menu::where('harga', 20000)->sole();
        $this->assertSame('dimsum-2', $menu->slug); // slug dibuat unik
        $this->assertTrue($menu->is_active);
        Storage::disk('public')->assertExists($menu->foto);
    }

    public function test_upload_bukan_gambar_ditolak(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post('/admin/menu', [
            'nama' => 'Tes', 'harga' => 1000,
            'foto' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('foto');
    }

    public function test_ganti_foto_menghapus_foto_lama(): void
    {
        Storage::fake('public');
        $lama = UploadedFile::fake()->image('lama.jpg')->store('menus', 'public');
        $this->menu->update(['foto' => $lama]);

        $this->actingAs($this->admin)->put("/admin/menu/{$this->menu->id}", [
            'nama' => 'Dimsum', 'harga' => 25000, 'is_active' => '1',
            'foto' => UploadedFile::fake()->image('baru.png'),
        ]);

        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($this->menu->fresh()->foto);
    }

    public function test_toggle_menu(): void
    {
        $this->actingAs($this->admin)->patch("/admin/menu/{$this->menu->id}/toggle");
        $this->assertFalse($this->menu->fresh()->is_active);
    }

    public function test_menu_yang_pernah_dipesan_tidak_bisa_dihapus(): void
    {
        $this->makeOrder(OrderStatus::Lunas);

        $this->actingAs($this->admin)->delete("/admin/menu/{$this->menu->id}")->assertSessionHas('error');
        $this->assertModelExists($this->menu);
    }

    public function test_hapus_menu_yang_belum_pernah_dipesan(): void
    {
        $this->actingAs($this->admin)->delete("/admin/menu/{$this->menu->id}")->assertSessionHas('success');
        $this->assertModelMissing($this->menu);
    }

    // ---------- Periode PO ----------

    private function periodPayload(array $override = []): array
    {
        return $override + [
            'nama' => 'PO Januari', 'tanggal_buka' => '2027-01-01T08:00', 'tanggal_tutup' => '2027-01-07T21:00',
            'tanggal_kirim' => '2027-01-10', 'kuota' => 80,
        ];
    }

    public function test_buat_periode_aktif_menonaktifkan_periode_lain(): void
    {
        $this->actingAs($this->admin)->post('/admin/periode', $this->periodPayload(['is_active' => '1']))
            ->assertRedirect('/admin/periode');

        $this->assertFalse($this->period->fresh()->is_active);
        $this->assertSame('PO Januari', PoPeriod::current()->nama);
        $this->assertSame(1, PoPeriod::where('is_active', true)->count());
    }

    public function test_validasi_tanggal_periode(): void
    {
        $this->actingAs($this->admin)->post('/admin/periode', $this->periodPayload(['tanggal_tutup' => '2026-12-31T08:00']))
            ->assertSessionHasErrors('tanggal_tutup');

        $this->actingAs($this->admin)->post('/admin/periode', $this->periodPayload(['tanggal_kirim' => '2027-01-05']))
            ->assertSessionHasErrors('tanggal_kirim');
    }

    public function test_kuota_tidak_boleh_di_bawah_porsi_terpakai(): void
    {
        $this->makeOrder(OrderStatus::Lunas, 10);

        $this->actingAs($this->admin)->put("/admin/periode/{$this->period->id}", $this->periodPayload(['kuota' => 5, 'is_active' => '1']))
            ->assertSessionHasErrors('kuota');
        $this->assertSame(50, $this->period->fresh()->kuota);
    }

    public function test_toggle_periode(): void
    {
        $this->actingAs($this->admin)->patch("/admin/periode/{$this->period->id}/toggle");
        $this->assertFalse($this->period->fresh()->is_active);

        $this->actingAs($this->admin)->patch("/admin/periode/{$this->period->id}/toggle");
        $this->assertTrue($this->period->fresh()->is_active);
    }

    public function test_periode_dengan_pesanan_tidak_bisa_dihapus(): void
    {
        $this->makeOrder(OrderStatus::Lunas);

        $this->actingAs($this->admin)->delete("/admin/periode/{$this->period->id}")->assertSessionHas('error');
        $this->assertModelExists($this->period);
    }

    public function test_semua_halaman_admin_bisa_dibuka(): void
    {
        $order = $this->makeOrder(OrderStatus::Lunas);

        foreach (['/admin', '/admin/pesanan', "/admin/pesanan/{$order->kode}", '/admin/menu', '/admin/menu/create',
            "/admin/menu/{$this->menu->id}/edit", '/admin/periode', '/admin/periode/create', "/admin/periode/{$this->period->id}/edit"] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }
}
