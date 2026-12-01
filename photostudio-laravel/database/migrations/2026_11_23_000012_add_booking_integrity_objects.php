<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

            DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_time_order CHECK (end_time > start_time)");

            DB::statement(<<<'SQL'
                ALTER TABLE bookings
                ADD CONSTRAINT no_overlapping_approved_bookings
                EXCLUDE USING gist (
                    session_date WITH =,
                    tsrange(
                        (session_date::timestamp + start_time),
                        (session_date::timestamp + end_time)
                    ) WITH &&
                ) WHERE (status = 'approved')
            SQL);
        }

        DB::statement(<<<'SQL'
            CREATE VIEW booking_payment_summary AS
            SELECT
                b.id AS booking_id,
                b.total_amount,
                b.downpayment_required,
                COALESCE(SUM(CASE WHEN p.status = 'confirmed' THEN p.amount ELSE 0 END), 0) AS confirmed_amount,
                (b.total_amount - COALESCE(SUM(CASE WHEN p.status = 'confirmed' THEN p.amount ELSE 0 END), 0)) AS balance_amount,
                CASE
                    WHEN COALESCE(SUM(CASE WHEN p.status = 'confirmed' THEN p.amount ELSE 0 END), 0) <= 0 THEN 'unpaid'
                    WHEN COALESCE(SUM(CASE WHEN p.status = 'confirmed' THEN p.amount ELSE 0 END), 0) >= b.total_amount THEN 'paid'
                    ELSE 'partial'
                END AS payment_status
            FROM bookings b
            LEFT JOIN payments p ON p.booking_id = b.id
            GROUP BY b.id
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS booking_payment_summary');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS no_overlapping_approved_bookings');
            DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_time_order');
        }
    }
};
