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
use Catlyn\Model\DataObject\ClassDefinition\Listing;

final class Version20221028115803 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Regenerate definition files of classes with field collections';
    }

    public function up(Schema $schema): void
    {
        $this->regenerateClassesWithFieldCollections();
    }

    public function down(Schema $schema): void
    {
        $this->regenerateClassesWithFieldCollections();
    }

    /**
     * @throws Exception
     */
    private function regenerateClassesWithFieldCollections(): void
    {
        $listing = new Listing();
        foreach ($listing->getClasses() as $class) {
            $fds = $class->getFieldDefinitions();
            foreach ($fds as $fd) {
                if ($fd instanceof \Catlyn\Model\DataObject\ClassDefinition\Data\Fieldcollections) {
                    $this->write(sprintf('Saving php files for class: %s', $class->getName()));
                    $class->generateClassFiles(true);

                    continue 2;
                }
            }
        }
    }
}
