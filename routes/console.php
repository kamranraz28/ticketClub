<?php

use Illuminate\Support\Facades\Schedule;

// Reservations that never reached the payment gateway are removed on a short
// cycle so seats do not stay blocked by abandoned checkouts.
Schedule::command('tickets:prune-abandoned')->everyFiveMinutes();

// Ticket mail runs on the queue; where no supervisor/Horizon is available
// this drains it every minute so nothing waits longer than ~60s.
Schedule::command('queue:work --stop-when-empty --max-time=50 --sleep=3 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();