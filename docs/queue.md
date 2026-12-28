---
layout: default
title: "Queue / Job Dispatcher"
nav_order: 20
---

# Queue / Job Dispatching
## Table of contents
1. [Overview](#overview)
2. [Features](#features)
3. [Real-World Example: Queued Welcome Email](#example)
4. [Creating a Job Class](#job-class)
5. [Configuration](#configuration)
6. [Starting the Worker](#worker)
7. [Job Lifecycle](#lifecycle)
8. [Failed Jobs](#failed-jobs)
9. [Interrupted Jobs](#interrupted)
10. [Queue Table Migration](#migration)
11. [Bonus: Dispatch Helper (Optional)](#bonus)

<br>

## 1. Overview <a id="overview"></a>
Chappy.php includes a robust queue system that supports asynchronous job processing using either a database or Redis backend.

Use queues to defer time-consuming work like emails, notifications, and data processing — improving user experience and application responsiveness.

<br>

## 2. Features <a id="features"></a>

- Queueable jobs with delay and retry support
- Database or Redis drivers
- Max attempt limits and backoff strategies
- Job scaffolding via CLI
- Graceful shutdown handling
- Jobs start again if the worker is killed or the server loses power
- Fully integrated CLI worker (`queue:worker`)

<br>

## 3. Real-World Example: Queued Welcome Email <a id="example"></a>
You can enqueue a job inside a service layer like this:
```php
use App\Jobs\SendWelcomeEmail;
use Core\Lib\Queue\QueueManager;

class UserService {
    public static function queueWelcomeMailer(int $user_id): void {
        $queue = new QueueManager();
        $job = new SendWelcomeEmail(['user_id' => $user_id], 0); // delay 0s
        $queue->push($job->toPayload(), 'default');
    }
}
```

This is invoked inside the `registerAction()` method after user creation:
```php
public function registerAction(): void {
    $user = new Users();
    if ($this->request->isPost()) {
        $this->request->csrfCheck();

        ...

        $user->save();

        if ($user->validationPassed()) {
            UserService::queueWelcomeMailer((int)$user->id);
            if ($uploads) {
                ProfileImages::uploadProfileImage($user->id, $uploads);
            }
            redirect('auth.login');
        }
    }

    $this->view->user = $user;
    $this->view->displayErrors = $user->getErrorMessages();
    $this->view->render('auth.register');
}
```

<br>

## 4. Creating a Job Class <a id="job-class"></a>
Generate a job using:
```bash
php console make:job SendWelcomeEmail
```

Edit `app/Jobs/SendWelcomeEmail.php` `handle` function:
```php
class SendWelcomeEmail implements QueueableJobInterface {
    protected array $data;
    protected int $delayInSeconds;
    protected int $maxAttempts;

    public function __construct(array $data, int $delayInSeconds = 0, int $maxAttempts = 3) {
        $this->data = $data;
        $this->delayInSeconds = $delayInSeconds;
        $this->maxAttempts = $maxAttempts;
    }

    public function handle(): void {
        $user = Users::findById($this->data['user_id']);
        console_info("Sending welcome email to {$user->username} at {$user->email}");
        WelcomeMailer::sendTo($user);
    }

    public function backoff(): int|array {
        return [10, 30, 60]; // Retry intervals in seconds
    }

    public function delay(): int {
        return $this->delayInSeconds;
    }

    public function maxAttempts(): int {
        return $this->maxAttempts;
    }

    public function toPayload(): array {
        return [
            'job' => static::class,
            'data' => $this->data,
            'available_at' => DateTime::nowPlusSeconds($this->delay()),
            'max_attempts' => $this->maxAttempts()
        ];
    }
}
```

<br>

## 5. Configuration <a id="configuration"></a>
Edit your queue configuration in the `.env` file:
```rust
QUEUE_DRIVER='database'     # or 'redis'
MAX_ATTEMPTS=3
MAX_INTERRUPTIONS=3          # Times a job is started again after its worker is killed
REDIS_HOST='127.0.0.1'
REDIS_PORT='6379'
```

<br>

## 6. Starting the Worker <a id="worker"></a>
Start a worker process to handle jobs:
```bash
php console queue:worker
```

Optional arguments:

| Flag             | Description                 |
| ---------------- | --------------------------- |
| `--once`         | Run only one job then exit  |
| `--max=100`      | Run up to 100 iterations    |
| `--queue=emails` | Run only jobs in this queue |

Example:
```bash
php console queue:worker --queue=default --max=50
```

<br>

## 7. Job Lifecycle <a id="lifecycle"></a>
* A. Job is enqueued using `push()` or `dispatch()`
* B. Worker pops and reserves the next eligible job
* C. Calls `handle()` on the job instance
* D. If success → deletes the job
* E. If failure → retries with backoff, up to `maxAttempts`

<br>

## 8. Failed Jobs <a id="failed-jobs"></a>
If a job fails:
- It is retried based on `backoff()` and `maxAttempts()`
- After final failure, it’s marked with `failed_at`
- You can inspect job state in the `queue` table

Any exception thrown by `handle()` counts as a failure.  The worker logs the message and continues with the next job.

If you stop a worker with `Ctrl+C` or `SIGTERM`, the unfinished job is returned to the queue and starts over when a worker is available.

> ⚠️ **Note:** Retries require the `database` driver.  Failed jobs are not retried when using Redis.

<br>

## 9. Interrupted Jobs <a id="interrupted"></a>
A job is interrupted when its worker is killed, runs out of memory, or the server loses power.  Workers look for these jobs when they start and every 30 seconds while they wait for work, and make them available again.

- The job starts over from the beginning, so `handle()` must be able to run more than once.  For example, delete files from an earlier attempt first.
- This does not count as an attempt since the job did not fail.  A job that is interrupted more than `MAX_INTERRUPTIONS` times is marked as failed, because it may be the reason that the worker stops.
- A long job is never started twice.  The worker locks a file in `storage/cache/queue` while a job runs, and the operating system removes the lock when the worker stops.
- If the job started other processes, it does not start again until they have also stopped.

The user that runs the worker must be able to write to `storage/cache/queue`.  If the worker displays "Unable to create a file", fix the permissions.  This example is for a worker that runs as `www-data`:
```bash
mkdir -p storage/cache/queue
sudo chown www-data:www-data storage/cache/queue
```

### A. Checking Jobs
List jobs that were started and have not finished:
```bash
php console queue:reserved
```

| Status | Meaning |
|--------|---------|
| `running` | A worker is running the job. |
| `interrupted` | The worker stopped.  The job starts again when a worker is available. |
| `other server` | The job was started by a different server or copy of the project.  Only workers there can start it again. |
| `unknown` | There is no lock, such as for a job from version 4.7.0 or earlier. |

### B. Releasing a Job
You only need this for jobs with a status of `other server` or `unknown`.  Make sure that the job has stopped, and then use its ID:
```bash
php console queue:release 15 --force
```

> ⚠️ **Note:** This feature requires the `database` driver.  With Redis, a job is lost if the worker is killed.

<br>

## 10. Queue Table Migration <a id="migration"></a>
To generate the queue table migration:
```bash
php console queue:migration
```

Columns include:
- `queue` – queue name
- `payload` – job data
- `attempts`, `available_at`, `reserved_at`, `failed_at`
- `exception` – captured error message
- Laravel-style timestamps

<br>

## 11. Bonus: Dispatch Helper (Optional) <a id="bonus"></a>
While you can use `push()` like this:
```php
$queue->push('emails', $job->toPayload());
```

You can also dispatch raw class + data:
```php
$queue->dispatch(SendWelcomeEmail::class, ['user_id' => 1], 'emails');
```
