<?php

namespace App\Http\Controllers;

use App\Http\Resources\CommandResource;
use App\Models\Command;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CommandController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CommandResource::collection(Command::with('device.owner')
            ->latest('sent_at')
            ->limit(config()->integer('sanverano.recent_commands'))
            ->get());
    }
}
