<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * counter_resets - azzeramenti del contatore
         *
         * reset_at   when the reset was seen, UTC
         * before_wh  last reading before the reset, Wh
         * after_wh   first reading after it, Wh
         *
         * Examples
         *   A  LUM-000001     918342 -> 12
         *   B  NC-1641        918340 -> 0
         *   C  0051         61204000 -> 1000  (the simulator zeroes 0051 on day 22)
         */
        Schema::create('counter_resets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained();
            $table->dateTime('reset_at');
            $table->unsignedBigInteger('before_wh');
            $table->unsignedBigInteger('after_wh');
            $table->datetimes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('counter_resets');
    }
};
