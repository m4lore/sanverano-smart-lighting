<?php

namespace App\Services\Ingestion;

use App\Data\Ingestion\Telemetry;
use App\Enums\Vendor;
use Carbon\CarbonImmutable;

interface VendorAdapter
{
    public function vendor(): Vendor;

    public function topic(): string;

    public function parse(string $topic, string $payload, CarbonImmutable $receivedAt): Telemetry;

    public function offlineAfterMinutes(): int;

    public function reportsOnlyWhenLit(): bool;
}
