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

namespace Catlyn\Tests\Model\Migrations;

use Catlyn\Bundle\CoreBundle\Migrations\Version20261206180000;
use Catlyn\Db;
use Catlyn\Tests\Support\Test\TestCase;
use Doctrine\DBAL\Schema\Schema;
use Psr\Log\NullLogger;
use ReflectionClass;

class Utf8mb4MigrationTest extends TestCase
{
    // Doctrine only diffs the schema after a migration that loaded it. That diff fails on
    // projects whose config still maps enum to string, so the migration must not load it.
    public function testDoesNotLoadTheSchema(): void
    {
        $reflector = new ReflectionClass(Schema::class);
        $schema = $reflector->newLazyGhost(function (): void {
            $this->fail('The migration loaded the schema.');
        });

        $migration = new Version20261206180000(Db::get(), new NullLogger());
        $migration->up($schema);
        $migration->down($schema);

        $this->assertTrue($reflector->isUninitializedLazyObject($schema));
    }
}
