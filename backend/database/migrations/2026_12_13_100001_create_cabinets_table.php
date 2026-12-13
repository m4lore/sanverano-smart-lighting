<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * cabinets - quadri.
         *
         * code  cabinet code, unique: the key used by plant.csv and by Lot C messages
         * name  cabinet name, the street
         * lot   vendor lot: A (Lumina), B (NemaCtrl) or C (CP-3000)
         *
         * Examples
         *   A  Q-A01  Via Roma Nord  lot A
         *   B  Q-B01  Via Manzoni    lot B
         *   C  0042   Via Leopardi   lot C
         */
        Schema::create('cabinets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name', 64);
            $table->char('lot', 1);
            $table->datetimes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cabinets');
    }
};
