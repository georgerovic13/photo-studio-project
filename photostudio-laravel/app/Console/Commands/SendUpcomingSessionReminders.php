<?php

namespace App\Console\Commands;

use App\Services\BookingReminderService;
use Illuminate\Console\Command;

class SendUpcomingSessionReminders extends Command
{
    protected $signature = 'studio:upcoming-reminders';

    protected $description = 'Queue approved-session reminders at one day, one hour, and five minutes before start';

    public function handle(BookingReminderService $reminders): int
    {
        $processed = $reminders->runDue();

        $this->info($processed.' upcoming-session reminder(s) queued.');

        return self::SUCCESS;
    }
}
