<?php

namespace App\Services\Ingestion;

use App\Data\Commands\Ack;
use App\Data\Ingestion\Telemetry;
use App\Enums\AlarmCode;
use App\Enums\CommandAction;
use App\Enums\Vendor;
use App\Models\Command;
use Carbon\CarbonImmutable;

class LuminaAdapter implements AcknowledgesCommands, VendorAdapter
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
        return config()->string('sanverano.lumina.telemetry_topic');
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

    public function commandActions(): array
    {
        return [CommandAction::On, CommandAction::Off, CommandAction::Dim];
    }

    public function commandTopic(string $externalId): string
    {
        return str_replace('{id}', $externalId, config()->string('sanverano.lumina.command_topic'));
    }

    public function commandPayload(Command $command): string
    {
        return json_encode([
            'id' => $command->id,
            'op' => $command->action->value,
            ...($command->action === CommandAction::Dim ? ['value' => $command->value] : []),
            'ttl_s' => $this->commandTimeoutSeconds(),
        ], JSON_THROW_ON_ERROR);
    }

    public function commandTimeoutSeconds(): int
    {
        return config()->integer('sanverano.lumina.command_timeout_seconds');
    }

    public function ackTopic(): string
    {
        return config()->string('sanverano.lumina.ack_topic');
    }

    public function parseAck(string $payload, CarbonImmutable $receivedAt): Ack
    {
        $m = json_decode($payload, flags: JSON_THROW_ON_ERROR);

        return new Ack(
            commandId: $m->id,
            ok: $m->res === 'ok' && $m->code === 0,
            code: $m->code,
            receivedAt: $receivedAt,
        );
    }
}
