<?php
namespace Tests\Unit;
use Core\Lib\Queue\Jobs\QueuedListenerJob;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Unit tests for the QueuedListenerJob class.
 */
class QueuedListenerJobTest extends TestCase {
    public function test_backoff_option_is_used(): void {
        $job = QueuedListenerJob::from('Listener', new stdClass(), ['backoff' => [5, 10], 'max_attempts' => 2]);

        $this->assertSame([5, 10], $job->backoff());
        $this->assertSame([5, 10], $job->toPayload()['data']['backoff']);
    }

    public function test_backoff_defaults_to_zero(): void {
        $job = QueuedListenerJob::from('Listener', new stdClass(), ['max_attempts' => 2]);
        $this->assertSame(0, $job->backoff());
    }
}
