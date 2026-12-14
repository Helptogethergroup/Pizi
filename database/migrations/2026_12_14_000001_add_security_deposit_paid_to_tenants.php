<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** security_deposit stays "how much the deposit is"; this is how much of it the tenant has paid so far (null = not recorded). */
    public function up(): void
    {
        if (!Schema::hasColumn('tenants', 'security_deposit_paid')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->decimal('security_deposit_paid', 10, 2)->nullable()->after('security_deposit');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenants', 'security_deposit_paid')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->dropColumn('security_deposit_paid');
            });
        }
    }
};
