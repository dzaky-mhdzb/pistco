<?php

namespace App\Models;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'kode', 'po_period_id', 'nama_pembeli', 'no_hp', 'metode', 'alamat', 'catatan',
        'latitude', 'longitude', 'jarak_km', 'subtotal', 'ongkir', 'total',
        'status', 'dibayar_diklik_at',
    ];

    protected function casts(): array
    {
        return [
            'metode' => OrderMethod::class,
            'status' => OrderStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'jarak_km' => 'decimal:2',
            'subtotal' => 'integer',
            'ongkir' => 'integer',
            'total' => 'integer',
            'dibayar_diklik_at' => 'datetime',
        ];
    }

    /** Pakai kode pesanan di URL, misalnya /pesanan/PIST-20261204-0001/bayar. */
    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    public function poPeriod(): BelongsTo
    {
        return $this->belongsTo(PoPeriod::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Link Google Maps ke titik pembeli (untuk kurir). */
    public function mapsUrl(): ?string
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        return "https://www.google.com/maps?q={$this->latitude},{$this->longitude}";
    }
}
