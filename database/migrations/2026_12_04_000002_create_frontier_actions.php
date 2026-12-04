<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A record of every recharge and every power on/off sent to Frontier: who, when, how much, what Frontier answered. */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('frontier_actions')) {
            return;
        }
        Schema::create('frontier_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('frontier_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('frontier_meter_id')->constrained('frontier_meters')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable(); // who pressed the button
            $table->string('type', 20); // recharge | supply_on | supply_off
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('request_id', 50)->unique(); // Frontier refuses a repeated request id
            $table->string('status', 20)->default('pending'); // pending | success | initiated | failed
            $table->string('reply_code', 10)->nullable();
            $table->string('message', 255)->nullable();
            $table->timestamps();
            $table->index(['frontier_meter_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('frontier_actions');
    }
};
