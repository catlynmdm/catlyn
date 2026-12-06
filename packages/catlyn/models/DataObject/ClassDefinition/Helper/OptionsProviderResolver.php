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

use Catlyn\Model\DataObject\ClassDefinition\DynamicOptionsProvider\MultiSelectOptionsProviderInterface;
use Catlyn\Model\DataObject\ClassDefinition\DynamicOptionsProvider\SelectOptionsProviderInterface;

/**
 * @internal
 */
class OptionsProviderResolver extends ClassResolver
{
    const MODE_SELECT = 1;

    const MODE_MULTISELECT = 2;

    public static array $providerCache = [];

    public static function resolveProvider(?string $providerClass, int $mode, bool $showError = false): ?object
    {
        return self::resolve($providerClass, function ($provider) use ($mode) {

            if ($provider instanceof MultiSelectOptionsProviderInterface) {
                trigger_deprecation(
                    'catlyn/catlyn',
                    '11.2',
                    'Implementing %s is deprecated, use %s instead',
                    MultiSelectOptionsProviderInterface::class,
                    SelectOptionsProviderInterface::class,
                );
            }

            return ($mode == self::MODE_SELECT && ($provider instanceof SelectOptionsProviderInterface))
                || ($mode == self::MODE_MULTISELECT && ($provider instanceof MultiSelectOptionsProviderInterface))
                || ($mode == self::MODE_MULTISELECT && ($provider instanceof SelectOptionsProviderInterface));
        }, $showError);
    }
}
