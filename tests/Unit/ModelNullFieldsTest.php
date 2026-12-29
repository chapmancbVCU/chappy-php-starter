<?php
namespace Tests\Unit;
use Core\Model;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for saving fields that were changed to null.
 */
class ModelNullFieldsTest extends TestCase {
    /**
     * Loads a record the same way as the find function.
     */
    private function load(string $columns = '*'): NullFieldsModel {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE test (id INTEGER, name TEXT, notes TEXT, phone TEXT)');
        $pdo->exec("INSERT INTO test VALUES (1, 'Tom', 'Hello', NULL)");
        return $pdo->query("SELECT {$columns} FROM test")->fetchAll(PDO::FETCH_CLASS, NullFieldsModel::class)[0];
    }

    public function test_field_changed_to_null_is_saved(): void {
        $model = $this->load();
        $model->notes = null;
        $this->assertTrue($model->save());
        $this->assertSame(['name' => 'Tom', 'notes' => null], $model->saved);
    }

    public function test_columns_that_were_not_loaded_are_not_erased(): void {
        $model = $this->load('id, name');
        $model->name = 'Ann';
        $model->save();
        $this->assertSame(['name' => 'Ann'], $model->saved);
    }

    public function test_unset_field_is_left_out(): void {
        $model = $this->load();
        unset($model->notes);
        $model->save();
        $this->assertSame(['name' => 'Tom'], $model->saved);
    }

    public function test_new_record_uses_database_defaults(): void {
        $model = new NullFieldsModel();
        $model->name = 'Tom';
        $model->notes = null;
        $this->assertSame(['name' => 'Tom'], $model->getColumnsForSave());
    }

    public function test_value_set_after_loading_can_be_changed_to_null(): void {
        $model = $this->load();
        $model->phone = '555';
        $model->save();
        $model->phone = null;
        $model->save();
        $this->assertArrayHasKey('phone', $model->saved);
        $this->assertNull($model->saved['phone']);

        // It is already null in the database.
        $model->save();
        $this->assertArrayNotHasKey('phone', $model->saved);
    }
}

/**
 * Captures the fields that would be sent to the database.
 */
class NullFieldsModel extends Model {
    protected static string $_table = 'test';
    public $name;
    public $notes;
    public $phone;
    public array $saved = [];

    public static function getColumns(): array {
        return array_map(fn($name) => (object)['name' => $name], ['id', 'name', 'notes', 'phone']);
    }

    public function update(array $fields): bool {
        $this->saved = $fields;
        return true;
    }
}
