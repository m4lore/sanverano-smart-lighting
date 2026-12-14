<?php

namespace App\Models;

use App\Enums\LampType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[Fillable(['cabinet_id', 'code', 'line', 'rated_power_w', 'lamp_type', 'lat', 'lng', 'pole_code'])]
class Point extends Model
{
    /** @return BelongsTo<Cabinet, $this> */
    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class);
    }

    /** @return MorphOne<Device, $this> */
    public function device(): MorphOne
    {
        return $this->morphOne(Device::class, 'owner');
    }

    protected function casts(): array
    {
        return [
            'line' => 'integer',
            'rated_power_w' => 'integer',
            'lamp_type' => LampType::class,
            'lat' => 'decimal:5',
            'lng' => 'decimal:5',
        ];
    }
}
