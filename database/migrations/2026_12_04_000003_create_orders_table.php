<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique(); // contoh: PIST-20261204-0001
            $table->foreignId('po_period_id')->constrained('po_periods')->restrictOnDelete();

            // Data pembeli
            $table->string('nama_pembeli', 100);
            $table->string('no_hp', 20)->index();
            $table->string('metode', 20); // ambil_sendiri | diantar (lihat App\Enums\OrderMethod)
            $table->text('alamat')->nullable();
            $table->text('catatan')->nullable();

            // Lokasi & ongkir (hanya terisi jika diantar)
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('jarak_km', 5, 2)->nullable();

            // Nilai uang dalam rupiah
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('ongkir')->default(0);
            $table->unsignedInteger('total');

            $table->string('status', 30)->default('menunggu_pembayaran')->index(); // App\Enums\OrderStatus
            $table->timestamp('dibayar_diklik_at')->nullable(); // waktu tombol "Sudah Bayar" diklik
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
