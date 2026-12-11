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

use Catlyn\Model\DataObject\Fieldcollection\Definition;
use Symfony\Component\Filesystem\Filesystem;

class PHPFieldCollectionClassDumper implements PHPFieldCollectionClassDumperInterface
{
    public function __construct(
        protected FieldCollectionClassBuilderInterface $classBuilder,
        protected Filesystem $filesystem
    ) {
    }

    public function dumpPHPClass(Definition $definition): void
    {
        // names of the definition are written into the generated code
        $definition->validateIdentifiers();
        if (!\Catlyn\Model\DataObject\ClassDefinition\Service::isValidIdentifier($definition->getKey())) {
            throw new \Exception(sprintf('Invalid key for definition: %s', htmlspecialchars((string) $definition->getKey())));
        }

        $classFilePath = $definition->getPhpClassFile();
        $phpClass = $this->classBuilder->buildClass($definition);

        $this->filesystem->dumpFile($classFilePath, $phpClass);
    }
}
