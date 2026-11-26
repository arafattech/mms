<?php

use Illuminate\Support\Facades\Schedule;

// Run with `php artisan schedule:work` (development) or a cron line calling `schedule:run` every minute.

// Create the pending dose rows for today and tomorrow (box local time).
Schedule::command('doses:generate')->hourly()->withoutOverlapping();

// Boxes that are offline cannot report "missed", so the server does it.
Schedule::command('doses:sweep')->everyMinute()->withoutOverlapping();
