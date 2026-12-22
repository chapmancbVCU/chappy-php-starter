<?php
namespace Tests\Unit;
use Core\ErrorHandler;
use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Whoops\Run;

/**
 * Unit tests for protecting details about errors.
 */
class ErrorHandlerTest extends TestCase {
    private array $env;

    protected function setUp(): void {
        parent::setUp();
        $this->env = $_ENV;
    }

    protected function tearDown(): void {
        $_ENV = $this->env;
        unset($_SERVER['CHAPPY_TEST_VALUE']);
        $_POST = [];
        parent::tearDown();
    }

    public static function debugValues(): array {
        return [
            'true' => [true, true],
            'text true' => ['true', true],
            'one' => ['1', true],
            'false' => [false, false],
            'text false' => ['false', false],
            'off' => ['off', false],
            'empty' => ['', false],
            'typo' => ['flase', false],
        ];
    }

    /**
     * @dataProvider debugValues
     */
    #[DataProvider('debugValues')]
    public function test_debug_is_only_enabled_by_explicit_values(mixed $value, bool $expected): void {
        $_ENV['DEBUG'] = $value;
        $this->assertSame($expected, ErrorHandler::debugEnabled());
    }

    public function test_generic_page(): void {
        $this->assertStringContainsString('Something went wrong', ErrorHandler::errorPage());
        $this->assertFalse(json_decode(ErrorHandler::errorPage(true), true)['success']);
    }

    public function test_whoops_page_masks_sensitive_values(): void {
        // Built at runtime since whoops displays the source of this file.
        $secrets = array_map(fn($n) => bin2hex(random_bytes(12)), range(1, 2));
        $_ENV['CHAPPY_TEST_VALUE'] = $secrets[0];
        $_SERVER['CHAPPY_TEST_VALUE'] = $secrets[0];
        $_POST = ['password' => $secrets[1], 'username' => 'visible-name'];

        $handler = ErrorHandler::prettyPageHandler();
        $handler->handleUnconditionally(true);
        $whoops = new Run();
        $whoops->allowQuit(false);
        $whoops->writeToOutput(false);
        $whoops->pushHandler($handler);
        $html = $whoops->handleException(new Exception('Whoops test'));

        $this->assertStringContainsString('Whoops test', $html);
        $this->assertStringContainsString('visible-name', $html);
        foreach($secrets as $secret) {
            $this->assertStringNotContainsString($secret, $html);
        }
    }
}
