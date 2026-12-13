<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * points - punti luce.
         *
         * cabinet_id     the cabinet that feeds the point; a cabinet with points cannot be deleted
         * code           point code, unique
         * line           cabinet line (phase) 1-3
         * rated_power_w  lamp power, W
         * lamp_type      LED, SAP or MH
         * lat, lng       position in degrees
         * pole_code      pole code
         * no device id here: Lot C points have none (see devices).
         *
         * Examples
         *   A  Q-A01  PL-000001  line 1   72 W  LED  45.39988, 9.13765  P-000001
         *   B  Q-B01  PL-000641  line 1   72 W  LED  45.40905, 9.13063  P-000641
         *   C  0042   PL-000951  line 1  150 W  SAP  45.42148, 9.10369  P-000951
         */
        Schema::create('points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabinet_id')->constrained();
            $table->string('code', 16)->unique();
            $table->unsignedTinyInteger('line');
            $table->unsignedSmallInteger('rated_power_w');
            $table->string('lamp_type', 8);
            $table->decimal('lat', 8, 5);
            $table->decimal('lng', 8, 5);
            $table->string('pole_code', 16);
            $table->datetimes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('points');
    }
};
