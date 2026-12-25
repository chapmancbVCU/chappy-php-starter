<?php
namespace Tests\Unit;
use Core\Exceptions\FrameworkRuntimeException;
use Core\Lib\Testing\TestDatabase;
use Core\Lib\Utilities\Env;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Unit tests for protecting the application's real database from tests.  No 
 * database connections are made.
 */
class TestDatabaseGuardTest extends TestCase {
    private const KEYS = ['DB_CONNECTION', 'DB_DATABASE', 'DB_HOST', 'DB_REFRESH', 'DB_MIGRATE', 'DB_SEED'];
    private array $env = [];
    private string $path;
    private array $system = [];
    private array $variables;

    protected function setUp(): void {
        parent::setUp();
        foreach(self::KEYS as $key) {
            $this->env[$key] = $_ENV[$key] ?? null;
            $this->system[$key] = getenv($key);
            unset($_ENV[$key]);
            putenv($key);
        }
        // Env also remembers values from files that were already loaded.
        $loaded = new ReflectionProperty(Env::class, 'variables');
        $this->variables = $loaded->getValue();
        $loaded->setValue(null, []);

        $this->path = sys_get_temp_dir() . '/chappy_test_db_' . uniqid();
        mkdir($this->path);
        file_put_contents($this->path . '/.env', "DB_CONNECTION=mysql\nDB_HOST=localhost\nDB_DATABASE=real_db\n");
    }

    protected function tearDown(): void {
        // Clears any problem that was found for the temporary project.
        (new ReflectionProperty(TestDatabase::class, 'problem'))->setValue(null, null);
        (new ReflectionProperty(Env::class, 'variables'))->setValue(null, $this->variables);

        foreach(self::KEYS as $key) {
            unset($_ENV[$key]);
            putenv($key);
            if($this->env[$key] !== null) $_ENV[$key] = $this->env[$key];
            if($this->system[$key] !== false) putenv("{$key}={$this->system[$key]}");
        }
        array_map('unlink', glob($this->path . '/.env*'));
        rmdir($this->path);
        parent::tearDown();
    }

    private function configure(string $settings): void {
        file_put_contents($this->path . '/.env.testing', $settings);
        TestDatabase::configure($this->path);
    }

    public function test_in_memory_database_is_used_when_nothing_is_configured(): void {
        $this->expectOutputRegex('/No test database is configured/');
        TestDatabase::configure($this->path);

        $this->assertSame('sqlite', Env::get('DB_CONNECTION'));
        $this->assertSame(':memory:', Env::get('DB_DATABASE'));
        TestDatabase::assertSafe($this->path);
    }

    public function test_separate_database_is_allowed(): void {
        $this->configure("DB_CONNECTION=mysql_testing\nDB_DATABASE=real_db_test\n");
        TestDatabase::assertSafe($this->path);
        $this->assertSame('real_db_test', Env::get('DB_DATABASE'));
    }

    public function test_real_database_is_not_allowed(): void {
        $this->configure("DB_CONNECTION=mysql_testing\nDB_HOST=127.0.0.1\nDB_DATABASE=real_db\n");
        $this->expectException(FrameworkRuntimeException::class);
        $this->expectExceptionMessage('real_db');
        TestDatabase::assertSafe($this->path);
    }

    public function test_incomplete_configuration_is_not_allowed(): void {
        $this->configure("DB_CONNECTION=mysql_testing\n");
        $this->expectException(FrameworkRuntimeException::class);
        $this->expectExceptionMessage('DB_DATABASE is not');
        TestDatabase::assertSafe($this->path);
    }

    public function test_real_database_is_allowed_when_tests_do_not_change_it(): void {
        $this->configure(
            "DB_CONNECTION=mysql\nDB_DATABASE=real_db\nDB_REFRESH=false\nDB_MIGRATE=false\nDB_SEED=false\n"
        );
        TestDatabase::assertSafe($this->path);
        $this->assertSame('real_db', Env::get('DB_DATABASE'));
    }

    public static function databases(): array {
        $mysql = fn(string $name, ?string $host = null, string $connection = 'mysql') 
            => ['DB_CONNECTION' => $connection, 'DB_DATABASE' => $name, 'DB_HOST' => $host];

        return [
            'same name and host' => [$mysql('app', 'db1'), $mysql('app', 'db1'), true],
            'localhost and IP address' => [$mysql('app', 'localhost'), $mysql('app', '127.0.0.1'), true],
            'different connection name' => [$mysql('app', null, 'mysql_testing'), $mysql('app'), true],
            'different host' => [$mysql('app', 'db1'), $mysql('app', 'db2'), false],
            'different name' => [$mysql('app_test'), $mysql('app'), false],
            'different type' => [$mysql('app', null, 'sqlite'), $mysql('app'), false],
            'relative path' => [$mysql('/app/db.sqlite', null, 'sqlite'), $mysql('db.sqlite', null, 'sqlite'), true],
            'both in memory' => [$mysql(':memory:', null, 'sqlite'), $mysql(':memory:', null, 'sqlite'), false],
        ];
    }

    /**
     * @dataProvider databases
     */
    #[DataProvider('databases')]
    public function test_shared_databases_are_detected(array $test, array $app, bool $expected): void {
        $this->assertSame($expected, TestDatabase::isShared($test, $app, '/app'));
    }
}
