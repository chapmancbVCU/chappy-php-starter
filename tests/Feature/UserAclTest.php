<?php
namespace Tests\Feature;
use App\Models\Users;
use Console\Helpers\UserAcl;
use Core\DB;
use Core\Lib\Testing\ApplicationTestCase;
use Core\Lib\Utilities\Config;
use Core\Lib\Utilities\DateTime;
use Core\Models\ACL;
use Core\Services\ACLService;
use Core\Services\UserService;
use Symfony\Component\Console\Command\Command;

/**
 * Tests for assigning ACLs to users.
 */
class UserAclTest extends ApplicationTestCase {
    private const array DEFAULT_ACLS = ['Admin', 'DBInspector'];

    protected function tearDown(): void {
        Config::set('auth.first_user_acls', self::DEFAULT_ACLS);
        parent::tearDown();
    }

    private function createUser(string $username, array $acls = ['']): int {
        $now = DateTime::timeStamps();
        DB::getInstance()->insert('users', [
            'username' => $username, 'email' => "{$username}@example.com", 'password' => 'x', 
            'fname' => 'Test', 'lname' => 'User', 'description' => '', 'acl' => json_encode($acls), 
            'reset_password' => 0, 'inactive' => 0, 'login_attempts' => 0, 'deleted' => 0, 
            'created_at' => $now, 'updated_at' => $now
        ]);
        return (int)DB::getInstance()->lastID();
    }

    private function aclsOf(int $id): array {
        return Users::findById($id)->getAcls();
    }

    public function test_first_user_receives_acls_from_config(): void {
        DB::getInstance()->query('DELETE FROM users');
        Config::set('auth.first_user_acls', ['Admin', 'Streamer']);
        $this->assertSame('["Admin","Streamer"]', ACLService::setAclAtRegistration());
        $this->assertArrayHasKey('Streamer', ACL::getOptionsForForm());

        $this->createUser('first_user');
        $this->assertSame('[""]', ACLService::setAclAtRegistration());
    }

    public function test_admin_with_other_acls_is_not_deleted(): void {
        $admin = $this->createUser('test_admin', ['Admin', 'DBInspector']);
        $user = $this->createUser('test_user');

        UserService::deleteIfAllowed($admin);
        UserService::deleteIfAllowed($user);

        $this->assertNotFalse(Users::findById($admin));
        $this->assertFalse(Users::findById($user));
    }

    public function test_command_adds_and_removes_acls(): void {
        $id = $this->createUser('test_user');

        $this->assertSame(Command::SUCCESS, UserAcl::update('test_user', ['Admin', 'DBInspector']));
        $this->assertSame(['Admin', 'DBInspector'], $this->aclsOf($id));

        $this->assertSame(Command::SUCCESS, UserAcl::update('test_user', [], ['Admin']));
        $this->assertSame(['DBInspector'], $this->aclsOf($id));

        UserAcl::update('test_user', [], ['DBInspector']);
        $this->assertSame([''], $this->aclsOf($id));
    }

    public function test_command_rejects_acls_that_would_not_work(): void {
        $id = $this->createUser('test_user');
        foreach(['admin', 'LoggedIn', 'Missing'] as $acl) {
            $this->assertSame(Command::INVALID, UserAcl::update('test_user', ['DBInspector', $acl]));
        }
        $this->assertSame(Command::FAILURE, UserAcl::update('no_such_user', ['Admin']));
        $this->assertSame([''], $this->aclsOf($id));
    }

    public function test_acl_that_is_assigned_is_not_deleted(): void {
        ACLService::createIfMissing('DBInspector');
        $acl = ACL::findFirst(['conditions' => 'acl = ?', 'bind' => ['DBInspector']]);
        $this->createUser('test_user', ['DBInspector']);
        $this->assertFalse(ACLService::deleteIfAllowed($acl->id));

        UserAcl::update('test_user', [], ['DBInspector']);
        $this->assertTrue(ACLService::deleteIfAllowed($acl->id));
    }
}
