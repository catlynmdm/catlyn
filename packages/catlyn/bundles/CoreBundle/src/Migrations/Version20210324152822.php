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
use Catlyn\Db;

/**
 * @internal
 */
final class Version20210324152822 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $db = Db::get();

        $translationsTables = $db->fetchAllAssociative("SHOW FULL TABLES WHERE `Tables_in_{$db->getDatabase()}` LIKE 'translations\_%' AND Table_type = 'BASE TABLE'");
        foreach ($translationsTables as $table) {
            $translationsTable = current($table);

            $translationsTableSchema = $schema->getTable($translationsTable);

            if ($translationsTableSchema->hasColumn('key')
                && $translationsTableSchema->hasColumn('language')
                && $translationsTableSchema->hasColumn('text')
                && !$translationsTableSchema->hasColumn('type')) {
                $this->addSql('ALTER TABLE `'.$translationsTable.'` ADD COLUMN `type` varchar(10) DEFAULT NULL AFTER `key`');
            }
        }
    }

    public function down(Schema $schema): void
    {
        $db = Db::get();

        $translationsTables = $db->fetchAllAssociative("SHOW FULL TABLES WHERE `Tables_in_{$db->getDatabase()}` LIKE 'translations\_%' AND Table_type = 'BASE TABLE'");
        foreach ($translationsTables as $table) {
            $translationsTable = current($table);

            $translationsTableSchema = $schema->getTable($translationsTable);

            if ($translationsTableSchema->hasColumn('key')
                && $translationsTableSchema->hasColumn('language')
                && $translationsTableSchema->hasColumn('text')
                && $translationsTableSchema->hasColumn('type')) {
                $this->addSql('ALTER TABLE `'.$translationsTable.'` DROP COLUMN `type`');
            }
        }
    }
}
