<?php

namespace App\Models;

use App\Enums\Lot;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[Fillable(['code', 'name', 'lot'])]
class Cabinet extends Model
{
    public function points(): HasMany
    {
        return $this->hasMany(Point::class);
    }

    public function device(): MorphOne
    {
        return $this->morphOne(Device::class, 'owner');
    }

    protected function casts(): array
    {
        return [
            'lot' => Lot::class,
        ];
    }
}
