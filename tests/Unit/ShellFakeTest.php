<?php
namespace Tests\Unit;
use Console\Shell\Shell;
use Console\Shell\ShellCall;
use Console\Shell\ShellException;
use LogicException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for Shell::fake and its assertions.
 */
class ShellFakeTest extends TestCase {
    protected function tearDown(): void {
        Shell::restore();
        parent::tearDown();
    }

    public function test_response_types(): void {
        Shell::fake([
            'text' => 'some output',
            'code' => 3,
            'full' => Shell::response('out', 'err', 4),
            'closure *' => fn(ShellCall $call) => strtoupper($call->command),
        ]);

        $this->assertSame('some output', Shell::quiet()->run('text')->output());
        $this->assertSame(3, Shell::quiet()->run('code')->exitCode());
        $this->assertSame('CLOSURE TEST', Shell::quiet()->run(['closure', 'test'])->output());

        $full = Shell::quiet()->run('full');
        $this->assertTrue($full->failed());
        $this->assertSame("Command failed with exit code 4\nout\nerr", $full->failureMessage());
    }

    public function test_unmatched_command_throws_and_is_not_run(): void {
        $file = sys_get_temp_dir() . '/chappy_fake_' . uniqid();
        Shell::fake(['git *' => '']);

        try {
            Shell::quiet()->run(['touch', $file]);
            $this->fail('LogicException was not thrown.');
        } catch(LogicException $e) {
            $this->assertStringContainsString('touch', $e->getMessage());
        }

        $this->assertFileDoesNotExist($file);
        Shell::assertRan('touch *');
    }

    public function test_pattern_must_match_entire_command_and_first_match_wins(): void {
        Shell::fake(['git status' => 'exact', 'git *' => 'wildcard', '*' => 'any']);

        $this->assertSame('exact', Shell::quiet()->run('git status')->output());
        $this->assertSame('wildcard', Shell::quiet()->run('git status -s')->output());
        $this->assertSame('any', Shell::quiet()->run('legit status')->output());
    }

    public function test_pattern_characters_other_than_wildcard_are_literal(): void {
        Shell::fake(['ls /tmp/[a].t?t' => 'literal', '*' => 'other']);

        $this->assertSame('literal', Shell::quiet()->run('ls /tmp/[a].t?t')->output());
        $this->assertSame('other', Shell::quiet()->run('ls /tmp/a.txt')->output());
    }

    public function test_faked_failures_work_with_result_functions(): void {
        Shell::fake(['slow' => Shell::response('partial', timedOut: true), 'bad' => 1]);

        $result = Shell::timeout(30)->quiet()->run('slow');
        $this->assertTrue($result->timedOut());
        $this->assertSame("Command timed out after 30 seconds\npartial", $result->failureMessage());

        $this->expectException(ShellException::class);
        Shell::quiet()->run('bad')->throw();
    }

    public function test_output_callback_receives_faked_output(): void {
        Shell::fake(['build' => Shell::response('out', 'err')]);
        $received = [];
        Shell::quiet()->run('build', function(string $type, string $text) use (&$received): void {
            $received[] = [$type, $text];
        });
        $this->assertSame([['out', 'out'], ['err', 'err']], $received);
    }

    public function test_interactive_output_is_not_captured(): void {
        Shell::fake(['prompt' => Shell::response('text', exitCode: 2)]);
        $result = Shell::interactive()->quiet()->run('prompt');

        $this->assertSame('', $result->output());
        $this->assertSame(2, $result->exitCode());
    }

    public function test_assertions_pass(): void {
        Shell::fake(['*' => '']);
        Shell::assertNothingRan();

        Shell::path('/srv/media')->env(['MODE' => 'fast'])->timeout(90)->quiet()->run(['ffmpeg', '-i', 'a.mp4']);
        Shell::quiet()->run(['ffmpeg', '-i', 'b.mp4']);

        Shell::assertRan('ffmpeg -i a.mp4');
        Shell::assertRanTimes('ffmpeg *', 2);
        Shell::assertNotRan('rm *');
        Shell::assertRan(fn(ShellCall $call) => $call->rawCommand === ['ffmpeg', '-i', 'a.mp4']
            && $call->path === '/srv/media'
            && $call->env === ['MODE' => 'fast']
            && $call->timeout === 90.0);
    }

    public function test_assertions_fail_with_redacted_commands(): void {
        Shell::fake(['*' => '']);
        Shell::redact('s3cret')->quiet()->run(['login', 's3cret']);

        $assertions = [
            fn() => Shell::assertRan('logout'),
            fn() => Shell::assertNotRan('login *'),
            fn() => Shell::assertRanTimes('login *', 2),
            fn() => Shell::assertNothingRan(),
        ];

        foreach($assertions as $assertion) {
            $message = null;
            try {
                $assertion();
            } catch(AssertionFailedError $e) {
                $message = $e->getMessage();
            }
            $this->assertNotNull($message, 'Assertion should have failed.');
            $this->assertStringContainsString('login', $message);
            $this->assertStringNotContainsString('s3cret', $message);
        }
    }

    public function test_fake_starts_with_no_recorded_commands(): void {
        Shell::fake(['*' => '']);
        Shell::quiet()->run('first');
        Shell::fake(['*' => '']);
        Shell::assertNothingRan();
    }

    public function test_restore_runs_real_commands(): void {
        Shell::fake(['echo *' => 'fake']);
        $this->assertSame('fake', Shell::quiet()->run(['echo', 'real'])->output());

        Shell::restore();
        $this->assertSame('real', trim(Shell::quiet()->run(['echo', 'real'])->output()));
    }

    public function test_assertions_require_fake(): void {
        $this->expectException(LogicException::class);
        Shell::assertNothingRan();
    }
}
