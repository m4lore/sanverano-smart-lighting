<?php

namespace App\Http\Resources;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property object{t: string, w: string} $resource */
class PowerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            't' => CarbonImmutable::parse(str_pad($this->resource->t, 16, '0').':00', 'UTC')->toAtomString(),
            'w' => round((float) $this->resource->w, 1),
        ];
    }
}
