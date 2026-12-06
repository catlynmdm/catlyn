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

final class Version20221107084519 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove index column from object_url_slugs table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE object_url_slugs DROP INDEX `index`;');
        $this->addSql('ALTER TABLE object_url_slugs DROP `index`;');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE object_url_slugs ADD `index` int(11) UNSIGNED NOT NULL DEFAULT \'0\' AFTER `fieldname`;');
        $this->addSql('ALTER TABLE object_url_slugs ADD INDEX `index`(`index`);');
    }
}
