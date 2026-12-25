<?php
namespace Tests\Unit;
use Console\Shell\Scripts;
use Console\Shell\Shell;
use Console\Shell\ShellCall;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;

/**
 * Unit tests for creating and running scripts.
 */
class ScriptsTest extends TestCase {
    private string $category;
    private string $path;

    protected function setUp(): void {
        parent::setUp();
        if(DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped('These tests use POSIX scripts.');
        }
        $this->category = 'test_' . uniqid();
        $this->path = Scripts::SCRIPTS_PATH . $this->category . '/';
    }

    protected function tearDown(): void {
        Shell::restore();
        if(is_dir($this->path)) {
            array_map('unlink', glob($this->path . '*'));
            rmdir($this->path);
        }
        parent::tearDown();
    }

    public function test_new_script_can_be_run(): void {
        $this->assertSame(Command::SUCCESS, Scripts::makeScript('new.sh', $this->category));
        $this->assertStringStartsWith('#!', file_get_contents($this->path . 'new.sh'));
        $this->assertSame(Command::SUCCESS, Scripts::runScript('new.sh', $this->category));
    }

    public function test_existing_script_is_not_replaced(): void {
        Scripts::makeScript('new.sh', $this->category);
        file_put_contents($this->path . 'new.sh', 'original');

        $this->assertSame(Command::FAILURE, Scripts::makeScript('new.sh', $this->category));
        $this->assertSame('original', file_get_contents($this->path . 'new.sh'));
    }

    public function test_exit_code_of_script_is_returned(): void {
        Scripts::makeScript('fail.sh', $this->category);
        file_put_contents($this->path . 'fail.sh', "exit 7\n", FILE_APPEND);
        $this->assertSame(7, Scripts::runScript('fail.sh', $this->category));
    }

    public function test_params_are_passed_without_time_limit(): void {
        Scripts::makeScript('args.sh', $this->category);
        Shell::fake(['*' => '']);
        Scripts::runScript('args.sh', $this->category, ['a b', '-x']);

        Shell::assertRan(fn(ShellCall $call) => $call->timeout === null
            && $call->rawCommand === [$this->path . 'args.sh', 'a b', '-x']);
    }

    public function test_script_that_can_not_be_run_is_reported(): void {
        Scripts::makeScript('locked.sh', $this->category);
        chmod($this->path . 'locked.sh', 0644);
        Shell::fake();

        $this->assertSame(Command::FAILURE, Scripts::runScript('locked.sh', $this->category));
        $this->assertSame(Command::FAILURE, Scripts::runScript('missing.sh', $this->category));
        $this->assertSame(Command::FAILURE, Scripts::runScript('../other.sh', $this->category));
        $this->assertSame(Command::FAILURE, Scripts::runScript('other.sh', '../..'));
        Shell::assertNothingRan();
    }
}
