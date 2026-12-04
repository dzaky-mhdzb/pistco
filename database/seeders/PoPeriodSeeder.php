<?php

namespace Database\Seeders;

use App\Models\PoPeriod;
use Illuminate\Database\Seeder;

class PoPeriodSeeder extends Seeder
{
    public function run(): void
    {
        $period = PoPeriod::updateOrCreate(
            ['nama' => 'PO Batch Contoh'],
            [
                'tanggal_buka' => now()->startOfDay(),
                'tanggal_tutup' => now()->addDays(7)->setTime(21, 0),
                'tanggal_kirim' => now()->addDays(10)->toDateString(),
                'kuota' => 100,
            ],
        );

        $period->activate();
    }
}
