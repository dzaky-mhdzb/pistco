<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Menu extends Model
{
    protected $fillable = ['nama', 'slug', 'kategori', 'deskripsi', 'harga', 'foto', 'is_active'];

    /** Saran kategori di form admin (admin tetap boleh mengetik kategori lain). */
    public const KATEGORI = ['Pastry', 'Dessert', 'Pastry / Dessert', 'Beverage'];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** URL foto menu, atau null jika belum ada foto. */
    protected function fotoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->foto ? Storage::disk('public')->url($this->foto) : null);
    }
}
