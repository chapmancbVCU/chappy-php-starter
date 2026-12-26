<?php
namespace Tests\Unit;
use Console\Shell\Shell;
use Console\Shell\ShellCall;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\ExecutableFinder;

/**
 * Unit tests for answering prompts with Shell::expect.
 */
class ShellExpectTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if((new ExecutableFinder())->find('setsid') === null) {
            $this->markTestSkipped('The expect function requires setsid.');
        }
    }

    protected function tearDown(): void {
        Shell::restore();
        parent::tearDown();
    }

    public function test_prompts_are_answered(): void {
        $result = Shell::quiet()->timeout(10)
            ->expect('/Overwrite.*\[y\/N\]/', 'y')
            ->expect('/Name:/', "it's \$HOME")
            ->run(['sh', '-c', 'printf "Name: "; read -r n; printf "Overwrite? [y/N] "; read -r o; echo "$n,$o"']);

        $this->assertTrue($result->successful(), $result->failureMessage());
        $this->assertSame("Name: Overwrite? [y/N] it's \$HOME,y\n", $result->output());
        $this->assertNull($result->unansweredPrompt());
    }

    public function test_string_command_and_prompt_on_stderr(): void {
        $result = Shell::quiet()->timeout(10)
            ->expect('/Name:/', 'demo')
            ->run('printf "Name: " >&2; read -r n; echo "$n"');

        $this->assertSame("demo\n", $result->output());
        $this->assertSame('Name: ', $result->errorOutput());
    }

    public function test_arguments_and_exit_code_are_kept(): void {
        $result = Shell::quiet()->timeout(10)
            ->expect('/never/', '')
            ->run(['sh', '-c', 'printf "%s|" "$@"; exit 7', 'sh', 'two words', '', '$HOME', "it's"]);

        $this->assertSame("two words||\$HOME|it's|", $result->output());
        $this->assertSame(7, $result->exitCode());
        $this->assertTrue($result->failed());
    }

    public function test_password_read_from_terminal_is_masked(): void {
        $command = 'printf "Password: " > /dev/tty; read -r p < /dev/tty; echo "got $p"; exit 1';
        $result = Shell::quiet()->timeout(10)
            ->expect('/Password:/', 'hunter22', secret: true)
            ->run(['sh', '-c', $command]);

        $this->assertSame("Password: got hunter22\n", $result->output());
        $this->assertStringContainsString('got ********', $result->failureMessage());
        $this->assertStringNotContainsString('hunter22', $result->failureMessage());
    }

    public function test_answer_is_not_echoed(): void {
        $result = Shell::quiet()->timeout(10)
            ->expect('/Token:/', 'hunter22')
            ->run(['sh', '-c', 'printf "Token: "; read -r t; echo done']);

        $this->assertSame("Token: done\n", $result->output());
    }

    public function test_rejected_answer_is_not_sent_again(): void {
        $command = 'n=0; while true; do printf "Password: "; read -r p; n=$((n+1)); echo "wrong $n"; done';
        $result = Shell::quiet()->timeout(1)->expect('/Password:/', 'bad')->run(['sh', '-c', $command]);

        $this->assertTrue($result->timedOut());
        $this->assertStringContainsString('wrong 1', $result->output());
        $this->assertStringNotContainsString('wrong 2', $result->output());
        $this->assertSame('Password:', $result->unansweredPrompt());
        $this->assertStringContainsString('waiting for an answer to: Password:', $result->failureMessage());
    }

    public function test_repeated_prompt_uses_answers_in_order(): void {
        $result = Shell::quiet()->timeout(10)
            ->expect('/Item:/', 'one')
            ->expect('/Item:/', 'two')
            ->run(['sh', '-c', 'printf "Item: "; read -r a; printf "Item: "; read -r b; echo "$a $b"']);

        $this->assertStringEndsWith("one two\n", $result->output());
    }

    public function test_color_codes_are_ignored(): void {
        $result = Shell::quiet()->timeout(10)
            ->expect('/Name >/', 'demo')
            ->run(['sh', '-c', 'printf "\033[32mName \033[36m>\033[0m "; read -r n; echo "$n"']);

        $this->assertStringEndsWith("demo\n", $result->output());
    }

    public function test_closure_answers_and_time_is_not_counted(): void {
        $prompts = [];
        $result = Shell::quiet()->timeout(1)->idleTimeout(0.8)
            ->expect('/Name\??/', function(string $prompt) use (&$prompts): string {
                $prompts[] = $prompt;
                usleep(1500000);
                return 'hunter22';
            }, secret: true)
            ->run(['sh', '-c', 'printf "Name? "; read -r n; echo "$n"; exit 1']);

        $this->assertSame(['Name?'], $prompts);
        $this->assertFalse($result->timedOut(), $result->failureMessage());
        $this->assertStringContainsString('********', $result->failureMessage());
    }

    public function test_idle_timeout_ends_unexpected_prompt_early(): void {
        $result = Shell::quiet()->timeout(20)->idleTimeout(0.5)
            ->expect('/Name:/', 'demo')
            ->run(['sh', '-c', 'printf "Name: "; read -r n; printf "Delete everything? "; read -r d']);

        $this->assertTrue($result->timedOut());
        $this->assertSame('Delete everything?', $result->unansweredPrompt());
        $this->assertLessThan(5, $result->duration());
    }

    public function test_output_written_while_stopping_does_not_hide_prompt(): void {
        $command = 'trap "echo; echo bye; exit" TERM; printf "Name: "; while true; do sleep 0.1; done';
        $result = Shell::quiet()->timeout(0.5)->expect('/never/', '')->run(['sh', '-c', $command]);
        $this->assertSame('Name:', $result->unansweredPrompt());
    }

    public function test_command_is_stopped_after_timeout(): void {
        $file = tempnam(sys_get_temp_dir(), 'expect');
        try {
            Shell::quiet()->timeout(0.5)->expect('/never/', '')
                ->run(['sh', '-c', 'sleep 2; echo alive > "$1"', 'sh', $file]);
            sleep(3);
            $this->assertSame('', file_get_contents($file));
        } finally {
            unlink($file);
        }
    }

    public function test_command_does_not_inherit_open_files(): void {
        $result = Shell::quiet()->timeout(10)->expect('/never/', '')->run(['sh', '-c', 'ls -l /proc/$$/fd']);
        $this->assertStringNotContainsString('ptmx', $result->output());
    }

    public function test_output_callback_receives_output(): void {
        $text = '';
        Shell::quiet()->timeout(10)->expect('/Name:/', 'demo')->run(
            ['sh', '-c', 'printf "Name: "; read -r n; echo "hi $n"'],
            function(string $type, string $output) use (&$text): void { $text .= $output; }
        );
        $this->assertSame("Name: hi demo\n", $text);
    }

    public function test_large_output_is_complete(): void {
        $result = Shell::quiet()->timeout(20)->expect('/Go\?/', 'y')
            ->run(['sh', '-c', 'seq 1 50000; printf "Go? "; read -r g; seq 1 50000']);
        $lines = implode("\n", range(1, 50000)) . "\n";
        $this->assertSame(md5($lines . 'Go? ' . $lines), md5($result->output()));
    }

    public function test_invalid_pattern_throws(): void {
        $this->expectException(InvalidArgumentException::class);
        Shell::expect('Password:', 'secret');
    }

    public function test_can_not_be_used_with_input(): void {
        $this->expectException(LogicException::class);
        Shell::quiet()->input('text')->expect('/Name:/', 'demo')->run(['true']);
    }

    public function test_can_not_be_used_with_start(): void {
        $this->expectException(LogicException::class);
        Shell::quiet()->expect('/Name:/', 'demo')->start(['true']);
    }

    public function test_answers_are_recorded_by_fake(): void {
        Shell::fake(['*' => 'done']);
        $this->assertSame('done', Shell::quiet()->expect('/Name:/', 'demo')->run(['./install.sh'])->output());
        Shell::assertRan(fn(ShellCall $call) => 
            $call->expects[0]['pattern'] === '/Name:/' && $call->expects[0]['answer'] === 'demo'
        );
    }
}
