<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row for every WhatsApp template message sent to a number on a day. The unique key is what stops the same
 * message from reaching the same person twice in one day, whatever part of the app asks for it.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_daily_sends')) {
            return;
        }
        Schema::create('whatsapp_daily_sends', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20);
            $table->string('template', 80);
            // empty for a template that goes at most once a day whatever it says; otherwise a fingerprint of the
            // message text, so only an identical message is held back
            $table->string('params_hash', 32)->default('');
            $table->date('sent_on');
            $table->timestamp('created_at')->nullable();
            $table->unique(['phone', 'template', 'params_hash', 'sent_on'], 'wa_daily_unique');
            $table->index(['sent_on', 'template']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_daily_sends');
    }
};
