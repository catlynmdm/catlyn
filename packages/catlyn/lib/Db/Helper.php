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

namespace Catlyn\Db;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver\Result;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Type;
use Exception;
use LogicException;
use Catlyn\Model\Element\ValidationException;

class Helper
{
    /**
     *
     * @param array<string, mixed> $data The data to be inserted or updated into the database table.
     * Array key corresponds to the database column, array value to the actual value.
     * @param string[] $keys If the table needs to be updated, the columns listed in this parameter will be used as criteria/condition for the where clause.
     * Typically, these are the primary key columns.
     * The values for the specified keys are read from the $data parameter.
     */
    public static function upsert(Connection $connection, string $table, array $data, array $keys, bool $quoteIdentifiers = true): int|string
    {
        // PDO binds false as '', which strict sql_mode rejects for integer columns
        $data = array_map(static fn (mixed $value): mixed => is_bool($value) ? (int) $value : $value, $data);

        try {
            $data = $quoteIdentifiers ? self::quoteDataIdentifiers($connection, $data) : $data;

            return $connection->insert($table, $data);
        } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $exception) {
            $critera = [];
            foreach ($keys as $key) {
                $key = $quoteIdentifiers ? self::quoteIdentifier($connection, $key) : $key;
                $critera[$key] = $data[$key] ?? throw new LogicException(sprintf('Key "%s" passed for upsert not found in data', $key));
            }

            return $connection->update($table, $data, $critera);
        }
    }

    public static function fetchPairs(Connection $db, string $sql, array $params = [], array $types = []): array
    {
        $stmt = $db->executeQuery($sql, $params, $types);
        $data = [];
        if ($stmt instanceof Result) {
            while ($row = $stmt->fetchNumeric()) {
                $data[$row[0]] = $row[1];
            }
        }

        return $data;
    }

    public static function selectAndDeleteWhere(Connection $db, string $table, string $idColumn = 'id', string $where = ''): void
    {
        $sql = 'SELECT ' . self::quoteIdentifier($db, $idColumn) . '  FROM ' . $table;

        if ($where) {
            $sql .= ' WHERE ' . $where;
        }

        $idsForDeletion = $db->fetchFirstColumn($sql);

        if (!empty($idsForDeletion)) {
            $chunks = array_chunk($idsForDeletion, 1000);
            foreach ($chunks as $chunk) {
                $idString = implode(',', array_map([$db, 'quote'], $chunk));
                $db->executeStatement('DELETE FROM ' . $table . ' WHERE ' . $idColumn . ' IN (' . $idString . ')');
            }
        }
    }

    public static function queryIgnoreError(Connection $db, string $sql, array $exclusions = []): ?\Doctrine\DBAL\Result
    {
        try {
            return $db->executeQuery($sql);
        } catch (Exception $e) {
            foreach ($exclusions as $exclusion) {
                if ($e instanceof $exclusion) {
                    throw new ValidationException($e->getMessage(), 0, $e);
                }
            }
            // we simply ignore the error
        }

        return null;
    }

    public static function quoteInto(Connection $db, string $text, mixed $value, int|string|Type|ParameterType|null $type = null, ?int $count = null): array|string
    {
        if ($count === null) {
            return str_replace('?', self::quote($db, $value, $type), $text);
        }

        return implode(self::quote($db, $value, $type), explode('?', $text, $count + 1));
    }

    /**
     * Quotes any scalar value. DBAL 4's quote() only takes strings; this converts
     * values the way DBAL 3 did. The parameter type does not change MySQL quoting.
     */
    public static function quote(Connection $db, mixed $value, int|string|Type|ParameterType|null $type = null): string
    {
        if (is_string($type)) {
            $type = Type::getType($type);
        }

        if ($type instanceof Type) {
            $value = $type->convertToDatabaseValue($value, $db->getDatabasePlatform());
        }

        if (is_bool($value)) {
            // (string) false is '', which strict sql_mode rejects for integer columns
            $value = (int) $value;
        }

        return $db->quote((string) $value);
    }

    /**
     * Quotes a name that may be qualified, like "table.column", one part at a time.
     */
    public static function quoteIdentifier(Connection $db, string $identifier): string
    {
        return implode('.', array_map($db->quoteSingleIdentifier(...), explode('.', $identifier)));
    }

    public static function escapeLike(string $like): string
    {
        return str_replace(['_', '%'], ['\\_', '\\%'], $like);
    }

    public static function quoteDataIdentifiers(Connection $db, array $data): array
    {
        $newData = [];
        foreach ($data as $key => $value) {
            $newData[self::quoteIdentifier($db, $key)] = $value;
        }

        return $newData;
    }
}
