<?php

namespace App\Http\Resources;

use App\Models\Device;
use App\Services\Lighting\AstronomicalClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Device */
class DeviceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $s = $this->state;

        return [
            'id' => $this->id,
            'vendor' => $this->vendor,
            'external_id' => $this->external_id,
            'status' => $s?->status,
            'power_w' => $s ? (float) $s->power_w : null,
            'last_seen_at' => $s?->last_seen_at,
            'values' => $s?->data,
            'actions' => $this->vendor->adapter()?->commandActions() ?? [],
            'lit' => app(AstronomicalClock::class)->isLit(CarbonImmutable::now()),
            'command' => $this->lastCommand ? new CommandResource($this->lastCommand) : null,
        ];
    }
}
