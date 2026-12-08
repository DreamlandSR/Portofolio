<?php

namespace App\Enums;

enum SkillGroup: string
{
    case Testing = 'testing';
    case Tools = 'tools';
    case Bahasa = 'bahasa';
    case Infrastruktur = 'infrastruktur';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Testing => 'Testing',
            self::Tools => 'Tools',
            self::Bahasa => 'Bahasa pemrograman',
            self::Infrastruktur => 'Infrastruktur & IT Support',
            self::Lainnya => 'Lainnya',
        };
    }
}
