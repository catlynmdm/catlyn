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
use Doctrine\DBAL\Schema\SchemaException;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20241114142759 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Introducing an index for user workspaces table';
    }

    public function up(Schema $schema): void
    {
        $this->createIndex($schema, 'users_workspaces_asset');
        $this->createIndex($schema, 'users_workspaces_document');
        $this->createIndex($schema, 'users_workspaces_object');
    }

    public function down(Schema $schema): void
    {
        $this->removeIndex($schema, 'users_workspaces_asset');
        $this->removeIndex($schema, 'users_workspaces_document');
        $this->removeIndex($schema, 'users_workspaces_object');
    }

    /**
     * @throws SchemaException
     */
    private function createIndex(Schema $schema, string $tableName): void
    {
        if (
            $schema->hasTable($tableName) &&
            !$schema->getTable($tableName)->hasIndex('idx_users_workspaces_list_permission')) {
            $schema->getTable($tableName)->addIndex(
                ['userId', 'cpath', 'list'],
                'idx_users_workspaces_list_permission'
            );
        }
    }

    /**
     * @throws SchemaException
     */
    private function removeIndex(Schema $schema, string $tableName): void
    {
        if (
            $schema->hasTable($tableName) &&
            $schema->getTable($tableName)->hasIndex('idx_users_workspaces_list_permission')) {
            $schema->getTable($tableName)->dropIndex('idx_users_workspaces_list_permission');
        }
    }
}
