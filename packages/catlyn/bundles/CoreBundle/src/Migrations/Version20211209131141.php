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
use Catlyn\Bundle\ApplicationLoggerBundle\Handler\ApplicationLoggerDb;

/**
 * @internal
 */
class Version20211209131141 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $table = $schema->getTable(ApplicationLoggerDb::TABLE_NAME);
        if (!$table->hasIndex('maintenanceChecked')) {
            $table->addIndex(['maintenanceChecked'], 'maintenanceChecked');
        }
    }

    public function down(Schema $schema): void
    {
        $table = $schema->getTable(ApplicationLoggerDb::TABLE_NAME);
        if ($table->hasIndex('maintenanceChecked')) {
            $table->dropIndex('maintenanceChecked');
        }
    }
}
