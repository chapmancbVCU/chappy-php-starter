<?php
namespace Tests\Unit;
use Core\Helper;
use Core\Lib\Http\JsonResponse;
use Core\Lib\Testing\JsonTesting;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the features that feature tests use for JSON requests.
 */
class JsonTestingTest extends TestCase {
    protected function tearDown(): void {
        JsonTesting::reset();
        parent::tearDown();
    }

    public function test_settings_are_shared_with_classes_that_use_the_trait(): void {
        $controller = new class { use JsonResponse; };
        JsonTesting::$enabled = true;
        JsonTesting::$body = json_encode(['name' => 'Chad']);

        ob_start();
        $controller->jsonResponse(['name' => $controller->get('name')], 201);
        $response = ob_get_clean();

        // The test run would end here if the response called exit.
        $this->assertSame(['name' => 'Chad'], json_decode($response, true));
        $this->assertSame(201, JsonTesting::$status);
    }

    public function test_current_page_without_a_request(): void {
        $uri = $_SERVER['REQUEST_URI'] ?? null;
        unset($_SERVER['REQUEST_URI']);
        try {
            $this->assertSame('', Helper::currentPage());
        } finally {
            if($uri !== null) $_SERVER['REQUEST_URI'] = $uri;
        }
    }
}
