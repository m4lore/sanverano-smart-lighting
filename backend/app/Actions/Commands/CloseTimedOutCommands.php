<?php

namespace App\Actions\Commands;

use App\Enums\CommandStatus;
use App\Models\Command;
use App\Services\Ingestion\AcknowledgesCommands;
use App\Services\Ingestion\VendorAdapter;
use Carbon\CarbonImmutable;

class CloseTimedOutCommands
{
    public function handle(CarbonImmutable $now): void
    {
        foreach (config('sanverano.adapters') as $class) {
            /** @var VendorAdapter $a */
            $a = app($class);

            Command::whereRelation('device', 'vendor', $a->vendor())
                ->where('status', CommandStatus::Sent)
                ->where('sent_at', '<', $now->subSeconds($a->commandTimeoutSeconds()))
                ->update([
                    'status' => $a instanceof AcknowledgesCommands ? CommandStatus::Expired : CommandStatus::Unconfirmed,
                    'closed_at' => $now,
                ]);
        }
    }
}
