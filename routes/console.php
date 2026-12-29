<?php

use App\Models\User;
use App\Notifications\PlanEnding;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// One cron entry runs all of this: * * * * * php artisan schedule:run
// Both run as calls, not commands: shared hosting often blocks the extra processes commands need.

Schedule::call(function () {
    // A week before, the day before, and the day after the plan ends.
    User::whereNotNull('plan_ends_on')->get()
        ->filter(fn (User $agency) => in_array($agency->planDaysLeft(), [7, 1, -1], true))
        ->each(fn (User $agency) => $agency->notify(new PlanEnding));
})->name('plan-reminders')->dailyAt('09:00')->timezone('Asia/Kolkata');

// Every email waits in the jobs table until this sends it.
Schedule::call(fn () => Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 50, '--tries' => 3, '--backoff' => 60]))
    ->name('send-queued-jobs')->everyMinute()->withoutOverlapping(10);
