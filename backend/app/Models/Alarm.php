<?php

namespace App\Models;

use App\Enums\AlarmCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['device_id', 'code', 'raw_code', 'started_at', 'cleared_at'])]
class Alarm extends Model
{
    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    protected function casts(): array
    {
        return [
            'code' => AlarmCode::class,
            'started_at' => 'datetime',
            'cleared_at' => 'datetime',
        ];
    }
}
