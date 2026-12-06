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

final class Version20240131080600 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Increase passwordRecoveryToken column length on users table';
    }

    public function up(Schema $schema): void
    {
        if ($schema->getTable('users')->hasColumn('passwordRecoveryToken')) {
            $this->addSql(
                'ALTER TABLE `users` MODIFY `passwordRecoveryToken` varchar(290);'
            );
        }
    }

    public function down(Schema $schema): void
    {
        if ($schema->getTable('users')->hasColumn('passwordRecoveryToken')) {
            $this->addSql('ALTER TABLE `users` DROP COLUMN `passwordRecoveryToken`;');
            $this->addSql('ALTER TABLE `users` ADD COLUMN `passwordRecoveryToken` varchar(255) DEFAULT NULL AFTER `password`;');
        }
    }
}
