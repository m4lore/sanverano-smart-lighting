<?php

namespace App\Http\Controllers;

use App\Actions\Commands\SendCommand;
use App\Data\Commands\NewCommand;
use App\Http\Resources\CommandResource;
use App\Models\Device;
use App\Models\User;

class DeviceCommandController extends Controller
{
    public function store(Device $device, NewCommand $data, SendCommand $send): CommandResource
    {
        return new CommandResource($send->handle($device, User::firstOrFail(), $data));
    }
}
