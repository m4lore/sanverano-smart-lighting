<?php

use App\Actions\Commands\CloseTimedOutCommands;
use App\Actions\Ingestion\MarkSilentDevicesOffline;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(MarkSilentDevicesOffline::class)->handle(CarbonImmutable::now()))->everyMinute();
Schedule::call(fn () => app(CloseTimedOutCommands::class)->handle(CarbonImmutable::now()))->everyFiveSeconds();
