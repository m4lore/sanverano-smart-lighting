<?php

namespace App\Enums;

enum CommandAction: string
{
    case On = 'on';
    case Off = 'off';
    case Dim = 'dim';
}
