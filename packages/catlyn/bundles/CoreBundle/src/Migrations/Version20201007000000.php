<?php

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

use Doctrine\DBAL\Exception\TableExistsException;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Catlyn\Db;
use Symfony\Component\Cache\Adapter\DoctrineDbalAdapter;

/**
 * @internal
 */
final class Version20201007000000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $db = Db::get();
        $cacheAdapter = new DoctrineDbalAdapter($db);

        try {
            $cacheAdapter->createTable();
        } catch (TableExistsException) {
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS cache_items');
    }
}
