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
use Catlyn;
use Catlyn\DataObject\ClassBuilder\PHPClassDumperInterface;
use Catlyn\DataObject\ClassBuilder\PHPFieldCollectionClassDumperInterface;
use Catlyn\DataObject\ClassBuilder\PHPObjectBrickClassDumperInterface;
use Catlyn\DataObject\ClassBuilder\PHPObjectBrickContainerClassDumperInterface;
use Catlyn\Model\DataObject;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerAwareTrait;

final class Version20231127124738 extends AbstractMigration implements ContainerAwareInterface
{
    use ContainerAwareTrait;

    public function getDescription(): string
    {
        return 'Regenerate class/objectbrick/fieldcollection php files';
    }

    public function up(Schema $schema): void
    {
        $this->regenerate();
    }

    public function down(Schema $schema): void
    {
        $this->regenerate();
    }

    /**
     * @throws Exception
     */
    private function regenerate(): void
    {
        $classDumper = Catlyn::getContainer()->get(PHPClassDumperInterface::class);
        $brickClassDumper = Catlyn::getContainer()->get(PHPObjectBrickClassDumperInterface::class);
        $brickContainerClassDumper = Catlyn::getContainer()->get(PHPObjectBrickContainerClassDumperInterface::class);
        $collectionClassDumper = Catlyn::getContainer()->get(PHPFieldCollectionClassDumperInterface::class);

        $listing = new DataObject\ClassDefinition\Listing();
        foreach ($listing->getClasses() as $class) {
            $this->write(sprintf('Saving php files for class: %s', $class->getName()));
            $classDumper->dumpPHPClasses($class);
        }

        $list = new DataObject\Objectbrick\Definition\Listing();
        $list = $list->load();
        foreach ($list as $brickDefinition) {
            $this->write(sprintf('Saving php files for objectbrick: %s', $brickDefinition->getKey()));
            $brickClassDumper->dumpPHPClasses($brickDefinition);
            $brickContainerClassDumper->dumpContainerClasses($brickDefinition);
        }

        $list = new DataObject\Fieldcollection\Definition\Listing();
        $list = $list->load();
        foreach ($list as $fcDefinition) {
            $this->write(sprintf('Saving php files for fieldcollection: %s', $fcDefinition->getKey()));
            $collectionClassDumper->dumpPHPClass($fcDefinition);
        }
    }
}
