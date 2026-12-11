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

namespace Catlyn\DataObject\ClassBuilder;

use Exception;
use Catlyn\Model\DataObject\ClassDefinition;
use Symfony\Component\Filesystem\Filesystem;

class PHPClassDumper implements PHPClassDumperInterface
{
    public function __construct(
        protected ClassBuilderInterface $classBuilder,
        protected ListingClassBuilderInterface $listingClassBuilder,
        protected Filesystem $filesystem
    ) {
    }

    public function dumpPHPClasses(ClassDefinition $classDefinition): void
    {
        // names of the definition are written into the generated code
        $classDefinition->validateIdentifiers();

        $classFilePath = $classDefinition->getPhpClassFile();
        $phpClass = $this->classBuilder->buildClass($classDefinition);

        $this->filesystem->dumpFile($classFilePath, $phpClass);
        if (!file_exists($classFilePath)) {
            throw new Exception(sprintf('Cannot write class file in %s please check the rights on this directory', $classFilePath));
        }

        $listingClassFilePath = $classDefinition->getPhpListingClassFile();
        $listingPhpClass = $this->listingClassBuilder->buildListingClass($classDefinition);

        $this->filesystem->dumpFile($listingClassFilePath, $listingPhpClass);
        if (!file_exists($listingClassFilePath)) {
            throw new Exception(
                sprintf('Cannot write class file in %s please check the rights on this directory', $listingClassFilePath)
            );
        }
    }
}
