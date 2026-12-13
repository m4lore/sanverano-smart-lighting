<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * energy_hours - energia oraria (computed by the worker)
         *
         * hour  start of the hour, UTC (upsert)
         * wh    energy used in that hour, Wh
         *
         * Examples
         *   A  LUM-000001  2026-08-04 19:00     72  one 72 W lamp at 100%
         *   B  NC-1641     2026-08-04 19:00     72  one 72 W lamp at 100%
         *   C  0042        2026-08-04 19:00  23000  a whole cabinet
         *
         */
        Schema::create('energy_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained();
            $table->dateTime('hour');
            $table->unsignedInteger('wh');

            $table->unique(['device_id', 'hour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('energy_hours');
    }
};
