<?php

use Illuminate\Support\Facades\Schedule;

// Often while the customer is still there, then rarely: most unfinished payments are abandoned.
Schedule::command('payments:check')->everyFiveMinutes()->withoutOverlapping(30);
Schedule::command('payments:check --hours=72')->twiceDaily(3, 15)->withoutOverlapping(120);
