<?php

namespace App\Http\Resources;

use App\Enums\DeviationShape;
use App\Models\Cabinet;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/** @property object{cabinet: Cabinet, measured_wh: int, expected_wh: float, deviation: float, out: bool, shape: DeviationShape, resets: Collection<int, CarbonImmutable>, nights: Collection<int, object{date: string, measured_wh: int, expected_wh: float, deviation: float}>} $resource */
class CabinetEnergyResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $r = $this->resource;

        return [
            'cabinet_id' => $r->cabinet->id,
            'code' => $r->cabinet->code,
            'name' => $r->cabinet->name,
            'measured_kwh' => round($r->measured_wh / 1000, 1),
            'expected_kwh' => round($r->expected_wh / 1000, 1),
            'deviation' => $r->deviation,
            'out' => $r->out,
            'shape' => $r->shape,
            'counter_resets' => $r->resets->map->toAtomString()->values(),
            'nights' => $r->nights->map(fn ($n) => [
                'date' => $n->date,
                'measured_kwh' => round($n->measured_wh / 1000, 1),
                'expected_kwh' => round($n->expected_wh / 1000, 1),
                'deviation' => $n->deviation,
            ]),
        ];
    }
}
