<?php

namespace App\Models;

use App\Enums\Lot;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[Fillable(['code', 'name', 'lot'])]
class Cabinet extends Model
{
    /** @return HasMany<Point, $this> */
    public function points(): HasMany
    {
        return $this->hasMany(Point::class);
    }

    /** @return MorphOne<Device, $this> */
    public function device(): MorphOne
    {
        return $this->morphOne(Device::class, 'owner');
    }

    /** @return HasManyThrough<Device, Point, $this> */
    public function pointDevices(): HasManyThrough
    {
        return $this->hasManyThrough(Device::class, Point::class, 'cabinet_id', 'owner_id')->where('devices.owner_type', 'point');
    }

    protected function casts(): array
    {
        return [
            'lot' => Lot::class,
        ];
    }
}
