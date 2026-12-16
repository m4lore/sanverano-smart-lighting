<?php

namespace App\Http\Resources;

use App\Models\Command;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Command */
class CommandResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'device_id' => $this->device_id,
            'target' => $this->whenLoaded('device', fn () => [
                'type' => $this->device->owner_type,
                'code' => $this->device->owner?->getAttribute('code'),
            ]),
            'action' => $this->action,
            'value' => $this->value,
            'status' => $this->status,
            'sent_at' => $this->sent_at,
            'acked_at' => $this->acked_at,
            'ack_code' => $this->ack_code,
            'closed_at' => $this->closed_at,
        ];
    }
}
