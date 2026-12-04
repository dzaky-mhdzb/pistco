<?php

namespace App\Services;

/**
 * Menghitung jarak & ongkir dari titik toko (Telkom University).
 *
 * Jarak memakai rumus Haversine (garis lurus di permukaan bumi), bukan rute jalan.
 * Aturan: gratis sampai `gratis_km`, sisanya `per_km` per km (dibulatkan ke atas),
 * dan alamat di atas `max_km` tidak dilayani.
 */
class ShippingService
{
    private const EARTH_RADIUS_KM = 6371;

    public function distanceKm(float $lat, float $lng): float
    {
        $from = config('pist.toko');

        $dLat = deg2rad($lat - $from['lat']);
        $dLng = deg2rad($lng - $from['lng']);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($from['lat'])) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;

        return round(self::EARTH_RADIUS_KM * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
    }

    public function isWithinRange(float $jarakKm): bool
    {
        return $jarakKm <= config('pist.ongkir.max_km');
    }

    public function cost(float $jarakKm): int
    {
        $gratisKm = config('pist.ongkir.gratis_km');
        if ($jarakKm <= $gratisKm) {
            return 0;
        }

        // round() dulu untuk menghindari galat floating point, misal 0.30000000004.
        $kmBerbayar = (int) ceil(round($jarakKm - $gratisKm, 2));

        return $kmBerbayar * config('pist.ongkir.per_km');
    }
}
