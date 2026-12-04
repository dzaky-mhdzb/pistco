<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('po_periods', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->dateTime('tanggal_buka');
            $table->dateTime('tanggal_tutup');
            $table->date('tanggal_kirim');
            $table->unsignedInteger('kuota'); // total porsi
            // Hanya satu periode yang boleh aktif; dijaga di PoPeriod::activate().
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_periods');
    }
};
