<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['device_id', 'reset_at', 'before_wh', 'after_wh'])]
class CounterReset extends Model
{
    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    protected function casts(): array
    {
        return [
            'reset_at' => 'datetime',
            'before_wh' => 'integer',
            'after_wh' => 'integer',
        ];
    }
}
