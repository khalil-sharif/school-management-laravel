<?php

use App\Jobs\SendFeeReminders;
use Illuminate\Support\Facades\Schedule;

// Daily fee reminder sweep (upcoming + overdue).
Schedule::job(new SendFeeReminders)->dailyAt('07:00');
