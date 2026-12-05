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

namespace Catlyn\Model\DataObject\ClassDefinition\Helper;

use Catlyn\Model\DataObject\ClassDefinition\DefaultValueGeneratorInterface;

/**
 * @internal
 */
class DefaultValueGeneratorResolver extends ClassResolver
{
    public static function resolveGenerator(string $generatorClass): ?object
    {
        return self::resolve($generatorClass, static function ($generator) {
            return $generator instanceof DefaultValueGeneratorInterface;
        });
    }
}
