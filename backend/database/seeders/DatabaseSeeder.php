<?php

namespace Database\Seeders;

use App\Actions\Inventory\ImportPlant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(ImportPlant $importPlant): void
    {
        $importPlant->handle(config('sanverano.plant_csv'));

        User::firstOrCreate(
            ['email' => 'operatore@sanverano.test'],
            ['name' => 'Operatore', 'password' => 'sanverano'],
        );
    }
}
