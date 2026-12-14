<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['device_id', 'measured_at', 'device_time', 'power_w', 'energy_wh', 'data'])]
#[WithoutTimestamps]
class Reading extends Model
{
    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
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
