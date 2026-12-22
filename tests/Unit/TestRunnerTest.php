<?php
namespace Tests\Unit;
use Console\Helpers\Testing\TestRunner;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

/**
 * Unit tests for statuses reported by the TestRunner class.
 */
class TestRunnerTest extends TestCase {
    private string $path;
    private TestRunner $runner;

    protected function setUp(): void {
        parent::setUp();
        if(DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped('These tests use POSIX commands.');
        }

        $this->path = sys_get_temp_dir() . '/chappy_runner_' . uniqid() . '/';
        mkdir($this->path);
        file_put_contents($this->path . 'pass.sh', 'exit 0');
        file_put_contents($this->path . 'fail.sh', 'exit 1');

        // Runs shell scripts in place of a real testing framework.
        $this->runner = new class(new ArrayInput([]), new NullOutput()) extends TestRunner {
            public const TEST_COMMAND = 'sh';
        };
    }

    protected function tearDown(): void {
        array_map('unlink', glob($this->path . '*'));
        rmdir($this->path);
        parent::tearDown();
    }

    public function test_run_test_reports_result(): void {
        $this->assertSame(Command::SUCCESS, $this->runner->runTest($this->path . 'pass.sh'));
        $this->assertSame(Command::FAILURE, $this->runner->runTest($this->path . 'fail.sh'));
    }

    public function test_suite_fails_when_any_file_fails(): void {
        $pass = $this->path . 'pass.sh';
        $fail = $this->path . 'fail.sh';
        $this->assertSame(Command::SUCCESS, $this->runner->testSuite([$pass, $pass]));
        $this->assertSame(Command::FAILURE, $this->runner->testSuite([$fail, $pass]));
        $this->assertSame(Command::SUCCESS, $this->runner->testSuite([]));
    }

    public function test_single_file_status(): void {
        $this->assertSame(Command::SUCCESS, $this->runner->singleFileWithinSuite('pass', $this->path, '.sh'));
        $this->assertSame(Command::FAILURE, $this->runner->singleFileWithinSuite('fail', $this->path, '.sh'));
        $this->assertSame(Command::INVALID, $this->runner->singleFileWithinSuite('missing', $this->path, '.sh'));
    }

    public function test_suite_statuses_are_combined(): void {
        $this->assertTrue(TestRunner::testSuiteStatus([Command::SUCCESS, Command::INVALID]));
        $this->assertFalse(TestRunner::testSuiteStatus([Command::SUCCESS, Command::FAILURE]));
        $this->assertFalse(TestRunner::testSuiteStatus([Command::INVALID]));
        $this->assertFalse(TestRunner::testSuiteStatus([]));
    }
}
