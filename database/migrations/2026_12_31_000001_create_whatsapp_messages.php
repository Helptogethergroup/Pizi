<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row for every WhatsApp message Meta accepted, keyed by Meta's message id (wamid). Meta's delivery webhook later
 * says whether it reached the phone, was read, or failed and why. Only the status is kept, never the message text.
 * Rows older than 60 days are deleted every night (routes/console.php).
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_messages')) {
            return;
        }
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->string('wamid', 128)->unique();
            $table->string('phone', 20)->index();
            // the key from config('whatsapp.templates'), e.g. kyc_reminder; null for a message the website did not log
            $table->string('template', 80)->nullable();
            // accepted (Meta took it), sent, delivered, read, failed
            $table->string('status', 12)->default('accepted');
            $table->unsignedInteger('error_code')->nullable();
            $table->string('error_title', 191)->nullable();
            $table->string('error_details', 255)->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
            $table->index(['accepted_at', 'template']);
            $table->index(['status', 'failed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
