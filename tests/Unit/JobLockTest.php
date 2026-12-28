<?php
namespace Tests\Unit;
use Core\Lib\Queue\JobLock;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for finding out if the worker that reserved a job is still running.
 */
class JobLockTest extends TestCase {
    private JobLock $lock;

    protected function setUp(): void {
        parent::setUp();
        $this->lock = JobLock::create();
        $this->assertNotNull($this->lock->name, 'Unable to create a file in storage/cache/queue');
    }

    protected function tearDown(): void {
        $this->lock->release();
        parent::tearDown();
    }

    /**
     * Creates a file that no process has locked, the same as when a worker is 
     * killed.
     */
    private function interrupted(): array {
        $name = bin2hex(random_bytes(16));
        touch(CHAPPY_BASE_PATH . "/storage/cache/queue/{$name}.lock");
        return ['lock' => $name] + $this->lock->details();
    }

    public function test_job_is_running_while_it_is_locked(): void {
        $this->assertSame(JobLock::RUNNING, JobLock::status($this->lock->details()));
        $this->assertNull(JobLock::claim($this->lock->details()));
    }

    public function test_job_is_interrupted_without_a_worker(): void {
        $reservedBy = $this->interrupted();
        $this->assertSame(JobLock::INTERRUPTED, JobLock::status($reservedBy));

        // Only one worker can start the job again.
        $lock = JobLock::claim($reservedBy);
        $this->assertNotNull($lock);
        $this->assertNull(JobLock::claim($reservedBy));

        $lock->release();
        $this->assertSame(JobLock::UNKNOWN, JobLock::status($reservedBy));
    }

    public function test_jobs_from_other_servers_are_not_claimed(): void {
        $reservedBy = ['server' => 'other:/var/www'] + $this->interrupted();
        $this->assertSame(JobLock::OTHER_SERVER, JobLock::status($reservedBy));
        $this->assertNull(JobLock::claim($reservedBy));

        unlink(CHAPPY_BASE_PATH . "/storage/cache/queue/{$reservedBy['lock']}.lock");
    }

    public function test_status_is_unknown_without_details(): void {
        $this->assertSame(JobLock::UNKNOWN, JobLock::status(null));
        $this->assertSame(JobLock::UNKNOWN, JobLock::status(['lock' => null] + $this->lock->details()));
        $this->assertNull(JobLock::claim(['lock' => '../../../.env'] + $this->lock->details()));
    }
}
