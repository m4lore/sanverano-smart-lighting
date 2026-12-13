<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * alarms - allarmi
         *
         * code        our internal alarm code (PHP enum)
         * raw_code    the vendor's original code
         * started_at  when it started, UTC
         * cleared_at  when it cleared, UTC
         *
         * Examples
         *   A  LUM-000001  raw_code DRIVER_FAULT -> code: driver fault
         *   B  NC-1641     raw_code from faults
         *   C  0044        raw_code PF3 -> code: phase loss
         */
        Schema::create('alarms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained();
            $table->string('code', 32);
            $table->string('raw_code', 32);
            $table->dateTime('started_at');
            $table->dateTime('cleared_at')->nullable();
            $table->datetimes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alarms');
    }
};
