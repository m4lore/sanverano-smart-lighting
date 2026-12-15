<?php

namespace App\Services\Ingestion;

use App\Data\Ingestion\Telemetry;
use App\Enums\CommandAction;
use App\Enums\Vendor;
use App\Models\Command;
use Carbon\CarbonImmutable;

interface VendorAdapter
{
    public function vendor(): Vendor;

    public function topic(): string;

    public function parse(string $topic, string $payload, CarbonImmutable $receivedAt): Telemetry;

    public function offlineAfterMinutes(): int;

    public function reportsOnlyWhenLit(): bool;

    /** @return list<CommandAction> */
    public function commandActions(): array;

    public function commandTopic(string $externalId): string;

    public function commandPayload(Command $command): string;

    public function commandTimeoutSeconds(): int;
}
