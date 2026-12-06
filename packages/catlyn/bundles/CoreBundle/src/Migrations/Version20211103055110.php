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
 * @internal
 */
class Version20211103055110 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $db = \Catlyn\Db::get();

        $classes = $db->fetchFirstColumn('SELECT id FROM classes');

        foreach ($classes as $class) {
            $objectDatastoreTableRelation = 'object_relations_' . $class;

            if ($schema->hasTable($objectDatastoreTableRelation)) {
                $this->addSql(
                    "UPDATE $objectDatastoreTableRelation SET `type` = 'object' WHERE `type` = NULL OR `type` =''"
                );
                $this->addSql(
                    "ALTER TABLE $objectDatastoreTableRelation CHANGE COLUMN
                        `type` `type` ENUM('object', 'asset', 'document') NOT NULL;"
                );
            }
        }
    }

    public function down(Schema $schema): void
    {
        $db = \Catlyn\Db::get();

        $classes = $db->fetchAssociative('SELECT id FROM classes');

        foreach ($classes as $class) {
            $objectDatastoreTableRelation = 'object_relations_' . $class;

            if ($schema->hasTable($objectDatastoreTableRelation)) {
                $this->addSql(
                    "ALTER TABLE $objectDatastoreTableRelation CHANGE COLUMN
                        `type` `type` VARCHAR(50) NOT NULL DEFAULT '';"
                );
            }
        }
    }
}
