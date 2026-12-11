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

namespace Catlyn\Migration\Pimcore;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Converts a Pimcore 11 database to Catlyn's names.
 *
 * Catlyn kept Pimcore's table, column, index and view names (none of them contain "pimcore"),
 * so the schema itself is left to Catlyn's own doctrine migrations. What changes is data that
 * holds Pimcore names:
 *
 * - migration_versions: Pimcore\Bundle\...\Migrations\VersionX => Catlyn\Bundle\...\Migrations\VersionX
 * - settings_store: bundle installation flags (BUNDLE_INSTALLED__Pimcore\...) and scopes (pimcore_*)
 * - translations_admin: the few admin translation keys that contained "pimcore"
 * - users_permission_definitions: the categories of bundle permissions ("Pimcore Seo Bundle")
 * - messenger_messages: queue names and the serialized message classes
 * - every other table: class names in serialized PHP, JSON and text values, such as versions in
 *   the database, object fields (links, blocks, geo points), tmp_store, email_log or documents
 * - cache_items is emptied, and leftover requirement check tables are dropped
 *
 * Every step checks the current state first, so running it again changes nothing. Tables of
 * Pimcore bundles that Catlyn does not include are reported and left alone.
 *
 * @internal
 */
final class DatabaseMigrator
{
    private const array REQUIRED_TABLES = ['assets', 'classes', 'documents', 'migration_versions', 'objects', 'settings_store', 'users', 'versions'];

    private const array TEXT_TYPES = ['char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext', 'json', 'tinyblob', 'blob', 'mediumblob', 'longblob', 'binary', 'varbinary'];

    /** tables with their own step, or that must not be touched */
    private const array SKIP_TABLES = ['migration_versions', 'settings_store', 'translations_admin', 'messenger_messages', 'cache_items', 'users_permission_definitions'];

    /** columns that hold binary file contents */
    private const array SKIP_COLUMNS = ['versionsData.binaryData'];

    /** file paths in stack traces still say vendor/pimcore: not worth reporting */
    private const array IGNORE_LEFTOVERS = ['versions.stackTrace'];

    private readonly DataRewriter $data;

    private MigrationReport $report;

    private bool $dryRun = true;

    /** @var array<string, string> table name => BASE TABLE|VIEW */
    private array $tables = [];

    /** @var array<string, string> unsupported table => bundle */
    private array $unsupportedTables = [];

    public function __construct(private readonly Connection $db, private readonly RenameMap $map)
    {
        $this->data = new DataRewriter($map);
        $this->report = new MigrationReport();
    }

    /**
     * Checks that this is a Pimcore 11 (or an already converted) database and finds what is not
     * supported. Returns a report with errors when the migration must not run.
     */
    public function inspect(): MigrationReport
    {
        $this->report = new MigrationReport();
        $this->loadTables();

        $missing = array_diff(self::REQUIRED_TABLES, array_keys($this->tables));
        if ($missing !== []) {
            $this->report->error(sprintf(
                'This does not look like a Pimcore 11 database: the tables %s are missing. Restore the Pimcore database into the database configured for this project first.',
                implode(', ', $missing)
            ));

            return $this->report;
        }

        $objectColumns = $this->columns('objects');
        if (isset($objectColumns['o_id']) || !isset($objectColumns['id'])) {
            $this->report->error('This is a Pimcore 10 (or older) database: objects.o_id still exists. Upgrade the project to Pimcore 11.5 first, then migrate to Catlyn.');

            return $this->report;
        }

        $pimcoreCore = $this->countVersions('Pimcore\\Bundle\\CoreBundle\\Migrations\\');
        $catlynCore = $this->countVersions('Catlyn\\Bundle\\CoreBundle\\Migrations\\');
        $this->report->fact('Pimcore core migrations', (string) $pimcoreCore);
        $this->report->fact('Catlyn core migrations', (string) $catlynCore);
        if ($pimcoreCore === 0 && $catlynCore === 0) {
            $this->report->error('No Pimcore core migrations are recorded in migration_versions, so the Pimcore version is unknown. Is this the database of a Pimcore 11 installation?');

            return $this->report;
        }
        if ($pimcoreCore === 0) {
            $this->report->fact('State', 'already converted to Catlyn, checking for leftovers');
        } else {
            $latest = $this->map->data()['pimcore_latest_migration'] ?? null;
            if (is_string($latest)) {
                $hasLatest = (int) $this->db->fetchOne('SELECT COUNT(*) FROM migration_versions WHERE version IN (?, ?)', [$latest, (string) $this->map->renameClass($latest)]) > 0;
                $this->report->fact('State', $hasLatest ? 'Pimcore 11.5' : 'Pimcore 11, older than 11.5.14');
                if (!$hasLatest) {
                    $this->report->warn(sprintf('The Pimcore migration %s has not run: this database is from a Pimcore release older than 11.5.14. Catlyn runs the missing migrations after the conversion, but upgrading to Pimcore 11.5 first is the tested path.', $latest));
                }
            }
        }

        $this->findUnsupported();

        return $this->report;
    }

    /**
     * Runs (or, in a dry run, plans) the conversion. Call inspect() first.
     */
    public function migrate(bool $dryRun): MigrationReport
    {
        if ($this->tables === []) {
            $this->inspect();
        }
        if ($this->report->errors() !== []) {
            return $this->report;
        }
        $this->dryRun = $dryRun;

        $steps = function (): void {
            $this->zeroDates();
            $this->migrationVersions();
            $this->settingsStore();
            $this->translations();
            $this->permissionCategories();
            $this->messengerMessages();
            $this->tableData();
        };
        if ($dryRun) {
            $steps();
        } else {
            // all or nothing: a failure part way leaves the database as it was
            $this->db->transactional($steps);
        }
        // DROP VIEW commits implicitly, so this runs after the transaction
        $this->cache();
        if ($this->data->unparsableCount() > 0) {
            $this->report->warn(sprintf('%d values looked like serialized PHP but could not be parsed; they were left unchanged.', $this->data->unparsableCount()));
        }

        return $this->report;
    }

    /**
     * @return array<string, int> class => values with objects of it, in the converted rows
     */
    public function classes(): array
    {
        return $this->data->classes();
    }

    public function report(): MigrationReport
    {
        return $this->report;
    }

    private function loadTables(): void
    {
        $this->tables = [];
        foreach ($this->db->fetchAllNumeric('SHOW FULL TABLES') as $row) {
            $this->tables[(string) $row[0]] = (string) $row[1];
        }
    }

    /**
     * @return array<string, array{type: string, key: string}>
     */
    private function columns(string $table): array
    {
        $columns = [];
        foreach ($this->db->fetchAllAssociative(
            'SELECT COLUMN_NAME, DATA_TYPE, COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
            [$table]
        ) as $row) {
            $row = array_change_key_case($row, CASE_LOWER);
            $columns[(string) $row['column_name']] = ['type' => strtolower((string) $row['data_type']), 'key' => (string) $row['column_key']];
        }

        return $columns;
    }

    /**
     * @return list<string> the primary key columns, or those of the first unique index
     */
    private function primaryKey(string $table): array
    {
        $rows = $this->db->fetchAllAssociative(
            'SELECT INDEX_NAME, COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND NON_UNIQUE = 0 ORDER BY INDEX_NAME = \'PRIMARY\' DESC, INDEX_NAME, SEQ_IN_INDEX',
            [$table]
        );
        $key = [];
        $index = null;
        foreach ($rows as $row) {
            $row = array_change_key_case($row, CASE_LOWER);
            $index ??= $row['index_name'];
            if ($row['index_name'] !== $index) {
                break;
            }
            $key[] = (string) $row['column_name'];
        }

        return $key;
    }

    private function countVersions(string $prefix): int
    {
        return (int) $this->db->fetchOne('SELECT COUNT(*) FROM migration_versions WHERE version LIKE ?', [self::likePrefix($prefix)]);
    }

    private static function likePrefix(string $prefix): string
    {
        return addcslashes($prefix, '\\%_') . '%';
    }

    private function quote(string $identifier): string
    {
        return $this->db->quoteSingleIdentifier($identifier);
    }

    private function findUnsupported(): void
    {
        $unsupported = $this->map->unsupported();
        foreach ($unsupported['tables'] as $pattern => $bundle) {
            $regex = '/^' . str_replace('%', '.*', preg_quote($pattern, '/')) . '$/';
            foreach (array_keys($this->tables) as $table) {
                if (preg_match($regex, $table)) {
                    $this->unsupportedTables[$table] = $bundle;
                    $this->report->unsupported($bundle, 'table ' . $table);
                }
            }
        }

        foreach ($this->db->fetchFirstColumn('SELECT version FROM migration_versions WHERE version LIKE ?', [self::likePrefix('Pimcore\\')]) as $version) {
            if ($this->migrationTarget((string) $version) === null) {
                $bundle = $this->map->unsupportedBundle((string) $version) ?? (string) $version;
                $this->report->unsupported($bundle, 'migrations');
            }
        }

        foreach ($this->db->fetchAllAssociative('SELECT id, scope FROM settings_store') as $row) {
            $id = (string) $row['id'];
            $scope = (string) $row['scope'];
            if (str_starts_with($id, 'BUNDLE_INSTALLED__')) {
                $class = substr($id, strlen('BUNDLE_INSTALLED__'));
                if (str_starts_with($class, 'Pimcore\\') && $this->map->renameClass($class) === null) {
                    $this->report->unsupported($this->map->unsupportedBundle($class) ?? $class, 'installed');
                } elseif (!str_starts_with($class, 'Pimcore\\') && !str_starts_with($class, 'Catlyn\\') && $this->map->unsupportedBundle($class) !== null) {
                    $this->report->unsupported((string) $this->map->unsupportedBundle($class), 'installed');
                }
            }
            if (stripos($scope, 'pimcore') === 0 && !isset($this->map->settingsStoreScopes()[$scope])) {
                $bundle = $unsupported['config_roots'][$scope] ?? null;
                $this->report->unsupported($bundle ?? sprintf('settings store scope "%s"', $scope), 'settings store');
            }
        }
    }

    private function migrationTarget(string $version): ?string
    {
        foreach ($this->map->migrationNamespaces() as $old => $new) {
            if (str_starts_with($version, $old . '\\')) {
                return $new . substr($version, strlen($old));
            }
        }

        return null;
    }

    private function execute(string $step, string $sql, array $params = [], int $count = 1): void
    {
        $this->report->change($step, $this->describe($sql, $params), $count);
        if (!$this->dryRun) {
            $this->db->executeStatement($sql, $params);
        }
    }

    private function describe(string $sql, array $params): string
    {
        $i = 0;

        return (string) preg_replace_callback('/\?/', function () use ($params, &$i): string {
            $value = $params[$i++] ?? null;
            if ($value === null) {
                return 'NULL';
            }
            $value = (string) $value;
            if (strlen($value) > 120 || !mb_check_encoding($value, 'UTF-8')) {
                return sprintf('<%d bytes>', strlen($value));
            }

            return $this->db->quote($value);
        }, $sql);
    }

    /**
     * Pimcore ran with an empty sql_mode, so tables can hold zero dates ('0000-00-00', or a zero
     * month or day). Catlyn runs with the server's sql_mode: under NO_ZERO_DATE / NO_ZERO_IN_DATE
     * (MySQL's default) every ALTER TABLE on such a table fails, including Catlyn's migrations.
     * They become NULL, or the smallest valid value where the column is NOT NULL.
     */
    private function zeroDates(): void
    {
        $columns = $this->db->fetchAllAssociative(
            'SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE IN (\'date\', \'datetime\', \'timestamp\') ORDER BY TABLE_NAME, ORDINAL_POSITION'
        );
        foreach ($columns as $row) {
            $row = array_change_key_case($row, CASE_LOWER);
            $table = (string) $row['table_name'];
            if (($this->tables[$table] ?? null) !== 'BASE TABLE' || isset($this->unsupportedTables[$table])) {
                continue;
            }
            $column = $this->quote((string) $row['column_name']);
            $where = sprintf(
                '(LEFT(CAST(%1$s AS CHAR), 10) = \'0000-00-00\' OR SUBSTRING(CAST(%1$s AS CHAR), 5, 3) = \'-00\' OR SUBSTRING(CAST(%1$s AS CHAR), 8, 3) = \'-00\')',
                $column
            );
            $count = (int) $this->db->fetchOne(sprintf('SELECT COUNT(*) FROM %s WHERE %s', $this->quote($table), $where));
            if ($count === 0) {
                continue;
            }
            $value = $row['is_nullable'] === 'YES' ? null : match (strtolower((string) $row['data_type'])) {
                'date' => '1000-01-01',
                'timestamp' => '1970-01-02 00:00:00',
                default => '1000-01-01 00:00:00',
            };
            $this->execute(
                'zero dates',
                sprintf('UPDATE %s SET %s = %s WHERE %s', $this->quote($table), $column, $value === null ? 'NULL' : '?', $where),
                $value === null ? [] : [$value],
                $count
            );
        }
    }

    private function migrationVersions(): void
    {
        $versions = array_map('strval', $this->db->fetchFirstColumn('SELECT version FROM migration_versions'));
        $existing = array_flip($versions);
        foreach ($versions as $version) {
            $target = $this->migrationTarget($version);
            if ($target === null) {
                continue;
            }
            if (isset($existing[$target])) {
                $this->execute('migration_versions', 'DELETE FROM migration_versions WHERE version = ?', [$version]);
            } else {
                $this->execute('migration_versions', 'UPDATE migration_versions SET version = ? WHERE version = ?', [$target, $version]);
                $existing[$target] = true;
            }
        }
    }

    private function settingsStore(): void
    {
        $scopes = $this->map->settingsStoreScopes();
        $rows = $this->db->fetchAllAssociative('SELECT id, scope, data FROM settings_store');
        $existing = [];
        foreach ($rows as $row) {
            $existing[$row['id'] . "\0" . $row['scope']] = true;
        }
        foreach ($rows as $row) {
            $id = (string) $row['id'];
            $scope = (string) $row['scope'];
            $newScope = $scopes[$scope] ?? $scope;
            $newId = $id;
            if (str_starts_with($id, 'BUNDLE_INSTALLED__Pimcore\\')) {
                $class = $this->map->renameClass(substr($id, strlen('BUNDLE_INSTALLED__')));
                if ($class === null) {
                    // a bundle Catlyn does not have: leave its flag alone
                    continue;
                }
                $newId = 'BUNDLE_INSTALLED__' . $class;
            }
            $data = $row['data'] === null ? null : (string) $row['data'];
            $newData = $data === null || isset($this->unsupportedScope()[$scope]) ? null : $this->data->rewrite($data);

            if ($newId === $id && $newScope === $scope) {
                if ($newData !== null) {
                    $this->execute('settings_store', 'UPDATE settings_store SET data = ? WHERE id = ? AND scope = ?', [$newData, $id, $scope]);
                }

                continue;
            }
            if (isset($existing[$newId . "\0" . $newScope])) {
                // converted before, or Catlyn wrote its own entry since: keep that one
                $this->execute('settings_store', 'DELETE FROM settings_store WHERE id = ? AND scope = ?', [$id, $scope]);

                continue;
            }
            $this->execute(
                'settings_store',
                'UPDATE settings_store SET id = ?, scope = ?, data = ? WHERE id = ? AND scope = ?',
                [$newId, $newScope, $newData ?? $data, $id, $scope]
            );
            $existing[$newId . "\0" . $newScope] = true;
        }
    }

    /**
     * @return array<string, true>
     */
    private function unsupportedScope(): array
    {
        $scopes = [];
        foreach (array_keys($this->map->unsupported()['config_roots']) as $root) {
            if (!isset($this->map->settingsStoreScopes()[$root])) {
                $scopes[$root] = true;
            }
        }

        return $scopes;
    }

    private function translations(): void
    {
        if (!isset($this->tables['translations_admin'])) {
            return;
        }
        $keys = $this->map->translationKeys();
        $rows = $this->db->fetchAllAssociative(
            'SELECT `key`, language FROM translations_admin WHERE `key` IN (?)',
            [array_merge(array_keys($keys), array_values($keys))],
            [ArrayParameterType::STRING]
        );
        $existing = [];
        foreach ($rows as $row) {
            $existing[$row['key'] . "\0" . $row['language']] = true;
        }
        foreach ($rows as $row) {
            $key = (string) $row['key'];
            if (!isset($keys[$key])) {
                continue;
            }
            if (isset($existing[$keys[$key] . "\0" . $row['language']])) {
                $this->execute('translations_admin', 'DELETE FROM translations_admin WHERE `key` = ? AND language = ?', [$key, $row['language']]);
            } else {
                $this->execute('translations_admin', 'UPDATE translations_admin SET `key` = ? WHERE `key` = ? AND language = ?', [$keys[$key], $key, $row['language']]);
            }
        }
    }

    private function permissionCategories(): void
    {
        if (!isset($this->tables['users_permission_definitions']) || !isset($this->columns('users_permission_definitions')['category'])) {
            return;
        }
        // bundle uninstallers delete their permissions by category
        foreach ($this->map->get('permission_categories') as $old => $new) {
            $count = (int) $this->db->fetchOne('SELECT COUNT(*) FROM users_permission_definitions WHERE category = ?', [$old]);
            if ($count > 0) {
                $this->execute('users_permission_definitions', 'UPDATE users_permission_definitions SET category = ? WHERE category = ?', [$new, $old], $count);
            }
        }
    }

    private function messengerMessages(): void
    {
        if (!isset($this->tables['messenger_messages'])) {
            return;
        }
        $queues = $this->map->messengerTransports();
        $rows = $this->db->fetchAllAssociative(
            'SELECT id, queue_name FROM messenger_messages WHERE queue_name LIKE ? OR LOCATE(CAST(? AS BINARY), body) > 0',
            ['pimcore%', 'Pimcore']
        );
        foreach ($rows as $row) {
            $queue = (string) $row['queue_name'];
            $body = (string) $this->db->fetchOne('SELECT body FROM messenger_messages WHERE id = ?', [$row['id']]);
            $newBody = $this->data->rewriteMessengerBody($body);
            $newQueue = $queues[$queue] ?? $queue;
            if ($newQueue === $queue && $newBody === null) {
                $this->report->leftover('messenger_messages (queue ' . $queue . ')');

                continue;
            }
            $this->execute(
                'messenger_messages',
                'UPDATE messenger_messages SET queue_name = ?, body = ? WHERE id = ?',
                [$newQueue, $newBody ?? $body, $row['id']]
            );
        }
    }

    private function tableData(): void
    {
        foreach ($this->tables as $table => $type) {
            if ($type !== 'BASE TABLE' || in_array($table, self::SKIP_TABLES, true) || isset($this->unsupportedTables[$table])) {
                continue;
            }
            $columns = [];
            foreach ($this->columns($table) as $name => $column) {
                if (in_array($column['type'], self::TEXT_TYPES, true) && !in_array($table . '.' . $name, self::SKIP_COLUMNS, true)) {
                    $columns[] = $name;
                }
            }
            if ($columns === []) {
                continue;
            }
            $conditions = [];
            foreach ($columns as $column) {
                foreach (['Pimcore', 'pimcore', 'PIMCORE'] as $_) {
                    $conditions[] = sprintf('LOCATE(CAST(? AS BINARY), %s) > 0', $this->quote($column));
                }
            }
            $params = array_merge(...array_fill(0, count($columns), ['Pimcore', 'pimcore', 'PIMCORE']));
            $key = $this->primaryKey($table);
            if ($key === []) {
                $count = (int) $this->db->fetchOne(sprintf('SELECT COUNT(*) FROM %s WHERE %s', $this->quote($table), implode(' OR ', $conditions)), $params);
                if ($count > 0) {
                    $this->report->warn(sprintf('Table %s has no primary or unique key: %d rows that mention Pimcore were left unchanged.', $table, $count));
                    $this->report->leftover($table, $count);
                }

                continue;
            }

            $keySql = implode(', ', array_map($this->quote(...), $key));
            $keys = $this->db->fetchAllAssociative(sprintf('SELECT %s FROM %s WHERE %s', $keySql, $this->quote($table), implode(' OR ', $conditions)), $params);
            $where = implode(' AND ', array_map(fn (string $c): string => $this->quote($c) . ' = ?', $key));
            $select = sprintf('SELECT %s FROM %s WHERE %s', implode(', ', array_map($this->quote(...), $columns)), $this->quote($table), $where);
            foreach ($keys as $keyValues) {
                $keyValues = array_values($keyValues);
                $row = $this->db->fetchAssociative($select, $keyValues);
                if ($row === false) {
                    continue;
                }
                $set = [];
                $values = [];
                foreach ($row as $column => $value) {
                    if ($value === null || !DataRewriter::mentionsPimcore((string) $value)) {
                        continue;
                    }
                    $new = $this->data->rewrite((string) $value);
                    if (DataRewriter::looksSerialized((string) $value)) {
                        $this->data->collectClasses($new ?? (string) $value);
                    }
                    if ($new !== null) {
                        $set[] = $this->quote((string) $column) . ' = ?';
                        $values[] = $new;
                    }
                    if (DataRewriter::mentionsPimcore($new ?? (string) $value) && !in_array($table . '.' . $column, self::IGNORE_LEFTOVERS, true)) {
                        $this->report->leftover($table . '.' . $column);
                    }
                }
                if ($set !== []) {
                    $this->execute(
                        'data',
                        sprintf('UPDATE %s SET %s WHERE %s', $this->quote($table), implode(', ', $set), $where),
                        array_merge($values, $keyValues)
                    );
                    $this->report->count('data: ' . $table);
                }
            }
        }
    }

    private function cache(): void
    {
        if (isset($this->tables['cache_items'])) {
            $count = (int) $this->db->fetchOne('SELECT COUNT(*) FROM cache_items');
            if ($count > 0) {
                $this->execute('cache_items', 'DELETE FROM cache_items', [], $count);
            }
        }
        // left behind by an interrupted requirements check (Catlyn uses __catlyn_req_check)
        foreach (['__pimcore_req_check_view' => 'VIEW', '__pimcore_req_check' => 'TABLE'] as $name => $kind) {
            if (isset($this->tables[$name])) {
                $this->execute('requirements check leftovers', sprintf('DROP %s IF EXISTS %s', $kind, $this->quote($name)));
            }
        }
    }
}
