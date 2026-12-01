<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookingReminder extends Model
{
    protected $fillable = [
        'booking_id',
        'reminder_type',
        'session_starts_at',
        'scheduled_notification_at',
        'status',
        'sent_at',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'session_starts_at' => 'datetime',
            'scheduled_notification_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function clientNotification(): HasOne
    {
        return $this->hasOne(ClientNotification::class);
    }
}
