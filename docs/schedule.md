---
layout: default
title: "Task Scheduler"
nav_order: 21
---

# Task Scheduler
## Table of contents
1. [Overview](#overview)
2. [Setup](#setup)
    * A. [Create the Schedule](#create)
    * B. [Add It to Cron](#cron)
3. [Defining Tasks](#tasks)
4. [When Tasks Run](#frequency)
5. [Options](#options)
6. [Checking the Schedule](#checking)
7. [Good to Know](#notes)

<br>

## 1. Overview <a id="overview"></a>
The scheduler runs console commands, scripts, and queue jobs at the times you choose.  You define every task in your project, and only need to add one line to cron.

<br>

## 2. Setup <a id="setup"></a>
### A. Create the Schedule <a id="create"></a>
```bash
php console make:schedule
```

This creates `app/Console/ScheduledTasks.php`.  Add your tasks to its `define` function:
```php
public static function define(Schedule $schedule): void {
    $schedule->command('db:backup --keep=7')->dailyAt('03:30');
    $schedule->script('cleanup')->weekly()->withoutOverlapping();
    $schedule->job(SendReports::class)->cron('0 8 * * 1');
}
```

<br>

### B. Add It to Cron <a id="cron"></a>
Cron must run the schedule every minute.  Use the same user as your web server or queue worker so that files have the right owner.  On Ubuntu, this is `www-data`:
```bash
sudo crontab -u www-data -e
```

Add this line with the path to your project:
```
* * * * * cd /var/www/my-app && php console schedule:run >> /dev/null 2>&1
```

That user must be able to write to `storage/cache/schedule` and `storage/logs`:
```bash
mkdir -p storage/cache/schedule
sudo chown www-data:www-data storage/cache/schedule
```

<br>

## 3. Defining Tasks <a id="tasks"></a>

| Function | Description |
|----------|-------------|
| `command('db:backup --keep=7')` | Runs a console command.  Enter it as you would after `php console`. |
| `script('cleanup', 'server', ['--all'])` | Runs a script from `app/Scripts`.  The category and parameters are optional. |
| `job(SendReports::class, ['id' => 1], 'reports')` | Adds a job to the queue.  The data and name of the queue are optional.  A queue worker must be running. |

Commands can't ask questions when they are scheduled, so set every option they need.

<br>

## 4. When Tasks Run <a id="frequency"></a>
Every task needs one of these.  Times use 24 hour format and the `TIME_ZONE` setting.

| Function | When it runs |
|----------|--------------|
| `everyMinute()` | Every minute |
| `everyMinutes(15)` | Every 15 minutes |
| `hourly()` or `hourly(30)` | Every hour, or at 30 minutes past |
| `daily()` | Every day at midnight |
| `dailyAt('17:30')` | Every day at 5:30 PM |
| `weekly()` or `weekly(1, '08:00')` | Sunday at midnight, or Monday at 8:00 AM.  Sunday is 0. |
| `monthly()` or `monthly(15, '08:00')` | The first day at midnight, or the 15th at 8:00 AM |
| `cron('0 8 * * 1-5')` | Any schedule in cron format |

> ⚠️ **Daylight saving time:** Avoid times from 1:00 to 1:59 AM if your time zone changes at 2:00 AM.  They happen twice when clocks go back, so the task runs twice.

<br>

## 5. Options <a id="options"></a>

| Function | Description |
|----------|-------------|
| `withoutOverlapping()` | Skips the task if an earlier one has not finished.  For jobs, this checks if the same job is waiting or running, and requires the `database` queue driver. |
| `timeout(600)` | Stops the task after this many seconds.  The default is one hour. |
| `forever()` | Removes the time limit. |

- When a task reaches its time limit, everything it started is also stopped.
- `timeout()` and `forever()` have no effect on jobs, since the queue worker runs them.

<br>

## 6. Checking the Schedule <a id="checking"></a>
List your tasks, when they run next, and the last result:
```bash
php console schedule:list
```

It displays a warning if cron has not run the schedule in the last two minutes.

To test a task without waiting, use its number from the list:
```bash
sudo -u www-data php console schedule:run --task=1
```

Results and the output of tasks that fail are saved in `storage/logs/cli.log`.

<br>

## 7. Good to Know <a id="notes"></a>
- Tasks that are due at the same time run at the same time, so a slow one does not delay the others.
- If the server is off when a task is due, the task is skipped until its next time.
- If more than one server uses the same project, add the schedule to cron on only one of them.  Otherwise, each server runs every task.
- An error in `ScheduledTasks.php` prevents all tasks from running, so run `schedule:list` after you change it.
