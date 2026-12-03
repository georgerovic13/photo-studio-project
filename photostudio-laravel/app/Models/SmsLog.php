<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsLog extends Model
{
    protected $fillable = [
        'booking_id',
        'recipient',
        'event',
        'message',
        'status',
        'response_status',
        'error_message',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'response_status' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
