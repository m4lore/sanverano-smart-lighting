<?php

namespace App\Http\Controllers;

use App\Enums\Lot;
use App\Http\Resources\PointResource;
use App\Models\Point;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PointController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PointResource::collection(Point::whereRelation('cabinet', 'lot', '!=', Lot::B)
            ->with('device:id,owner_id')
            ->orderBy('id')
            ->get());
    }
}
