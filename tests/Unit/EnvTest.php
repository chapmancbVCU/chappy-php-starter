<?php
namespace Tests\Unit;
use Core\Lib\Utilities\Env;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for retrieving environment variables.
 */
class EnvTest extends TestCase {
    private const KEY = 'CHAPPY_ENV_TEST';

    protected function tearDown(): void {
        unset($_ENV[self::KEY]);
        putenv(self::KEY);
        parent::tearDown();
    }

    public function test_system_variable_is_used_when_missing_from_env_array(): void {
        putenv(self::KEY . '=from system');
        $this->assertSame('from system', Env::get(self::KEY, 'default'));
    }

    public function test_env_array_has_priority_over_system_variable(): void {
        putenv(self::KEY . '=from system');
        $_ENV[self::KEY] = 'from env';
        $this->assertSame('from env', Env::get(self::KEY));
    }

    public function test_boolean_strings_are_converted(): void {
        $_ENV[self::KEY] = 'false';
        $this->assertFalse(Env::get(self::KEY, true));

        $_ENV[self::KEY] = 'TRUE';
        $this->assertTrue(Env::get(self::KEY));

        unset($_ENV[self::KEY]);
        putenv(self::KEY . '=false');
        $this->assertFalse(Env::get(self::KEY, true));
    }

    public function test_other_values_are_not_changed(): void {
        foreach(['00741', '3306', '', 'falsey'] as $value) {
            $_ENV[self::KEY] = $value;
            $this->assertSame($value, Env::get(self::KEY));
        }
    }

    public function test_default_is_used_when_not_set(): void {
        $this->assertNull(Env::get(self::KEY));
        $this->assertSame('default', Env::get(self::KEY, 'default'));
    }
}
