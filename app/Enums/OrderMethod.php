<?php

namespace App\Enums;

enum OrderMethod: string
{
    case AmbilSendiri = 'ambil_sendiri';
    case Diantar = 'diantar';

    public function label(): string
    {
        return match ($this) {
            self::AmbilSendiri => 'Ambil Sendiri',
            self::Diantar => 'Diantar',
        };
    }
}
