<?php

use App\Services\Ingestion\Cp3000Adapter;
use App\Services\Ingestion\LuminaAdapter;

return [
    'plant_csv' => env('PLANT_CSV_PATH', '/data/assets/plant.csv'),

    'adapters' => [
        LuminaAdapter::class,
        Cp3000Adapter::class,
    ],
];
