<?php

use Illuminate\Support\Facades\Schedule;

// UC08 follow-up reminders. Run the scheduler with: php artisan schedule:work
Schedule::command('aesss:follow-up-reminders')->dailyAt('09:00');
