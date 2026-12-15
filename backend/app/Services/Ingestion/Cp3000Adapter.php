<?php

namespace App\Services\Ingestion;

use App\Data\Ingestion\Telemetry;
use App\Enums\AlarmCode;
use App\Enums\CommandAction;
use App\Enums\Vendor;
use App\Models\Command;
use Carbon\CarbonImmutable;

class Cp3000Adapter implements VendorAdapter
{
    // grazie claude dopo 4 anni non so ancora scrivere le regex. e.g. CP3000;0042;20260804213211;L1:231.2,4.82,1112.3;L2:...;L3:...;EN:48213;DI:2;AL:PF3
    private const FORMAT = '/^CP3000;(?<code>\w+);(?<clock>\d{14});L1:(?<l1>[^;]+);L2:(?<l2>[^;]+);L3:(?<l3>[^;]+);EN:(?<en>\d+);DI:(?<di>\d+);AL:(?<al>[^;]*)$/';

    private const ALARMS = [
        'PF1' => AlarmCode::PhaseLoss,
        'PF2' => AlarmCode::PhaseLoss,
        'PF3' => AlarmCode::PhaseLoss,
        'DOOR' => AlarmCode::DoorOpen,
        'OC' => AlarmCode::Overcurrent,
        'UV' => AlarmCode::Undervoltage,
        'MAN' => AlarmCode::ManualMode,
        'CB' => AlarmCode::BreakerTripped,
    ];

    public function vendor(): Vendor
    {
        return Vendor::Cp3000;
    }

    public function topic(): string
    {
        return config()->string('sanverano.cp3000.telemetry_topic');
    }

    public function parse(string $topic, string $payload, CarbonImmutable $receivedAt): Telemetry
    {
        if (! preg_match(self::FORMAT, $payload, $m) || ! CarbonImmutable::canBeCreatedFromFormat($m['clock'], 'YmdHis')) throw new \Exception("Messaggio CP-3000 non valido: $payload");

        $m = (object) $m;
        $c = CarbonImmutable::createFromFormat('YmdHis', $m->clock, 'Europe/Rome')->utc();
        $ls = collect((array) $m)->only(['l1', 'l2', 'l3'])
            ->map(fn ($l) => array_combine(['v', 'a', 'w'], array_map('floatval', explode(',', $l))));

        return new Telemetry(
            externalId: $m->code,
            measuredAt: $receivedAt,
            deviceTime: $c,
            powerW: round($ls->sum('w'), 1), // essendo float una somma ha risultato con tanti decimali dunque arrotondo
            energyWh: (int) $m->en * 1000, // energia normalizzata, EN è in kwh
            data: [...$ls->all(), 'di' => (int) $m->di],
            alarms: array_intersect_key(self::ALARMS, array_flip(explode(',', $m->al))), // guardare Ingestion/LuminaAdapter
        );
    }

    public function offlineAfterMinutes(): int
    {
        return 15;
    }

    public function reportsOnlyWhenLit(): bool
    {
        return false;
    }

    public function commandActions(): array
    {
        return [CommandAction::On, CommandAction::Off];
    }

    public function commandTopic(string $externalId): string
    {
        return str_replace('{id}', $externalId, config()->string('sanverano.cp3000.command_topic'));
    }

    public function commandPayload(Command $command): string
    {
        return 'SET;RELAY;0;'.strtoupper($command->action->value);
    }

    public function commandTimeoutSeconds(): int
    {
        return config()->integer('sanverano.cp3000.command_timeout_seconds');
    }
}
