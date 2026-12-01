<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        $date = fake()->dateTimeBetween('+3 days', '+30 days')->format('Y-m-d');
        $startHour = fake()->numberBetween(9, 15);
        $startTime = sprintf('%02d:00:00', $startHour);
        $duration = 120;
        $endTime = sprintf('%02d:00:00', $startHour + 2);
        $total = 7500.00;

        return [
            'booking_reference' => 'PS-'.date('Ymd', strtotime($date)).'-'.fake()->unique()->numerify('####'),
            'client_id' => User::factory(),
            'package_id' => Package::factory(),
            'booking_type' => BookingType::AsIs,
            'session_date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'duration_minutes' => $duration,
            'subtotal' => $total,
            'custom_quote_amount' => 0.00,
            'discount_amount' => 0.00,
            'total_amount' => $total,
            'downpayment_required' => 2250.00,
            'status' => BookingStatus::Pending,
            'preferences' => [
                'theme' => 'Classic Studio Portrait',
                'backdrop' => 'White Seamless',
            ],
            'special_requests' => null,
            'admin_notes' => null,
            'approved_by' => null,
            'approved_at' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Approved,
            'approved_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Completed,
            'approved_at' => now()->subDays(5),
        ]);
    }
}
