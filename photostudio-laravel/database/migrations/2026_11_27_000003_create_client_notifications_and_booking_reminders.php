<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('reminder_type', 30);
            $table->timestamp('session_starts_at');
            $table->timestamp('scheduled_notification_at');
            $table->string('status', 30)->default('pending');
            $table->timestamp('sent_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique(['booking_id', 'reminder_type', 'session_starts_at'], 'booking_reminder_schedule_unique');
            $table->index(['status', 'scheduled_notification_at'], 'booking_reminders_due_index');
        });

        Schema::create('client_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_reminder_id')->nullable()->unique()->constrained('booking_reminders')->nullOnDelete();
            $table->string('type', 60);
            $table->string('title');
            $table->text('message');
            $table->string('dedupe_key')->unique();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'is_read', 'created_at'], 'client_notifications_unread_index');
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->foreignId('booking_reminder_id')
                ->nullable()
                ->unique()
                ->constrained('booking_reminders')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropForeign(['booking_reminder_id']);
            $table->dropUnique(['booking_reminder_id']);
            $table->dropColumn('booking_reminder_id');
        });

        Schema::dropIfExists('client_notifications');
        Schema::dropIfExists('booking_reminders');
    }
};
