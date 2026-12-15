<?php

namespace App\Http\Controllers;

use App\Http\Resources\DeviceResource;
use App\Models\Device;

class DeviceController extends Controller
{
    public function show(Device $device): DeviceResource
    {
        return new DeviceResource($device->load(['state', 'lastCommand']));
    }
}
