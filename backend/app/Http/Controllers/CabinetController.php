<?php

namespace App\Http\Controllers;

use App\Enums\Lot;
use App\Http\Resources\CabinetResource;
use App\Models\Cabinet;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CabinetController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $d = fn ($q) => $q->with('state')->withCount(['alarms' => fn ($a) => $a->whereNull('cleared_at')]);

        return CabinetResource::collection(Cabinet::where('lot', '!=', Lot::B)
            ->withCount('points')
            ->with(['device' => $d, 'pointDevices' => $d])
            ->orderBy('lot')->orderBy('code')
            ->get());
    }
}
