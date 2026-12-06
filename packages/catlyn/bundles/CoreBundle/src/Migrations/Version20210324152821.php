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
final class Version20210324152821 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Removes BC view `translations_website`';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP VIEW IF EXISTS translations_website;');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE OR REPLACE VIEW translations_website AS SELECT * FROM translations_messages;');
    }
}
