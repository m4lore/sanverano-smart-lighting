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
    /** @return MorphTo<Model, $this> */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return HasMany<Reading, $this> */
    public function readings(): HasMany
    {
        return $this->hasMany(Reading::class);
    }

    /** @return HasOne<DeviceState, $this> */
    public function state(): HasOne
    {
        return $this->hasOne(DeviceState::class);
    }

    /** @return HasMany<Alarm, $this> */
    public function alarms(): HasMany
    {
        return $this->hasMany(Alarm::class);
    }

    /** @return HasMany<EnergyHour, $this> */
    public function energyHours(): HasMany
    {
        return $this->hasMany(EnergyHour::class);
    }

    /** @return HasMany<CounterReset, $this> */
    public function counterResets(): HasMany
    {
        return $this->hasMany(CounterReset::class);
    }

    /** @return HasMany<Command, $this> */
    public function commands(): HasMany
    {
        return $this->hasMany(Command::class);
    }

    /** @return HasOne<Command, $this> */
    public function lastCommand(): HasOne
    {
        return $this->hasOne(Command::class)->latestOfMany('sent_at');
    }

    protected function casts(): array
    {
        return [
            'vendor' => Vendor::class,
        ];
    }
}
