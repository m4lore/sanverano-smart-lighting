<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['device_id', 'last_seen_at', 'status', 'power_w', 'data'])]
#[Table(key: 'device_id', incrementing: false)]
class DeviceState extends Model
{
    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'status' => DeviceStatus::class,
            'power_w' => 'decimal:1',
            'data' => 'array',
        ];
    }
}
