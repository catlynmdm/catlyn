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

namespace Catlyn\Tests\Unit\Migration\Pimcore;

use Catlyn\Db;
use Catlyn\Migration\Pimcore\DatabaseMigrator;
use Catlyn\Migration\Pimcore\RenameMap;
use Catlyn\Tests\Support\Test\TestCase;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Throwable;

/**
 * Builds a small Pimcore-shaped database next to the test database and converts it.
 */
class DatabaseMigratorTest extends TestCase
{
    private const string LINK = 'O:34:"Pimcore\Model\DataObject\Data\Link":1:{s:9:"' . "\0*\0" . 'direct";s:19:"https://example.com";}';

    private ?Connection $db = null;

    private string $database = '';

    protected function setUp(): void
    {
        parent::setUp();
        $params = Db::get()->getParams();
        $this->database = ($params['dbname'] ?? 'catlyn') . '_pimcore_migration';
        unset($params['dbname'], $params['url'], $params['wrapperClass']);
        try {
            $server = DriverManager::getConnection($params);
            $server->executeStatement('DROP DATABASE IF EXISTS ' . $server->quoteSingleIdentifier($this->database));
            $server->executeStatement('CREATE DATABASE ' . $server->quoteSingleIdentifier($this->database) . ' CHARACTER SET utf8mb4');
            $server->close();
        } catch (Throwable $e) {
            $this->markTestSkipped('Cannot create a database for the test: ' . $e->getMessage());
        }
        $this->db = DriverManager::getConnection($params + ['dbname' => $this->database]);
    }

    protected function tearDown(): void
    {
        if ($this->db !== null) {
            $this->db->executeStatement('DROP DATABASE IF EXISTS ' . $this->db->quoteSingleIdentifier($this->database));
            $this->db->close();
        }
        parent::tearDown();
    }

    private function createPimcoreSchema(): void
    {
        foreach ([
            'CREATE TABLE assets (id INT PRIMARY KEY, customSettings LONGTEXT)',
            'CREATE TABLE classes (id VARCHAR(50) PRIMARY KEY, name VARCHAR(190))',
            'CREATE TABLE documents (id INT PRIMARY KEY)',
            'CREATE TABLE objects (id INT PRIMARY KEY, className VARCHAR(255))',
            'CREATE TABLE users (id INT PRIMARY KEY, name VARCHAR(50), password VARCHAR(255))',
            'CREATE TABLE versions (id BIGINT PRIMARY KEY, stackTrace TEXT)',
            'CREATE TABLE migration_versions (version VARCHAR(1024) NOT NULL, executed_at DATETIME NULL, execution_time INT NULL, PRIMARY KEY (version(255)))',
            'CREATE TABLE settings_store (id VARCHAR(190) NOT NULL, scope VARCHAR(190) NOT NULL DEFAULT \'\', data LONGTEXT, type VARCHAR(16), PRIMARY KEY (id, scope))',
            'CREATE TABLE translations_admin (`key` VARCHAR(190) NOT NULL, type VARCHAR(10), language VARCHAR(10) NOT NULL, text TEXT, PRIMARY KEY (`key`, language))',
            'CREATE TABLE users_permission_definitions (`key` VARCHAR(50) PRIMARY KEY, category VARCHAR(50) NOT NULL DEFAULT \'\')',
            'CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT PRIMARY KEY, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME NULL)',
            'CREATE TABLE cache_items (item_id VARBINARY(255) PRIMARY KEY, item_data MEDIUMBLOB NOT NULL)',
            'CREATE TABLE object_store_PROD (oo_id INT PRIMARY KEY, website LONGTEXT, sku VARCHAR(190))',
            'CREATE TABLE tmp_store (id VARCHAR(190) PRIMARY KEY, data LONGTEXT, serialized TINYINT)',
            'CREATE TABLE versionsData (id BIGINT PRIMARY KEY, metaData LONGBLOB, binaryData LONGBLOB)',
            'CREATE TABLE plugin_datahub_workspaces_object (cid INT, configuration VARCHAR(50), data TEXT, PRIMARY KEY (cid, configuration))',
            'CREATE TABLE __pimcore_req_check (id INT PRIMARY KEY)',
            'CREATE TABLE application_logs (id BIGINT PRIMARY KEY, timestamp DATETIME NOT NULL, message TEXT)',
        ] as $sql) {
            $this->db->executeStatement($sql);
        }
        // Pimcore ran with an empty sql_mode: zero dates got in
        $this->db->executeStatement('SET SESSION sql_mode = \'\'');
        $this->db->executeStatement('INSERT INTO application_logs VALUES (1, \'0000-00-00 00:00:00\', \'Saved Pimcore\\\\Model\\\\Asset\'), (2, \'2026-01-02 03:04:05\', \'ok\')');
        $this->db->insert('migration_versions', ['version' => 'App\Migrations\Version20200101000000', 'executed_at' => '0000-00-00 00:00:00']);
        // Catlyn runs with the server's sql_mode: test with MySQL's strict default
        $this->db->executeStatement('SET SESSION sql_mode = \'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION\'');
        $this->db->executeStatement('INSERT INTO objects VALUES (1, NULL), (3, \'Product\')');
        $this->db->executeStatement('INSERT INTO users VALUES (2, \'admin\', \'$2y$10$x\')');
        $this->db->insert('migration_versions', ['version' => 'Pimcore\Bundle\CoreBundle\Migrations\Version20251217000100']);
        $this->db->insert('migration_versions', ['version' => 'Pimcore\Bundle\CoreBundle\Migrations\Version20221222134837']);
        $this->db->insert('migration_versions', ['version' => 'Pimcore\Bundle\SeoBundle\Migrations\Version20230101000000']);
        $this->db->insert('migration_versions', ['version' => 'Pimcore\Bundle\DataHubBundle\Migrations\Version20210305134111']);
        $this->db->insert('migration_versions', ['version' => 'App\Migrations\Version20240101000000']);
        $this->db->insert('settings_store', ['id' => 'BUNDLE_INSTALLED__Pimcore\Bundle\SeoBundle\PimcoreSeoBundle', 'scope' => 'pimcore', 'data' => '1', 'type' => 'bool']);
        $this->db->insert('settings_store', ['id' => 'BUNDLE_INSTALLED__Pimcore\Bundle\DataHubBundle\PimcoreDataHubBundle', 'scope' => 'pimcore', 'data' => '1', 'type' => 'bool']);
        $this->db->insert('settings_store', ['id' => 'system_settings', 'scope' => 'pimcore_system_settings', 'data' => '{"general":{"domain":""}}', 'type' => 'string']);
        $this->db->insert('settings_store', ['id' => 'products', 'scope' => 'pimcore_data_hub', 'data' => '{"class":"Pimcore\\\\Model\\\\DataObject\\\\Product"}', 'type' => 'string']);
        $this->db->insert('translations_admin', ['`key`' => 'about_pimcore', 'type' => 'simple', 'language' => 'en', 'text' => 'About us']);
        $this->db->insert('users_permission_definitions', ['`key`' => 'seo_document_editor', 'category' => 'Pimcore Seo Bundle']);
        $this->db->insert('messenger_messages', [
            'body' => addslashes(serialize(['message' => 'Pimcore\Messenger\VersionDeleteMessage'])),
            'headers' => '[]', 'queue_name' => 'pimcore_core', 'created_at' => '2026-01-01 00:00:00', 'available_at' => '2026-01-01 00:00:00',
        ]);
        $this->db->insert('cache_items', ['item_id' => 'pimcore_x', 'item_data' => 'x']);
        $this->db->insert('object_store_PROD', ['oo_id' => 3, 'website' => self::LINK, 'sku' => 'A1']);
        $this->db->insert('tmp_store', ['id' => 'x', 'data' => serialize(['link' => unserialize(self::LINK, ['allowed_classes' => false])]), 'serialized' => 1]);
        $this->db->insert('versionsData', ['id' => 1, 'metaData' => self::LINK, 'binaryData' => "\x89PNG Pimcore\\Model\\Asset"]);
        $this->db->insert('versions', ['id' => 1, 'stackTrace' => '#0 /var/www/html/vendor/pimcore/pimcore/models/Version.php']);
        $this->db->insert('plugin_datahub_workspaces_object', ['cid' => 1, 'configuration' => 'x', 'data' => 'Pimcore\Model\DataObject\Product']);
    }

    public function testRefusesOtherDatabases(): void
    {
        $this->db->executeStatement('CREATE TABLE objects (id INT PRIMARY KEY)');
        $report = (new DatabaseMigrator($this->db, RenameMap::default()))->inspect();
        $this->assertCount(1, $report->errors());
        $this->assertStringContainsString('does not look like a Pimcore 11 database', $report->errors()[0]);
    }

    public function testRefusesPimcore10(): void
    {
        $this->createPimcoreSchema();
        $this->db->executeStatement('ALTER TABLE objects CHANGE id o_id INT');
        $report = (new DatabaseMigrator($this->db, RenameMap::default()))->migrate(false);
        $this->assertStringContainsString('Pimcore 10', $report->errors()[0]);
        $this->assertSame(0, $report->totalChanges());
    }

    public function testDryRunChangesNothing(): void
    {
        $this->createPimcoreSchema();
        $before = $this->db->fetchAllAssociative('SELECT * FROM migration_versions ORDER BY version');
        $report = (new DatabaseMigrator($this->db, RenameMap::default()))->migrate(true);
        $this->assertSame([], $report->errors());
        $this->assertGreaterThan(0, $report->totalChanges());
        $this->assertNotEmpty($report->operations());
        $this->assertSame($before, $this->db->fetchAllAssociative('SELECT * FROM migration_versions ORDER BY version'));
        $this->assertSame(self::LINK, $this->db->fetchOne('SELECT website FROM object_store_PROD'));
    }

    public function testConvertsToCatlyn(): void
    {
        $this->createPimcoreSchema();
        $migrator = new DatabaseMigrator($this->db, RenameMap::default());
        $inspection = $migrator->inspect();
        $this->assertSame([], $inspection->errors());
        $this->assertSame('Pimcore 11.5', $inspection->facts()['State']);
        $this->assertArrayHasKey('Datahub', $inspection->unsupportedBundles());

        $report = $migrator->migrate(false);
        $this->assertSame([], $report->errors());

        $this->assertSame([
            'App\Migrations\Version20200101000000',
            'App\Migrations\Version20240101000000',
            'Catlyn\Bundle\CoreBundle\Migrations\Version20221222134837',
            'Catlyn\Bundle\CoreBundle\Migrations\Version20251217000100',
            'Catlyn\Bundle\SeoBundle\Migrations\Version20230101000000',
            'Pimcore\Bundle\DataHubBundle\Migrations\Version20210305134111',
        ], $this->db->fetchFirstColumn('SELECT version FROM migration_versions ORDER BY version'));

        $settings = $this->db->fetchAllKeyValue('SELECT CONCAT(scope, \'|\', id), data FROM settings_store');
        $this->assertArrayHasKey('catlyn|BUNDLE_INSTALLED__Catlyn\Bundle\SeoBundle\CatlynSeoBundle', $settings);
        $this->assertArrayHasKey('catlyn_system_settings|system_settings', $settings);
        // the Datahub's entries are left alone
        $this->assertArrayHasKey('pimcore|BUNDLE_INSTALLED__Pimcore\Bundle\DataHubBundle\PimcoreDataHubBundle', $settings);
        $this->assertSame('{"class":"Pimcore\\\\Model\\\\DataObject\\\\Product"}', $settings['pimcore_data_hub|products']);
        $this->assertSame('Pimcore\Model\DataObject\Product', $this->db->fetchOne('SELECT data FROM plugin_datahub_workspaces_object'));

        $this->assertSame('about_catlyn', $this->db->fetchOne('SELECT `key` FROM translations_admin'));
        $this->assertSame('Catlyn Seo Bundle', $this->db->fetchOne('SELECT category FROM users_permission_definitions'));

        $message = $this->db->fetchAssociative('SELECT body, queue_name FROM messenger_messages');
        $this->assertSame('catlyn_core', $message['queue_name']);
        $this->assertSame(['message' => 'Catlyn\Messenger\VersionDeleteMessage'], unserialize(stripslashes($message['body'])));

        $link = (string) $this->db->fetchOne('SELECT website FROM object_store_PROD');
        $this->assertStringStartsWith('O:33:"Catlyn\Model\DataObject\Data\Link":1:', $link);
        $this->assertNotFalse(unserialize($link, ['allowed_classes' => false]));
        $this->assertStringContainsString('Catlyn\Model\DataObject\Data\Link', (string) $this->db->fetchOne('SELECT data FROM tmp_store'));
        $this->assertStringStartsWith('O:33:"Catlyn', (string) $this->db->fetchOne('SELECT metaData FROM versionsData'));
        $this->assertSame("\x89PNG Pimcore\\Model\\Asset", $this->db->fetchOne('SELECT binaryData FROM versionsData'));

        // zero dates: NULL where allowed, else the smallest valid value; ALTER TABLE works again
        $this->assertNull($this->db->fetchOne('SELECT executed_at FROM migration_versions WHERE version = ?', ['App\Migrations\Version20200101000000']));
        $this->assertSame(['1000-01-01 00:00:00', '2026-01-02 03:04:05'], $this->db->fetchFirstColumn('SELECT timestamp FROM application_logs ORDER BY id'));
        $this->assertSame('Saved Catlyn\Model\Asset', $this->db->fetchOne('SELECT message FROM application_logs WHERE id = 1'));
        $this->db->executeStatement('ALTER TABLE application_logs MODIFY message MEDIUMTEXT');
        $this->db->executeStatement('ALTER TABLE migration_versions MODIFY execution_time BIGINT NULL');
        $this->assertSame(['Catlyn\Model\DataObject\Data\Link'], array_keys($migrator->classes()));

        $this->assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM cache_items'));
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'__pimcore_req_check\''));

        // running it again finds nothing left to do
        $again = new DatabaseMigrator($this->db, RenameMap::default());
        $this->assertSame('already converted to Catlyn, checking for leftovers', $again->inspect()->facts()['State']);
        $this->assertSame(0, $again->migrate(false)->totalChanges());
    }
}
