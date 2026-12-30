<?php
namespace Tests\Feature;
use Console\Helpers\Migrate;
use Core\DB;
use Core\Lib\Testing\ApplicationTestCase;

/**
 * Tests for running migrations more than one time.
 */
class MigrateTest extends ApplicationTestCase {
    private function migrations(): array {
        return array_column(DB::getInstance()->query('SELECT migration FROM migrations ORDER BY id')->results(), 'migration');
    }

    public function test_count_includes_rows_from_select(): void {
        $db = DB::getInstance();
        $this->assertGreaterThan(0, $db->query('SELECT * FROM migrations')->count());
        $this->assertSame(0, $db->query('SELECT * FROM migrations WHERE id = 0')->count());
        $this->assertTrue($db->tableExists('migrations'));
        $this->assertFalse($db->tableExists('missing_table'));
    }

    public function test_migrations_only_run_one_time(): void {
        $migrations = $this->migrations();
        $this->assertNotEmpty($migrations);

        Migrate::migrate();
        $this->assertSame($migrations, $this->migrations());
    }

    public function test_duplicate_records_are_removed(): void {
        $migrations = $this->migrations();
        foreach($migrations as $migration) {
            DB::getInstance()->insert('migrations', ['migration' => $migration, 'batch' => 1]);
        }

        Migrate::migrate();
        $this->assertSame($migrations, $this->migrations());
    }
}
