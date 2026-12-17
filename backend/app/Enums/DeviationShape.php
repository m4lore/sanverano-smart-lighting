<?php

namespace App\Enums;

enum DeviationShape: string
{
    case Constant = 'constant';
    case Step = 'step';
    case Drift = 'drift';
}
