<?php

namespace App\Enums;

enum Vendor: string
{
    case Lumina = 'lumina';
    case NemaCtrl = 'nemactrl';
    case Cp3000 = 'cp3000';

    public static function fromLot(Lot $lot): self
    {
        return match ($lot) {
            Lot::A => self::Lumina,
            Lot::B => self::NemaCtrl,
            Lot::C => self::Cp3000
        };
    }
}
