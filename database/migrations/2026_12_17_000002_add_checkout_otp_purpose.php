<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // The OTP a tenant gets to agree to the final account when they check out of the PG.
    // Kept apart from login codes so one can never be used for the other.
    public function up(): void
    {
        $this->alterPurpose("'login','register','password_reset','phone_verify','email_verify','device_confirm','rent_cash','checkout'");
    }

    public function down(): void
    {
        DB::table('otp_verifications')->where('purpose', 'checkout')->delete();
        $this->alterPurpose("'login','register','password_reset','phone_verify','email_verify','device_confirm','rent_cash'");
    }

    private function alterPurpose(string $values): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // Same workaround as the device_confirm migration: the old zero-date default on expires_at
        // makes strict mode refuse the rewrite, so relax it for this one statement only.
        $previous = DB::selectOne('SELECT @@SESSION.sql_mode AS m')->m;
        DB::statement("SET SESSION sql_mode = ''");

        try {
            DB::statement("ALTER TABLE otp_verifications MODIFY purpose ENUM($values) NOT NULL DEFAULT 'login'");
        } finally {
            DB::statement('SET SESSION sql_mode = ?', [$previous]);
        }
    }
};
