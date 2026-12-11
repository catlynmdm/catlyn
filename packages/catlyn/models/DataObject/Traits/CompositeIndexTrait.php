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

namespace Catlyn\Model\DataObject\Traits;

use Doctrine\DBAL\Connection;
use InvalidArgumentException;

/**
 * @internal
 *
 * @property Connection $db
 */
trait CompositeIndexTrait
{
    /**
     * @internal
     *
     *
     */
    public function updateCompositeIndices(string $table, string $type, array $compositeIndices): void
    {
        // fetch existing indices
        $existingMap = [];
        // prefix with "c_"
        $existingIndicesRaw = $this->db->fetchAllAssociative('SHOW INDEXES FROM ' . \Catlyn\Db\Helper::quoteIdentifier($this->db, $table) . " WHERE Key_Name LIKE 'c\_%'");
        foreach ($existingIndicesRaw as $item) {
            $key = $item['Key_name'];
            $column = $item['Column_name'];
            if (!array_key_exists($key, $existingMap)) {
                $existingMap[$key] = [];
            }
            $existingMap[$key][] = $column;
        }

        foreach ($existingMap as $key => $columns) {
            $existingMap[$key] = implode(',', $columns);
        }

        $newIndicesFilteredByType = array_filter($compositeIndices, function ($item) use ($type) {
            // query or localized_query
            return $item['index_type'] === $type;
        });

        $newIndicesMap = [];
        $newIndicesColumns = [];
        foreach ($newIndicesFilteredByType as $newIndex) {
            $key = $newIndex['index_key'] ?? null;
            $columns = $newIndex['index_columns'] ?? null;
            self::assertValidCompositeIndex($key, $columns);

            $newIndicesMap['c_' . $key] = implode(',', $columns);
            $newIndicesColumns['c_' . $key] = $columns;
        }

        $drop = [];
        $add = [];
        foreach ($existingMap as $key => $existing) {
            if (!isset($newIndicesMap[$key]) || $existing != $newIndicesMap[$key]) {
                $drop[] = $key;
            }
        }

        foreach ($newIndicesMap as $key => $new) {
            if (!isset($existingMap[$key]) || $existingMap[$key] != $new) {
                $add[] = $key;
            }
        }

        $quotedTable = $this->db->quoteSingleIdentifier($table);
        foreach ($drop as $key) {
            $this->db->executeQuery('ALTER TABLE ' . $quotedTable . ' DROP INDEX ' . $this->db->quoteSingleIdentifier((string) $key));
        }

        foreach ($add as $key) {
            $quotedColumns = array_map(
                fn (string $column) => $this->db->quoteSingleIdentifier($column),
                $newIndicesColumns[$key]
            );
            $this->db->executeQuery(
                'ALTER TABLE ' . $quotedTable . ' ADD INDEX ' . $this->db->quoteSingleIdentifier($key) . ' (' . implode(',', $quotedColumns) . ')'
            );
        }
    }

    /**
     * Index keys and column names end up in DDL statements: they must be plain identifiers.
     *
     * @internal
     *
     * @throws InvalidArgumentException
     */
    public static function assertValidCompositeIndex(mixed $key, mixed $columns): void
    {
        self::assertValidCompositeIndexIdentifier($key, 62);

        if (!is_array($columns) || $columns === []) {
            throw new InvalidArgumentException(sprintf('Composite index "%s" needs at least one column.', $key));
        }

        foreach ($columns as $column) {
            self::assertValidCompositeIndexIdentifier($column, 64);
        }
    }

    /**
     * @throws InvalidArgumentException
     */
    private static function assertValidCompositeIndexIdentifier(mixed $identifier, int $maxLength): void
    {
        if (!is_string($identifier)
            || strlen($identifier) > $maxLength
            || !preg_match('/^[a-zA-Z0-9_-]+\z/', $identifier)
        ) {
            throw new InvalidArgumentException(sprintf(
                'Invalid composite index identifier "%s": only letters, digits, underscores and hyphens are allowed (max. %d characters).',
                is_scalar($identifier) ? (string) $identifier : get_debug_type($identifier),
                $maxLength
            ));
        }
    }
}
