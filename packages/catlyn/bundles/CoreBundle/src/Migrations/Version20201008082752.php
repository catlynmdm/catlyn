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
 * @internal
 */
final class Version20201008082752 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        if ($schema->hasTable('tracking_events')) {
            $this->addSql('RENAME TABLE tracking_events TO PLEASE_DELETE__tracking_events;');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('RENAME TABLE PLEASE_DELETE__tracking_events TO tracking_events;');
    }
}
