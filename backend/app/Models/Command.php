<?php

namespace App\Models;

use App\Enums\CommandAction;
use App\Enums\CommandStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['device_id', 'user_id', 'action', 'value', 'status', 'sent_at', 'acked_at', 'ack_code', 'closed_at'])]
class Command extends Model
{
    use HasUuids;

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'action' => CommandAction::class,
            'value' => 'integer',
            'status' => CommandStatus::class,
            'sent_at' => 'datetime',
            'acked_at' => 'datetime',
            'ack_code' => 'integer',
            'closed_at' => 'datetime',
        ];
    }
}
