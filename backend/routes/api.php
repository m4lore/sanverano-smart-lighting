<?php

use App\Http\Controllers\CabinetController;
use App\Http\Controllers\PointController;
use Illuminate\Support\Facades\Route;

Route::apiResource('cabinets', CabinetController::class)->only(['index']);
Route::apiResource('points', PointController::class)->only(['index']);
