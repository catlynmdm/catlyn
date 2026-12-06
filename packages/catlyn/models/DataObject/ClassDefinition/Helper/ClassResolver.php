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

namespace Catlyn\Model\DataObject\ClassDefinition\Helper;

use Error;
use Catlyn;
use Catlyn\Logger;

/**
 * @internal
 */
abstract class ClassResolver
{
    private static array $cache;

    protected static function resolve(
        ?string $class,
        ?callable $validationCallback = null,
        bool $showError = true
    ): ?object {
        if (!$class) {
            return null;
        }

        $return = null;
        if ($showError) {
            $return = self::$cache[$class] ??= self::returnValidServiceOrNull(
                str_starts_with($class, '@') ? Catlyn::getContainer()->get(substr($class, 1)) : new $class,
                $validationCallback
            );
        }

        try {
            $return = self::$cache[$class] ??= self::returnValidServiceOrNull(
                str_starts_with($class, '@') ? Catlyn::getContainer()->get(substr($class, 1)) : new $class,
                $validationCallback
            );
        } catch (Error $e) {
            Logger::error($e->getMessage());
        }

        return $return;
    }

    private static function returnValidServiceOrNull(object $service, ?callable $validationCallback = null): ?object
    {
        if ($validationCallback && !$validationCallback($service)) {
            return null;
        }

        return $service;
    }
}
