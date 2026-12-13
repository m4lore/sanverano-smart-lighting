<?php

namespace App\Data\Ingestion;

use App\Enums\AlarmCode;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapOutputName(SnakeCaseMapper::class)]
class Telemetry extends Data
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, AlarmCode>  $alarms
     */
    public function __construct(
        public string $externalId,
        public CarbonImmutable $measuredAt,
        public CarbonImmutable $deviceTime,
        public float $powerW,
        public int $energyWh,
        public array $data,
        public array $alarms,
    ) {}
}
