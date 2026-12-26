<?php
namespace Tests\Unit;
use Console\Shell\RunningShell;
use Console\Shell\Shell;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for which files server.php allows to be downloaded.  A copy of it is 
 * used with a separate project directory.
 */
class ServerTest extends TestCase {
    private static string $address;
    private static string $project;
    private static ?RunningShell $server = null;

    private const array ALLOWED = [
        'public/logo.png',
        'public/build/assets/app-1a.js',
        'storage/app/public/guide.pdf',
        'storage/app/private/profile_images/user_1/photo.jpg',
        'resources/css/app.css',
        'vendor/tinymce/tinymce/tinymce.min.js',
        'node_modules/fontawesome/font.woff2'
    ];

    private const array PRIVATE = [
        '.env',
        '.git/config',
        'composer.lock',
        'config/database.php',
        'console',
        'database/database.sqlite',
        'public/.env',
        'public/upload.php',
        'storage/app/private/backups/shop.sql.gz',
        'storage/app/private/email_attachments/file.pdf',
        'storage/app/public/upload.php',
        'storage/logs/app.log',
        'vendor/package/composer.json',
        'vendor/package/index.php'
    ];

    public static function setUpBeforeClass(): void {
        parent::setUpBeforeClass();
        self::$project = sys_get_temp_dir() . '/chappy_server_test_' . uniqid();
        foreach([...self::ALLOWED, ...self::PRIVATE] as $file) {
            $path = self::$project . '/' . $file;
            if(!is_dir(dirname($path))) mkdir(dirname($path), 0755, true);
            file_put_contents($path, 'FILE');
        }
        copy(CHAPPY_BASE_PATH . '/server.php', self::$project . '/server.php');
        file_put_contents(self::$project . '/index.php', '<?php echo "ROUTER";');

        // Port 0 has the system choose one that is not in use.
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$address = stream_socket_get_name($socket, false);
        fclose($socket);

        self::$server = Shell::quiet()->path(self::$project)->forever()
            ->start([PHP_BINARY, '-S', self::$address, '-t', '.', 'server.php']);
        self::$server->waitUntil(fn() => (bool)@fsockopen('tcp://' . self::$address), 10);
    }

    public static function tearDownAfterClass(): void {
        self::$server?->stop();
        self::$server = null;
        self::delete(self::$project);
        parent::tearDownAfterClass();
    }

    private static function delete(string $path): void {
        foreach(array_diff(scandir($path), ['.', '..']) as $name) {
            $file = $path . '/' . $name;
            is_dir($file) ? self::delete($file) : unlink($file);
        }
        rmdir($path);
    }

    private function request(string $path): string {
        // Uses a socket since other clients remove .. from the path.
        $socket = fsockopen('tcp://' . self::$address);
        fwrite($socket, "GET {$path} HTTP/1.0\r\nHost: localhost\r\n\r\n");
        $response = stream_get_contents($socket);
        fclose($socket);
        return explode("\r\n\r\n", $response, 2)[1] ?? '';
    }

    public static function allowedFiles(): array {
        return array_map(fn($file) => [$file], self::ALLOWED);
    }

    public static function privatePaths(): array {
        $paths = [
            ...array_map(fn($file) => '/' . $file, self::PRIVATE),
            '/%2eenv', 
            '/public/../.env', 
            '/public/%2e%2e/.env', 
            '/public/..%2f.env', 
            '/vendor/package/index.php/style.css',
            '/config'
        ];
        return array_map(fn($path) => [$path], $paths);
    }

    /** @dataProvider allowedFiles */
    #[DataProvider('allowedFiles')]
    public function test_browser_files_are_served(string $file): void {
        $this->assertSame('FILE', $this->request('/' . $file));
    }

    /** @dataProvider privatePaths */
    #[DataProvider('privatePaths')]
    public function test_other_files_are_sent_to_application(string $path): void {
        $this->assertSame('ROUTER', $this->request($path));
    }
}
