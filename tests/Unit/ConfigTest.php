<?php
namespace Tests\Unit;
use Core\Lib\Utilities\Config;
use Core\Lib\Utilities\Env;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for values loaded from config and .env files.
 */
class ConfigTest extends TestCase {
    private const KEYS = ['CHAPPY_TEST_PASSWORD', 'CHAPPY_TEST_ZEROS', 'CHAPPY_TEST_FLAG'];
    private string $path;

    protected function setUp(): void {
        parent::setUp();
        $this->path = sys_get_temp_dir() . '/chappy_config_' . uniqid();
        mkdir($this->path);
    }

    protected function tearDown(): void {
        foreach(self::KEYS as $key) {
            unset($_ENV[$key]);
            putenv($key);
        }
        array_map('unlink', [...glob($this->path . '/*.php'), ...glob($this->path . '/.env')]);
        rmdir($this->path);
        parent::tearDown();
    }

    public function test_config_converts_booleans_and_env_but_not_numbers(): void {
        $_ENV['CHAPPY_TEST_FLAG'] = 'from env';
        file_put_contents($this->path . '/chappy_test.php', '<?php return ' . var_export([
            'off' => 'false',
            'nested' => ['on' => 'true', 'env' => "env('CHAPPY_TEST_FLAG')"],
            'password' => '00741',
            'version' => '4.10',
            'int' => 5,
        ], true) . ';');
        Config::load($this->path);

        $this->assertFalse(Config::get('chappy_test.off'));
        $this->assertTrue(Config::get('chappy_test.nested.on'));
        $this->assertSame('from env', Config::get('chappy_test.nested.env'));
        $this->assertSame('00741', Config::get('chappy_test.password'));
        $this->assertSame('4.10', Config::get('chappy_test.version'));
        $this->assertSame(5, Config::get('chappy_test.int'));
    }

    public function test_env_file_numbers_are_not_changed(): void {
        file_put_contents(
            $this->path . '/.env',
            "CHAPPY_TEST_PASSWORD=12345\nCHAPPY_TEST_ZEROS=00741\nCHAPPY_TEST_FLAG=false\n"
        );
        Env::load($this->path . '/.env');

        $this->assertSame('12345', Env::get('CHAPPY_TEST_PASSWORD'));
        $this->assertSame('00741', Env::get('CHAPPY_TEST_ZEROS'));
        $this->assertFalse(Env::get('CHAPPY_TEST_FLAG'));
    }
}
