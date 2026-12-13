<?php

namespace App\Enums;

enum Lot: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';

    public function isCabinetOnly(): bool
    {
        return $this === self::C;
    }
}
