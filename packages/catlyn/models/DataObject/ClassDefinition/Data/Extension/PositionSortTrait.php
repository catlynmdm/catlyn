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

namespace Catlyn\Model\DataObject\ClassDefinition\Data\Extension;

/**
 * @internal
 */
trait PositionSortTrait
{
    /**
     * @param array{position: int|string}|string|null $a If of type array must have key `position` with numeric value
     * @param array{position: int|string}|string|null $b If of type array must have key `position` with numeric value
     *
     * @return -1|0|1
     */
    protected function sort(array|string|null $a, array|string|null $b): int
    {
        if (is_array($a) && is_array($b)) {
            return $a['position'] <=> $b['position'];
        }
        if (is_string($a) && is_string($b)) {
            return strcmp($a, $b);
        }

        return 0;
    }
}
