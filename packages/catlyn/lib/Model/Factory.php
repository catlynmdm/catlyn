<?php

declare(strict_types = 1);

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

namespace Catlyn\Model;

use Catlyn\Loader\ImplementationLoader\ClassMapLoader;
use Catlyn\Loader\ImplementationLoader\ImplementationLoader;

/**
 * @internal
 */
final class Factory extends ImplementationLoader implements FactoryInterface
{
    public function getClassMap(): array
    {
        $map = [];
        foreach ($this->loaders as $loader) {
            if ($loader instanceof ClassMapLoader) {
                $map = array_merge($map, $loader->getClassMap());
            }
        }

        return $map;
    }

    public function build(string $name, array $params = []): AbstractModel
    {
        return parent::build($name, $params);
    }
}
