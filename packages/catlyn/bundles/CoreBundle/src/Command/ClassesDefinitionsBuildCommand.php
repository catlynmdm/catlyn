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

namespace Catlyn\Bundle\CoreBundle\Command;

use Catlyn\Cache;
use Catlyn\Console\AbstractCommand;
use Catlyn\DataObject\ClassBuilder\PHPClassDumperInterface;
use Catlyn\DataObject\ClassBuilder\PHPFieldCollectionClassDumperInterface;
use Catlyn\DataObject\ClassBuilder\PHPObjectBrickClassDumperInterface;
use Catlyn\DataObject\ClassBuilder\PHPObjectBrickContainerClassDumperInterface;
use Catlyn\DataObject\ClassBuilder\PHPSelectOptionsEnumDumperInterface;
use Catlyn\Model\DataObject;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @internal
 */
#[AsCommand(
    name: 'catlyn:build:classes',
    description: 'rebuilds php files for classes, field collections and object bricks
    based on updated var/classes/definition_*.php files'
)]
class ClassesDefinitionsBuildCommand extends AbstractCommand
{
    public function __construct(
        protected PHPClassDumperInterface $classDumper,
        protected PHPFieldCollectionClassDumperInterface $collectionClassDumper,
        protected PHPObjectBrickClassDumperInterface $brickClassDumper,
        protected PHPObjectBrickContainerClassDumperInterface $brickContainerClassDumper,
        protected PHPSelectOptionsEnumDumperInterface $selectOptionsEnumDumper,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $cacheStatus = Cache::isEnabled();
        Cache::disable();

        $objectClassesFolders = array_filter(array_unique(array_map('realpath', [
            CATLYN_CLASS_DEFINITION_DIRECTORY,
            CATLYN_CUSTOM_CONFIGURATION_CLASS_DEFINITION_DIRECTORY,
        ])));

        $includedFiles = [];

        foreach ($objectClassesFolders as $objectClassesFolder) {
            $files = glob($objectClassesFolder.'/*.php');

            foreach ($files as $file) {
                $realFile = realpath($file);

                if (isset($includedFiles[$realFile])) {
                    continue;
                }

                $includedFiles[$realFile] = true;
                $class = include $file;

                $this->classDumper->dumpPHPClasses($class);
            }
        }

        $list = new DataObject\Objectbrick\Definition\Listing();
        $list = $list->load();
        foreach ($list as $brickDefinition) {
            $this->brickClassDumper->dumpPHPClasses($brickDefinition);
            $this->brickContainerClassDumper->dumpContainerClasses($brickDefinition);
        }

        $list = new DataObject\Fieldcollection\Definition\Listing();
        $list = $list->load();
        foreach ($list as $fcDefinition) {
            $this->collectionClassDumper->dumpPHPClass($fcDefinition);
        }

        $selectOptionConfigurations = new DataObject\SelectOptions\Config\Listing();
        foreach ($selectOptionConfigurations as $selectOptionConfiguration) {
            $this->selectOptionsEnumDumper->dumpPHPEnum($selectOptionConfiguration);
        }

        if ($cacheStatus) {
            Cache::enable();
        }

        return 0;
    }
}
