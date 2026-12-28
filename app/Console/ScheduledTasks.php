<?php
namespace App\Console;

use Console\Schedule\Schedule;

/**
 * Defines the tasks that run on a schedule.
 */
class ScheduledTasks {
    /**
     * Adds tasks to the schedule.
     *
     * @param Schedule $schedule The schedule.
     * @return void
     */
    public static function define(Schedule $schedule): void {
        $schedule->command('db:backup --keep=7')->dailyAt('03:30');
        $schedule->script('cleanup')->weekly()->withoutOverlapping();
    }
}