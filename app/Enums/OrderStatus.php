<?php

namespace App\Enums;

enum OrderStatus: string
{
    case MenungguPembayaran = 'menunggu_pembayaran';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Lunas = 'lunas';
    case Diproses = 'diproses';
    case Dikirim = 'dikirim';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::MenungguPembayaran => 'Menunggu Pembayaran',
            self::MenungguVerifikasi => 'Menunggu Verifikasi',
            self::Lunas => 'Lunas',
            self::Diproses => 'Diproses',
            self::Dikirim => 'Dikirim',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Kelas Tailwind untuk badge status. */
    public function badgeClass(): string
    {
        return match ($this) {
            self::MenungguPembayaran => 'bg-amber-100 text-amber-800',
            self::MenungguVerifikasi => 'bg-orange-100 text-orange-800',
            self::Lunas => 'bg-emerald-100 text-emerald-800',
            self::Diproses => 'bg-sky-100 text-sky-800',
            self::Dikirim => 'bg-indigo-100 text-indigo-800',
            self::Selesai => 'bg-stone-200 text-stone-800',
            self::Dibatalkan => 'bg-red-100 text-red-800',
        };
    }

    /** Status berikutnya dalam alur normal, atau null jika sudah final. */
    public function next(): ?self
    {
        return match ($this) {
            self::MenungguPembayaran => self::MenungguVerifikasi,
            self::MenungguVerifikasi => self::Lunas,
            self::Lunas => self::Diproses,
            self::Diproses => self::Dikirim,
            self::Dikirim => self::Selesai,
            self::Selesai, self::Dibatalkan => null,
        };
    }

    public function isFinal(): bool
    {
        return $this === self::Selesai || $this === self::Dibatalkan;
    }

    /** Admin hanya boleh maju satu langkah, atau membatalkan pesanan yang belum final. */
    public function canTransitionTo(self $target): bool
    {
        if ($target === self::Dibatalkan) {
            return ! $this->isFinal();
        }

        return $this->next() === $target;
    }

    /** Status yang dianggap sudah dibayar (dihitung sebagai pendapatan). */
    public static function paid(): array
    {
        return [self::Lunas, self::Diproses, self::Dikirim, self::Selesai];
    }
}
