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

final class Version20220617145524 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop custom_layouts table in favor of LocationAwareConfigRepository';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS custom_layouts');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TABLE `custom_layouts` (
                `id` varchar(64) NOT NULL,
                `classId` VARCHAR(50) NOT NULL,
                `name` VARCHAR(190) NULL DEFAULT NULL,
                `description` TEXT NULL,
                `creationDate` INT(11) UNSIGNED NULL DEFAULT NULL,
                `modificationDate` INT(11) UNSIGNED NULL DEFAULT NULL,
                `userOwner` INT(11) UNSIGNED NULL DEFAULT NULL,
                `userModification` INT(11) UNSIGNED NULL DEFAULT NULL,
                `default` tinyint(1) NOT NULL DEFAULT "0",
                PRIMARY KEY (`id`),
                UNIQUE INDEX `name` (`name`, `classId`)
            ) DEFAULT CHARSET=utf8mb4;');

        $this->write(sprintf('Please restore your custom layout data by running bin/console catlyn:deployment:custom-layouts-rebuild -c manually.'));
    }
}
