<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class NotificationLog extends Model
{
    protected $fillable = [
        'booking_id',
        'booking_reminder_id',
        'recipient_email',
        'recipient_name',
        'type',
        'subject',
        'status',
        'email_body',
        'payload',
        'error_message',
        'sent_at',
        'last_attempted_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'sent_at' => 'datetime',
            'last_attempted_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function bookingReminder(): BelongsTo
    {
        return $this->belongsTo(BookingReminder::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(NotificationLogAttempt::class);
    }

    public static function typeLabelFor(string $type): string
    {
        return [
            'booking_submitted' => 'Booking Confirmation',
            'booking_submitted_admin' => 'Booking Update',
            'booking_approved' => 'Booking Confirmation',
            'booking_rejected' => 'Booking Update',
            'booking_rescheduled' => 'Booking Update',
            'booking_cancelled' => 'Booking Cancellation',
            'quotation_sent' => 'Booking Update',
            'payment_received' => 'Payment Confirmation',
            'payment_reminder' => 'Payment Reminder',
            'upcoming_session' => 'Booking Reminder',
            'session_reminder' => 'Booking Reminder',
            'account_registration' => 'Account Verification',
            'account_verification' => 'Account Verification',
            'password_reset' => 'Password Reset',
            'other_system_notification' => 'Other Notifications',
        ][$type] ?? Str::headline($type);
    }

    /**
     * @return array<string, string>
     */
    public static function typeCategories(): array
    {
        return [
            'booking_confirmation' => 'Booking Confirmation',
            'booking_update' => 'Booking Update',
            'booking_cancellation' => 'Booking Cancellation',
            'payment_confirmation' => 'Payment Confirmation',
            'payment_reminder' => 'Payment Reminder',
            'booking_reminder' => 'Booking Reminder',
            'account_verification' => 'Account Verification',
            'password_reset' => 'Password Reset',
            'other_notifications' => 'Other Notifications',
        ];
    }

    public static function typeCategoryKeyFor(string $type): string
    {
        return Str::slug(self::typeLabelFor($type), '_');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::typeLabelFor($this->type);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'sent' => 'success',
            'queued', 'sending' => 'info',
            'delivered' => 'primary',
            'cancelled' => 'secondary',
            default => 'danger',
        };
    }
}
