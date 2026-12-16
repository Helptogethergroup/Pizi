<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bookings: a tenant comes, books a bed (pays something, says when they will move in) and leaves.
 * On the check-in day the owner opens Add Tenant from the booking and the details are filled in.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings')) {
            return;
        }
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_id')->index();
            $table->unsignedBigInteger('property_id')->index();
            $table->unsignedBigInteger('bed_id')->nullable()->index();     // the bed kept for this tenant (marked reserved)
            $table->string('room_number', 50)->nullable();                 // or typed by hand when beds are not set up
            $table->string('bed_number', 20)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();          // owner or PG manager who took the booking

            $table->string('name', 200);
            $table->string('phone', 20)->index();
            $table->string('email', 150)->nullable();

            $table->decimal('monthly_rent', 10, 2)->nullable();
            $table->decimal('security_deposit', 10, 2)->nullable();
            $table->decimal('amount_paid', 10, 2)->default(0);             // what the tenant paid at booking
            $table->string('paid_for', 20)->default('deposit');            // deposit | rent | token
            $table->string('payment_method', 20)->nullable();              // cash | upi | bank | card | other
            $table->string('payment_reference', 100)->nullable();          // UPI / bank reference
            $table->date('booked_on');
            $table->date('check_in_date');
            $table->text('notes')->nullable();

            $table->string('status', 20)->default('booked')->index();      // booked | checked_in | cancelled
            $table->unsignedBigInteger('tenant_id')->nullable();           // set when the tenant checks in
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->decimal('refund_amount', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
