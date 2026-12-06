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
final class Version20210624085031 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Support saving error message for sent mails';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->getTable('email_log')->hasColumn('error')) {
            $this->addSql('ALTER TABLE email_log ADD error TEXT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        if ($schema->getTable('email_log')->hasColumn('error')) {
            $this->addSql('ALTER TABLE email_log DROP error');
        }
    }
}
