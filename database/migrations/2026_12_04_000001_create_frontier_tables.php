<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Frontier Meters (prepaid electricity meters in PGs): the owner's Frontier login, the Frontier "properties" and
 * the meters in them. A Frontier property is mapped to one of the owner's PGs, and a meter to one room.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('frontier_accounts')) {
            Schema::create('frontier_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
                $table->string('base_url')->default('https://api.frontiermeters.in:8089/api');
                $table->string('username', 100);
                $table->text('password'); // stored encrypted
                $table->string('status', 20)->default('new'); // new | ok | error
                $table->text('last_error')->nullable();
                $table->timestamp('last_synced_at')->nullable();
                $table->timestamps();
                $table->unique(['owner_id', 'username']);
            });
        }

        if (!Schema::hasTable('frontier_properties')) {
            Schema::create('frontier_properties', function (Blueprint $table) {
                $table->id();
                $table->foreignId('frontier_account_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('frontier_id');
                $table->string('display_name');
                $table->decimal('balance', 14, 4)->nullable();
                $table->unsignedBigInteger('property_id')->nullable()->index(); // the owner's PG on Pizi
                $table->timestamps();
                $table->unique(['frontier_account_id', 'frontier_id']);
            });
        }

        if (!Schema::hasTable('frontier_meters')) {
            Schema::create('frontier_meters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('frontier_account_id')->constrained()->cascadeOnDelete();
                $table->foreignId('frontier_property_id')->constrained('frontier_properties')->cascadeOnDelete();
                $table->unsignedInteger('frontier_id');
                $table->string('meter_no', 50)->nullable();
                $table->string('display_name', 100)->nullable();
                $table->decimal('kwh_eb', 14, 4)->nullable();
                $table->decimal('kwh_dg', 14, 4)->nullable();
                $table->decimal('balance', 14, 4)->nullable();
                $table->boolean('is_connected')->default(true);
                $table->decimal('eb_tariff', 10, 2)->nullable();
                $table->decimal('dg_tariff', 10, 2)->nullable();
                $table->decimal('eb_load', 10, 2)->nullable();
                $table->decimal('dg_load', 10, 2)->nullable();
                $table->timestamp('meter_synced_at')->nullable(); // when Frontier last heard from the meter
                $table->unsignedBigInteger('room_id')->nullable()->index(); // the room this meter is in
                $table->timestamps();
                $table->unique(['frontier_account_id', 'frontier_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('frontier_meters');
        Schema::dropIfExists('frontier_properties');
        Schema::dropIfExists('frontier_accounts');
    }
};
