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
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20210412112812 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $notesTable = $schema->getTable('notes_data');
        if ($notesTable->hasIndex('id')) {
            $this->addSql('ALTER TABLE `notes_data` DROP INDEX `id`;');
        }

        if (!$notesTable->getPrimaryKey()) {
            $this->addSql('ALTER TABLE `notes_data` ADD PRIMARY KEY (`id`, `name`);');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `notes_data` DROP INDEX `PRIMARY`;');
        $this->addSql('ALTER TABLE `notes_data` ADD KEY (`id`);');
    }
}
