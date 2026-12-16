<?php

namespace App\Http\Controllers;

use App\Data\Cabinets\PowerQuery;
use App\Enums\Vendor;
use App\Http\Resources\PowerResource;
use App\Models\Device;
use App\Models\Reading;
use App\Services\Lighting\AstronomicalClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PowerController extends Controller
{
    public function index(PowerQuery $query, AstronomicalClock $clock): AnonymousResourceCollection
    {
        $now = CarbonImmutable::now();
        $n = $clock->night($now);
        $start = $n->on->floorMinutes(10);
        $readings = Reading::whereIn('device_id', Device::where('vendor', '!=', Vendor::NemaCtrl)->select('id'))
            ->where('measured_at', '>=', $query->since?->utc()->max($start) ?? $start)
            ->where('measured_at', '<', $now->floorMinutes(10)->min($n->off));

        return PowerResource::collection(Reading::powerSeries($readings, 15))
            ->additional(['night' => [
                ...array_map(fn ($t) => $t->toAtomString(), (array) $n),
                'dim_percent' => config()->integer('sanverano.profile.dim_percent'),
            ]]);
    }
}
