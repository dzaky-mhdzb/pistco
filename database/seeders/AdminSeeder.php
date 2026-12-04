<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = config('pist.admin');

        if (blank($admin['email']) || blank($admin['password'])) {
            throw new RuntimeException('ADMIN_EMAIL dan ADMIN_PASSWORD wajib diisi di file .env sebelum seeding.');
        }

        // Password otomatis di-hash oleh cast "hashed" di model User.
        $username = blank($admin['username']) ? null : $admin['username'];

        // Cari admin lama lewat email ATAU username, supaya mengganti salah satunya
        // di .env tidak membuat akun ganda / bentrok dengan username yang unik.
        $user = User::where('email', $admin['email'])
            ->when($username, fn ($q) => $q->orWhere('username', $username))
            ->first() ?? new User;

        $user->fill([
            'name' => $admin['name'],
            'username' => $username,
            'email' => $admin['email'],
            'password' => $admin['password'],
        ])->save();
    }
}
