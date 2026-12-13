<?php

namespace App\Actions\Ingestion;

use App\Data\Ingestion\Telemetry;
use App\Enums\DeviceStatus;
use App\Models\CounterReset;
use App\Models\Device;
use App\Models\DeviceState;
use App\Models\EnergyHour;
use App\Models\Reading;

class IngestTelemetry
{
    public function handle(Telemetry $t): bool
    {
        $d = Device::where('external_id', $t->externalId)->firstOrFail();

        if (Reading::insertOrIgnore([
            'device_id' => $d->id,
            ...$t->except('externalId', 'alarms')->toArray(),
            'data' => json_encode($t->data),
        ]) === 0) return false;

        DeviceState::updateOrCreate(['device_id' => $d->id], [
            'last_seen_at' => $t->measuredAt,
            'status' => $t->powerW > 0 ? DeviceStatus::Online : DeviceStatus::Off,
            'power_w' => max($t->powerW, 0),
            'data' => $t->data,
        ]);

        $this->addEnergy($d, $t);

        return true;
    }

    private function addEnergy(Device $d, Telemetry $t): void
    {
        $p = Reading::where('device_id', $d->id)
            ->where('measured_at', '<', $t->measuredAt)
            ->latest('measured_at')
            ->first();

        if ($p === null) return;

        $wh = $t->energyWh - $p->energy_wh;

        if ($wh < 0) {
            CounterReset::create([
                'device_id' => $d->id,
                'reset_at' => $t->measuredAt,
                'before_wh' => $p->energy_wh,
                'after_wh' => $t->energyWh,
            ]);

            $wh = $t->energyWh;
        }

        if ($wh <= 0) return;

        EnergyHour::incrementOrCreate(['device_id' => $d->id, 'hour' => $t->measuredAt->startOfHour()], 'wh', $wh, $wh);
    }
}
