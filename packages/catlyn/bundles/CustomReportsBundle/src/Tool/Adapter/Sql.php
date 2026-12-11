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

namespace Catlyn\Bundle\CustomReportsBundle\Tool\Adapter;

use Exception;
use InvalidArgumentException;
use Catlyn\Db;
use stdClass;

/**
 * @internal
 */
class Sql extends AbstractAdapter
{
    private const FORBIDDEN_STATEMENT_PATTERN = '/(ALTER|CREATE|DROP|RENAME|TRUNCATE|UPDATE|DELETE)\s/i';

    /**
     * Never needed in a report query, but let a fragment end the statement it is placed in,
     * hide the rest of the query, change data or reach the file system. Checked after quoted
     * strings and identifiers have been removed, so literals may still contain them.
     */
    private const FORBIDDEN_FRAGMENT_PATTERNS = [
        '/;/',
        // MySQL starts a comment at "--" followed by a space or any control character.
        '/--(?:[\x00-\x20\x7F]|$)/',
        '/#/',
        '/\/\*/',
        '/\*\//',
        '/^\s*(ALTER|CREATE|DROP|RENAME|TRUNCATE|GRANT|REVOKE|HANDLER|LOCK|UNLOCK|CALL|DO|SET|PREPARE|EXECUTE|DEALLOCATE)\b/i',
        '/^\s*DELETE\s+FROM\b/i',
        '/^\s*UPDATE\s+\S+\s+SET\b/i',
        '/^\s*(INSERT|REPLACE)\s+INTO\b/i',
        '/\bINTO\s+(OUTFILE|DUMPFILE)\b/i',
        '/\bLOAD_FILE\s*\(/i',
        '/\bLOAD\s+(DATA|XML)\b/i',
    ];

    public function getData(?array $filters, ?string $sort, ?string $dir, ?int $offset, ?int $limit, ?array $fields = null, ?array $drillDownFilters = null): array
    {
        $db = Db::get();

        $baseQuery = $this->getBaseQuery($filters ?? [], $fields ?? [], false, $drillDownFilters ?? []);
        $data = [];
        $total = 0;

        if ($baseQuery) {
            $total = $db->fetchOne($baseQuery['count']);

            $order = '';
            if ($sort && $dir) {
                $dir = ((strtoupper($dir) === 'ASC') ? 'ASC' : 'DESC');
                $order = ' ORDER BY ' . \Catlyn\Db\Helper::quoteIdentifier($db, $sort) . ' ' .$dir;
            }

            $sql = $baseQuery['data'] . $order;
            if ($offset !== null && $limit) {
                $sql .= ' LIMIT ' . (int) $offset . ',' . (int) $limit;
            }

            $data = $db->fetchAllAssociative($sql);
        }

        return ['data' => $data, 'total' => $total];
    }

    public function getColumns(?stdClass $configuration): array
    {
        $sql = '';
        if ($configuration) {
            $sql = $this->buildQueryString($configuration);
        }

        if (!preg_match(self::FORBIDDEN_STATEMENT_PATTERN, $sql, $matches)) {
            // Wrap the configured query in a derived table instead of appending a limit to it,
            // so it cannot carry clauses that are only valid at the end of a statement.
            $res = $this->fetchAssociative('SELECT * FROM (' . $sql . ') AS somerandxyz LIMIT 0,1');
            if ($res) {
                return array_keys($res);
            }

            return [];
        }

        throw new Exception("Only 'SELECT' statements are allowed! You've used '" . $matches[0] . "'");
    }

    /**
     * Separate method so tests can check the SQL getColumns() sends without a database.
     */
    protected function fetchAssociative(string $sql): array|false
    {
        return Db::get()->fetchAssociative($sql);
    }

    protected function buildQueryString(stdClass $config, bool $ignoreSelectAndGroupBy = false, ?array $drillDownFilters = null, ?string $selectField = null): string
    {
        $config = (array)$config;
        $sql = '';

        foreach (['sql', 'from', 'where', 'groupby'] as $key) {
            if (!empty($config[$key])) {
                if (!is_string($config[$key])) {
                    throw new InvalidArgumentException(sprintf('Invalid "%s" SQL fragment, expected a string.', $key));
                }
                $this->validateSqlFragment($key, $config[$key]);
            }
        }
        if (!empty($config['sql']) && !$ignoreSelectAndGroupBy) {
            if (!str_starts_with(strtoupper(trim($config['sql'])), 'SELECT')) {
                $sql .= 'SELECT';
            }
            $sql .= "\n" . $config['sql'];
        } elseif ($selectField) {
            $db = Db::get();
            $sql .= 'SELECT ' . \Catlyn\Db\Helper::quoteIdentifier($db, $selectField);
        } else {
            $sql .= 'SELECT *';
        }
        if (!empty($config['from'])) {
            if (!str_starts_with(strtoupper(trim($config['from'])), 'FROM')) {
                $sql .= "\n" . 'FROM ';
            }
            $sql .= "\n" . $config['from'];
        }

        if (!empty($config['where'])) {
            if (str_starts_with(strtoupper(trim($config['where'])), 'WHERE')) {
                $config['where'] = preg_replace('/^\s*WHERE\s*/i', '', $config['where']);
            }
            $sql .= "\n" . 'WHERE (' . $config['where'] . ')';
        }

        if (!empty($config['groupby']) && !$ignoreSelectAndGroupBy) {
            if (!str_starts_with(strtoupper(trim($config['groupby'])), 'GROUP BY')) {
                $sql .= ' GROUP BY ';
            }
            $sql .= "\n" . $config['groupby'];
        }

        if ($drillDownFilters) {
            $havingParts = [];
            $db = Db::get();
            foreach ($drillDownFilters as $field => $value) {
                if ($value !== '' && $value !== null) {
                    $havingParts[] = (\Catlyn\Db\Helper::quoteIdentifier($db, $field) .' = ' . $db->quote((string) $value));
                }
            }

            if ($havingParts) {
                $sql .= ' HAVING ' . implode(' AND ', $havingParts);
            }
        }

        return $sql;
    }

    protected function getBaseQuery(array $filters, array $fields, bool $ignoreSelectAndGroupBy = false, ?array $drillDownFilters = null, ?string $selectField = null): ?array
    {
        $db = Db::get();
        $condition = ['1 = 1'];

        $sql = $this->buildQueryString($this->config, $ignoreSelectAndGroupBy, $drillDownFilters, $selectField);

        $extractAllFields = empty($fields);
        foreach ($filters as $filter) {
            $value = $filter['value'] ?? null;
            $type = $filter['type'];
            $operator = $filter['operator'];
            $maxValue = null;
            if ($type == 'date') {
                if ($operator == 'eq') {
                    $maxValue = strtotime($value . '+23 hours 59 minutes');
                }
                $value = strtotime((string) $value);
            }
            $value = is_scalar($value) ? (string) $value : '';

            switch ($operator) {
                case 'like':
                    $fields[] = $filter['property'];
                    $condition[] = \Catlyn\Db\Helper::quoteIdentifier($db, $filter['property']) . ' LIKE ' . $db->quote('%' . $value . '%');

                    break;
                case 'lt':
                case 'gt':
                case 'eq':
                    $compMapping = [
                        'lt' => '<',
                        'gt' => '>',
                        'eq' => '=',
                    ];

                    if ($type == 'date') {
                        if ($operator == 'eq') {
                            $condition[] = \Catlyn\Db\Helper::quoteIdentifier($db, $filter['property']) . ' BETWEEN ' . $db->quote((string) $value) . ' AND ' . $db->quote((string) $maxValue);

                            break;
                        }
                    }
                    $fields[] = $filter['property'];
                    $condition[] = \Catlyn\Db\Helper::quoteIdentifier($db, $filter['property']) . ' ' . $compMapping[$operator] . ' ' . $db->quote($value);

                    break;
                case '=':
                    $fields[] = $filter['property'];
                    $condition[] = \Catlyn\Db\Helper::quoteIdentifier($db, $filter['property']) . ' = ' . $db->quote($value);

                    break;
            }
        }

        if (!preg_match(self::FORBIDDEN_STATEMENT_PATTERN, $sql)) {
            $condition = implode(' AND ', $condition);

            $total = 'SELECT COUNT(*) FROM (' . $sql . ') AS somerandxyz WHERE ' . $condition;

            if ($fields && !$extractAllFields) {
                $quotedFields = array_map(fn ($field) => $db->quoteSingleIdentifier((string) $field), array_unique($fields));
                $data = 'SELECT ' . implode(',', $quotedFields) . ' FROM (' . $sql . ') AS somerandxyz WHERE ' . $condition;
            } else {
                $data = 'SELECT * FROM (' . $sql . ') AS somerandxyz WHERE ' . $condition;
            }
        } else {
            return null;
        }

        return [
            'data' => $data,
            'count' => $total,
        ];
    }

    public function getAvailableOptions(array $filters, string $field, array $drillDownFilters): array
    {
        $db = Db::get();
        $baseQuery = $this->getBaseQuery($filters, [$field], false, $drillDownFilters);
        $data = [];
        if ($baseQuery) {
            $sql = $baseQuery['data'] . ' GROUP BY ' . \Catlyn\Db\Helper::quoteIdentifier($db, $field);
            $data = $db->fetchAllAssociative($sql);
        }

        $filteredData = [];
        foreach ($data as $d) {
            if (!empty($d[$field]) || $d[$field] === 0) {
                $filteredData[] = ['name' => $d[$field], 'value' => $d[$field]];
            }
        }

        return [
            'data' => array_merge(
                [
                    ['name' => 'empty', 'value' => null],
                ],
                $filteredData
            ),
        ];
    }

    /**
     * @throws InvalidArgumentException
     */
    private function validateSqlFragment(string $key, string $fragment): void
    {
        $stripped = $this->stripQuotedRegions($key, $fragment);
        $stripped = preg_replace('/\s+/', ' ', $stripped) ?? $stripped;

        foreach (self::FORBIDDEN_FRAGMENT_PATTERNS as $pattern) {
            if (preg_match($pattern, $stripped)) {
                throw new InvalidArgumentException(sprintf(
                    'Unsafe "%s" SQL fragment: comments, multiple statements, data changes and file access are not allowed.',
                    $key
                ));
            }
        }
    }

    /**
     * Replaces every quoted string ('...', "...") and identifier (`...`) with an empty pair of
     * quotes, following the MySQL lexer (backslash escapes inside strings, doubled delimiters).
     * This assumes the connection's sql_mode does not contain NO_BACKSLASH_ESCAPES.
     * An unterminated region is rejected, because the fragments are concatenated afterwards
     * and a quote opened in one fragment could otherwise be closed in another.
     *
     * @throws InvalidArgumentException
     */
    private function stripQuotedRegions(string $key, string $sql): string
    {
        $result = '';
        $length = strlen($sql);
        $openQuote = null;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];

            if ($openQuote === null) {
                if ($char === "'" || $char === '"' || $char === '`') {
                    $openQuote = $char;
                } else {
                    $result .= $char;
                }

                continue;
            }

            if ($openQuote !== '`' && $char === '\\' && $i + 1 < $length) {
                $i++;

                continue;
            }

            if ($char === $openQuote) {
                if ($i + 1 < $length && $sql[$i + 1] === $openQuote) {
                    $i++;

                    continue;
                }

                $result .= $openQuote . $openQuote;
                $openQuote = null;
            }
        }

        if ($openQuote !== null) {
            throw new InvalidArgumentException(sprintf('Unsafe "%s" SQL fragment: unterminated quoted string or identifier.', $key));
        }

        return $result;
    }
}
