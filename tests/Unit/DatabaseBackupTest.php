<?php
namespace Tests\Unit;
use Console\Shell\Shell;
use Console\Shell\ShellResult;
use PDO;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\ExecutableFinder;

/**
 * Unit tests for database backups.  Each backup is created by a separate PHP 
 * process with its own project directory, so your database is never used.
 */
class DatabaseBackupTest extends TestCase {
    private string $project;

    protected function setUp(): void {
        parent::setUp();
        $this->project = sys_get_temp_dir() . '/chappy_backup_test_' . uniqid();
        mkdir($this->project . '/config', 0755, true);
        if((new ExecutableFinder())->find('bash') === null) {
            $this->markTestSkipped('These tests require bash.');
        }
    }

    protected function tearDown(): void {
        Shell::quiet()->run(['rm', '-rf', $this->project]);
        parent::tearDown();
    }

    private function backup(array $connection, ?string $keep = null, array $env = []): ShellResult {
        $config = ['default' => 'test', 'connections' => ['test' => $connection]];
        file_put_contents($this->project . '/config/database.php', '<?php return ' . var_export($config, true) . ';');

        $code = 'define("DS", "/");
            define("CHAPPY_BASE_PATH", $argv[2]);
            require $argv[1] . "/vendor/autoload.php";
            function console_info(string $message): void { echo $message, "\n"; }
            function console_error(string $message): void { echo $message, "\n"; }
            exit(Console\Helpers\DatabaseBackup::create(null, $argv[3] === "" ? null : $argv[3]));';

        return Shell::quiet()->env($env)
            ->run([PHP_BINARY, '-r', $code, '--', CHAPPY_BASE_PATH, $this->project, $keep ?? '']);
    }

    private function backups(): array {
        return glob($this->project . '/storage/app/private/backups/*');
    }

    private function createSqlite(): string {
        $file = $this->project . '/shop.sqlite';
        $pdo = new PDO("sqlite:{$file}");
        $pdo->exec('CREATE TABLE users (name TEXT)');
        $pdo->exec("INSERT INTO users VALUES ('Zoë')");
        return $file;
    }

    public function test_sqlite_backup_can_be_restored(): void {
        $result = $this->backup(['driver' => 'sqlite', 'database' => $this->createSqlite()]);
        $this->assertTrue($result->successful(), $result->failureMessage());

        $backups = $this->backups();
        $this->assertCount(1, $backups);
        $this->assertStringContainsString($backups[0], $result->output());
        $this->assertSame(0600, fileperms($backups[0]) & 0777);

        $restored = $this->project . '/restored.sqlite';
        file_put_contents($restored, gzdecode(file_get_contents($backups[0])));
        $this->assertSame('Zoë', (new PDO("sqlite:{$restored}"))->query('SELECT name FROM users')->fetchColumn());
    }

    public function test_backups_are_kept_private(): void {
        $this->backup(['driver' => 'sqlite', 'database' => $this->createSqlite()]);
        $path = $this->project . '/storage/app/private';

        $this->assertSame(0700, fileperms($path . '/backups') & 0777);
        $this->assertNotSame(0700, fileperms($path) & 0777);
        $this->assertSame("*\n", file_get_contents($path . '/backups/.gitignore'));
        $this->assertSame("Require all denied\n", file_get_contents($path . '/backups/.htaccess'));
    }

    public function test_keep_deletes_oldest_backups_of_same_database(): void {
        $connection = ['driver' => 'sqlite', 'database' => $this->createSqlite()];
        $this->backup($connection);

        $path = $this->project . '/storage/app/private/backups/';
        $random = str_repeat('a', 32);
        $old = "{$path}shop_2020-01-01_000000_{$random}.sqlite.gz";
        $other = "{$path}blog_2020-01-01_000000_{$random}.sqlite.gz";
        $unrelated = "{$path}shop_notes.txt";
        array_map('touch', [$old, $other, $unrelated]);

        $this->assertTrue($this->backup($connection, '2')->successful());
        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($other);
        $this->assertFileExists($unrelated);
        $this->assertCount(4, $this->backups());
    }

    public function test_invalid_keep_does_not_create_backup(): void {
        $result = $this->backup(['driver' => 'sqlite', 'database' => $this->createSqlite()], '0');
        $this->assertSame(2, $result->exitCode());
        $this->assertSame([], $this->backups());
    }

    public function test_missing_sqlite_database_is_not_created(): void {
        $file = $this->project . '/missing.sqlite';
        $this->assertSame(1, $this->backup(['driver' => 'sqlite', 'database' => $file])->exitCode());
        $this->assertFileDoesNotExist($file);
    }

    public function test_mysql_password_is_not_in_command(): void {
        // Stands in for the real program and shows what it was given.
        $this->createProgram('echo "ARGS $*"; cat "${1#--defaults-extra-file=}"; echo "FILE $1"');
        $result = $this->backupMysql();
        $this->assertTrue($result->successful(), $result->failureMessage());

        $sql = gzdecode(file_get_contents($this->backups()[0]));
        $arguments = strtok($sql, "\n");
        $this->assertStringNotContainsString('hunter', $arguments);
        $this->assertStringEndsWith('-- shop', $arguments);
        $this->assertStringContainsString('password="hunter\"2\\\\2#"', $sql);

        preg_match('/^FILE --defaults-extra-file=(.+)$/m', $sql, $match);
        $this->assertFileDoesNotExist($match[1]);
    }

    public function test_failed_mysql_backup_leaves_no_file(): void {
        $this->createProgram('echo "partial"; echo "Access denied" >&2; exit 2');
        $result = $this->backupMysql();

        $this->assertSame(1, $result->exitCode());
        $this->assertStringContainsString('Access denied', $result->output() . $result->errorOutput());
        $this->assertSame([], $this->backups());
    }

    private function backupMysql(): ShellResult {
        return $this->backup([
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => '3306',
            'database' => 'shop',
            'username' => 'app',
            'password' => 'hunter"2\\2#'
        ], null, ['PATH' => $this->project . ':' . getenv('PATH')]);
    }

    private function createProgram(string $code): void {
        file_put_contents($this->project . '/mysqldump', "#!/bin/sh\n{$code}\n");
        chmod($this->project . '/mysqldump', 0755);
    }
}
