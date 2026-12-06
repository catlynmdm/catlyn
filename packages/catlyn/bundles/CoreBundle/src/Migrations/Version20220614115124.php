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

final class Version20220614115124 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add filesize, width and height to assets_image_thumbnail_cache';
    }

    public function up(Schema $schema): void
    {
        // Delete old Version Name
        $this->addSql('DELETE FROM `migration_versions` WHERE `migration_versions`.`version` = \'Catlyn\\\\Bundle\\\\CoreBundle\\\\Migrations\\\\Version22020614115124\'');

        if (!$schema->getTable('assets_image_thumbnail_cache')->hasColumn('filesize')) {
            $this->addSql(
                'ALTER TABLE `assets_image_thumbnail_cache`
                ADD COLUMN `filesize` INT UNSIGNED
            ;'
            );
        }
        if (!$schema->getTable('assets_image_thumbnail_cache')->hasColumn('width')) {
            $this->addSql(
                'ALTER TABLE `assets_image_thumbnail_cache`
                ADD COLUMN `width` SMALLINT UNSIGNED
            ;'
            );
        }
        if (!$schema->getTable('assets_image_thumbnail_cache')->hasColumn('height')) {
            $this->addSql(
                'ALTER TABLE `assets_image_thumbnail_cache`
                ADD COLUMN `height` SMALLINT UNSIGNED
            ;'
            );
        }
    }

    public function down(Schema $schema): void
    {
        if (!$schema->getTable('assets_image_thumbnail_cache')->hasColumn('filesize')) {
            $this->addSql(
                'ALTER TABLE `assets_image_thumbnail_cache`
                DROP COLUMN `filesize`
            ;'
            );
        }
        if (!$schema->getTable('assets_image_thumbnail_cache')->hasColumn('width')) {
            $this->addSql(
                'ALTER TABLE `assets_image_thumbnail_cache`
                DROP COLUMN `width`
            ;'
            );
        }
        if (!$schema->getTable('assets_image_thumbnail_cache')->hasColumn('height')) {
            $this->addSql(
                'ALTER TABLE `assets_image_thumbnail_cache`
                DROP COLUMN `height`
            ;'
            );
        }
    }
}
