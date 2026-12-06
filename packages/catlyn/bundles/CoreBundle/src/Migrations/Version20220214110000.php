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

final class Version20220214110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add `storageType` column to `version` database table';
    }

    public function up(Schema $schema): void
    {
        if ($schema->getTable('versions')->hasColumn('storageType') === false) {
            $this->addSql('ALTER TABLE `versions` ADD COLUMN `storageType` varchar(5) NOT NULL;');
            $this->addSql("update `versions` set storageType = 'fs'");
        }
    }

    public function down(Schema $schema): void
    {
        if ($schema->getTable('versions')->hasColumn('storageType')) {
            $this->addSql('ALTER TABLE `versions` DROP COLUMN `storageType`;');
        }
    }
}
