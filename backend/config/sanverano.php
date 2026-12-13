<?php

use App\Services\Ingestion\Cp3000Adapter;
use App\Services\Ingestion\LuminaAdapter;

return [
    'plant_csv' => env('PLANT_CSV_PATH', '/data/assets/plant.csv'),

    'site' => [
        'lat' => 45.4102,
        'lng' => 9.1284,
        'sunset_offset_min' => -15,
        'sunrise_offset_min' => 15,
    ],

    'adapters' => [
        LuminaAdapter::class,
        Cp3000Adapter::class,
    ],
];
