<?php

namespace App\Http\Controllers;

use App\Data\Cabinets\PowerQuery;
use App\Http\Resources\PowerResource;
use App\Models\Cabinet;
use App\Models\Reading;
use Carbon\CarbonImmutable;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class CabinetPowerController extends Controller
{
    public function index(Cabinet $cabinet, PowerQuery $query): AnonymousResourceCollection
    {
        $start = CarbonImmutable::now()->subHours(config()->integer('sanverano.power_window_hours'));
        $ids = $cabinet->lot->isCabinetOnly()
            ? $cabinet->device()->pluck('id')
            : $cabinet->pointDevices()->pluck('devices.id');
        $perDevice = Reading::whereIn('device_id', $ids)
            ->where('measured_at', '>=', $query->since?->max($start) ?? $start)
            ->selectRaw('substr(measured_at, 1, 16) as t, avg(power_w) as w')
            ->groupBy('device_id', 't');

        return PowerResource::collection(DB::query()->fromSub($perDevice, 'd')
            ->selectRaw('t, sum(w) as w')
            ->groupBy('t')
            ->orderBy('t')
            ->get());
    }
}
