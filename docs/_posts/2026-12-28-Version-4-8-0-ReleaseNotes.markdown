---
layout: post
title:  "Version 4.8.0 Release Notes!"
date:   2026-12-28 15:00:00 -0500
categories: release
---
---

🎉 **Version 4.8.0 of the Chappy PHP Framework is here!**

This release adds a task scheduler, and queue jobs now start again when a worker is killed or the server loses power.

---

## ✨ New Features

### Task scheduler
Run commands, scripts, and queue jobs on a schedule with one line in cron:
```php
$schedule->command('db:backup --keep=7')->dailyAt('03:30');
$schedule->script('cleanup')->weekly()->withoutOverlapping();
$schedule->job(SendReports::class)->cron('0 8 * * 1');
```

- `make:schedule` creates the class where you define tasks.
- `schedule:run` runs the tasks that are due.  Use `--task` to run one now.
- `schedule:list` displays when each task runs next and its last result.
- Tasks have a time limit, and can be skipped while an earlier one is running.

See the [Task Scheduler guide](https://chapmancbvcu.github.io/chappy-php-starter/schedule) to set it up.

### Interrupted queue jobs
- Workers find jobs that were interrupted and make them available again.  Previously, these jobs never ran again.
- `queue:reserved` lists jobs that were started and have not finished.
- `queue:release` makes a job available again.
- `MAX_INTERRUPTIONS` sets how many times a job starts again before it is marked as failed.  The default is 3.

---

## 🐛 Fixed
- Queue workers that use SQLite no longer stop with "database is locked" when several run at the same time.
- The `json()` and `routeJson()` functions in feature tests send their data to the controller.  Previously, the data was lost and the test run ended early.
- Feature tests no longer report a warning about `REQUEST_URI` or a deprecation in PHP 8.5.

---

## ⬆️ Updating
```bash
composer update chappy-php/chappy-php-framework -W
```

- This installs `dragonmantank/cron-expression`.  No migrations are needed.
- **Queue workers must be able to write to `storage/cache/queue`.**  This example is for a worker that runs as `www-data`:
  ```bash
  mkdir -p storage/cache/queue
  sudo chown www-data:www-data storage/cache/queue
  ```
- Restart your queue workers.
- Jobs that were already stuck have a status of `unknown` in `queue:reserved`.  Make sure they are not running, and then use `php console queue:release <id> --force`.
- Jobs may start over after an interruption, so make sure `handle()` can run more than once.  See [Interrupted Jobs](https://chapmancbvcu.github.io/chappy-php-starter/queue#interrupted).

---

<br>

## 📘 Documentation

Everything is documented in the user guide:  
👉 [https://chapmancbvcu.github.io/chappy-php-starter/](https://chapmancbvcu.github.io/chappy-php-starter/)

<br>

---

Thank you to everyone testing, building, and exploring Chappy v4!
