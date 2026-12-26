<?php
namespace Tests\Unit;
use Console\Shell\Shell;
use Console\Shell\ShellResult;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\ExecutableFinder;

/**
 * Unit tests for asking questions with FrameworkQuestion in a real terminal.
 */
class FrameworkQuestionTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if((new ExecutableFinder())->find('setsid') === null) {
            $this->markTestSkipped('These tests require setsid.');
        }
    }

    /**
     * Runs PHP code that has access to a FrameworkQuestion named $question.
     *
     * @param string $code The code to run.
     * @param array<string,string> $answers Answers keyed by pattern.
     * @return ShellResult The results.
     */
    private function runQuestions(string $code, array $answers): ShellResult {
        $setup = 'require "vendor/autoload.php";
            function console_error(string $message): void { echo $message; }
            $question = new Console\FrameworkQuestion(
                new Symfony\Component\Console\Input\ArrayInput([]),
                new Symfony\Component\Console\Output\StreamOutput(STDOUT)
            );';

        $shell = Shell::quiet()->path(CHAPPY_BASE_PATH)->timeout(15);
        foreach($answers as $pattern => $answer) $shell->expect($pattern, $answer);
        return $shell->run([PHP_BINARY, '-r', $setup . $code]);
    }

    public function test_questions_are_answered(): void {
        $result = $this->runQuestions(
            '$answers = [
                $question->ask("Name"),
                $question->confirm("Continue?", false),
                $question->choice("Database", ["mysql", "sqlite"]),
                $question->secret()->ask("Password"),
                $question->anticipate()->ask("Color", ["red", "green"])
            ];
            echo "RESULT", json_encode($answers);',
            [
                '/Name\s+>/' => 'demo', 
                '/Continue\?\s+>/' => 'y', 
                '/\[1\] sqlite\s+>/' => 'sqlite',
                '/Password\s+>/' => 'hunter22',
                '/Color\s+>/' => 'green'
            ]
        );

        $this->assertTrue($result->successful(), $result->failureMessage());
        $this->assertStringContainsString('RESULT["demo",true,"sqlite","hunter22","green"]', $result->output());
    }

    public function test_blank_answer_to_prompt_exits_with_failure(): void {
        $result = $this->runQuestions(
            'Console\Console::prompt("Name", $question, [], [], null, true); echo "CONTINUED";',
            ['/Name\s+>/' => '']
        );

        $this->assertSame(1, $result->exitCode(), $result->failureMessage());
        $this->assertStringContainsString('No answer was provided.', $result->output());
        $this->assertStringNotContainsString('CONTINUED', $result->output());
    }

    public function test_prompt_accepts_zero(): void {
        $result = $this->runQuestions(
            '$answer = Console\Console::prompt("Count", $question, [], [], null, true);
            echo "RESULT", json_encode($answer);',
            ['/Count\s+>/' => '0']
        );

        $this->assertTrue($result->successful(), $result->failureMessage());
        $this->assertStringContainsString('RESULT"0"', $result->output());
    }

    public function test_timeout_exits_with_failure(): void {
        $result = $this->runQuestions(
            '$question->timeout(1)->ask("Name"); echo "CONTINUED";', 
            ['/never/' => '']
        );

        $this->assertFalse($result->timedOut(), $result->failureMessage());
        $this->assertSame(1, $result->exitCode());
        $this->assertStringNotContainsString('CONTINUED', $result->output());
    }
}
