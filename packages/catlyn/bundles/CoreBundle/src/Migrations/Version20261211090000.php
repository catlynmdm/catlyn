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
 * Relations of localized fields inside object bricks are stored with an owner name like
 * "/objectbrick~bricks/MyBrick/localizedfield~localizedfield", which often does not fit in 70 characters.
 * Without strict sql_mode MySQL cut it off silently; with strict mode the save fails.
 */
final class Version20261211090000 extends AbstractMigration
{
    private const LENGTH = 255;

    public function getDescription(): string
    {
        return 'Widen the ownername column of the object relation, metadata and URL slug tables to 255 characters';
    }

    public function up(Schema $schema): void
    {
        foreach ($this->tablesToChange(self::LENGTH) as $table) {
            $this->addSql(sprintf("ALTER TABLE `%s` MODIFY `ownername` VARCHAR(%d) NOT NULL DEFAULT ''", $table, self::LENGTH));
        }
    }

    public function down(Schema $schema): void
    {
        // values longer than 70 characters cannot go back without losing data
        $this->warnIf(true, 'The ownername columns stay at 255 characters.');
    }

    /**
     * @return string[]
     */
    private function tablesToChange(int $length): array
    {
        return $this->connection->fetchFirstColumn(
            "SELECT c.TABLE_NAME FROM information_schema.COLUMNS c
               JOIN information_schema.TABLES t ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME
              WHERE c.TABLE_SCHEMA = DATABASE()
                AND t.TABLE_TYPE = 'BASE TABLE'
                AND c.COLUMN_NAME = 'ownername'
                AND c.CHARACTER_MAXIMUM_LENGTH < ?
                AND (c.TABLE_NAME = 'object_url_slugs'
                    OR c.TABLE_NAME LIKE 'object\\_relations\\_%'
                    OR c.TABLE_NAME LIKE 'object\\_metadata\\_%')",
            [$length]
        );
    }
}
