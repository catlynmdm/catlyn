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

final class Version20230124120641 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Covert column types to JSON for columns containing only JSON data';
    }

    public function up(Schema $schema): void
    {
        if ($schema->getTable('classificationstore_keys')->hasColumn('definition') === true) {
            $this->addSql('ALTER TABLE `classificationstore_keys` MODIFY COLUMN `definition` json;');
        }
        if ($schema->getTable('users')->hasColumn('keyBindings') === true) {
            $this->addSql('ALTER TABLE `users` MODIFY COLUMN `keyBindings` json;');
        }
        if ($schema->getTable('gridconfigs')->hasColumn('config') === true) {
            $this->addSql('ALTER TABLE `gridconfigs` MODIFY COLUMN `config` json;');
        }
        if ($schema->getTable('importconfigs')->hasColumn('config') === true) {
            $this->addSql('ALTER TABLE `importconfigs` MODIFY COLUMN `config` json;');
        }
        if ($schema->getTable('targeting_storage')->hasColumn('value') === true) {
            $this->addSql('ALTER TABLE `targeting_storage` MODIFY COLUMN `value` json;');
        }
    }

    public function down(Schema $schema): void
    {
        if ($schema->getTable('classificationstore_keys')->hasColumn('definition') === true) {
            $this->addSql('ALTER TABLE `classificationstore_keys` MODIFY COLUMN `definition` LONGTEXT;');
        }
        if ($schema->getTable('users')->hasColumn('keyBindings') === true) {
            $this->addSql('ALTER TABLE `users` MODIFY COLUMN `keyBindings` LONGTEXT;');
        }
        if ($schema->getTable('gridconfigs')->hasColumn('config') === true) {
            $this->addSql('ALTER TABLE `gridconfigs` MODIFY COLUMN `config` LONGTEXT;');
        }
        if ($schema->getTable('importconfigs')->hasColumn('config') === true) {
            $this->addSql('ALTER TABLE `importconfigs` MODIFY COLUMN `config` LONGTEXT;');
        }
        if ($schema->getTable('targeting_storage')->hasColumn('value') === true) {
            $this->addSql('ALTER TABLE `targeting_storage` MODIFY COLUMN `value` LONGTEXT;');
        }
    }
}
