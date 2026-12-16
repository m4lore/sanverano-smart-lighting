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
    ],

    'power_window_hours' => 6,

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
