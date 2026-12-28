<?php
namespace Tests\Unit;
use Core\FormHelper;
use Core\Input;
use Core\Lib\Http\JsonResponse;
use Core\Lib\Utilities\Html;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for reading text without encoding it, and displaying it safely.
 */
class InputTest extends TestCase {
    private const string TEXT = "O'Brien & Co <b>";
    private const string ENCODED = 'O&#039;Brien &amp; Co &lt;b&gt;';

    private object $api;

    protected function setUp(): void {
        parent::setUp();
        $this->api = new class { use JsonResponse; };
    }

    protected function tearDown(): void {
        $_REQUEST = [];
        ($this->api::class)::$rawInputOverride = null;
        parent::tearDown();
    }

    public function test_raw_returns_text_as_typed(): void {
        $_REQUEST = ['name' => ' ' . self::TEXT . ' ', 'tags' => ['a&b', ["c'd"]]];
        $input = new Input();

        $this->assertSame(self::TEXT, $input->raw('name'));
        $this->assertSame(['a&b', ["c'd"]], $input->raw('tags'));
        $this->assertSame(['name' => self::TEXT, 'tags' => ['a&b', ["c'd"]]], $input->raw());
        $this->assertSame('', $input->raw('missing'));
    }

    public function test_get_still_encodes(): void {
        $_REQUEST = ['name' => self::TEXT];
        $this->assertSame(self::ENCODED, (new Input())->get('name'));
    }

    public function test_raw_removes_text_that_is_not_utf8(): void {
        $_REQUEST = ['name' => "bad \xB1 text"];
        $this->assertSame('', (new Input())->raw('name'));
    }

    public function test_raw_json_keeps_types(): void {
        $data = ['name' => self::TEXT, 'count' => 5, 'active' => false, 'note' => null];
        ($this->api::class)::$rawInputOverride = json_encode($data);

        $this->assertSame($data, $this->api->raw());
        $this->assertSame(self::TEXT, $this->api->raw('name'));
        $this->assertFalse($this->api->raw('active'));
        $this->assertNull($this->api->raw('note'));
        $this->assertSame('', $this->api->raw('missing'));
    }

    public function test_raw_json_that_is_not_an_object(): void {
        ($this->api::class)::$rawInputOverride = '"text"';
        $this->assertSame([], $this->api->raw());
    }

    public static function textValues(): array {
        return [[self::TEXT], [self::ENCODED]];
    }

    /** @dataProvider textValues */
    #[DataProvider('textValues')]
    public function test_forms_escape_once(string $value): void {
        $this->assertStringContainsString('value="' . self::ENCODED . '"', FormHelper::inputBlock('text', 'Name', 'name', $value));
        $this->assertStringContainsString('value="' . self::ENCODED . '"', FormHelper::hidden('name', $value));
        $this->assertStringContainsString('>' . self::ENCODED . '</textarea>', FormHelper::textareaBlock('Name', 'name', $value));
        $this->assertStringContainsString('>' . self::ENCODED . '</option>', FormHelper::optionsForSelect(['a' => $value], 'a'));
        $this->assertSame(self::ENCODED, e($value, false));
    }

    public function test_form_value_can_not_add_html(): void {
        $html = FormHelper::inputBlock('text', 'Name', 'name', '"><script>alert(1)</script>');
        $this->assertStringNotContainsString('<script', $html);
    }

    public static function unsafeHtml(): array {
        return [
            ['<p>Hi</p><img src="x" onerror="alert(1)">'],
            ['<p>Hi</p><script>alert(1)</script>'],
            ['<p>Hi</p><a href="javascript:alert(1)">x</a>'],
            ['<p>Hi</p><a href="java&#10;script:alert(1)">x</a>'],
            ['<p>Hi</p><svg onload="alert(1)"><animate onbegin="alert(1)"></svg>'],
            ['<p>Hi</p><iframe srcdoc="<script>alert(1)</script>"></iframe>'],
            ['<p style="background:url(javascript:alert(1))">Hi</p>'],
        ];
    }

    /** @dataProvider unsafeHtml */
    #[DataProvider('unsafeHtml')]
    public function test_clean_removes_scripts(string $html): void {
        foreach([$html, FormHelper::sanitize($html)] as $value) {
            $clean = Html::clean($value);
            $this->assertStringContainsString('<p>Hi</p>', $clean);
            $this->assertStringNotContainsString('alert', $clean);
        }
    }

    public function test_clean_keeps_formatting(): void {
        $html = '<h2>Me</h2><p><strong>Tom</strong> &amp; <em>Ann</em></p><ul><li>One</li></ul>';
        $this->assertSame($html, Html::clean($html));
        $this->assertSame($html, Html::clean(FormHelper::sanitize($html)));
        $this->assertSame('', Html::clean(null));
        $this->assertStringContainsString('src="/images/a.png"', Html::clean('<img src="/images/a.png">'));
    }
}
