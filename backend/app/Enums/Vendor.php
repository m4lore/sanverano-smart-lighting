<?php

namespace App\Enums;

use App\Services\Ingestion\VendorAdapter;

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

    public function adapter(): VendorAdapter
    {
        return collect(config('sanverano.adapters'))->map(fn ($c) => app($c))->first(fn ($a) => $a->vendor() === $this)
            ?? throw new \Exception("Nessun adattatore configurato per il fornitore {$this->value}");
    }
}
