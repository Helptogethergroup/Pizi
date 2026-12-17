<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A tenant leaving the PG: the room check, the final account, the money settled and the tenant's OTP.
        if (!Schema::hasTable('tenant_checkouts')) {
            Schema::create('tenant_checkouts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('property_id')->nullable();
                $table->unsignedBigInteger('bed_id')->nullable();
                $table->string('room_number', 50)->nullable();
                $table->string('bed_number', 20)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();

                $table->date('checkout_date');
                $table->string('reason', 500)->nullable();
                $table->date('notice_given_on')->nullable();
                $table->boolean('short_notice')->default(false);

                // room check: [{label, ok, note}], photos: [{path, caption}]
                $table->json('checklist')->nullable();
                $table->decimal('meter_reading', 10, 2)->nullable();
                $table->json('photos')->nullable();

                // the account: [{type, label, amount, bill_id?}]
                $table->json('charges')->nullable();
                $table->decimal('deposit_held', 10, 2)->default(0);
                $table->decimal('total_charges', 10, 2)->default(0);
                $table->decimal('net_amount', 10, 2)->default(0); // + the owner returns this, - the tenant pays this
                $table->decimal('bills_settled', 10, 2)->default(0);

                // money moved: [{amount, method, reference, paid_on, by}]
                $table->json('payments')->nullable();
                $table->decimal('paid_total', 10, 2)->default(0);
                $table->decimal('balance', 10, 2)->default(0); // still to move, in the direction of net_amount
                $table->string('settlement', 20)->default('settled'); // settled | refund_pending | due_from_tenant
                $table->unsignedSmallInteger('refund_days')->nullable();
                $table->date('refund_due_on')->nullable();

                $table->string('confirmed_by', 10)->default('otp'); // otp | owner
                $table->string('confirm_note', 255)->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->string('notes', 1000)->nullable();
                $table->timestamps();

                $table->index('tenant_id');
                $table->index(['owner_id', 'checkout_date']);
                $table->index('property_id');
            });
        }

        // How many days after leaving the deposit is returned: each owner decides.
        if (!Schema::hasColumn('tenants', 'deposit_refund_days')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->unsignedSmallInteger('deposit_refund_days')->nullable()->after('security_deposit_paid');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_checkouts');
        if (Schema::hasColumn('tenants', 'deposit_refund_days')) {
            Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('deposit_refund_days'));
        }
    }
};
