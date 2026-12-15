<?php

namespace App\Services\Ingestion;

use App\Data\Commands\Ack;
use Carbon\CarbonImmutable;

interface AcknowledgesCommands
{
    public function ackTopic(): string;

    public function parseAck(string $payload, CarbonImmutable $receivedAt): Ack;
}
