<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * device_states - stato corrente (updated by the worker)
         *
         * device_id     the device, also the primary key
         * last_seen_at  when its last message arrived, UTC
         * status        online, offline or off
         * power_w       latest power
         * data          latest vendor-specific values, JSON
         *
         * Examples
         *   A  LUM-000001  online      72.0 W  data: e.g. dim 100, relay ON, lamp OK
         *   B  NC-1641     off          0.0 W  data: e.g. status OFF (daytime)
         *   C  0042        offline  23100.0 W  last power before the silence: no message for more than 15 minutes
         */
        Schema::create('device_states', function (Blueprint $table) {
            $table->foreignId('device_id')->primary()->constrained();
            $table->dateTime('last_seen_at');
            $table->string('status', 16);
            $table->decimal('power_w', 9, 1);
            $table->json('data');
            $table->datetimes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_states');
    }
};
