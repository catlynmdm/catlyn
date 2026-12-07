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

namespace Catlyn\Bundle\CoreBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Moves the remaining utf8mb3 columns to utf8mb4.
 *
 * Each table is altered on its own and only the parts that are not done yet are run,
 * so the migration can be run again after a failure. Use --dry-run to see the SQL.
 */
final class Version20261206180000 extends AbstractMigration
{
    /** table => column => [type, utf8mb4 collation suffix, null/default] */
    private const COLUMNS = [
        'assets' => [
            'filename' => ['varchar(255)', 'bin', "DEFAULT ''"],
            'path' => ['varchar(765)', 'bin', 'DEFAULT NULL'],
        ],
        'assets_image_thumbnail_cache' => [
            'filename' => ['varchar(190)', 'bin', 'NOT NULL'],
        ],
        'documents' => [
            'key' => ['varchar(255)', 'bin', "DEFAULT ''"],
            'path' => ['varchar(765)', 'bin', 'DEFAULT NULL'],
        ],
        'objects' => [
            'key' => ['varchar(255)', 'bin', "DEFAULT ''"],
            'path' => ['varchar(765)', 'bin', 'DEFAULT NULL'],
        ],
        'properties' => [
            'cpath' => ['varchar(765)', 'general_ci', 'DEFAULT NULL'],
        ],
        'search_backend_data' => [
            'key' => ['varchar(255)', 'bin', "DEFAULT ''"],
            'fullpath' => ['varchar(765)', 'general_ci', 'DEFAULT NULL'],
        ],
        'tags' => [
            'name' => ['varchar(255)', 'bin', 'DEFAULT NULL'],
        ],
        'users_workspaces_asset' => [
            'cpath' => ['varchar(765)', 'bin', 'DEFAULT NULL'],
        ],
        'users_workspaces_document' => [
            'cpath' => ['varchar(765)', 'bin', 'DEFAULT NULL'],
        ],
        'users_workspaces_object' => [
            'cpath' => ['varchar(765)', 'bin', 'DEFAULT NULL'],
        ],
        'http_error_log' => [
            'uri' => ['varchar(1024)', 'bin', 'DEFAULT NULL'],
        ],
    ];

    /** The unique (path, key) index does not fit in utf8mb4: a hash column keeps it unique, and path gets its own index. */
    private const HASHED = ['assets' => 'filename', 'documents' => 'key', 'objects' => 'key'];

    /**
     * Non-unique indexes that change: table => [[index, old columns, new columns, new signature]].
     * Some only fit in utf8mb4 with a prefix. parentId gets the sort column, so listing children by key
     * does not need a filesort, which got slower with 4-byte keys.
     */
    private const INDEXES = [
        'assets' => [['parentId', '`parentId`', '`parentId`, `filename`', 'parentId,filename']],
        'documents' => [['parentId', '`parentId`', '`parentId`, `key`', 'parentId,key']],
        'objects' => [
            ['parentId', '`parentId`', '`parentId`, `key`', 'parentId,key'],
            ['type_path_classId', '`type`, `path`, `classId`', '`type`, `path`(700), `classId`', 'type,path(700),classId'],
        ],
        'http_error_log' => [['uri', '`uri`', '`uri`(768)', 'uri(768)']],
    ];

    private const WHOLE_TABLE = ['lock_keys'];

    public function getDescription(): string
    {
        return 'Convert the remaining utf8mb3 columns to utf8mb4';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->abortIfNoInvisibleColumns();

        foreach (self::COLUMNS as $table => $columns) {
            if (!$this->tableExists($table)) {
                continue;
            }

            $parts = [];
            foreach ($this->utf8mb3Columns($table) as $column) {
                if (isset($columns[$column])) {
                    [$type, $collation, $rest] = $columns[$column];
                    $parts[] = sprintf('MODIFY `%s` %s CHARACTER SET utf8mb4 COLLATE utf8mb4_%s %s', $column, $type, $collation, $rest);
                }
            }

            if (isset(self::HASHED[$table])) {
                $key = self::HASHED[$table];
                if ($this->indexIsUnique($table, 'fullpath')) {
                    $parts[] = 'DROP INDEX `fullpath`';
                }
                if (!$this->columnExists($table, 'fullpath_hash')) {
                    $parts[] = sprintf(
                        "ADD COLUMN `fullpath_hash` binary(32) GENERATED ALWAYS AS (UNHEX(SHA2(CONCAT(`path`, CHAR(0), TRIM(TRAILING ' ' FROM `%s`)), 256))) STORED INVISIBLE",
                        $key
                    );
                }
                if ($this->indexIsUnique($table, 'fullpath_hash') === null) {
                    $parts[] = 'ADD UNIQUE KEY `fullpath_hash` (`fullpath_hash`)';
                }
                if ($this->indexIsUnique($table, 'path') === null) {
                    $parts[] = 'ADD KEY `path` (`path`)';
                }
            }

            foreach (self::INDEXES[$table] ?? [] as [$index, , $newColumns, $newSignature]) {
                $signature = $this->indexSignature($table, $index);
                if ($signature !== $newSignature) {
                    if ($signature !== null) {
                        $parts[] = sprintf('DROP INDEX `%s`', $index);
                    }
                    $parts[] = sprintf('ADD KEY `%s` (%s)', $index, $newColumns);
                }
            }

            if ($parts) {
                $this->addSql(sprintf('ALTER TABLE `%s` %s', $table, implode(', ', $parts)));
            }
        }

        foreach (self::WHOLE_TABLE as $table) {
            if ($this->tableExists($table) && ($this->utf8mb3Columns($table) || $this->tableCharset($table) === 'utf8mb3')) {
                $this->addSql(sprintf('ALTER TABLE `%s` CONVERT TO CHARACTER SET utf8mb4', $table));
            }
        }
    }

    public function down(Schema $schema): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            if (!$this->tableExists($table)) {
                continue;
            }
            foreach (array_keys($columns) as $column) {
                $this->abortIf(
                    $this->hasFourByteCharacters($table, $column),
                    sprintf('%s.%s holds characters that utf8mb3 cannot store (such as emoji). Rename those elements first.', $table, $column)
                );
            }
        }

        foreach (self::COLUMNS as $table => $columns) {
            if (!$this->tableExists($table)) {
                continue;
            }

            $parts = [];
            $utf8mb4 = array_diff(array_keys($columns), $this->utf8mb3Columns($table));
            foreach ($utf8mb4 as $column) {
                [$type, $collation, $rest] = $columns[$column];
                $parts[] = sprintf('MODIFY `%s` %s CHARACTER SET utf8mb3 COLLATE utf8mb3_%s %s', $column, $type, $collation, $rest);
            }

            if (isset(self::HASHED[$table])) {
                if ($this->indexIsUnique($table, 'fullpath_hash') !== null) {
                    $parts[] = 'DROP INDEX `fullpath_hash`';
                }
                if ($this->columnExists($table, 'fullpath_hash')) {
                    $parts[] = 'DROP COLUMN `fullpath_hash`';
                }
                if ($this->indexIsUnique($table, 'path') !== null) {
                    $parts[] = 'DROP INDEX `path`';
                }
                if ($this->indexIsUnique($table, 'fullpath') !== true) {
                    $parts[] = sprintf('ADD UNIQUE KEY `fullpath` (`path`, `%s`)', self::HASHED[$table]);
                }
            }

            foreach (self::INDEXES[$table] ?? [] as [$index, $oldColumns, , $newSignature]) {
                if ($this->indexSignature($table, $index) === $newSignature) {
                    $parts[] = sprintf('DROP INDEX `%s`', $index);
                    $parts[] = sprintf('ADD KEY `%s` (%s)', $index, $oldColumns);
                }
            }

            if ($parts) {
                $this->addSql(sprintf('ALTER TABLE `%s` %s', $table, implode(', ', $parts)));
            }
        }

        foreach (self::WHOLE_TABLE as $table) {
            if ($this->tableExists($table) && $this->tableCharset($table) === 'utf8mb4') {
                $this->addSql(sprintf('ALTER TABLE `%s` CONVERT TO CHARACTER SET utf8mb3', $table));
            }
        }
    }

    private function abortIfNoInvisibleColumns(): void
    {
        $version = (string) $this->connection->fetchOne('SELECT VERSION()');
        $isMariaDb = stripos($version, 'mariadb') !== false;
        $this->abortIf(
            !$isMariaDb && version_compare($version, '8.0.23', '<'),
            'This migration needs MySQL 8.0.23 or later (invisible columns).'
        );
    }

    /**
     * @return string[]
     */
    private function utf8mb3Columns(string $table): array
    {
        return $this->connection->fetchFirstColumn(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3')",
            [$table]
        );
    }

    private function tableCharset(string $table): ?string
    {
        $collation = $this->connection->fetchOne(
            'SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$table]
        );
        if (!is_string($collation)) {
            return null;
        }

        return str_starts_with($collation, 'utf8mb4_') ? 'utf8mb4' : (preg_match('/^utf8(mb3)?_/', $collation) ? 'utf8mb3' : $collation);
    }

    // Not $schema->hasTable(): touching $schema makes Doctrine diff the whole schema afterwards,
    // which fails on projects that still map enum columns to string.
    private function tableExists(string $table): bool
    {
        return (bool) $this->connection->fetchOne(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$table]
        );
    }

    private function columnExists(string $table, string $column): bool
    {
        return (bool) $this->connection->fetchOne(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        );
    }

    /**
     * True for a unique index, false for a non-unique one, null if the index does not exist.
     */
    private function indexIsUnique(string $table, string $index): ?bool
    {
        $nonUnique = $this->connection->fetchOne(
            'SELECT NON_UNIQUE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$table, $index]
        );

        return $nonUnique === false ? null : (int) $nonUnique === 0;
    }

    /**
     * The index columns as "a,b(700),c", or null if the index does not exist.
     */
    private function indexSignature(string $table, string $index): ?string
    {
        $columns = $this->connection->fetchFirstColumn(
            "SELECT CONCAT(COLUMN_NAME, IFNULL(CONCAT('(', SUB_PART, ')'), '')) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? ORDER BY SEQ_IN_INDEX",
            [$table, $index]
        );

        return $columns ? implode(',', $columns) : null;
    }

    private function hasFourByteCharacters(string $table, string $column): bool
    {
        // utf8mb3 has no 4-byte characters, so converting changes the byte length of any value that has one
        return (bool) $this->connection->fetchOne(sprintf(
            'SELECT 1 FROM `%1$s` WHERE LENGTH(`%2$s`) <> LENGTH(CONVERT(`%2$s` USING utf8mb3)) LIMIT 1',
            $table,
            $column
        ));
    }
}
