<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        // Harga adalah contoh; ubah lewat panel admin jika perlu.
        $menus = [
            [
                'nama' => 'Browniecookie',
                'kategori' => 'Pastry / Dessert',
                'harga' => 18000,
                'deskripsi' => 'Perpaduan fudgy brownies cokelat pekat dengan soft-baked cookies yang diberi isian krim pistachio dan remahan kunafa renyah di bagian dalam.',
            ],
            [
                'nama' => 'Pistachio Aren Latte',
                'kategori' => 'Beverage',
                'harga' => 22000,
                'deskripsi' => 'Minuman kopi susu kekinian yang memadukan espresso, manis alami gula aren, susu segar, dan lapisan krim pistachio gurih di bagian atas.',
            ],
            [
                'nama' => 'Kunafa Milk',
                'kategori' => 'Beverage',
                'harga' => 20000,
                'deskripsi' => 'Minuman creamy berbasis susu segar dengan sentuhan pasta pistachio serta taburan kunafa panggang renyah sebagai topping bertekstur unik.',
            ],
            [
                'nama' => 'Pistachio Kunafa Cheesecake',
                'kategori' => 'Dessert',
                'harga' => 28000,
                'deskripsi' => 'Kue keju lembut (creamy cheesecake) dengan lapisan dasar biskuit, disiram saus pistachio melimpah dan taburan kunafa keemasan di atasnya.',
            ],
            [
                'nama' => 'Pistaberry',
                'kategori' => 'Dessert',
                'harga' => 25000,
                'deskripsi' => 'Sajian buah stroberi segar yang dipadukan dengan lelehan saus pistachio premium dan balutan kunafa renyah, menghasilkan keseimbangan rasa manis, gurih, dan asam segar.',
            ],
            [
                'nama' => 'Pistachio Kunafa Croissant',
                'kategori' => 'Pastry',
                'harga' => 27000,
                'deskripsi' => 'Croissant renyah berlapis mentega dengan isian pasta pistachio lumer dan remahan kunafa panggang yang memberikan sensasi crunchy di setiap gigitan.',
            ],
        ];

        $slugs = [];
        foreach ($menus as $menu) {
            $slug = Str::slug($menu['nama']);
            $slugs[] = $slug;
            $model = Menu::updateOrCreate(['slug' => $slug], $menu + ['is_active' => true]);
            $this->attachPhoto($model);
        }

        // Menu lama di luar daftar ini: hapus jika belum pernah dipesan,
        // nonaktifkan jika sudah (riwayat pesanan harus tetap utuh).
        Menu::whereNotIn('slug', $slugs)->whereDoesntHave('orderItems')->delete();
        Menu::whereNotIn('slug', $slugs)->update(['is_active' => false]);
    }

    /**
     * Pasang foto bawaan dari database/seeders/images/{slug}.jpg ke disk "public".
     * Foto yang sudah ada (misalnya hasil upload admin) tidak ditimpa.
     */
    private function attachPhoto(Menu $menu): void
    {
        $source = database_path("seeders/images/{$menu->slug}.jpg");
        $disk = Storage::disk('public');

        if (! is_file($source) || ($menu->foto && $disk->exists($menu->foto))) {
            return;
        }

        $path = "menus/{$menu->slug}.jpg";
        $disk->put($path, file_get_contents($source));
        $menu->update(['foto' => $path]);
    }
}
