<?php

namespace App\Actions\Ingestion;

use App\Enums\DeviceStatus;
use App\Models\DeviceState;
use App\Services\Ingestion\VendorAdapter;
use App\Services\Lighting\AstronomicalClock;
use Carbon\CarbonImmutable;

class MarkSilentDevicesOffline
{
    public function __construct(private AstronomicalClock $clock) {}

    public function handle(CarbonImmutable $now): void
    {
        foreach (config('sanverano.adapters') as $class) {
            /** @var VendorAdapter $a */
            $a = app($class);
            $c = $now->subMinutes($a->offlineAfterMinutes());

            if ($a->reportsOnlyWhenLit() && ! ($this->clock->isLit($c) && $this->clock->isLit($now))) continue;

            DeviceState::whereRelation('device', 'vendor', $a->vendor())
                ->where('status', '!=', DeviceStatus::Offline)
                ->where('last_seen_at', '<', $c)
                ->update(['status' => DeviceStatus::Offline]);
        }
    }
}
