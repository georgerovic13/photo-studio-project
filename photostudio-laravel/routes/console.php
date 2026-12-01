<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('studio:upcoming-reminders')->everyMinute()->withoutOverlapping(2);
