<?php
namespace Tests\Unit;
use Console\Shell\Shell;
use Console\Shell\ShellCall;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\ExecutableFinder;

/**
 * Unit tests for Shell::pipe and Shell::saveTo.
 */
class ShellPipeTest extends TestCase {
    private string $directory;

    protected function setUp(): void {
        parent::setUp();
        $this->directory = sys_get_temp_dir() . '/chappy_pipe_test_' . uniqid();
        mkdir($this->directory);
        if((new ExecutableFinder())->find('bash') === null) {
            $this->markTestSkipped('These tests require bash.');
        }
    }

    protected function tearDown(): void {
        Shell::restore();
        array_map('unlink', $this->files());
        rmdir($this->directory);
        parent::tearDown();
    }

    private function files(): array {
        return glob($this->directory . '/*');
    }

    public function test_output_is_sent_to_next_command(): void {
        $result = Shell::quiet()->timeout(10)->pipe([['printf', '%s\n', "it's \$HOME", 'a b'], ['sort']]);
        $this->assertTrue($result->successful(), $result->failureMessage());
        $this->assertSame("a b\nit's \$HOME\n", $result->output());
    }

    public function test_input_is_sent_to_first_command(): void {
        $result = Shell::quiet()->timeout(10)->input('hello')->pipe([['cat'], ['tr', 'a-z', 'A-Z']]);
        $this->assertSame('HELLO', $result->output());
    }

    public function test_failure_of_any_command_is_reported(): void {
        $result = Shell::quiet()->timeout(10)->pipe([
            ['echo', 'text'], 
            ['sh', '-c', 'cat > /dev/null; echo broken >&2; exit 3'], 
            ['cat']
        ]);

        $this->assertTrue($result->failed());
        $this->assertSame(3, $result->exitCode());
        $this->assertStringContainsString('Failed in pipe: sh (exit code 3)', $result->failureMessage());
        $this->assertStringContainsString('broken', $result->failureMessage());
    }

    public function test_save_to_creates_private_file(): void {
        $file = $this->directory . '/out.txt';
        $result = Shell::quiet()->timeout(10)->saveTo($file)->pipe([['echo', 'text'], ['cat']]);

        $this->assertTrue($result->successful(), $result->failureMessage());
        $this->assertSame('', $result->output());
        $this->assertSame("text\n", file_get_contents($file));
        $this->assertSame(0600, fileperms($file) & 0777);
        $this->assertSame([$file], $this->files());
    }

    public function test_failure_does_not_replace_file(): void {
        $file = $this->directory . '/out.txt';
        file_put_contents($file, 'original');
        $result = Shell::quiet()->timeout(10)->saveTo($file)->pipe([['chappy-missing-program'], ['cat']]);

        $this->assertSame(127, $result->exitCode());
        $this->assertSame('original', file_get_contents($file));
        $this->assertSame([$file], $this->files());
    }

    public function test_save_to_works_with_run(): void {
        Shell::path($this->directory)->quiet()->timeout(10)->saveTo('out.txt', 0644)->run('echo one; echo two');
        $this->assertSame("one\ntwo\n", file_get_contents($this->directory . '/out.txt'));
        $this->assertSame(0644, fileperms($this->directory . '/out.txt') & 0777);
    }

    public function test_syntax_error_is_a_failure(): void {
        $result = Shell::quiet()->timeout(10)->saveTo($this->directory . '/out.txt')->run('echo "text');
        $this->assertTrue($result->failed());
        $this->assertSame([], $this->files());
    }

    public function test_timeout_stops_every_command(): void {
        $marker = $this->directory . '/marker';
        $result = Shell::quiet()->timeout(0.5)->saveTo($this->directory . '/out.txt')
            ->pipe([['sh', '-c', 'sleep 2; echo alive > "$1"', 'sh', $marker], ['cat']]);

        $this->assertTrue($result->timedOut());
        sleep(3);
        $this->assertSame([], $this->files());
    }

    public function test_large_output_is_not_loaded_into_memory(): void {
        $file = $this->directory . '/out';
        $before = memory_get_peak_usage(true);
        Shell::quiet()->timeout(30)->saveTo($file)->pipe([['head', '-c', '50000000', '/dev/zero'], ['cat']])->throw();

        $this->assertSame(50000000, filesize($file));
        $this->assertLessThan(10000000, memory_get_peak_usage(true) - $before);
    }

    public function test_redacted_values_are_masked(): void {
        $result = Shell::quiet()->timeout(10)->redact('hunter22')->pipe([['echo', 'hunter22'], ['false']]);
        $this->assertSame('["echo","********"] | ["false"]', $result->command());
    }

    public function test_commands_must_be_arrays(): void {
        $this->expectException(InvalidArgumentException::class);
        Shell::quiet()->pipe(['echo text', ['cat']]);
    }

    public function test_directory_must_exist(): void {
        $this->expectException(InvalidArgumentException::class);
        Shell::quiet()->saveTo($this->directory . '/missing/out.txt')->run(['echo', 'text']);
    }

    public function test_save_to_can_not_be_used_with_start(): void {
        $this->expectException(LogicException::class);
        Shell::quiet()->saveTo($this->directory . '/out.txt')->start(['echo', 'text']);
    }

    public function test_pipe_can_not_be_used_with_expect(): void {
        $this->expectException(LogicException::class);
        Shell::quiet()->expect('/Name:/', 'demo')->pipe([['echo', 'text'], ['cat']]);
    }

    public function test_pipe_can_be_faked(): void {
        $file = $this->directory . '/out.txt';
        Shell::fake(['mysqldump * | gzip' => 'data']);
        $result = Shell::quiet()->saveTo($file)->pipe([['mysqldump', 'shop'], ['gzip']]);

        $this->assertTrue($result->successful());
        $this->assertSame('', $result->output());
        $this->assertSame('data', file_get_contents($file));
        Shell::assertRan(fn(ShellCall $call) => 
            $call->savePath === $file && $call->rawCommand === [['mysqldump', 'shop'], ['gzip']]
        );
    }
}
