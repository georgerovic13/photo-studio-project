<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->longText('email_body')->nullable();
            $table->timestamp('last_attempted_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->index('recipient_email');
            $table->index('status');
            $table->index('type');
            $table->index('created_at');
        });

        Schema::create('notification_log_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_log_id')
                ->constrained('notification_logs')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt_number');
            $table->string('status', 30)->default('sending');
            $table->text('error_message')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->unique(['notification_log_id', 'attempt_number']);
            $table->index(['notification_log_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_log_attempts');

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropIndex(['recipient_email']);
            $table->dropIndex(['status']);
            $table->dropIndex(['type']);
            $table->dropIndex(['created_at']);
            $table->dropColumn(['email_body', 'last_attempted_at', 'delivered_at']);
        });
    }
};
