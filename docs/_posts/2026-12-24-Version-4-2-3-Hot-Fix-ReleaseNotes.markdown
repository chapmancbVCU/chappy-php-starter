---
layout: post
title:  "Version 4.2.3 Hot Fix!"
date:   2026-12-24 19:00:00 -0500
categories: hotfix
---
---

**Hotfix 4.2.3**

If you use queues, we recommend that you upgrade.  Failed jobs were not being retried.

---

### What to do
1. Update the framework:
```bash
composer update chappy-php/chappy-php-framework
```
2. Restart your queue workers so they use the new version.
3. Check your `queue` table for jobs that are stuck.  These have a value for `reserved_at` but not `failed_at`.  To run them again, stop your workers and set `reserved_at` to `NULL`.

### Fixed
- Resolved issue where failed jobs were never retried when using the `database` driver.
- Resolved issue where the queue worker stopped when a job threw an exception other than `FrameworkException`.
- Jobs are marked as failed right after their last attempt.
- Resolved issue where new jobs were delayed when the PHP timezone is behind UTC.
- Resolved issue where the `backoff` setting for queued event listeners was ignored, and caused PHP to run out of memory when a listener failed.

### Improved
- When a worker is stopped with `Ctrl+C` or `SIGTERM`, the unfinished job is returned to the queue.
- `ShellResult::failureMessage()` and `ShellException` messages only include the last 20 lines from both STDOUT and STDERR.  Use `output()` and `errorOutput()` for the complete text.

### Known Limitations
- Failed jobs are not retried when using the `redis` driver.
- A job stays reserved if its worker is killed with `SIGKILL` or the server loses power.

### Documentation
- Updated queue documentation with details about failed jobs and stopping a worker.

---

Thank you to everyone testing, building, and exploring Chappy v4!
