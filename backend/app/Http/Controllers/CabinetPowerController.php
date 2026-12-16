<?php

namespace App\Http\Controllers;

use App\Data\Cabinets\PowerQuery;
use App\Http\Resources\PowerResource;
use App\Models\Cabinet;
use App\Models\Reading;
use Carbon\CarbonImmutable;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CabinetPowerController extends Controller
{
    public function index(Cabinet $cabinet, PowerQuery $query): AnonymousResourceCollection
    {
        $start = CarbonImmutable::now()->subHours(config()->integer('sanverano.power_window_hours'));
        $ids = $cabinet->lot->isCabinetOnly()
            ? $cabinet->device()->pluck('id')
            : $cabinet->pointDevices()->pluck('devices.id');
        $readings = Reading::whereIn('device_id', $ids)
            ->where('measured_at', '>=', $query->since?->max($start) ?? $start);

        return PowerResource::collection(Reading::powerSeries($readings, 16));
    }
}
