<?php

namespace App\Actions\Commands;

use App\Data\Commands\NewCommand;
use App\Enums\CommandAction;
use App\Enums\CommandStatus;
use App\Models\Command;
use App\Models\Device;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use PhpMqtt\Client\Facades\MQTT;

class SendCommand
{
    public function handle(Device $device, User $user, NewCommand $data): Command
    {
        $a = $device->vendor->adapter() ?? throw ValidationException::withMessages(['action' => 'Questo dispositivo non accetta comandi.']);

        if (! in_array($data->action, $a->commandActions(), true)) throw ValidationException::withMessages(['action' => "Questo dispositivo non accetta il comando {$data->action->value}."]);

        $c = $device->commands()->create([
            'user_id' => $user->id,
            'action' => $data->action,
            'value' => $data->action === CommandAction::Dim ? $data->value : null,
            'status' => CommandStatus::Sent,
            'sent_at' => CarbonImmutable::now(),
        ]);

        MQTT::publish($a->commandTopic($device->external_id), $a->commandPayload($c));

        return $c;
    }
}
