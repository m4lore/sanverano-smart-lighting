<?php

namespace App\Actions\Ingestion;

use App\Data\Ingestion\Telemetry;
use App\Enums\DeviceStatus;
use App\Models\Alarm;
use App\Models\CounterReset;
use App\Models\Device;
use App\Models\DeviceState;
use App\Models\EnergyHour;
use App\Models\Reading;
use Illuminate\Support\Facades\DB;

class IngestTelemetry
{
    public function handle(Telemetry $t): bool
    {
        return DB::transaction(fn () => $this->ingest($t));
    }

    private function ingest(Telemetry $t): bool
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
        $this->syncAlarms($d, $t);

        return true;
    }

    private function addEnergy(Device $d, Telemetry $t): void
    {
        if ($t->powerW < 0) return;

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

    private function syncAlarms(Device $d, Telemetry $t): void
    {
        Alarm::where('device_id', $d->id)
            ->whereNull('cleared_at')
            ->whereNotIn('raw_code', array_keys($t->alarms))
            ->update(['cleared_at' => $t->measuredAt]);

        foreach ($t->alarms as $alarm => $code) {
            Alarm::firstOrCreate([
                'device_id' => $d->id,
                'raw_code' => $alarm,
                'cleared_at' => null,
            ],
                [
                    'code' => $code,
                    'started_at' => $t->measuredAt,
                ]);
        }
    }
}
