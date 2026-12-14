<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The notice the tenant must give before leaving, in days (empty = no notice period), and the owner's remark about it.
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (!Schema::hasColumn('tenants', 'notice_period_days')) {
                $table->unsignedSmallInteger('notice_period_days')->nullable()->after('lock_in_months');
            }
            if (!Schema::hasColumn('tenants', 'notice_remark')) {
                $table->string('notice_remark', 500)->nullable()->after('notice_period_days');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            foreach (['notice_remark', 'notice_period_days'] as $c) {
                if (Schema::hasColumn('tenants', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
