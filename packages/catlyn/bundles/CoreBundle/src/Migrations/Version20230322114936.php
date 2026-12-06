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

final class Version20230322114936 extends AbstractMigration
{
    private const CONTENT_MASTER_DOC_ID = 'contentMasterDocumentId';

    private const CONTENT_MAIN_DOC_ID = 'contentMainDocumentId';

    private const TABLES = ['documents_page', 'documents_snippet', 'documents_printpage'];

    public function getDescription(): string
    {
        return 'rename master to main';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE email_blacklist RENAME email_blocklist;');

        foreach (self::TABLES as $tableName) {
            if ($schema->getTable($tableName)->hasColumn(self::CONTENT_MASTER_DOC_ID)) {
                $this->addSql(sprintf('ALTER TABLE %s CHANGE COLUMN %s %s int(11) DEFAULT NULL NULL;', $tableName, self::CONTENT_MASTER_DOC_ID, self::CONTENT_MAIN_DOC_ID));
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE email_blocklist RENAME email_blacklist;');

        foreach (self::TABLES as $tableName) {
            if ($schema->getTable($tableName)->hasColumn(self::CONTENT_MAIN_DOC_ID)) {
                $this->addSql(sprintf('ALTER TABLE %s CHANGE COLUMN %s %s int(11) DEFAULT NULL NULL;', $tableName, self::CONTENT_MAIN_DOC_ID, self::CONTENT_MASTER_DOC_ID));
            }
        }
    }
}
