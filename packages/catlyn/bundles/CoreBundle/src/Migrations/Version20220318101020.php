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
use Exception;
use Catlyn\Model\DataObject\Objectbrick\Definition\Listing;

final class Version20220318101020 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Updates object brick definition files';
    }

    public function up(Schema $schema): void
    {
        $this->regenerateObjectBricks();
    }

    public function down(Schema $schema): void
    {
        $this->regenerateObjectBricks();
    }

    /**
     * @throws Exception
     */
    private function regenerateObjectBricks(): void
    {
        $list = new Listing();
        foreach ($list->load() as $brickDefinition) {
            $this->write(sprintf('Saving object brick: %s', $brickDefinition->getKey()));
            $brickDefinition->save();
        }
    }
}
