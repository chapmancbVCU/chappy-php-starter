<?php
namespace Tests\Unit;
use Console\ConsoleLogger;
use Core\Lib\Logging\Logger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for how the LOGGING setting is handled.
 */
class LoggerTest extends TestCase {
    private mixed $loggingLevel = null;

    protected function setUp(): void {
        parent::setUp();
        $this->loggingLevel = $_ENV['LOGGING'] ?? null;
    }

    protected function tearDown(): void {
        if($this->loggingLevel === null) {
            unset($_ENV['LOGGING']);
        } else {
            $_ENV['LOGGING'] = $this->loggingLevel;
        }
        parent::tearDown();
    }

    public static function settings(): array {
        return [
            'empty' => ['', 'info'],
            'valid' => ['warning', 'warning'],
            'typo' => ['wrning', 'wrning'],
            'boolean' => [true, 'true'],
            'number' => [5, '5'],
        ];
    }

    /**
     * @dataProvider settings
     */
    #[DataProvider('settings')]
    public function test_config_level(mixed $setting, string $expected): void {
        $_ENV['LOGGING'] = $setting;
        $this->assertSame($expected, Logger::configLevel());

        // Neither should crash regardless of the setting.
        Logger::log('Logger test', Logger::ERROR);
        ConsoleLogger::log('Logger test', Logger::ERROR);
    }

    public function test_info_is_default_threshold_when_setting_is_empty(): void {
        $_ENV['LOGGING'] = '';
        $this->assertTrue(Logger::shouldLog(Logger::INFO));
        $this->assertFalse(Logger::shouldLog(Logger::DEBUG));
    }
}
