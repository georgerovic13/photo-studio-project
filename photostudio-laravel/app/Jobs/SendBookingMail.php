<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class SendBookingMail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public int $logId,
        public array $context = [],
        public string $audience = 'client',
    ) {}

    public function handle(): void
    {
        DB::table('notification_logs')
            ->where('id', $this->logId)
            ->whereIn('status', ['queued', 'sending', 'pending'])
            ->update([
                'status' => 'cancelled',
                'error_message' => 'Booking email delivery has been disabled.',
                'updated_at' => now(),
            ]);
    }
}
