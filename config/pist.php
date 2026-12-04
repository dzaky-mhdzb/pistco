<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi khusus PIST & CO
|--------------------------------------------------------------------------
| Semua nilai dibaca dari .env supaya mudah diubah tanpa mengubah kode.
*/

return [

    // Titik asal pengiriman (perkiraan lokasi Telkom University, Bandung).
    'toko' => [
        'nama' => env('TOKO_NAMA', 'Telkom University'),
        'lat' => (float) env('TOKO_LAT', -6.9734),
        'lng' => (float) env('TOKO_LNG', 107.6303),
    ],

    // Aturan ongkir: gratis sampai `gratis_km`, sisanya `per_km` per km
    // (dibulatkan ke atas). Di atas `max_km` pengiriman tidak dilayani.
    'ongkir' => [
        'gratis_km' => (float) env('ONGKIR_GRATIS_KM', 2),
        'per_km' => (int) env('ONGKIR_PER_KM', 5000),
        'max_km' => (float) env('ONGKIR_MAX_KM', 10),
    ],

    // Akun admin yang dibuat oleh seeder.
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin PIST'),
        'username' => env('ADMIN_USERNAME', 'admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
