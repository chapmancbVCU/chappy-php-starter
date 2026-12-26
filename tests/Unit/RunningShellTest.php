<?php
namespace Tests\Unit;
use Console\Shell\Shell;
use Console\Shell\ShellCall;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for commands started with Shell::start.
 */
class RunningShellTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if(DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped('These tests use POSIX commands.');
        }
    }

    protected function tearDown(): void {
        Shell::restore();
        parent::tearDown();
    }

    public function test_command_runs_in_background(): void {
        $process = Shell::quiet()->start(['sh', '-c', 'echo one; sleep 0.3; echo two']);
        $this->assertTrue($process->running());
        $this->assertGreaterThan(0, $process->pid());

        $result = $process->wait();
        $this->assertTrue($result->successful());
        $this->assertSame("one\ntwo\n", $result->output());
        $this->assertGreaterThanOrEqual(0.3, $result->duration());
        $this->assertFalse($process->running());
        $this->assertNull($process->pid());
        $this->assertSame($result, $process->wait());
    }

    public function test_latest_output_is_only_returned_once(): void {
        $process = Shell::quiet()->start(['sh', '-c', 'echo out; echo err >&2']);
        $process->wait();

        $this->assertSame("out\n", $process->latestOutput());
        $this->assertSame('', $process->latestOutput());
        $this->assertSame("err\n", $process->latestErrorOutput());
        $this->assertSame("out\n", $process->output());
    }

    public function test_stop_ends_command(): void {
        $process = Shell::quiet()->start(['sleep', '10']);
        $result = $process->stop();

        $this->assertTrue($result->stopped());
        $this->assertTrue($result->failed());
        $this->assertFalse($result->timedOut());
        $this->assertSame('Command was stopped', $result->failureMessage());
        $this->assertLessThan(5, $result->duration());
        $this->assertFalse($process->running());
    }

    public function test_stop_does_not_change_result_of_finished_command(): void {
        $process = Shell::quiet()->start(['true']);
        $process->wait();
        $this->assertTrue($process->stop()->successful());
        $this->assertFalse($process->stop()->stopped());
    }

    public function test_timeouts_are_enforced_while_checking(): void {
        $process = Shell::timeout(0.3)->quiet()->start(['sleep', '10']);
        while($process->running()) usleep(20000);
        $this->assertTrue($process->wait()->timedOut());

        $process = Shell::forever()->idleTimeout(0.3)->quiet()->start(['sleep', '10']);
        while($process->running()) usleep(20000);
        $this->assertStringContainsString('without output', $process->wait()->failureMessage());
    }

    public function test_command_is_stopped_when_discarded(): void {
        $file = sys_get_temp_dir() . '/chappy_running_' . uniqid();
        $process = Shell::quiet()->start(['sh', '-c', 'sleep 0.4; touch "$1"', 'sh', $file]);
        unset($process);

        usleep(700000);
        $this->assertFileDoesNotExist($file);
    }

    public function test_interactive_can_not_be_used_with_idle_timeout(): void {
        $this->expectException(LogicException::class);
        Shell::interactive()->idleTimeout(5)->quiet()->start(['true']);
    }

    public function test_fake_runs_for_number_of_checks(): void {
        Shell::fake(['ffmpeg *' => Shell::response('done', runningChecks: 2)]);
        $process = Shell::quiet()->start(['ffmpeg', '-i', 'a.mp4']);

        $checks = 0;
        while($process->running()) $checks++;

        $this->assertSame(2, $checks);
        $this->assertNull($process->pid());
        $this->assertSame('done', $process->latestOutput());
        $this->assertSame('', $process->latestOutput());
        $this->assertTrue($process->wait()->successful());
        Shell::assertRan(fn(ShellCall $call) => $call->started && $call->matches('ffmpeg *'));
    }

    public function test_fake_can_be_stopped_or_time_out(): void {
        Shell::fake([
            'stop' => Shell::response(runningChecks: 5),
            'slow' => Shell::response(timedOut: true, runningChecks: 1)
        ]);

        $this->assertTrue(Shell::quiet()->start('stop')->stop()->stopped());

        $process = Shell::quiet()->start('slow');
        $this->assertTrue($process->running());
        $this->assertFalse($process->running());
        $this->assertTrue($process->wait()->timedOut());
    }

    public function test_wait_until_output_appears(): void {
        $process = Shell::quiet()->start(['sh', '-c', 'echo starting; sleep 0.3; echo Listening >&2; sleep 10']);

        $this->assertTrue($process->waitUntil('/listening/i', 5));
        $this->assertTrue($process->running());
        $this->assertSame("starting\n", $process->latestOutput());
        $process->stop();
    }

    public function test_wait_until_accepts_closure(): void {
        $process = Shell::quiet()->start(['sh', '-c', 'echo one; sleep 0.2; echo two; sleep 10']);
        $this->assertTrue($process->waitUntil(fn($shell) => substr_count($shell->output(), "\n") === 2, 5));
        $process->stop();
    }

    public function test_wait_until_time_limit_leaves_command_running(): void {
        $process = Shell::quiet()->start(['sleep', '10']);
        $this->assertFalse($process->waitUntil('/ready/', 0.3));
        $this->assertTrue($process->running());
        $process->stop();
    }

    public function test_wait_until_command_finishes_first(): void {
        $this->assertFalse(Shell::quiet()->start(['sh', '-c', 'echo failed; exit 1'])->waitUntil('/ready/', 5));
        $this->assertTrue(Shell::quiet()->start(['echo', 'ready'])->waitUntil('/ready/', 5));
        $this->assertFalse(Shell::quiet()->timeout(0.3)->start(['sleep', '10'])->waitUntil('/ready/'));
    }

    public function test_wait_until_works_with_fake(): void {
        Shell::fake(['serve' => Shell::response('ready', runningChecks: 3)]);
        $process = Shell::quiet()->start(['serve']);
        $this->assertTrue($process->waitUntil('/ready/'));
        $this->assertTrue($process->running());
    }
}
