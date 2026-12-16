<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The day the tenant gave notice (notice_date is the day they leave). Used by the Notice Period page to show
 * how much notice was given and whether it is shorter than the agreed notice period.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tenants', 'notice_given_on')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->date('notice_given_on')->nullable()->after('notice_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenants', 'notice_given_on')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->dropColumn('notice_given_on');
            });
        }
    }
};
