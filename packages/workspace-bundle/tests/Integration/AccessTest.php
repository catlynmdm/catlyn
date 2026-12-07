<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\Tests\Integration;

use Catlyn\Model\User;
use Catlyn\Security\User\User as SecurityUser;
use Vezo\CatlynWorkspaceBundle\Security\Permissions;

/**
 * User and role management: who may change what, that changes land in the same tables
 * the classic admin reads, and that a role's limits apply to its users.
 */
final class AccessTest extends IntegrationTestCase
{
    private function user(array $permissions, bool $admin = false, array $roles = []): User
    {
        $user = User::create([
            'parentId' => 0,
            'name' => 'access-test-' . bin2hex(random_bytes(4)),
            'password' => null,
            'active' => true,
            'admin' => $admin,
        ]);
        $user->setPermissions($permissions);
        $user->setRoles($roles);
        $user->save();

        return $user;
    }

    private function manager(array $extra = []): User
    {
        $user = $this->user([Permissions::ACCESS, 'users', 'objects', ...$extra]);
        $ws = new User\Workspace\DataObject();
        $ws->setValues(['cpath' => '/', 'cid' => 1, 'list' => true, 'view' => true]);
        $ws->setUserId((int) $user->getId());
        $user->setWorkspacesObject([$ws]);
        $user->save();

        return $user;
    }

    private function login(User $user): string
    {
        $this->client->loginUser(new SecurityUser($user), 'catlyn_workspace');
        $this->client->request('GET', $this->url('/'));
        preg_match('/"csrfToken":"([^"]+)"/', (string) $this->client->getResponse()->getContent(), $m);

        return $m[1] ?? '';
    }

    private function call(string $method, string $path, ?array $body = null, ?string $csrf = null): int
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if ($csrf !== null) {
            $server['HTTP_X_CATLYN_CSRF_TOKEN'] = $csrf;
        }
        $this->client->request($method, $this->url('/api/v1' . $path), [], [], $server, $body === null ? null : json_encode($body));

        return $this->client->getResponse()->getStatusCode();
    }

    private function body(): string
    {
        return (string) $this->client->getResponse()->getContent();
    }

    private function json(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true);
    }

    private function fresh(int $id): User\AbstractUser
    {
        \Catlyn\Cache\RuntimeCache::clear();

        return User\AbstractUser::getById($id);
    }

    public function testNeedsUsersPermission(): void
    {
        $this->login($this->user([Permissions::ACCESS, 'objects']));

        self::assertSame(403, $this->call('GET', '/access/users'), $this->body());
        self::assertSame(403, $this->call('GET', '/access/roles'), $this->body());
        self::assertSame(403, $this->call('GET', '/access/meta'), $this->body());
    }

    public function testMenuShowsAdministrationOnlyToManagers(): void
    {
        $this->login($this->user([Permissions::ACCESS, 'objects']));
        $this->call('GET', '/menu');
        self::assertStringNotContainsString('"/users"', (string) $this->client->getResponse()->getContent());

        $this->login($this->manager());
        $this->call('GET', '/menu');
        self::assertStringContainsString('"/users"', (string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('"/roles"', (string) $this->client->getResponse()->getContent());
    }

    public function testCreateUserWritesTheSameTablesAsTheClassicAdmin(): void
    {
        $csrf = $this->login($this->manager());

        self::assertSame(201, $this->call('POST', '/access/users', [
            'username' => 'access-new-' . bin2hex(random_bytes(3)),
            'firstname' => 'Ada',
            'email' => 'ada@example.com',
            'permissions' => ['objects'],
            'workspaces' => ['object' => [['path' => '/Products', 'list' => true, 'view' => true, 'lEdit' => ['en']]]],
        ], $csrf), $this->body());
        $id = $this->json()['user']['id'];

        $user = $this->fresh($id);
        self::assertInstanceOf(User::class, $user);
        self::assertSame(['objects'], $user->getPermissions());
        $ws = $user->getWorkspacesObject();
        self::assertCount(1, $ws);
        self::assertSame('/Products', $ws[0]->getCpath());
        self::assertTrue($ws[0]->getView());
        self::assertSame('en', $ws[0]->getLEdit());

        $this->call('GET', '/access/audit?type=user&id=' . $id);
        self::assertSame('create', $this->json()['entries'][0]['action'] ?? null);
    }

    public function testCannotGrantWhatYouDoNotHave(): void
    {
        $csrf = $this->login($this->manager());
        $target = $this->user(['objects']);

        self::assertSame(403, $this->call('PUT', '/access/users/' . $target->getId(), ['permissions' => ['objects', 'classes']], $csrf), $this->body());
        self::assertStringContainsString('classes', $this->json()['message']);
        self::assertSame(['objects'], $this->fresh((int) $target->getId())->getPermissions(), 'nothing was saved');

        self::assertSame(403, $this->call('PUT', '/access/users/' . $target->getId(), ['admin' => true], $csrf), $this->body());

        // taking away is fine
        self::assertSame(200, $this->call('PUT', '/access/users/' . $target->getId(), ['permissions' => []], $csrf), $this->body());
    }

    public function testCannotAssignRoleWithMoreRights(): void
    {
        $role = User\Role::create(['parentId' => 0, 'name' => 'access-role-' . bin2hex(random_bytes(3))]);
        $role->setPermissions(['classes']);
        $role->save();
        $csrf = $this->login($this->manager());
        $target = $this->user([]);

        self::assertSame(403, $this->call('PUT', '/access/users/' . $target->getId(), ['roles' => [$role->getId()]], $csrf), $this->body());
    }

    public function testOnlyAdminsTouchAdmins(): void
    {
        $admin = $this->user([], true);
        $csrf = $this->login($this->manager());

        self::assertSame(403, $this->call('GET', '/access/users/' . $admin->getId()), $this->body());
        self::assertSame(403, $this->call('DELETE', '/access/users/' . $admin->getId(), null, $csrf), $this->body());
    }

    public function testNoSelfLockout(): void
    {
        $me = $this->manager();
        $csrf = $this->login($me);

        self::assertSame(403, $this->call('PUT', '/access/users/' . $me->getId(), ['active' => false], $csrf), $this->body());
        self::assertSame(403, $this->call('PUT', '/access/users/' . $me->getId(), ['permissions' => [Permissions::ACCESS, 'objects']], $csrf), $this->body());
        self::assertSame(403, $this->call('DELETE', '/access/users/' . $me->getId(), null, $csrf), $this->body());
    }

    public function testValidation(): void
    {
        $csrf = $this->login($this->manager());

        self::assertSame(422, $this->call('POST', '/access/users', ['username' => 'x y'], $csrf), $this->body());
        self::assertArrayHasKey('username', $this->json()['errors']);
        self::assertSame(422, $this->call('POST', '/access/users', ['username' => 'access-ok-' . bin2hex(random_bytes(3)), 'permissions' => ['no_such_permission']], $csrf), $this->body());
        self::assertArrayHasKey('permissions', $this->json()['errors']);
        self::assertSame(422, $this->call('POST', '/access/users', ['username' => 'access-ok-' . bin2hex(random_bytes(3)), 'workspaces' => ['object' => [['path' => '/does/not/exist']]]], $csrf), $this->body());
        self::assertSame(0, $this->countSql("SELECT COUNT(*) FROM users WHERE name LIKE 'access-ok-%'"), 'failed creates leave nothing behind');
    }

    public function testRoleLimitsApplyToItsUsers(): void
    {
        $admin = $this->user([], true);
        $csrf = $this->login($admin);

        self::assertSame(201, $this->call('POST', '/access/roles', [
            'name' => 'access-products-' . bin2hex(random_bytes(3)),
            'description' => 'Sees products only',
            'permissions' => [Permissions::ACCESS, 'objects'],
            'workspaces' => ['object' => [['path' => '/Products', 'list' => true, 'view' => true]]],
        ], $csrf), $this->body());
        $roleId = $this->json()['role']['id'];
        self::assertSame(['/Products'], array_column($this->json()['role']['state']['workspaces']['object'], 'path'), $this->body());
        self::assertSame('Sees products only', $this->json()['role']['description']);

        $member = $this->user([], false, [$roleId]);
        $this->call('GET', '/access/users/' . $member->getId() . '/effective');
        $effective = $this->json();
        self::assertSame(['/Products'], array_column($effective['workspaces']['object'], 'path'), $this->body());
        self::assertNotSame(['user'], $effective['workspaces']['object'][0]['source']);

        $this->login($member);
        self::assertSame(200, $this->call('GET', '/classes/Device/objects?pageSize=1'), $this->body());
        self::assertSame(0, $this->json()['total']);
        self::assertSame(200, $this->call('GET', '/classes/Product/objects?pageSize=1'), $this->body());
        self::assertSame($this->countSql("SELECT COUNT(*) FROM objects WHERE className = 'Product'"), $this->json()['total']);

        // the change shows up right away
        $csrf = $this->login($admin);
        self::assertSame(200, $this->call('PUT', "/access/roles/$roleId", ['workspaces' => ['object' => [['path' => '/Devices', 'list' => true, 'view' => true]]]], $csrf), $this->body());
        $this->login($member);
        $this->call('GET', '/classes/Product/objects?pageSize=1');
        self::assertSame(0, $this->json()['total']);
    }

    public function testLockedRolesAreForAdminsOnly(): void
    {
        $role = User\Role::create(['parentId' => 0, 'name' => 'access-locked-' . bin2hex(random_bytes(3))]);
        $csrf = $this->login($this->user([], true));
        self::assertSame(200, $this->call('PUT', '/access/roles/' . $role->getId(), ['locked' => true], $csrf), $this->body());

        $csrf = $this->login($this->manager());
        self::assertSame(403, $this->call('PUT', '/access/roles/' . $role->getId(), ['description' => 'x'], $csrf), $this->body());
        self::assertSame(403, $this->call('DELETE', '/access/roles/' . $role->getId(), null, $csrf), $this->body());
    }

    public function testRoleNameWithSpacesIsAFieldError(): void
    {
        $csrf = $this->login($this->manager());
        self::assertSame(422, $this->call('POST', '/access/roles', ['name' => 'Device editors'], $csrf), $this->body());
        self::assertArrayHasKey('name', $this->json()['errors']);
    }

    public function testDuplicateRole(): void
    {
        $source = User\Role::create(['parentId' => 0, 'name' => 'access-src-' . bin2hex(random_bytes(3))]);
        $source->setPermissions(['objects']);
        $source->setClasses([(string) $this->db->fetchOne("SELECT id FROM classes WHERE name = 'Product'")]);
        $source->save();
        $csrf = $this->login($this->user([], true));

        self::assertSame(201, $this->call('POST', '/access/roles', ['name' => 'access-copy-' . bin2hex(random_bytes(3)), 'copyFrom' => $source->getId()], $csrf), $this->body());
        $copy = $this->fresh($this->json()['role']['id']);
        self::assertSame($source->getPermissions(), $copy->getPermissions());
        self::assertSame($source->getClasses(), $copy->getClasses());
    }

    public function testTemporaryPasswordWorks(): void
    {
        $target = $this->user(['objects']);
        $csrf = $this->login($this->manager());

        self::assertSame(200, $this->call('POST', '/access/users/' . $target->getId() . '/reset-password', ['mode' => 'temporary'], $csrf), $this->body());
        $password = $this->json()['password'];
        self::assertTrue(\Catlyn\Tool\Authentication::verifyPassword($this->fresh((int) $target->getId()), $password));
    }
}
