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
use Catlyn\Model\Notification\Dao;

final class Version20240813085200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Extending notifications with payload and isStudio columns';
    }

    public function up(Schema $schema): void
    {
        $tableName = Dao::DB_TABLE_NAME;
        if ($schema->hasTable($tableName)) {
            $notificationTable = $schema->getTable($tableName);
            if (!$notificationTable->hasColumn('payload')) {
                $notificationTable->addColumn(
                    'payload',
                    'text',
                    [
                        'default' => null,
                        'columnDefinition' => 'LONGTEXT',
                    ]
                );
            }
            // TODO: New migration will be needed with removal of Classic-UI
            if (!$notificationTable->hasColumn('isStudio')) {
                $notificationTable->addColumn(
                    'isStudio',
                    'integer',
                    [
                        'columnDefinition' => 'TINYINT DEFAULT 0',
                    ]
                );
            }
        }
    }

    public function down(Schema $schema): void
    {
        $tableName = Dao::DB_TABLE_NAME;
        if ($schema->hasTable($tableName)) {
            $notificationTable = $schema->getTable($tableName);
            if ($notificationTable->hasColumn('payload')) {
                $notificationTable->dropColumn('payload');
            }

            if ($notificationTable->hasColumn('isStudio')) {
                $notificationTable->dropColumn('isStudio');
            }
        }
    }
}
