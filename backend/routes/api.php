<?php

use App\Http\Controllers\CabinetController;
use App\Http\Controllers\CabinetPowerController;
use App\Http\Controllers\CommandController;
use App\Http\Controllers\DeviceCommandController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\EnergyReportController;
use App\Http\Controllers\PointController;
use App\Http\Controllers\PowerController;
use Illuminate\Support\Facades\Route;

Route::apiResource('cabinets', CabinetController::class)->only(['index']);
Route::apiResource('cabinets.power', CabinetPowerController::class)->only(['index']);
Route::apiResource('points', PointController::class)->only(['index']);
Route::apiResource('power', PowerController::class)->only(['index']);
Route::apiResource('commands', CommandController::class)->only(['index']);
Route::apiResource('devices', DeviceController::class)->only(['show']);
Route::apiResource('devices.commands', DeviceCommandController::class)->only(['store']);
Route::apiResource('energy-report', EnergyReportController::class)->only(['index']);
