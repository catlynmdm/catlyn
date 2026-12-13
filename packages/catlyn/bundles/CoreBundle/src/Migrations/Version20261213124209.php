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

final class Version20261213124209 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add catlyn_workflow_transition_log table for workflow lifecycle timeline';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE IF NOT EXISTS catlyn_workflow_transition_log (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                elementType VARCHAR(20) NOT NULL,
                elementId INT UNSIGNED NOT NULL,
                workflowName VARCHAR(190) NOT NULL,
                transitionName VARCHAR(190) DEFAULT NULL,
                fromPlace VARCHAR(190) DEFAULT NULL,
                toPlace VARCHAR(190) DEFAULT NULL,
                userId INT UNSIGNED DEFAULT NULL,
                assigneeId INT UNSIGNED DEFAULT NULL,
                note TEXT DEFAULT NULL,
                createdAt DATETIME NOT NULL,
                PRIMARY KEY (id),
                INDEX idx_element (elementType, elementId),
                INDEX idx_workflow (workflowName),
                INDEX idx_assignee (assigneeId)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS catlyn_workflow_transition_log');
    }
}
