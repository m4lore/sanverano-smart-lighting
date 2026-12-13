<?php

namespace App\Models;

use App\Enums\Vendor;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['vendor', 'external_id', 'owner_type', 'owner_id'])]
class Device extends Model
{
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function readings(): HasMany
    {
        return $this->hasMany(Reading::class);
    }

    public function state(): HasOne
    {
        return $this->hasOne(DeviceState::class);
    }

    public function alarms(): HasMany
    {
        return $this->hasMany(Alarm::class);
    }

    public function energyHours(): HasMany
    {
        return $this->hasMany(EnergyHour::class);
    }

    public function counterResets(): HasMany
    {
        return $this->hasMany(CounterReset::class);
    }

    public function commands(): HasMany
    {
        return $this->hasMany(Command::class);
    }

    protected function casts(): array
    {
        return [
            'vendor' => Vendor::class,
        ];
    }
}
