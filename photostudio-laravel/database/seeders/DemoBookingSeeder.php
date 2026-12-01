<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingService;
use App\Models\Package;
use App\Models\Payment;
use App\Models\ScheduleBlock;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoBookingSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@photostudio.local')->first();
        $client = User::query()->where('email', 'client@photostudio.local')->first();

        if (! $client) {
            return;
        }

        $couplesPkg = Package::query()->where('slug', 'couples-pre-nup-session')->first();
        $portraitPkg = Package::query()->where('slug', 'essential-portrait-session')->first();
        $hmua = Service::query()->where('slug', 'professional-hair-and-makeup-artistry-hmua')->first();

        // 1. Upcoming Approved Booking
        $approvedDate = Carbon::now()->addDays(7)->format('Y-m-d');
        if ($couplesPkg) {
            $booking1 = Booking::query()->updateOrCreate(
                ['booking_reference' => 'PS-'.date('Ymd', strtotime($approvedDate)).'-0001'],
                [
                    'client_id' => $client->id,
                    'package_id' => $couplesPkg->id,
                    'booking_type' => BookingType::AsIs,
                    'session_date' => $approvedDate,
                    'start_time' => '10:00:00',
                    'end_time' => '12:00:00',
                    'duration_minutes' => 120,
                    'subtotal' => 7500.00,
                    'custom_quote_amount' => 0.00,
                    'discount_amount' => 0.00,
                    'total_amount' => 7500.00,
                    'downpayment_required' => 2250.00,
                    'status' => BookingStatus::Approved,
                    'preferences' => [
                        'theme' => 'Warm Editorial & Neutral Tones',
                        'backdrop' => 'Warm Sand / Off-White Canvas',
                        'poses' => 'Candid and intimate couple poses',
                    ],
                    'special_requests' => 'Bringing one change of formal attire and one casual outfit.',
                    'admin_notes' => 'Confirmed slot. Downpayment verified via GCash.',
                    'approved_by' => $admin?->id,
                    'approved_at' => now()->subDay(),
                ]
            );

            // Inclusions snapshot
            foreach ($couplesPkg->services as $inc) {
                BookingService::query()->updateOrCreate(
                    [
                        'booking_id' => $booking1->id,
                        'service_name' => $inc->name,
                    ],
                    [
                        'service_id' => $inc->id,
                        'unit_price' => $inc->price,
                        'quantity' => $inc->pivot->included_quantity,
                        'duration_minutes' => $inc->duration_minutes,
                        'line_total' => 0.00,
                        'is_package_inclusion' => true,
                    ]
                );
            }

            // Downpayment record
            Payment::query()->updateOrCreate(
                ['booking_id' => $booking1->id, 'reference_no' => 'GCASH-982341029'],
                [
                    'amount' => 2250.00,
                    'method' => PaymentMethod::GCash,
                    'payment_date' => now()->subDay()->format('Y-m-d'),
                    'status' => PaymentStatus::Confirmed,
                    'notes' => '30% reservation downpayment received.',
                    'recorded_by' => $admin?->id,
                ]
            );
        }

        // 2. Pending Customized Booking
        $pendingDate = Carbon::now()->addDays(14)->format('Y-m-d');
        if ($portraitPkg && $hmua) {
            $booking2 = Booking::query()->updateOrCreate(
                ['booking_reference' => 'PS-'.date('Ymd', strtotime($pendingDate)).'-0002'],
                [
                    'client_id' => $client->id,
                    'package_id' => $portraitPkg->id,
                    'booking_type' => BookingType::Custom,
                    'session_date' => $pendingDate,
                    'start_time' => '14:00:00',
                    'end_time' => '15:45:00',
                    'duration_minutes' => 105,
                    'subtotal' => 6000.00, // 3500 + 2500 HMUA
                    'custom_quote_amount' => 0.00,
                    'discount_amount' => 0.00,
                    'total_amount' => 6000.00,
                    'downpayment_required' => 1800.00,
                    'status' => BookingStatus::Pending,
                    'preferences' => [
                        'theme' => 'Clean Corporate Headshots & LinkedIn Portraits',
                        'backdrop' => 'Charcoal Slate Gray',
                    ],
                    'special_requests' => 'Need 2 close-ups and 1 three-quarters angle.',
                    'admin_notes' => null,
                ]
            );

            // Add-on snapshot
            BookingService::query()->updateOrCreate(
                [
                    'booking_id' => $booking2->id,
                    'service_name' => $hmua->name,
                ],
                [
                    'service_id' => $hmua->id,
                    'unit_price' => 2500.00,
                    'quantity' => 1,
                    'duration_minutes' => 45,
                    'line_total' => 2500.00,
                    'is_package_inclusion' => false,
                ]
            );
        }

        // 3. Past Completed Booking with full payment
        $pastDate = Carbon::now()->subDays(10)->format('Y-m-d');
        if ($portraitPkg) {
            $booking3 = Booking::query()->updateOrCreate(
                ['booking_reference' => 'PS-'.date('Ymd', strtotime($pastDate)).'-0003'],
                [
                    'client_id' => $client->id,
                    'package_id' => $portraitPkg->id,
                    'booking_type' => BookingType::AsIs,
                    'session_date' => $pastDate,
                    'start_time' => '13:00:00',
                    'end_time' => '14:00:00',
                    'duration_minutes' => 60,
                    'subtotal' => 3500.00,
                    'custom_quote_amount' => 0.00,
                    'discount_amount' => 0.00,
                    'total_amount' => 3500.00,
                    'downpayment_required' => 1050.00,
                    'status' => BookingStatus::Completed,
                    'preferences' => [
                        'theme' => 'Creative Birthday Portrait',
                    ],
                    'approved_by' => $admin?->id,
                    'approved_at' => now()->subDays(15),
                ]
            );

            // Full payments: Downpayment + Balance
            Payment::query()->updateOrCreate(
                ['booking_id' => $booking3->id, 'reference_no' => 'BDO-5521409'],
                [
                    'amount' => 1050.00,
                    'method' => PaymentMethod::Bank,
                    'payment_date' => now()->subDays(14)->format('Y-m-d'),
                    'status' => PaymentStatus::Confirmed,
                    'notes' => 'Reservation downpayment',
                    'recorded_by' => $admin?->id,
                ]
            );

            Payment::query()->updateOrCreate(
                ['booking_id' => $booking3->id, 'reference_no' => 'CASH-SET-001'],
                [
                    'amount' => 2450.00,
                    'method' => PaymentMethod::Cash,
                    'payment_date' => $pastDate,
                    'status' => PaymentStatus::Confirmed,
                    'notes' => 'Remaining balance paid upon session completion',
                    'recorded_by' => $admin?->id,
                ]
            );
        }

        // 4. Sample Schedule Block (Unavailable studio time)
        ScheduleBlock::query()->updateOrCreate(
            [
                'block_date' => Carbon::now()->addDays(3)->format('Y-m-d'),
                'start_time' => '09:00:00',
                'end_time' => '12:00:00',
            ],
            [
                'reason' => 'Quarterly Studio Lighting Overhaul & Deep Cleaning',
                'created_by' => $admin?->id,
            ]
        );
    }
}
