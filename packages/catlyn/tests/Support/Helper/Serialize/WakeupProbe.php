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

namespace Catlyn\Tests\Support\Helper\Serialize;

/**
 * Stands in for a gadget class from a dependency: it records whether it was restored by unserialize().
 *
 * @internal
 */
class WakeupProbe
{
    public static bool $woken = false;

    public string $value = 'probe';

    public function __wakeup(): void
    {
        self::$woken = true;
    }
}
