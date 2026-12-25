<?php
namespace Tests\Unit;
use Console\ConsoleLogger;
use Console\Shell\Shell;
use Console\Shell\ShellException;
use Console\Shell\ShellProcess;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Process\Exception\RuntimeException;

/**
 * Unit tests for the Console\Shell namespace.
 */
class ShellTest extends TestCase {
    private ?string $loggingLevel = null;

    protected function setUp(): void {
        parent::setUp();

        // Command logging is filtered out if level is above info.
        $this->loggingLevel = $_ENV['LOGGING'] ?? null;
        $_ENV['LOGGING'] = 'info';

        if(DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped('These tests use POSIX commands.');
        }
    }

    protected function tearDown(): void {
        if($this->loggingLevel === null) {
            unset($_ENV['LOGGING']);
        } else {
            $_ENV['LOGGING'] = $this->loggingLevel;
        }
        parent::tearDown();
    }

    public function test_array_arguments_are_escaped_when_using_custom_shell(): void {
        $args = ['hello world', '; echo INJECTED', "it's", '$HOME', '`id`', '*', ''];
        $result = Shell::shell(['sh', '-c'])->run(['printf', '[%s]', ...$args], null, false);

        $this->assertTrue($result->successful());
        $this->assertSame('[' . implode('][', $args) . ']', $result->output());
    }

    public function test_string_command_is_passed_to_custom_shell_unchanged(): void {
        $result = Shell::shell(['/bin/sh', '-c'])->run('echo one && echo two', null, false);
        $this->assertSame("one\ntwo\n", $result->output());
    }

    public function test_array_command_is_rejected_for_shell_we_cannot_escape_for(): void {
        $this->expectException(InvalidArgumentException::class);
        Shell::shell(['powershell', '-NoProfile', '-Command'])->run(['echo', 'hi'], null, false);
    }

    public function test_env_values_and_redacted_values_are_not_logged(): void {
        $buffer = new BufferedOutput();
        ConsoleLogger::setOutput($buffer);

        // Quote and slash would be changed by json_encode.
        $secret = 'pa"ss/word';
        $result = Shell::env(['DB_PASSWORD' => 'hunter2'])
            ->redact($secret)
            ->run(['sh', '-c', 'echo "$DB_PASSWORD $1"', 'sh', $secret]);
        $log = $buffer->fetch();

        $this->assertSame("hunter2 {$secret}\n", $result->output());
        $this->assertStringContainsString('DB_PASSWORD', $log);
        $this->assertStringNotContainsString('hunter2', $log);
        $this->assertStringNotContainsString('ss/word', $log);
        $this->assertStringContainsString(ShellProcess::MASK, $log);
    }

    public function test_longer_redacted_value_is_fully_masked(): void {
        $result = Shell::redact('abc', 'abcdef')->run(['echo', 'abcdef'], null, false);
        $this->assertStringNotContainsString('def', $result->command());
    }

    public function test_failure_message_includes_reason_stdout_and_stderr(): void {
        $result = Shell::run('echo details; echo problem >&2; exit 42', null, false);

        $this->assertTrue($result->failed());
        $this->assertSame(42, $result->exitCode());
        $this->assertSame("Command failed with exit code 42\ndetails\nproblem", $result->failureMessage());
    }

    public function test_timeout_returns_failed_result_with_partial_output(): void {
        $result = Shell::timeout(0.5)->run('echo partial; exec sleep 5', null, false);

        $this->assertTrue($result->failed());
        $this->assertTrue($result->timedOut());
        $this->assertSame("partial\n", $result->output());
        $this->assertStringContainsString('timed out', $result->failureMessage());
        $this->assertSame(Command::FAILURE, ShellProcess::status($result));
    }

    public function test_signal_returns_failed_result(): void {
        $result = Shell::run('kill -9 $$', null, false);

        $this->assertTrue($result->failed());
        $this->assertFalse($result->timedOut());
        $this->assertStringContainsString('signal 9', $result->failureMessage());
    }

    public function test_invalid_path_still_throws(): void {
        $this->expectException(RuntimeException::class);
        Shell::path('/does/not/exist')->run(['ls'], null, false);
    }

    public function test_throw_returns_result_when_successful(): void {
        $result = Shell::run(['true'], null, false);

        $this->assertSame($result, $result->throw());
        $this->assertSame($result, $result->throwIf(true));
    }

    public function test_throw_masks_message_and_provides_result(): void {
        $result = Shell::redact('s3cret')->run('echo s3cret >&2; exit 3', null, false);

        try {
            $result->throw();
            $this->fail('ShellException was not thrown.');
        } catch(ShellException $e) {
            $this->assertSame($result, $e->result);
            $this->assertSame(3, $e->getCode());
            $this->assertStringNotContainsString('s3cret', $e->getMessage());
        }
    }

    public function test_throw_if_only_throws_when_condition_is_true(): void {
        $result = Shell::run('exit 1', null, false);
        $this->assertSame($result, $result->throwIf(false));
        $this->assertSame($result, $result->throwIf(fn($r) => $r->exitCode() === 2));

        $this->expectException(ShellException::class);
        $result->throwIf(fn($r) => $r->exitCode() === 1);
    }

    public function test_dotenv_values_are_not_passed_to_command(): void {
        // Dotenv only sets $_ENV, it does not use putenv.
        $_ENV['CHAPPY_SHELL_TEST'] = 'from dotenv';
        try {
            $command = 'echo "[$CHAPPY_SHELL_TEST]"';
            $this->assertSame("[]\n", Shell::run($command, null, false)->output());

            $result = Shell::env(['CHAPPY_SHELL_TEST' => 'explicit'])->run($command, null, false);
            $this->assertSame("[explicit]\n", $result->output());
        } finally {
            unset($_ENV['CHAPPY_SHELL_TEST']);
        }
    }

    public function test_system_variables_are_passed_to_command(): void {
        $result = Shell::run('echo "$PATH"', null, false);
        $this->assertSame(getenv('PATH') . "\n", $result->output());
    }

    public function test_quiet_does_not_log_command(): void {
        $buffer = new BufferedOutput();
        ConsoleLogger::setOutput($buffer);
        Shell::quiet()->run(['true']);
        $this->assertSame('', $buffer->fetch());
    }

    public function test_idle_timeout_stops_silent_command(): void {
        $result = Shell::forever()->idleTimeout(0.5)->quiet()->run('echo start; exec sleep 5');

        $this->assertTrue($result->timedOut());
        $this->assertStringContainsString('without output', $result->failureMessage());
        $this->assertLessThan(4, $result->duration());
    }

    public function test_status_and_duration(): void {
        $result = Shell::quiet()->run(['sleep', '0.2']);
        $this->assertSame(Command::SUCCESS, $result->status());
        $this->assertGreaterThanOrEqual(0.2, $result->duration());
        $this->assertSame(Command::FAILURE, Shell::quiet()->run('exit 9')->status());
    }

    public function test_interactive_reports_exit_code_without_capturing_output(): void {
        $result = Shell::interactive()->quiet()->run('echo "interactive output"; exit 4');
        $this->assertSame(4, $result->exitCode());
        $this->assertSame('', $result->output());
    }

    public function test_interactive_can_not_be_used_with_idle_timeout(): void {
        $this->expectException(LogicException::class);
        Shell::interactive()->idleTimeout(5)->quiet()->run(['true']);
    }

    public function test_interactive_can_not_be_used_with_output_callback(): void {
        $this->expectException(LogicException::class);
        Shell::interactive()->quiet()->run(['true'], fn() => null);
    }

    public function test_failure_message_only_includes_end_of_long_output(): void {
        $result = Shell::quiet()->run('i=1; while [ $i -le 50 ]; do echo "line $i"; i=$((i+1)); done; exit 1');
        $message = $result->failureMessage();

        $this->assertStringContainsString("... 30 earlier line(s) not shown\nline 31\n", $message);
        $this->assertStringEndsWith('line 50', $message);
        $this->assertStringNotContainsString("line 30\n", $message);

        $this->assertStringContainsString("line 1\nline 2\n", $result->failureMessage(null));
        $this->assertStringContainsString("line 1\n", $result->output());
    }

    public function test_failure_message_only_includes_last_progress_update(): void {
        $result = Shell::quiet()->run('printf "start\r\n10%%\r50%%\r90%%\nfailed\n" >&2; exit 1');
        $this->assertSame("Command failed with exit code 1\nstart\n90%\nfailed", $result->failureMessage());
    }

    public function test_set_flags(): void {
        $this->assertSame(['ls', '-l'], Shell::setFlags(['ls'], 'l'));
        $this->assertSame(['ls', '--all'], Shell::setFlags(['ls'], 'all'));
        $this->assertSame(['ls', '-la'], Shell::setFlags(['ls'], '-la'));
        $this->assertSame(['ls'], Shell::setFlags(['ls'], ''));
        $this->assertSame(['ls', '--all', '-l'], Shell::setFlags(Shell::setFlags(['ls'], 'all'), 'l'));
    }
}
