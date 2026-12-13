<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * devices - dispositivi
         *
         * vendor       lumina, nemactrl or cp3000
         * external_id  the vendor's id, unique per vendor
         * owner_type   what the device belongs to: a point or a cabinet
         * owner_id     the owner's id
         *
         * Examples
         *   A  lumina    LUM-000001  owner: point PL-000001
         *   B  nemactrl  NC-1641     owner: point PL-000641
         *   C  cp3000    0042        owner: cabinet 0042
         */
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('vendor', 16);
            $table->string('external_id', 32);
            $table->morphs('owner');
            $table->datetimes();

            $table->unique(['vendor', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
