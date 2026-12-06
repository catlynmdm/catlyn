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

final class Version20210608094532 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Change asset json files type to "text" from "unknown"';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE assets SET `type` = 'text' WHERE `mimetype` = 'application/json';");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE assets SET `type` = 'unknown' WHERE `mimetype` = 'application/json';");
    }
}
