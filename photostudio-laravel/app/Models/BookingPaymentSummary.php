<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Read-only projection of the booking_payment_summary database view.
 */
class BookingPaymentSummary extends Model
{
    protected $table = 'booking_payment_summary';

    protected $primaryKey = 'booking_id';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'downpayment_required' => 'decimal:2',
            'confirmed_amount' => 'decimal:2',
            'balance_amount' => 'decimal:2',
        ];
    }
}
