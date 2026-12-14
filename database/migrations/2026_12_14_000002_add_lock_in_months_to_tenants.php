<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Lock-in period of a tenant, in months (1 to 11). Empty = no lock-in.
    public function up(): void
    {
        if (!Schema::hasColumn('tenants', 'lock_in_months')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->unsignedTinyInteger('lock_in_months')->nullable()->after('security_deposit_paid');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenants', 'lock_in_months')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->dropColumn('lock_in_months');
            });
        }
    }
};
