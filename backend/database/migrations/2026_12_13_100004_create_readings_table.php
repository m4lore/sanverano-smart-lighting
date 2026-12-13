<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * readings - telemetria
         * A sends one per lamp every minute, B one per lamp every 15 minutes, C one per cabinet every 5 minutes
         *
         * measured_at  when the measurement was taken, UTC; Lot C uses the arrival time, because its clocks are wrong
         * device_time  the device's own clock, converted to UTC; unique with device_id, so duplicates are ignored
         * power_w      instant power, W
         * energy_wh    cumulative energy counter, Wh
         * data         vendor-specific values, JSON
         *
         * Examples
         *   A  LUM-000001  ts 2026-08-04T21:32:11Z -> measured_at and device_time 2026-08-04 21:32:11
         *                  power_w 72.0 (p), energy_wh 918342 (e_wh), data: v, i, pf, dim, t_int, relay, lamp, err
         *   B  NC-1641     t 1785879000000 -> measured_at and device_time 2026-08-04 21:30:00
         *                  power_w 72.0 (power_kw "0.0720"), energy_wh 918340 (energy_total_kwh "918.34"),
         *                  data: voltage, dim_pct, status, faults
         *   C  0042        the brief's sample message, with L3 off and low power:
         *                  local clock 20260804213211 -> device_time 2026-08-04 19:32:11, measured_at = arrival
         *                  power_w 2170.4 (L1 + L2 + L3), energy_wh 48213000 (EN:48213 kWh), data: V, A, W per line, DI
         */
        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained();
            $table->dateTime('measured_at');
            $table->dateTime('device_time');
            $table->decimal('power_w', 9, 1);
            $table->unsignedBigInteger('energy_wh');
            $table->json('data');

            $table->unique(['device_id', 'device_time']);
            $table->index(['device_id', 'measured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};
