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

namespace Catlyn\Tests\Unit\CustomReports;

use Catlyn\Bundle\CustomReportsBundle\Tool\Adapter\Sql;
use Catlyn\Tests\Support\Test\TestCase;
use InvalidArgumentException;

class SqlAdapterTest extends TestCase
{
    private function adapter(array $config = []): Sql
    {
        return new class((object) $config) extends Sql {
            public array $executed = [];

            protected function fetchAssociative(string $sql): array|false
            {
                $this->executed[] = $sql;

                return ['col' => 1];
            }

            public function baseQuery(array $filters, array $fields): ?array
            {
                return $this->getBaseQuery($filters, $fields);
            }
        };
    }

    public function testRejectsUnsafeFragments(): void
    {
        $unsafe = [
            ['sql' => 'id; SELECT 1'],
            ['sql' => 'id -- rest'],
            ['sql' => "id --\trest"],
            ['sql' => 'id #rest'],
            ['sql' => 'id /* rest */'],
            ['from' => 'objects WHERE 1 INTO OUTFILE \'/tmp/x\''],
            ['sql' => "LOAD_FILE('/etc/hostname') AS f"],
            ['where' => "id = 'unterminated"],
            ['from' => 'objects`'],
            ['groupby' => 'id; SELECT 1'],
            ['from' => ['objects']],
        ];

        foreach ($unsafe as $config) {
            $adapter = $this->adapter();

            try {
                $adapter->getColumns((object) $config);
                $this->fail('Expected an exception for ' . json_encode($config));
            } catch (InvalidArgumentException) {
            }

            $this->assertSame([], $adapter->executed, json_encode($config));
        }
    }

    public function testRejectsUnsafeStoredConfiguration(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->adapter(['sql' => 'id', 'from' => 'objects; SELECT 1'])->baseQuery([], []);
    }

    public function testAcceptsRegularQueries(): void
    {
        $adapter = $this->adapter();

        $columns = $adapter->getColumns((object) [
            'sql' => "id, CONCAT(path, `key`) AS fullpath, 'a;b#c -- d' AS literal, 'it''s' AS quoted",
            'from' => 'objects',
            'where' => "type = 'object' AND `key` LIKE '%--%'",
            'groupby' => 'id',
        ]);

        $this->assertSame(['col'], $columns);
        $this->assertCount(1, $adapter->executed);
        $this->assertStringStartsWith('SELECT * FROM (', $adapter->executed[0]);
        $this->assertStringEndsWith(') AS somerandxyz LIMIT 0,1', $adapter->executed[0]);
    }

    public function testFieldNamesAreQuoted(): void
    {
        $adapter = $this->adapter(['sql' => 'id', 'from' => 'objects']);

        $query = $adapter->baseQuery([], ['id', 'na`me']);

        $this->assertNotNull($query);
        $this->assertStringStartsWith('SELECT `id`,`na``me` FROM (', $query['data']);
    }

    public function testFilterPropertiesAndValuesAreQuoted(): void
    {
        $adapter = $this->adapter(['sql' => 'id', 'from' => 'objects']);

        $query = $adapter->baseQuery([
            ['property' => 'na`me', 'type' => 'string', 'operator' => 'like', 'value' => "x' OR 'a'='a"],
        ], []);

        $this->assertNotNull($query);
        $this->assertStringContainsString("`na``me` LIKE '%x\\' OR \\'a\\'=\\'a%'", $query['count']);
    }
}
