<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\Tests\Integration;

use Catlyn\Model\Asset;
use Catlyn\Model\Property;
use Catlyn\Model\User;
use Catlyn\Security\User\User as SecurityUser;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Vezo\CatlynWorkspaceBundle\Security\Permissions;

/**
 * The asset library browses, uploads, edits and deletes assets with Catlyn's asset rights.
 * Asset files live outside the database, so this test cleans up instead of rolling back.
 */
final class AssetLibraryTest extends IntegrationTestCase
{
    private Asset\Folder $root;

    /** @var list<User> */
    private array $users = [];

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGP8z8DAwMDAxMDAwMDAAAANHQEDasKb6QAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->rollBack();
        $this->root = Asset\Service::createFolderByPath('/ws-dam-' . bin2hex(random_bytes(4)));
    }

    protected function tearDown(): void
    {
        $this->root = Asset\Folder::getById($this->root->getId(), ['force' => true]) ?? $this->root;
        $this->root->delete();
        foreach ($this->users as $user) {
            $user->delete();
        }
        parent::tearDown();
    }

    private function login(bool $admin = true, array $permissions = ['assets']): string
    {
        $user = User::create(['parentId' => 0, 'name' => 'dam-' . bin2hex(random_bytes(4)), 'password' => null, 'active' => true, 'admin' => $admin]);
        $user->setPermissions([Permissions::ACCESS, ...$permissions]);
        $user->save();
        $this->users[] = $user;
        $this->client->loginUser(new SecurityUser($user), 'catlyn_workspace');
        $this->client->request('GET', $this->url('/'));
        preg_match('/"csrfToken":"([^"]+)"/', (string) $this->client->getResponse()->getContent(), $m);

        return $m[1] ?? '';
    }

    private function call(string $method, string $path, ?array $body = null, ?string $csrf = null, array $query = []): int
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if ($csrf !== null) {
            $server['HTTP_X_CATLYN_CSRF_TOKEN'] = $csrf;
        }
        $this->client->request($method, $this->url('/api/v1' . $path) . ($query ? '?' . http_build_query($query) : ''), [], [], $server, $body === null ? null : json_encode($body));

        return $this->client->getResponse()->getStatusCode();
    }

    private function json(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true);
    }

    private function image(string $name, ?Asset\Folder $in = null): Asset
    {
        return Asset::create(($in ?? $this->root)->getId(), ['filename' => $name, 'data' => base64_decode(self::PNG)]);
    }

    public function testNeedsTheAssetsPermission(): void
    {
        $this->login(false, []);

        self::assertSame(403, $this->call('GET', '/asset-library'));
        self::assertSame(403, $this->call('GET', '/asset-library/folders'));
    }

    public function testListsFoldersAndFiltersAssets(): void
    {
        $this->login();
        $sub = Asset\Service::createFolderByPath($this->root->getRealFullPath() . '/Datasheets');
        $this->image('front.png');
        $this->image('side.png');
        Asset::create($sub->getId(), ['filename' => 'manual.txt', 'data' => 'hello']);

        self::assertSame(200, $this->call('GET', '/asset-library/folders', query: ['parent' => $this->root->getId()]));
        self::assertSame(['Datasheets'], array_column($this->json()['folders'], 'name'));

        // the folder itself, then everything below it
        $this->call('GET', '/asset-library', query: ['folder' => $this->root->getId()]);
        self::assertSame(['front.png', 'side.png'], array_column($this->json()['assets'], 'filename'));
        $this->call('GET', '/asset-library', query: ['folder' => $this->root->getId(), 'deep' => 1]);
        self::assertSame(3, $this->json()['total']);
        $this->call('GET', '/asset-library', query: ['folder' => $this->root->getId(), 'deep' => 1, 'type' => 'image', 'q' => 'SIDE']);
        self::assertSame(['side.png'], array_column($this->json()['assets'], 'filename'));
        self::assertSame('png', $this->json()['assets'][0]['extension']);
        $this->call('GET', '/asset-library', query: ['folder' => $this->root->getId(), 'deep' => 1, 'limit' => 2, 'offset' => 2]);
        self::assertSame(['side.png'], array_column($this->json()['assets'], 'filename'));
    }

    public function testUploadsIntoAFolderWithAFreeName(): void
    {
        $csrf = $this->login();
        $this->image('photo.png');
        $tmp = tempnam(sys_get_temp_dir(), 'dam');
        file_put_contents($tmp, base64_decode(self::PNG));

        $this->client->request('POST', $this->url('/api/v1/asset-library/upload'), ['folderId' => $this->root->getId()],
            ['file' => new UploadedFile($tmp, 'photo.png', 'image/png', null, true)],
            ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_CATLYN_CSRF_TOKEN' => $csrf]);

        self::assertSame(201, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame('photo_1.png', $this->json()['asset']['filename']);
        self::assertSame('image', $this->json()['asset']['type']);
    }

    public function testEditsMetadataAndRenames(): void
    {
        $csrf = $this->login();
        $asset = $this->image('front.png');
        $this->image('taken.png');

        self::assertSame(200, $this->call('PATCH', '/asset-library/' . $asset->getId(), [
            'filename' => 'laptop-front.png',
            'metadata' => ['alt' => ['en' => 'Laptop, front', 'de' => 'Laptop, vorne'], 'title' => ['en' => 'Front']],
        ], $csrf), (string) $this->client->getResponse()->getContent());
        $detail = $this->json()['asset'];
        self::assertSame('laptop-front.png', $detail['filename']);
        self::assertSame('Laptop, vorne', $detail['metadata']['alt']['de']);
        self::assertSame('Front', $detail['metadata']['title']['en']);
        self::assertSame(['width' => 2, 'height' => 2], $detail['dimensions']);
        self::assertSame('Laptop, front', Asset::getById($asset->getId(), ['force' => true])->getMetadata('alt', 'en'));

        self::assertSame(422, $this->call('PATCH', '/asset-library/' . $asset->getId(), ['filename' => 'taken.png'], $csrf));
        self::assertArrayHasKey('name', $this->json()['errors']);
        self::assertSame(422, $this->call('PATCH', '/asset-library/' . $asset->getId(), ['filename' => 'a/b.png'], $csrf));
    }

    public function testAnAssetInUseIsOnlyDeletedWhenForced(): void
    {
        $csrf = $this->login();
        $used = $this->image('used.png');
        $user = $this->image('user.png');
        $property = new Property();
        $property->setType('asset')->setName('related')->setData($used)->setInheritable(false);
        $user->setProperties(['related' => $property]);
        $user->save();

        self::assertSame(200, $this->call('GET', '/asset-library/' . $used->getId()));
        self::assertSame(1, $this->json()['asset']['usage']['total']);
        self::assertSame(409, $this->call('DELETE', '/asset-library/' . $used->getId(), [], $csrf));
        self::assertSame('in_use', $this->json()['error']);
        self::assertSame(200, $this->call('DELETE', '/asset-library/' . $used->getId(), ['force' => true], $csrf));
        self::assertNull(Asset::getById($used->getId(), ['force' => true]));
    }

    public function testBulkMoveAndDelete(): void
    {
        $csrf = $this->login();
        $target = Asset\Service::createFolderByPath($this->root->getRealFullPath() . '/Target');
        $a = $this->image('a.png');
        $b = $this->image('b.png');

        self::assertSame(200, $this->call('POST', '/asset-library/bulk', ['action' => 'move', 'ids' => [$a->getId(), $b->getId()], 'folderId' => $target->getId()], $csrf));
        self::assertSame(['done' => 2, 'failed' => []], $this->json());
        self::assertSame($target->getId(), Asset::getById($a->getId(), ['force' => true])->getParentId());

        self::assertSame(200, $this->call('POST', '/asset-library/bulk', ['action' => 'delete', 'ids' => [$a->getId(), 999999999]], $csrf));
        self::assertSame(1, $this->json()['done']);
        self::assertSame([['id' => 999999999, 'reason' => 'not_found']], $this->json()['failed']);
    }

    public function testFoldersAreCreatedRenamedAndDeletedWithConfirmation(): void
    {
        $csrf = $this->login();
        self::assertSame(201, $this->call('POST', '/asset-library/folders', ['parentId' => $this->root->getId(), 'name' => 'Lifestyle'], $csrf));
        $id = $this->json()['folder']['id'];
        self::assertSame(422, $this->call('POST', '/asset-library/folders', ['parentId' => $this->root->getId(), 'name' => 'Lifestyle'], $csrf));

        self::assertSame(200, $this->call('PATCH', "/asset-library/folders/$id", ['name' => 'Moods'], $csrf));
        self::assertStringEndsWith('/Moods', $this->json()['folder']['path']);
        self::assertSame(422, $this->call('DELETE', "/asset-library/folders/$id", ['confirm' => 'Lifestyle'], $csrf));
        self::assertSame(200, $this->call('DELETE', "/asset-library/folders/$id", ['confirm' => 'Moods'], $csrf));
        self::assertSame(403, $this->call('DELETE', '/asset-library/folders/1', ['confirm' => ''], $csrf));
    }

    public function testWorkspacesLimitWhatAUserSees(): void
    {
        $open = Asset\Service::createFolderByPath($this->root->getRealFullPath() . '/Open');
        $closed = Asset\Service::createFolderByPath($this->root->getRealFullPath() . '/Closed');
        $this->image('visible.png', $open);
        $hidden = $this->image('hidden.png', $closed);

        $this->login(false);
        $user = end($this->users);
        $ws = new User\Workspace\Asset();
        $ws->setValues(['cid' => $open->getId(), 'cpath' => $open->getRealFullPath(), 'list' => true, 'view' => true]);
        $user->setWorkspacesAsset([$ws]);
        $user->save();

        $this->call('GET', '/asset-library', query: ['folder' => 1, 'deep' => 1, 'q' => 'png']);
        $names = array_column($this->json()['assets'], 'filename');
        self::assertContains('visible.png', $names);
        self::assertNotContains('hidden.png', $names);
        self::assertSame(403, $this->call('GET', '/asset-library/' . $hidden->getId()));
    }
}
