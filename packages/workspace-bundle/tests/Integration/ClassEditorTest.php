<?php

declare(strict_types=1);

namespace Vezo\CatlynWorkspaceBundle\Tests\Integration;

use Catlyn\Model\DataObject\ClassDefinition;
use Catlyn\Model\User;
use Catlyn\Security\User\User as SecurityUser;
use Vezo\CatlynWorkspaceBundle\Security\Permissions;

/**
 * The class editor saves like the classic admin: PHP class and table columns follow,
 * removing fields needs a confirmation, and every save leaves a backup.
 * Class saves run DDL, which commits, so this test cleans up instead of rolling back.
 */
final class ClassEditorTest extends IntegrationTestCase
{
    /** @var list<string> */
    private array $classes = [];

    /** @var list<User> */
    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->rollBack();
    }

    protected function tearDown(): void
    {
        foreach ($this->classes as $name) {
            $class = ClassDefinition::getByName($name);
            if ($class) {
                $this->db->executeStatement('DELETE FROM catlyn_workspace_class_backup WHERE class_id = ?', [$class->getId()]);
                $class->delete();
            }
        }
        foreach ($this->users as $user) {
            $user->delete();
        }
        parent::tearDown();
    }

    private function login(array $permissions = ['classes']): string
    {
        $user = User::create(['parentId' => 0, 'name' => 'class-editor-' . bin2hex(random_bytes(4)), 'password' => null, 'active' => true]);
        $user->setPermissions([Permissions::ACCESS, 'objects', ...$permissions]);
        $user->save();
        $this->users[] = $user;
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

    private function json(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true);
    }

    private function body(): string
    {
        return (string) $this->client->getResponse()->getContent();
    }

    /** Creates a class through the API and returns its document. */
    private function create(string $csrf): array
    {
        $name = 'WsEditor' . bin2hex(random_bytes(3));
        $this->classes[] = $name;
        self::assertSame(201, $this->call('POST', '/class-editor/classes', ['name' => $name, 'title' => 'Editor test'], $csrf), $this->body());

        return $this->json()['class']['document'];
    }

    private static function field(string $name, string $type = 'input', array $extra = []): array
    {
        return ['datatype' => 'data', 'fieldtype' => $type, 'name' => $name, 'title' => ucfirst($name)] + $extra;
    }

    private static function withFields(array $doc, array $fields): array
    {
        $doc['layoutDefinitions']['children'] = [
            ['datatype' => 'layout', 'fieldtype' => 'panel', 'name' => 'General', 'title' => 'General', 'children' => $fields],
        ];

        return $doc;
    }

    private function columns(string $classId): array
    {
        return $this->db->fetchFirstColumn(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            ['object_store_' . $classId]
        );
    }

    public function testNeedsTheClassesPermission(): void
    {
        $this->login([]);

        self::assertSame(403, $this->call('GET', '/class-editor/classes'), $this->body());
        self::assertSame(403, $this->call('GET', '/class-editor/types'), $this->body());
    }

    public function testTypesComeFromCatlynsTypeMap(): void
    {
        $this->login();
        self::assertSame(200, $this->call('GET', '/class-editor/types'));
        $types = array_column($this->json()['types'], null, 'type');

        self::assertSame('data', $types['input']['kind']);
        self::assertSame(190, $types['input']['defaults']['columnLength']);
        self::assertSame('relation', $types['manyToManyObjectRelation']['group']);
        self::assertTrue($types['panel']['container']);
        self::assertTrue($types['localizedfields']['container']);
    }

    public function testAddingAFieldWritesThePhpClassAndTheColumn(): void
    {
        $csrf = $this->login();
        $doc = $this->create($csrf);
        $draft = self::withFields($doc, [self::field('sku'), self::field('weight', 'numeric', ['decimalPrecision' => 2])]);

        self::assertSame(200, $this->call('POST', "/class-editor/classes/{$doc['id']}/plan", ['document' => $draft], $csrf), $this->body());
        self::assertSame(['sku', 'weight'], array_column($this->json()['diff']['added'], 'name'));
        self::assertSame([], $this->json()['diff']['dataLoss']);

        self::assertSame(200, $this->call('PUT', "/class-editor/classes/{$doc['id']}", ['document' => $draft], $csrf), $this->body());
        $class = ClassDefinition::getById($doc['id']);
        self::assertInstanceOf(ClassDefinition\Data\Input::class, $class->getFieldDefinition('sku'));
        self::assertTrue(method_exists('Catlyn\\Model\\DataObject\\' . $class->getName(), 'getSku'));
        self::assertContains('sku', $this->columns($doc['id']));
        self::assertSame(1, (int) $this->db->fetchOne('SELECT COUNT(*) FROM catlyn_workspace_class_backup WHERE class_id = ?', [$doc['id']]));
    }

    public function testRemovingOrRenamingAFieldNeedsConfirmation(): void
    {
        $csrf = $this->login();
        $doc = $this->create($csrf);
        self::assertSame(200, $this->call('PUT', "/class-editor/classes/{$doc['id']}", ['document' => self::withFields($doc, [self::field('sku'), self::field('ean')])], $csrf), $this->body());
        $saved = $this->json()['class']['document'];

        // sku renamed to articleNumber, ean removed
        $draft = self::withFields($saved, [self::field('articleNumber')]);
        self::assertSame(200, $this->call('POST', "/class-editor/classes/{$doc['id']}/plan", ['document' => $draft, 'renames' => ['articleNumber' => 'sku']], $csrf));
        $diff = $this->json()['diff'];
        self::assertSame([['from' => 'sku', 'to' => 'articleNumber', 'type' => 'input']], $diff['renamed']);
        self::assertSame(['ean'], array_column($diff['removed'], 'name'));
        self::assertSame(['ean', 'sku'], $diff['dataLoss']);

        self::assertSame(422, $this->call('PUT', "/class-editor/classes/{$doc['id']}", ['document' => $draft, 'confirm' => ['ean']], $csrf));
        self::assertStringContainsString('sku', $this->json()['errors']['_']);
        self::assertContains('sku', $this->columns($doc['id']));

        self::assertSame(200, $this->call('PUT', "/class-editor/classes/{$doc['id']}", ['document' => $draft, 'confirm' => ['ean', 'sku']], $csrf), $this->body());
        $columns = $this->columns($doc['id']);
        self::assertContains('articleNumber', $columns);
        self::assertNotContains('ean', $columns);
    }

    public function testInvalidNamesAreFieldErrors(): void
    {
        $csrf = $this->login();
        self::assertSame(422, $this->call('POST', '/class-editor/classes', ['name' => 'list'], $csrf));
        self::assertArrayHasKey('name', $this->json()['errors']);
        self::assertSame(422, $this->call('POST', '/class-editor/classes', ['name' => '9lives'], $csrf));

        $doc = $this->create($csrf);
        $draft = self::withFields($doc, [self::field('sku'), self::field('SKU'), self::field('children'), self::field('bad name'), ['datatype' => 'data', 'fieldtype' => 'noSuchType', 'name' => 'x']]);
        self::assertSame(422, $this->call('PUT', "/class-editor/classes/{$doc['id']}", ['document' => $draft], $csrf));
        $errors = $this->json()['errors'];
        self::assertArrayHasKey('layout.0.1.name', $errors, 'duplicate, ignoring case');
        self::assertArrayHasKey('layout.0.2.name', $errors, 'reserved by Catlyn');
        self::assertArrayHasKey('layout.0.3.name', $errors, 'not an identifier');
        self::assertArrayHasKey('layout.0.4.fieldtype', $errors);
    }

    public function testAStaleCopyIsRefused(): void
    {
        $csrf = $this->login();
        $doc = $this->create($csrf);
        self::assertSame(200, $this->call('PUT', "/class-editor/classes/{$doc['id']}", ['document' => self::withFields($doc, [self::field('sku')])], $csrf));

        $doc['modificationDate'] -= 10;
        self::assertSame(422, $this->call('PUT', "/class-editor/classes/{$doc['id']}", ['document' => self::withFields($doc, [self::field('ean')])], $csrf));
        self::assertStringContainsString('meanwhile', $this->json()['errors']['_']);
    }

    /** The demo classes, with bricks, collections and localized fields, survive an export and re-import unchanged. */
    public function testExportedClassesPlanToNoChange(): void
    {
        $csrf = $this->login();
        foreach (['Product', 'Device'] as $name) {
            $class = ClassDefinition::getByName($name);
            self::assertSame(200, $this->call('GET', "/class-editor/classes/{$class->getId()}/export"));
            $exported = json_decode($this->body(), true);
            self::assertArrayNotHasKey('name', $exported, 'classic export format');

            self::assertSame(200, $this->call('POST', "/class-editor/classes/{$class->getId()}/plan", ['document' => $exported], $csrf), $this->body());
            self::assertTrue($this->json()['diff']['empty'], $name . ': ' . json_encode($this->json()['diff']));

            self::assertSame(200, $this->call('GET', "/class-editor/classes/{$class->getId()}"));
            $doc = $this->json()['class']['document'];
            self::assertSame(200, $this->call('POST', "/class-editor/classes/{$class->getId()}/plan", ['document' => $doc], $csrf));
            self::assertTrue($this->json()['diff']['empty'], $name);
        }
    }

    public function testBackupsHoldThePreviousDefinition(): void
    {
        $csrf = $this->login();
        $doc = $this->create($csrf);
        self::assertSame(200, $this->call('PUT', "/class-editor/classes/{$doc['id']}", ['document' => self::withFields($doc, [self::field('sku')])], $csrf));
        $saved = $this->json()['class']['document'];
        self::assertSame(200, $this->call('PUT', "/class-editor/classes/{$doc['id']}", ['document' => self::withFields($saved, [self::field('sku'), self::field('ean')])], $csrf));

        self::assertSame(200, $this->call('GET', "/class-editor/classes/{$doc['id']}/backups"));
        $backups = $this->json()['backups'];
        self::assertCount(2, $backups);
        self::assertSame(200, $this->call('GET', "/class-editor/classes/{$doc['id']}/backups/{$backups[0]['id']}"));
        $fields = \Vezo\CatlynWorkspaceBundle\ClassEditor\ClassDocument::fields($this->json()['document']['layoutDefinitions']);
        self::assertSame(['sku'], array_keys($fields));
    }

    public function testPreviewDoesNotSave(): void
    {
        $csrf = $this->login();
        $doc = $this->create($csrf);
        self::assertSame(200, $this->call('POST', "/class-editor/classes/{$doc['id']}/preview", ['document' => self::withFields($doc, [self::field('draftOnly')])], $csrf), $this->body());

        self::assertArrayHasKey('draftOnly', $this->json()['schema']['fields']);
        self::assertNull(ClassDefinition::getById($doc['id'])->getFieldDefinition('draftOnly'));
    }

    public function testDeleteNeedsTheClassName(): void
    {
        $csrf = $this->login();
        $doc = $this->create($csrf);
        self::assertSame(422, $this->call('DELETE', "/class-editor/classes/{$doc['id']}", ['confirm' => 'nope'], $csrf));
        self::assertSame(200, $this->call('DELETE', "/class-editor/classes/{$doc['id']}", ['confirm' => $doc['name']], $csrf), $this->body());
        self::assertNull(ClassDefinition::getById($doc['id'], true));
        self::assertSame(1, (int) $this->db->fetchOne("SELECT COUNT(*) FROM catlyn_workspace_class_backup WHERE class_id = ? AND reason = 'delete'", [$doc['id']]));
        $this->db->executeStatement('DELETE FROM catlyn_workspace_class_backup WHERE class_id = ?', [$doc['id']]);
    }
}
