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

final class Version20210616114744 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add columns staticGeneratorEnabled & staticGeneratorLifetime to documents_page table';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->getTable('documents_page')->hasColumn('staticGeneratorEnabled')) {
            $this->addSql('ALTER TABLE `documents_page` ADD COLUMN `staticGeneratorEnabled` tinyint(1) unsigned DEFAULT NULL');
        }

        if (!$schema->getTable('documents_page')->hasColumn('staticGeneratorLifetime')) {
            $this->addSql('ALTER TABLE `documents_page` ADD COLUMN `staticGeneratorLifetime` int(11) DEFAULT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        if ($schema->getTable('documents_page')->hasColumn('staticGeneratorEnabled')) {
            $this->addSql('ALTER TABLE `documents_page` DROP COLUMN `staticGeneratorEnabled`');
        }

        if ($schema->getTable('documents_page')->hasColumn('staticGeneratorLifetime')) {
            $this->addSql('ALTER TABLE `documents_page` DROP COLUMN `staticGeneratorLifetime`');
        }
    }
}
