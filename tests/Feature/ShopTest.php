<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Menu;
use App\Models\Order;
use App\Models\PoPeriod;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    private PoPeriod $period;

    private Menu $menuA;

    private Menu $menuB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = PoPeriod::create([
            'nama' => 'PO Tes',
            'tanggal_buka' => now()->subDay(),
            'tanggal_tutup' => now()->addDays(3),
            'tanggal_kirim' => now()->addDays(5)->toDateString(),
            'kuota' => 10,
            'is_active' => true,
        ]);
        $this->menuA = Menu::create(['nama' => 'Dimsum', 'slug' => 'dimsum', 'harga' => 25000, 'is_active' => true]);
        $this->menuB = Menu::create(['nama' => 'Kopi', 'slug' => 'kopi', 'harga' => 18000, 'is_active' => true]);
    }

    /** Titik yang berjarak $km ke utara dari kampus. */
    private function titik(float $km): array
    {
        return [
            'latitude' => config('pist.toko.lat') + $km / 111.195,
            'longitude' => config('pist.toko.lng'),
        ];
    }

    private function checkout(array $cart, array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->withSession([CartService::SESSION_KEY => $cart])->post('/checkout', $data + [
            'nama_pembeli' => 'Budi',
            'no_hp' => '0812 3456 7890',
            'metode' => 'ambil_sendiri',
        ]);
    }

    // ---------- Beranda ----------

    public function test_beranda_menampilkan_menu_dan_info_po(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('PO DIBUKA')
            ->assertSee('Dimsum')
            ->assertSee('Rp25.000')
            ->assertSee('10 porsi');
    }

    public function test_beranda_menampilkan_pesan_po_ditutup(): void
    {
        $this->period->update(['tanggal_tutup' => now()->subHour()]);

        $this->get('/')->assertOk()->assertSee('PO sedang ditutup')->assertDontSee('+ Keranjang');
    }

    public function test_menu_nonaktif_tidak_tampil(): void
    {
        $this->menuB->update(['is_active' => false]);

        $this->get('/')->assertDontSee('Kopi');
    }

    public function test_hanya_satu_periode_aktif(): void
    {
        $lain = PoPeriod::create([
            'nama' => 'PO Lain', 'tanggal_buka' => now(), 'tanggal_tutup' => now()->addDay(),
            'tanggal_kirim' => now()->addDays(2)->toDateString(), 'kuota' => 5,
        ]);

        $lain->activate();
        $this->assertFalse($this->period->fresh()->is_active);

        // Objek $this->period di memori masih true, tapi tetap harus tersimpan aktif lagi.
        $this->period->activate();
        $this->assertTrue($this->period->fresh()->is_active);
        $this->assertSame(1, PoPeriod::where('is_active', true)->count());
    }

    // ---------- Keranjang ----------

    public function test_tambah_ubah_hapus_keranjang(): void
    {
        $this->post("/keranjang/{$this->menuA->id}")->assertRedirect();
        $this->post("/keranjang/{$this->menuA->id}", ['jumlah' => 2]);
        $this->assertSame([$this->menuA->id => 3], session(CartService::SESSION_KEY));

        $this->patch("/keranjang/{$this->menuA->id}", ['jumlah' => 1]);
        $this->assertSame([$this->menuA->id => 1], session(CartService::SESSION_KEY));

        $this->delete("/keranjang/{$this->menuA->id}");
        $this->assertSame([], session(CartService::SESSION_KEY));
    }

    public function test_tidak_bisa_tambah_keranjang_saat_po_tutup(): void
    {
        $this->period->update(['is_active' => false]);

        $this->post("/keranjang/{$this->menuA->id}")->assertSessionHas('error');
        $this->assertEmpty(session(CartService::SESSION_KEY, []));
    }

    // ---------- Keranjang via AJAX (tanpa refresh) ----------

    public function test_tambah_keranjang_via_ajax_mengembalikan_json(): void
    {
        $this->postJson("/keranjang/{$this->menuA->id}")
            ->assertOk()
            ->assertJson(['ok' => true, 'menu_id' => $this->menuA->id, 'jumlah' => 1, 'count' => 1, 'message' => 'Dimsum ditambahkan ke keranjang.'])
            ->assertJsonPath('controls', fn ($html) => str_contains($html, 'data-cart-stepper') && str_contains($html, 'data-cart-form'))
            ->assertJsonPath('sticker', fn ($html) => str_contains($html, '1× di keranjang'))
            ->assertJsonPath('badge', fn ($html) => str_contains($html, '>1<'));

        $this->postJson("/keranjang/{$this->menuB->id}")->assertJson(['jumlah' => 1, 'count' => 2]);
    }

    public function test_kurangi_sampai_nol_via_ajax_kembali_ke_tombol_tambah(): void
    {
        $this->withSession([CartService::SESSION_KEY => [$this->menuA->id => 1]])
            ->patchJson("/keranjang/{$this->menuA->id}", ['jumlah' => 0])
            ->assertOk()
            ->assertJson(['jumlah' => 0, 'count' => 0, 'message' => 'Dimsum dihapus dari keranjang.'])
            ->assertJsonPath('controls', fn ($html) => str_contains($html, '+ Keranjang'))
            ->assertJsonPath('sticker', fn ($html) => trim(strip_tags($html)) === '');
    }

    public function test_ajax_saat_po_tutup_atau_input_salah_ditolak(): void
    {
        $this->postJson("/keranjang/{$this->menuA->id}", ['jumlah' => 999])->assertUnprocessable()->assertJsonValidationErrors('jumlah');

        $this->period->update(['is_active' => false]);
        $this->postJson("/keranjang/{$this->menuA->id}")
            ->assertUnprocessable()
            ->assertJson(['ok' => false, 'message' => 'PO sedang ditutup, belum bisa menambah pesanan.']);
    }

    // ---------- Warna kuota ----------

    public function test_warna_dan_teks_kuota_sesuai_persen_terisi(): void
    {
        // Kuota periode tes = 10 porsi.
        $this->assertSame(['aman', 'bg-brand-500'], [$this->period->statusKuota()['level'], $this->period->statusKuota()['bar']]);

        $this->checkout([$this->menuA->id => 4]); // 40%
        $this->assertSame('aman', $this->period->statusKuota()['level']);

        $this->checkout([$this->menuA->id => 1]); // 50%
        $this->assertSame(['sedang', 'bg-amber-400', 50], [$this->period->statusKuota()['level'], $this->period->statusKuota()['bar'], $this->period->statusKuota()['persen']]);

        $this->checkout([$this->menuA->id => 4]); // 90%
        $this->assertSame(['kritis', 'bg-red-500'], [$this->period->statusKuota()['level'], $this->period->statusKuota()['bar']]);

        $this->get('/')->assertSee('hampir habis, buruan!')->assertSee('data-kuota-level="kritis"', false);

        $this->checkout([$this->menuA->id => 1]); // 100%
        $this->assertSame(['habis', 0], [$this->period->statusKuota()['level'], $this->period->statusKuota()['sisa']]);
    }

    public function test_beranda_kuota_masih_lega_berwarna_hijau(): void
    {
        $this->get('/')
            ->assertSee('masih lega, santai dulu')
            ->assertSee('data-kuota-level="aman"', false)
            ->assertSee('bg-brand-500', false);
    }

    // ---------- Checkout ----------

    public function test_checkout_ambil_sendiri_berhasil(): void
    {
        $response = $this->checkout([$this->menuA->id => 2, $this->menuB->id => 1]);

        $order = Order::with('items')->sole();
        $this->assertSame('PIST-'.now()->format('Ymd').'-0001', $order->kode);
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->status);
        $this->assertSame('081234567890', $order->no_hp); // spasi dibuang
        $this->assertSame(68000, $order->subtotal);
        $this->assertSame(0, $order->ongkir);
        $this->assertSame(68000, $order->total);
        $this->assertSame(25000, $order->items->firstWhere('menu_id', $this->menuA->id)->harga_satuan);

        $response->assertRedirectContains("/pesanan/{$order->kode}/bayar?signature=");
        $this->assertEmpty(session(CartService::SESSION_KEY, []));
    }

    public function test_harga_satuan_tidak_berubah_saat_harga_menu_diubah(): void
    {
        $this->checkout([$this->menuA->id => 1]);
        $this->menuA->update(['harga' => 99000]);

        $this->assertSame(25000, Order::sole()->items->first()->harga_satuan);
    }

    public function test_nomor_urut_kode_bertambah(): void
    {
        $this->checkout([$this->menuA->id => 1]);
        $this->checkout([$this->menuA->id => 1]);

        $this->assertSame(
            ['PIST-'.now()->format('Ymd').'-0001', 'PIST-'.now()->format('Ymd').'-0002'],
            Order::orderBy('id')->pluck('kode')->all(),
        );
    }

    public function test_checkout_diantar_dalam_2km_gratis_ongkir(): void
    {
        $this->checkout([$this->menuA->id => 1], ['metode' => 'diantar', 'alamat' => 'Kos Melati'] + $this->titik(1.5))
            ->assertSessionHasNoErrors();

        $order = Order::sole();
        $this->assertEqualsWithDelta(1.5, (float) $order->jarak_km, 0.02);
        $this->assertSame(0, $order->ongkir);
        $this->assertSame(25000, $order->total);
    }

    public function test_checkout_diantar_lebih_dari_2km_kena_ongkir(): void
    {
        // 3,5 km → 1,5 km berbayar → dibulatkan 2 km × Rp5.000
        $this->checkout([$this->menuA->id => 1], ['metode' => 'diantar', 'alamat' => 'Jl. Sukabirus'] + $this->titik(3.5));

        $order = Order::sole();
        $this->assertSame(10000, $order->ongkir);
        $this->assertSame(35000, $order->total);
    }

    public function test_checkout_diantar_di_luar_jangkauan_ditolak(): void
    {
        $this->checkout([$this->menuA->id => 1], ['metode' => 'diantar', 'alamat' => 'Jauh'] + $this->titik(12))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_diantar_wajib_alamat_dan_lokasi(): void
    {
        $this->checkout([$this->menuA->id => 1], ['metode' => 'diantar'])
            ->assertSessionHasErrors(['alamat', 'latitude', 'longitude']);
    }

    public function test_validasi_no_hp(): void
    {
        $this->checkout([$this->menuA->id => 1], ['no_hp' => '12345'])->assertSessionHasErrors('no_hp');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_ditolak_jika_kuota_tidak_cukup(): void
    {
        $this->checkout([$this->menuA->id => 8]);
        $this->checkout([$this->menuA->id => 3])->assertSessionHas('error', fn ($msg) => str_contains($msg, 'tinggal 2 porsi'));

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_pesanan_dibatalkan_tidak_menghabiskan_kuota(): void
    {
        $this->checkout([$this->menuA->id => 10]);
        Order::sole()->update(['status' => OrderStatus::Dibatalkan]);

        $this->checkout([$this->menuA->id => 10])->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertDatabaseCount('orders', 2);
    }

    public function test_checkout_ditolak_jika_po_tutup(): void
    {
        $this->period->update(['tanggal_tutup' => now()->subMinute()]);

        $this->checkout([$this->menuA->id => 1])->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
    }

    // ---------- Pembayaran & cek status ----------

    public function test_halaman_bayar_wajib_signed_url(): void
    {
        $this->checkout([$this->menuA->id => 1]);
        $order = Order::sole();

        $this->get("/pesanan/{$order->kode}/bayar")->assertForbidden();
        $this->get(URL::signedRoute('pesanan.bayar', $order))->assertOk()->assertSee($order->kode);
    }

    public function test_halaman_bayar_menampilkan_qris_simulasi(): void
    {
        $this->checkout([$this->menuA->id => 2]);
        $order = Order::sole();

        $this->get(URL::signedRoute('pesanan.bayar', $order))
            ->assertOk()
            ->assertSee('qris-dummy.svg')
            ->assertSee('QRIS simulasi untuk keperluan tugas')
            ->assertSee('bukan pembayaran asli')
            ->assertSee('Rp50.000')
            ->assertSee('Sudah Bayar')
            // Konfirmasi lewat dialog buatan sendiri, bukan window.confirm() yang sering diblokir browser.
            ->assertSee('data-confirm="Tandai pesanan', false)
            ->assertDontSee('return confirm(', false);
    }

    public function test_tombol_sudah_bayar_mengubah_status_dan_mencatat_waktu(): void
    {
        $this->checkout([$this->menuA->id => 1]);
        $order = Order::sole();

        $this->freezeSecond(); // kolom timestamp tidak menyimpan mikrodetik
        $this->post(URL::signedRoute('pesanan.sudah-bayar', $order))
            ->assertRedirectContains("/pesanan/{$order->kode}/bayar?signature=")
            ->assertSessionHas('terima_kasih', true);

        $order->refresh();
        $this->assertSame(OrderStatus::MenungguVerifikasi, $order->status);
        $this->assertTrue($order->dibayar_diklik_at->equalTo(now()));

        // Tepat setelah klik: muncul pop-up ucapan terima kasih.
        $this->get(URL::signedRoute('pesanan.bayar', $order))
            ->assertSee('Terima kasih sudah membeli!')
            ->assertSee($order->nama_pembeli)
            ->assertSee('Menunggu verifikasi admin')
            ->assertDontSee('qris-dummy.svg');

        // Dibuka ulang: pop-up tidak muncul lagi.
        $this->get(URL::signedRoute('pesanan.bayar', $order))
            ->assertDontSee('Terima kasih sudah membeli!')
            ->assertSee('Menunggu verifikasi admin');
    }

    public function test_klik_sudah_bayar_dua_kali_tidak_mengubah_waktu(): void
    {
        $this->checkout([$this->menuA->id => 1]);
        $order = Order::sole();

        $this->post(URL::signedRoute('pesanan.sudah-bayar', $order));
        $waktuPertama = $order->fresh()->dibayar_diklik_at;

        $this->travel(5)->minutes();
        $this->post(URL::signedRoute('pesanan.sudah-bayar', $order))->assertSessionHas('error');
        $this->assertTrue($order->fresh()->dibayar_diklik_at->equalTo($waktuPertama));
    }

    public function test_sudah_bayar_tanpa_signature_ditolak(): void
    {
        $this->checkout([$this->menuA->id => 1]);
        $order = Order::sole();

        $this->post("/pesanan/{$order->kode}/sudah-bayar")->assertForbidden();
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->fresh()->status);
    }

    public function test_sudah_bayar_tidak_bisa_untuk_pesanan_dibatalkan(): void
    {
        $this->checkout([$this->menuA->id => 1]);
        $order = Order::sole();
        $order->update(['status' => OrderStatus::Dibatalkan]);

        $this->post(URL::signedRoute('pesanan.sudah-bayar', $order))->assertSessionHas('error');
        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        $this->assertNull($order->fresh()->dibayar_diklik_at);
    }

    public function test_cek_status_cukup_no_hp_menampilkan_semua_pesanan_nomor_itu(): void
    {
        $this->checkout([$this->menuA->id => 1]);                                  // 0812 3456 7890
        $this->checkout([$this->menuB->id => 2]);                                  // 0812 3456 7890
        $this->checkout([$this->menuA->id => 1], ['no_hp' => '085700001111']);    // orang lain
        [$a, $b, $lain] = Order::orderBy('id')->get()->all();

        // Format +62 tetap cocok dengan 08…
        $this->post('/cek-pesanan', ['no_hp' => '+6281234567890'])
            ->assertOk()
            ->assertSee('2 pesanan ditemukan')
            ->assertSee($a->kode)
            ->assertSee($b->kode)
            ->assertDontSee($lain->kode)
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Lanjutkan Pembayaran');
    }

    public function test_cek_status_tidak_menampilkan_alamat_dan_nama_lengkap(): void
    {
        $this->checkout([$this->menuA->id => 1], ['nama_pembeli' => 'Budi Santoso', 'metode' => 'diantar', 'alamat' => 'Kos Melati Kamar 7'] + $this->titik(1));

        $this->post('/cek-pesanan', ['no_hp' => '081234567890'])
            ->assertOk()
            ->assertSee('Bu*** Sa***')
            ->assertDontSee('Budi Santoso')
            ->assertDontSee('Kos Melati Kamar 7');
    }

    public function test_cek_status_no_hp_tanpa_pesanan_atau_format_salah(): void
    {
        $this->checkout([$this->menuA->id => 1]);

        $this->post('/cek-pesanan', ['no_hp' => '089999999999'])
            ->assertSessionHasErrors(['no_hp' => 'Belum ada pesanan dengan no. HP ini.']);

        $this->post('/cek-pesanan', ['no_hp' => '12345'])->assertSessionHasErrors('no_hp');
    }
}
