<?php
namespace Tests\Unit;
use Core\Lib\FileSystem\Uploads;
use Core\Model;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for rejecting files that are not allowed.
 */
class UploadsTest extends TestCase {
    /** A valid image that is 1 pixel. */
    private const string PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private string $file;
    private Model $model;

    protected function setUp(): void {
        parent::setUp();
        $this->file = tempnam(sys_get_temp_dir(), 'upload');
        $this->model = new class extends Model {
            protected static string $_table = 'test';
            public static function getAllowedFileTypes(): array { return ['image/png', 'application/pdf']; }
            public static function getMaxAllowedFileSize(): int { return 1000; }
        };
    }

    protected function tearDown(): void {
        unlink($this->file);
        $_FILES = [];
        parent::tearDown();
    }

    private function upload(string $name, string $contents): ?Uploads {
        file_put_contents($this->file, $contents);
        $_FILES['image'] = [
            'name' => $name, 
            'tmp_name' => $this->file, 
            'size' => strlen($contents), 
            'error' => UPLOAD_ERR_OK, 
            'type' => 'image/png'
        ];
        return Uploads::handleUpload('image', $this->model::class, sys_get_temp_dir(), '1KB', $this->model);
    }

    public function test_allowed_file_is_accepted(): void {
        $this->assertInstanceOf(Uploads::class, $this->upload('photo.PNG', base64_decode(self::PNG)));
        $this->assertSame([], $this->model->getErrorMessages());
        $this->assertTrue($this->model->validationPassed());
        $this->assertNotNull($this->upload('example.com.png', base64_decode(self::PNG)));
    }

    public function test_wrong_type_is_rejected(): void {
        $this->assertNull($this->upload('photo.png', '<?php echo 1;'));
        $this->assertNotEmpty($this->model->getErrorMessages());
        $this->assertFalse($this->model->validationPassed());
    }

    public static function unsafeNames(): array {
        return [
            ['photo.php'], ['photo.PHP'], ['photo.phtml'], ['photo.phar'], ['photo.php.png'], 
            ['photo.html'], ['.htaccess'], ['photo'], ['photo.pdf'], ['photo.php::$DATA'], ["photo.php\0.png"]
        ];
    }

    /** @dataProvider unsafeNames */
    #[DataProvider('unsafeNames')]
    public function test_image_with_unsafe_name_is_rejected(string $name): void {
        $image = base64_decode(self::PNG) . '<?php echo 1;';
        $this->assertNull($this->upload($name, $image));
        $this->assertFalse($this->model->validationPassed());
    }

    public function test_unsafe_name_is_rejected_when_saving(): void {
        $upload = $this->upload('photo.png', base64_decode(self::PNG));
        $this->assertFalse($upload->upload('images', 'photo.php', $this->file));
    }

    public function test_empty_slot_does_not_skip_other_files(): void {
        file_put_contents($this->file, '<?php echo 1;');
        $_FILES['image'] = [
            'name' => ['', 'photo.png'],
            'tmp_name' => ['', $this->file],
            'size' => [0, 13],
            'error' => [UPLOAD_ERR_NO_FILE, UPLOAD_ERR_OK],
            'type' => ['', 'image/png']
        ];
        $upload = Uploads::handleUpload(
            'image', $this->model::class, sys_get_temp_dir(), '1KB', $this->model, Uploads::MULTIPLE
        );
        $this->assertNull($upload);
        $this->assertFalse($this->model->validationPassed());
    }

    public function test_no_files_is_not_an_error(): void {
        $_FILES['image'] = [
            'name' => [''], 'tmp_name' => [''], 'size' => [0], 'error' => [UPLOAD_ERR_NO_FILE], 'type' => ['']
        ];
        $upload = Uploads::handleUpload(
            'image', $this->model::class, sys_get_temp_dir(), '1KB', $this->model, Uploads::MULTIPLE
        );
        $this->assertNull($upload);
        $this->assertTrue($this->model->validationPassed());
    }

    public function test_file_over_the_server_limit_is_reported(): void {
        $_FILES['image'] = [
            'name' => 'big.png', 'tmp_name' => '', 'size' => 0, 'error' => UPLOAD_ERR_INI_SIZE, 'type' => ''
        ];
        $upload = Uploads::handleUpload('image', $this->model::class, sys_get_temp_dir(), '1KB', $this->model);

        $this->assertNull($upload);
        $this->assertFalse($this->model->validationPassed());
        $this->assertStringContainsString('too large', json_encode($this->model->getErrorMessages()));
    }

    public function test_optional_file_that_was_not_chosen_is_not_an_error(): void {
        $noFile = ['name' => '', 'tmp_name' => '', 'size' => 0, 'error' => UPLOAD_ERR_NO_FILE, 'type' => ''];
        foreach([['image' => $noFile], []] as $files) {
            $_FILES = $files;
            $this->assertNull(Uploads::handleUpload('image', $this->model::class, sys_get_temp_dir(), '1KB', $this->model));
            $this->assertTrue($this->model->validationPassed());
        }
    }
}
