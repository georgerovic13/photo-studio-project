<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_reference',
        'client_id',
        'package_id',
        'booking_type',
        'session_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'subtotal',
        'custom_quote_amount',
        'discount_amount',
        'total_amount',
        'downpayment_required',
        'status',
        'preferences',
        'special_requests',
        'admin_notes',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'duration_minutes' => 'integer',
            'subtotal' => 'decimal:2',
            'custom_quote_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'downpayment_required' => 'decimal:2',
            'booking_type' => BookingType::class,
            'status' => BookingStatus::class,
            'preferences' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'booking_reference';
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function package(): BelongsTo
    {
        // Archived/deleted packages remain visible on historical bookings.
        return $this->belongsTo(Package::class)->withTrashed();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function lineItems(): HasMany
    {
        return $this->hasMany(BookingService::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function clientNotifications(): HasMany
    {
        return $this->hasMany(ClientNotification::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(BookingReminder::class);
    }

    public function paymentSummary(): HasOne
    {
        return $this->hasOne(BookingPaymentSummary::class, 'booking_id');
    }

    public function getStartLabelAttribute(): string
    {
        return $this->timeLabel($this->start_time);
    }

    public function getEndLabelAttribute(): string
    {
        return $this->timeLabel($this->end_time);
    }

    public function getSessionLabelAttribute(): string
    {
        return $this->session_date->format('D, M j, Y').' · '.$this->start_label.' – '.$this->end_label;
    }

    public function getFormattedDurationAttribute(): string
    {
        return format_duration($this->duration_minutes);
    }

    public function getConfirmedPaidAttribute(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments
                ->where('status', \App\Enums\PaymentStatus::Confirmed)
                ->sum('amount');
        }

        return (float) $this->payments()->where('status', \App\Enums\PaymentStatus::Confirmed->value)->sum('amount');
    }

    public function getBalanceAttribute(): float
    {
        return max(0, round((float) $this->total_amount - $this->confirmed_paid, 2));
    }

    public function getPaymentStateAttribute(): string
    {
        if ($this->confirmed_paid <= 0) {
            return 'unpaid';
        }

        return $this->confirmed_paid >= (float) $this->total_amount ? 'paid' : 'partial';
    }

    public function isCancellableByClient(): bool
    {
        if (! in_array($this->status, [BookingStatus::Pending, BookingStatus::Approved, BookingStatus::Quoted], true)) {
            return false;
        }

        $cutoffHours = (int) StudioSetting::get('cancellation_cutoff_hours', 48);

        return now()->addHours($cutoffHours)->lte($this->sessionStartsAt());
    }

    public function sessionStartsAt(): \Illuminate\Support\Carbon
    {
        return \Illuminate\Support\Carbon::parse(
            $this->session_date->format('Y-m-d').' '.$this->start_time,
            config('app.timezone'),
        );
    }

    public function scopeUpcoming($query)
    {
        return $query->whereDate('session_date', '>=', today())
            ->whereNotIn('status', [BookingStatus::Cancelled->value, BookingStatus::Rejected->value, BookingStatus::Completed->value]);
    }

    private function timeLabel(?string $time): string
    {
        if (! $time) {
            return '';
        }

        return \Illuminate\Support\Carbon::parse($time)->format('g:i A');
    }
}
