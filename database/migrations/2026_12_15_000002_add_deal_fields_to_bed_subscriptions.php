<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Bed Plan is a separate deal with each owner: the admin decides per owner whether to charge per bed or per room,
 * the price, and the GST. Owners already on the plan keep charging per bed at their current price.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bed_subscriptions', function (Blueprint $table) {
            $table->string('billing_unit', 10)->default('bed')->after('bed_plan_id'); // bed | room
            $table->decimal('gst_percent', 5, 2)->nullable()->after('custom_price_per_bed'); // null = the plan's GST (18 when there is no plan)
        });
    }

    public function down(): void
    {
        Schema::table('bed_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['billing_unit', 'gst_percent']);
        });
    }
};
