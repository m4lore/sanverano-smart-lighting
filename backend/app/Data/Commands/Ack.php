<?php

namespace App\Data\Commands;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

class Ack extends Data
{
    public function __construct(
        public string $commandId,
        public bool $ok,
        public int $code,
        public CarbonImmutable $receivedAt,
    ) {}
}
