<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Fillable(['device_id', 'measured_at', 'device_time', 'power_w', 'energy_wh', 'data'])]
#[WithoutTimestamps]
class Reading extends Model
{
    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * @param  Builder<self>  $readings
     * @return Collection<int, \stdClass>
     */
    public static function powerSeries(Builder $readings, int $prefixLength): Collection
    {
        $perDevice = $readings
            ->selectRaw("substr(measured_at, 1, {$prefixLength}) as t, avg(case when power_w > 0 then power_w else 0 end) as w")
            ->groupBy('device_id', 't');

        return DB::query()->fromSub($perDevice, 'd')
            ->selectRaw('t, sum(w) as w')
            ->groupBy('t')
            ->orderBy('t')
            ->get();
    }

    protected function casts(): array
    {
        return [
            'measured_at' => 'datetime',
            'device_time' => 'datetime',
            'power_w' => 'decimal:1',
            'energy_wh' => 'integer',
            'data' => 'array',
        ];
    }
}
