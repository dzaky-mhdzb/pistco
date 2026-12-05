<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PoPeriod extends Model
{
    protected $fillable = ['nama', 'tanggal_buka', 'tanggal_tutup', 'tanggal_kirim', 'kuota', 'is_active'];

    protected function casts(): array
    {
        return [
            'tanggal_buka' => 'datetime',
            'tanggal_tutup' => 'datetime',
            'tanggal_kirim' => 'date',
            'kuota' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Periode yang sedang diaktifkan admin (bisa saja sudah lewat tanggal tutup). */
    public static function current(): ?self
    {
        return static::where('is_active', true)->latest('id')->first();
    }

    /** PO dianggap buka jika aktif DAN waktu sekarang di antara tanggal buka & tutup. */
    public function isOpen(): bool
    {
        return $this->is_active && now()->between($this->tanggal_buka, $this->tanggal_tutup);
    }

    /** Jumlah porsi yang sudah dipesan (tidak termasuk pesanan dibatalkan). */
    public function porsiTerpakai(): int
    {
        return (int) OrderItem::query()
            ->whereHas('order', fn ($q) => $q
                ->where('po_period_id', $this->id)
                ->where('status', '!=', OrderStatus::Dibatalkan->value))
            ->sum('jumlah');
    }

    public function sisaKuota(): int
    {
        return max(0, $this->kuota - $this->porsiTerpakai());
    }

    /**
     * Status kuota untuk tampilan: persen terisi, warna bar, dan teks penyemangat.
     *   < 50%  → hijau  ("masih lega")
     *   50–89% → kuning ("mulai rame")
     *   ≥ 90%  → merah  ("hampir habis"), 100% → "kuota habis"
     *
     * @return array{persen: int, sisa: int, level: string, pesan: string, bar: string, teks: string}
     */
    public function statusKuota(): array
    {
        $terpakai = $this->porsiTerpakai();
        $sisa = max(0, $this->kuota - $terpakai);
        $persen = $this->kuota > 0 ? (int) min(100, floor($terpakai / $this->kuota * 100)) : 100;

        [$level, $pesan, $bar, $teks] = match (true) {
            $sisa === 0 => ['habis', 'kuota habis 😭', 'bg-red-600', 'text-red-700'],
            $persen >= 90 => ['kritis', 'hampir habis, buruan! 🔥', 'bg-red-500', 'text-red-700'],
            $persen >= 50 => ['sedang', 'mulai rame, jangan kelamaan ⚡', 'bg-amber-400', 'text-amber-800'],
            default => ['aman', 'masih lega, santai dulu 🌿', 'bg-brand-500', 'text-brand-800'],
        };

        return compact('persen', 'sisa', 'level', 'pesan', 'bar', 'teks');
    }

    /** Aktifkan periode ini dan nonaktifkan semua periode lain (hanya satu yang boleh aktif). */
    public function activate(): void
    {
        DB::transaction(function () {
            static::where('id', '!=', $this->id)->where('is_active', true)->update(['is_active' => false]);
            // Tulis langsung lewat query: $this->update() akan dilewati Eloquent
            // jika objek di memori sudah bernilai true walau di database false.
            static::whereKey($this->id)->update(['is_active' => true]);
        });

        $this->forceFill(['is_active' => true])->syncOriginal();
    }
}
