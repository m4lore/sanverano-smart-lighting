<?php

use App\Services\Ingestion\Cp3000Adapter;
use App\Services\Ingestion\LuminaAdapter;

return [
    'plant_csv' => env('PLANT_CSV_PATH', '/data/assets/plant.csv'),

    'history_ndjson' => env('HISTORY_PATH', '/data/assets/history.ndjson'),

    'site' => [
        'lat' => 45.4102,
        'lng' => 9.1284,
        'sunset_offset_min' => -15,
        'sunrise_offset_min' => 15,
        'timezone' => 'Europe/Rome',
    ],

    'profile' => [
        'dim_at' => '23:00',
        'full_at' => '05:00',
        'dim_percent' => 70,
    ],

    'power_window_hours' => 6,

    'recent_commands' => 5,

    'report' => [
        'from' => '2026-07-02 00:00:00',
        'to' => '2026-08-01 00:00:00',
        'tolerance_percent' => 15,
    ],

    'adapters' => [
        LuminaAdapter::class,
        Cp3000Adapter::class,
    ],

    'lumina' => [
        'telemetry_topic' => 'lumina/v2/sanverano/+/telemetry',
        'command_topic' => 'lumina/v2/sanverano/{id}/cmd',
        'ack_topic' => 'lumina/v2/sanverano/+/ack',
        'command_timeout_seconds' => 30,
    ],

    'cp3000' => [
        'telemetry_topic' => 'cp3000/+/data',
        'command_topic' => 'cp3000/{id}/cmd',
        'command_timeout_seconds' => 300,
    ],
];
