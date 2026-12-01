<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Quoted = 'quoted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending review',
            self::Quoted => 'Quotation sent',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
            self::Completed => 'Completed',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Quoted => 'info',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'secondary',
            self::Completed => 'primary',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'hourglass-split',
            self::Quoted => 'file-earmark-text',
            self::Approved => 'check-circle',
            self::Rejected => 'x-circle',
            self::Cancelled => 'slash-circle',
            self::Completed => 'award',
        };
    }

    /** Statuses that still occupy an active booking slot. */
    public static function activeValues(): array
    {
        return [self::Pending->value, self::Quoted->value, self::Approved->value];
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Rejected, self::Cancelled, self::Completed], true);
    }
}
