<?php

namespace App\Enums;

enum ProjectType: string
{
    case OtomasiTest = 'otomasi_test';
    case ManualTest = 'manual_test';
    case ItSupport = 'it_support';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::OtomasiTest => 'Otomasi pengujian',
            self::ManualTest => 'Pengujian manual',
            self::ItSupport => 'IT Support',
            self::Lainnya => 'Lainnya',
        };
    }
}
