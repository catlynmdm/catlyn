<?php
declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 *  @license    http://www.pimcore.org/license     GPLv3 and PCL
 */

namespace Catlyn\DataObject\ClassBuilder;

use Catlyn\Model\DataObject\SelectOptions\Config;
use Symfony\Component\Filesystem\Filesystem;

class PHPSelectOptionsEnumDumper implements PHPSelectOptionsEnumDumperInterface
{
    public function __construct(
        protected SelectOptionsEnumBuilderInterface $enumBuilder,
        protected Filesystem $filesystem,
    ) {
    }

    public function dumpPHPEnum(Config $config): void
    {
        $filePath = $config->getPhpClassFile();
        $enum = $this->enumBuilder->buildEnum($config);

        $this->filesystem->dumpFile($filePath, $enum);
    }
}
