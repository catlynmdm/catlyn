<?php

declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md and NOTICE.md which are distributed with this source code.
 *
 * @copyright  Copyright (c) Catlyn contributors and the original authors (see NOTICE.md)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */

namespace Catlyn\Tests\Model\Asset\WebDAV;

use Catlyn;
use Catlyn\Model\Asset;
use Catlyn\Model\User;
use Catlyn\Security\User\TokenStorageUserResolver;
use Catlyn\Security\User\User as SecurityUser;
use Catlyn\Tests\Support\Test\ModelTestCase;
use Sabre\DAV\Exception\Forbidden;
use Sabre\DAV\Exception\NotAuthenticated;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * WebDAV MOVE (rename, move, overwrite) and DELETE check the asset permissions of the current user.
 */
class WebDavPermissionsTest extends ModelTestCase
{
    private Asset\Folder $folder;

    private Asset\Folder $target;

    private ?User $user = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = $this->createFolder('webdav-source', 1);
        $this->target = $this->createFolder('webdav-target', 1);
        $this->createImage('a.gif', $this->folder);
        $this->createImage('b.gif', $this->folder);
    }

    protected function tearDown(): void
    {
        $this->tokenStorage()->setToken(null);
        $this->user?->delete();
        $this->user = null;

        parent::tearDown();
    }

    private function createFolder(string $key, int $parentId): Asset\Folder
    {
        $folder = new Asset\Folder();
        $folder->setKey($key);
        $folder->setParentId($parentId);
        $folder->save();

        return $folder;
    }

    private function createImage(string $key, Asset\Folder $parent): Asset
    {
        $asset = new Asset\Image();
        $asset->setKey($key);
        $asset->setParentId($parent->getId());
        $asset->setData('data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==');
        $asset->setFilename($key);
        $asset->save();

        return $asset;
    }

    /**
     * @param array<int, array<string, bool>> $workspaces asset id => permissions
     */
    private function loginAs(array $workspaces): void
    {
        $user = new User();
        $user->setName('webdav-test-' . uniqid());
        $user->setPermissions(['assets']);

        $assetWorkspaces = [];
        foreach ($workspaces as $id => $permissions) {
            $asset = Asset::getById($id, ['force' => true]);
            $assetWorkspaces[] = (new User\Workspace\Asset())->setValues(array_merge(
                ['cId' => $id, 'cPath' => $asset->getRealFullPath()],
                $permissions
            ));
        }
        $user->setWorkspacesAsset($assetWorkspaces);
        $user->save();
        $this->user = $user;

        $this->tokenStorage()->setToken(
            new UsernamePasswordToken(new SecurityUser($user), 'catlyn_webdav', ['ROLE_CATLYN_USER'])
        );
    }

    private function tokenStorage(): TokenStorageInterface
    {
        // the token storage is private; reach it through the resolver that WebDAV uses
        $resolver = Catlyn::getContainer()->get(TokenStorageUserResolver::class);

        return (new \ReflectionProperty($resolver, 'tokenStorage'))->getValue($resolver);
    }

    private function tree(): Asset\WebDAV\Tree
    {
        return new Asset\WebDAV\Tree(new Asset\WebDAV\Folder(Asset::getById(1)));
    }

    private function exists(string $path): bool
    {
        return Asset::getByPath($path, ['force' => true]) instanceof Asset;
    }

    public function testMoveNeedsAnAuthenticatedUser(): void
    {
        try {
            $this->tree()->move('webdav-source/a.gif', 'webdav-source/b.gif');
            $this->fail('MOVE without a user must fail');
        } catch (NotAuthenticated) {
        }

        $this->assertTrue($this->exists('/webdav-source/a.gif'));
        $this->assertTrue($this->exists('/webdav-source/b.gif'));
    }

    public function testOverwriteNeedsPermissions(): void
    {
        $this->loginAs([$this->folder->getId() => ['list' => true, 'view' => true]]);

        try {
            $this->tree()->move('webdav-source/a.gif', 'webdav-source/b.gif');
            $this->fail('Overwriting without permissions must fail');
        } catch (Forbidden) {
        }

        $this->assertTrue($this->exists('/webdav-source/a.gif'));
        $this->assertTrue($this->exists('/webdav-source/b.gif'));
    }

    public function testRenameNeedsRenamePermission(): void
    {
        $this->loginAs([$this->folder->getId() => ['list' => true, 'view' => true]]);

        try {
            $this->tree()->move('webdav-source/a.gif', 'webdav-source/c.gif');
            $this->fail('Renaming without permission must fail');
        } catch (Forbidden) {
        }

        $this->assertTrue($this->exists('/webdav-source/a.gif'));
        $this->assertFalse($this->exists('/webdav-source/c.gif'));
    }

    public function testRenameWithPermission(): void
    {
        $this->loginAs([$this->folder->getId() => ['list' => true, 'view' => true, 'rename' => true]]);

        $this->tree()->move('webdav-source/a.gif', 'webdav-source/c.gif');

        $this->assertFalse($this->exists('/webdav-source/a.gif'));
        $this->assertTrue($this->exists('/webdav-source/c.gif'));
    }

    public function testMoveNeedsCreatePermissionOnTarget(): void
    {
        $this->loginAs([
            $this->folder->getId() => ['list' => true, 'view' => true, 'settings' => true, 'rename' => true],
            $this->target->getId() => ['list' => true, 'view' => true],
        ]);

        try {
            $this->tree()->move('webdav-source/a.gif', 'webdav-target/a.gif');
            $this->fail('Moving without "create" on the target must fail');
        } catch (Forbidden) {
        }

        $this->assertTrue($this->exists('/webdav-source/a.gif'));
        $this->assertFalse($this->exists('/webdav-target/a.gif'));
    }

    public function testMoveWithPermissions(): void
    {
        $this->loginAs([
            $this->folder->getId() => ['list' => true, 'view' => true, 'settings' => true],
            $this->target->getId() => ['list' => true, 'view' => true, 'create' => true],
        ]);

        $this->tree()->move('webdav-source/a.gif', 'webdav-target/a.gif');

        $this->assertFalse($this->exists('/webdav-source/a.gif'));
        $this->assertTrue($this->exists('/webdav-target/a.gif'));
    }

    public function testFolderDeleteNeedsDeletePermissionOnChildren(): void
    {
        $protected = Asset::getByPath('/webdav-source/b.gif', ['force' => true]);
        $this->loginAs([
            $this->folder->getId() => ['list' => true, 'view' => true, 'delete' => true],
            $protected->getId() => ['list' => true, 'view' => true, 'delete' => false],
        ]);

        try {
            (new Asset\WebDAV\Folder($this->folder))->delete();
            $this->fail('Deleting a folder with protected children must fail');
        } catch (Forbidden) {
        }

        $this->assertTrue($this->exists('/webdav-source/a.gif'));
        $this->assertTrue($this->exists('/webdav-source/b.gif'));
    }
}
