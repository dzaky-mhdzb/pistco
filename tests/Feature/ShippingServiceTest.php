<?php

namespace Tests\Feature;

use App\Services\ShippingService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ShippingServiceTest extends TestCase
{
    public static function ongkirProvider(): array
    {
        // Aturan: gratis 2 km pertama, lalu Rp5.000/km (dibulatkan ke atas).
        return [
            'dekat kampus' => [0.4, 0],
            'tepat 2 km' => [2.0, 0],
            '2,3 km' => [2.3, 5000],
            '3,0 km' => [3.0, 5000],
            '3,8 km' => [3.8, 10000],
            '5,1 km' => [5.1, 20000],
            '10 km' => [10.0, 40000],
        ];
    }

    #[DataProvider('ongkirProvider')]
    public function test_menghitung_ongkir(float $jarak, int $expected): void
    {
        $this->assertSame($expected, app(ShippingService::class)->cost($jarak));
    }

    public function test_jarak_dari_titik_kampus_sendiri_adalah_nol(): void
    {
        $toko = config('pist.toko');
        $this->assertSame(0.0, app(ShippingService::class)->distanceKm($toko['lat'], $toko['lng']));
    }

    public function test_jarak_haversine_sekitar_satu_derajat_lintang(): void
    {
        $toko = config('pist.toko');
        // 0,01 derajat lintang ≈ 1,11 km
        $this->assertEqualsWithDelta(1.11, app(ShippingService::class)->distanceKm($toko['lat'] + 0.01, $toko['lng']), 0.01);
    }
}
