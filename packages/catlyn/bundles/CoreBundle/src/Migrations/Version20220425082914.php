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

final class Version20220425082914 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Improve data object grid loading performance';
    }

    public function up(Schema $schema): void
    {
        if ($schema->getTable('objects')->hasIndex('type')) {
            $this->addSql('ALTER TABLE `objects` DROP INDEX `type`');
        }

        if (!$schema->getTable('objects')->hasIndex('type_path_classId')) {
            $this->addSql('ALTER TABLE `objects` ADD INDEX `type_path_classId` (o_type, o_path, o_classId)');
        }
    }

    public function down(Schema $schema): void
    {
        if (!$schema->getTable('objects')->hasIndex('type')) {
            $this->addSql('ALTER TABLE `objects` ADD INDEX `type` (o_type)');
        }

        if ($schema->getTable('objects')->hasIndex('type_path_classId')) {
            $this->addSql('ALTER TABLE `objects` DROP INDEX `type_path_classId`');
        }
    }
}
