<?php

namespace App\Http\Resources;

use App\Models\Point;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Point */
class PointResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'cabinet_id' => $this->cabinet_id,
            'device_id' => $this->device?->id,
            'line' => $this->line,
            'rated_power_w' => $this->rated_power_w,
            'lamp_type' => $this->lamp_type,
            'lat' => (float) $this->lat,
            'lng' => (float) $this->lng,
        ];
    }
}
