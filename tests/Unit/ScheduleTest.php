<?php
namespace Tests\Unit;
use Console\Schedule\Schedule;
use Console\Schedule\ScheduledTask;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Unit tests for scheduled tasks.
 */
class ScheduleTest extends TestCase {
    private function isDue(ScheduledTask $task, string $time): bool {
        return $task->isDue(new DateTimeImmutable($time, new DateTimeZone('America/New_York')));
    }

    public function test_expressions(): void {
        $task = new ScheduledTask('test');
        $this->assertNull($task->expression());
        $this->assertSame('* * * * *', $task->everyMinute()->expression());
        $this->assertSame('*/15 * * * *', $task->everyMinutes(15)->expression());
        $this->assertSame('5 * * * *', $task->hourly(5)->expression());
        $this->assertSame('0 0 * * *', $task->daily()->expression());
        $this->assertSame('30 17 * * *', $task->dailyAt('17:30')->expression());
        $this->assertSame('5 8 * * 1', $task->weekly(1, '08:05')->expression());
        $this->assertSame('0 0 15 * *', $task->monthly(15)->expression());
    }

    public function test_tasks_are_only_due_at_their_time(): void {
        $task = (new ScheduledTask('test'))->weekly(1, '08:00');
        $this->assertTrue($this->isDue($task, '2026-12-28 08:00:59'));
        $this->assertFalse($this->isDue($task, '2026-12-28 08:01:00'));
        $this->assertFalse($this->isDue($task, '2026-12-29 08:00:00'));
        $this->assertFalse($this->isDue(new ScheduledTask('test'), '2026-12-28 08:00:00'));
    }

    public function test_time_that_is_skipped_by_daylight_saving_time_runs_once(): void {
        $task = (new ScheduledTask('test'))->dailyAt('02:00');
        $midnight = new DateTimeImmutable('2027-03-14 05:00', new DateTimeZone('UTC'));
        $count = 0;
        for($i = 0; $i < 1380; $i++) {
            $time = $midnight->modify("+{$i} minutes")->setTimezone(new DateTimeZone('America/New_York'));
            if($task->isDue($time)) $count++;
        }
        $this->assertSame(1, $count);
    }

    public static function invalid(): array {
        return [
            [fn(ScheduledTask $task) => $task->cron('every day')],
            [fn(ScheduledTask $task) => $task->dailyAt('24:00')],
            [fn(ScheduledTask $task) => $task->dailyAt('5pm')],
            [fn(ScheduledTask $task) => $task->everyMinutes(7)],
            [fn(ScheduledTask $task) => $task->hourly(60)],
            [fn(ScheduledTask $task) => $task->weekly(9)],
            [fn(ScheduledTask $task) => $task->timeout(0)],
            [fn() => (new Schedule())->command('')],
            [fn() => (new Schedule())->job(stdClass::class)],
        ];
    }

    /** @dataProvider invalid */
    #[DataProvider('invalid')]
    public function test_invalid_values(callable $define): void {
        $this->expectException(InvalidArgumentException::class);
        $define(new ScheduledTask('test'));
    }

    public function test_command_arguments_can_contain_spaces(): void {
        $task = (new Schedule())->command('db:backup --keep=7 --path="/my backups"');
        $this->assertSame(
            [PHP_BINARY, 'console', '--no-interaction', 'db:backup', '--keep=7', '--path=/my backups'], 
            ($task->command)()
        );
    }

    public function test_missing_script_does_not_affect_other_tasks(): void {
        $schedule = new Schedule();
        $script = $schedule->script('missing-script')->daily();
        $schedule->command('list')->daily();

        $this->assertCount(2, $schedule->tasks());
        $this->assertNull(($script->command)());
    }

    public function test_options(): void {
        $task = new ScheduledTask('test');
        $this->assertSame(3600, $task->timeLimit());
        $this->assertTrue($task->overlaps());

        $this->assertSame(60, $task->timeout(60)->timeLimit());
        $this->assertNull($task->forever()->timeLimit());
        $this->assertFalse($task->withoutOverlapping()->overlaps());
    }
}
