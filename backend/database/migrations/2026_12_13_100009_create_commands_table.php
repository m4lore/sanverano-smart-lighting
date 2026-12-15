<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * commands - comandi: the commands sent from the dashboard and how they ended.
         *
         * id         UUID; for Lot A it is also the id in the message, so the ack can be matched
         * user_id    who sent it
         * action     on, off or dim
         * value      dim level 0-100; empty for on and off
         * status     sent, confirmed, failed, expired or unconfirmed
         * sent_at    when it was sent, UTC
         * acked_at   when the ack arrived, UTC; Lot A only
         * ack_code   the ack code 0-4; Lot A only
         * closed_at  when it reached its final status, UTC
         *
         * Examples
         *   A  LUM-000001  dim 40  -> {"id":"<uuid>","op":"dim","value":40,"ttl_s":30}, the ack with res ok and code 0 confirms it
         *   B  NC-1641     on      -> POST /devices/NC-1641/commands, then poll the job until DONE or ERROR
         *   C  0042        off     -> SET;RELAY;0;OFF, no ack: settled by the next telemetry
         */
        Schema::create('commands', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('device_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('action', 8);
            $table->unsignedTinyInteger('value')->nullable();
            $table->string('status', 16);
            $table->dateTime('sent_at');
            $table->dateTime('acked_at')->nullable();
            $table->unsignedTinyInteger('ack_code')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->datetimes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commands');
    }
};
