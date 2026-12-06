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

final class Version20241021111028 extends AbstractMigration
{
    protected array $tables = [
        'assets',
        'documents',
        'objects',
        'versions',
    ];

    public function getDescription(): string
    {
        return 'Add versionCount index to elements and versions table';
    }

    public function up(Schema $schema): void
    {
        foreach ($this->tables as $table) {
            $dbTable = $schema->getTable($table);
            if (!$dbTable->hasIndex('versionCount')) {
                $dbTable->addIndex(['versionCount'], 'versionCount');
            }
        }
    }

    public function down(Schema $schema): void
    {
        foreach ($this->tables as $table) {
            $dbTable = $schema->getTable($table);
            if ($dbTable->hasIndex('versionCount')) {
                $dbTable->dropIndex('versionCount');
            }
        }
    }
}
