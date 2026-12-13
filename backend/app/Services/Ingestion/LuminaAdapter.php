<?php

namespace App\Services\Ingestion;

use App\Data\Ingestion\Telemetry;
use App\Enums\AlarmCode;
use App\Enums\Vendor;
use Carbon\CarbonImmutable;

class LuminaAdapter implements VendorAdapter
{
    private const ALARMS = [
        'OVERCURRENT' => AlarmCode::Overcurrent,
        'OVERVOLT' => AlarmCode::Overvoltage,
        'UNDERVOLT' => AlarmCode::Undervoltage,
        'OVERTEMP' => AlarmCode::Overtemperature,
        'DRIVER_FAULT' => AlarmCode::DriverFault,
        'PF_LOW' => AlarmCode::LowPowerFactor,
    ];

    public function vendor(): Vendor
    {
        return Vendor::Lumina;
    }

    public function topic(): string
    {
        return 'lumina/v2/sanverano/+/telemetry';
    }

    public function parse(string $topic, string $payload, CarbonImmutable $receivedAt): Telemetry
    {
        $m = json_decode($payload, flags: JSON_THROW_ON_ERROR);
        $ts = CarbonImmutable::parse($m->ts)->utc();

        return new Telemetry(
            externalId: $m->node,
            measuredAt: $ts,
            deviceTime: $ts,
            powerW: $m->meas->p,
            energyWh: $m->meas->e_wh,
            data: ['seq' => $m->seq, 'meas' => (array) $m->meas, 'st' => (array) $m->st],
            alarms: array_intersect_key(self::ALARMS, array_flip($m->st->err)), // flip: ['DRIVER_FAULT' => 0, 'NEW_CODE' => 1], intersect: tiene esclusivamente le righe che hanno le chiavi dichiarate nella costante ALARMS
        );
    }

    public function offlineAfterMinutes(): int
    {
        return 5;
    }

    public function reportsOnlyWhenLit(): bool
    {
        return true;
    }
}
