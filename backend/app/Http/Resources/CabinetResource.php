<?php

namespace App\Http\Resources;

use App\Enums\DeviceStatus;
use App\Models\Cabinet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Cabinet */
class CabinetResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $c = $this->lot->isCabinetOnly();
        $ds = $c ? collect([$this->device])->filter() : $this->pointDevices;
        $per = $c ? $this->points_count : 1;
        $up = $ds->filter(fn ($d) => $d->state && $d->state->status !== DeviceStatus::Offline);
        $on = $up->count() * $per;
        $as = $ds->flatMap(fn ($d) => $d->alarms->map(fn ($a) => [
            'id' => $a->id,
            'code' => $a->code,
            'raw_code' => $a->raw_code,
            'started_at' => $a->started_at,
            'point_id' => $c ? null : $d->owner_id,
        ]));

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'lot' => $this->lot,
            'device_id' => $this->device?->id,
            'points' => $this->points_count,
            'rated_w' => (int) $this->getAttribute('points_sum_rated_power_w'),
            'online' => $on,
            'offline' => $this->points_count - $on,
            'power_w' => round($up->sum(fn ($d) => (float) $d->state->power_w), 1),
            'alarms' => $as->count(),
            'alarm_list' => $as->values(),
        ];
    }
}
