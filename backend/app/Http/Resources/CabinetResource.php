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

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'lot' => $this->lot,
            'device_id' => $this->device?->id,
            'points' => $this->points_count,
            'online' => $on,
            'offline' => $this->points_count - $on,
            'power_w' => round($up->sum(fn ($d) => (float) $d->state->power_w), 1),
            'alarms' => $ds->sum('alarms_count'),
        ];
    }
}
