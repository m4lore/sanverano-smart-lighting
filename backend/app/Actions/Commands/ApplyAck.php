<?php

namespace App\Actions\Commands;

use App\Data\Commands\Ack;
use App\Enums\CommandStatus;
use App\Models\Command;

class ApplyAck
{
    public function handle(Ack $ack): void
    {
        Command::whereKey($ack->commandId)
            ->where('status', CommandStatus::Sent)
            ->update([
                'status' => $ack->ok ? CommandStatus::Confirmed : CommandStatus::Failed,
                'acked_at' => $ack->receivedAt,
                'ack_code' => $ack->code,
                'closed_at' => $ack->receivedAt,
            ]);
    }
}
