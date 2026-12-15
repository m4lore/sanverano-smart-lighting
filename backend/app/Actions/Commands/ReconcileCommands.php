<?php

namespace App\Actions\Commands;

use App\Data\Ingestion\Telemetry;
use App\Enums\CommandAction;
use App\Enums\CommandStatus;
use App\Models\Command;

class ReconcileCommands
{
    public function handle(Telemetry $t): void
    {
        $on = $t->powerW > 0;
        $cs = Command::whereRelation('device', 'external_id', $t->externalId)
            ->where('status', CommandStatus::Sent)
            ->where('sent_at', '<', $t->measuredAt)
            ->get();

        foreach ($cs as $c) {
            $ok = $c->action === CommandAction::On ? $on : ! $on;
            $c->update([
                'status' => $ok ? CommandStatus::Confirmed : CommandStatus::Unconfirmed,
                'closed_at' => $t->measuredAt,
            ]);
        }
    }
}
