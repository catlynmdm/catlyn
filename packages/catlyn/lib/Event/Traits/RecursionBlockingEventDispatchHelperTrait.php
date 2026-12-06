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

namespace Catlyn\Event\Traits;

use Catlyn;

/**
 * @internal
 */
trait RecursionBlockingEventDispatchHelperTrait
{
    private array $activeDispatchingEvents = [];

    /**
     * Dispatches an event, avoids recursion by checking if the active dispatch event is the same
     *
     *
     */
    protected function dispatchEvent(object $event, ?string $eventName = null): void
    {
        $eventName ??= get_class($event);
        if (!isset($this->activeDispatchingEvents[$eventName])) {
            $this->activeDispatchingEvents[$eventName] = true;
            Catlyn::getEventDispatcher()->dispatch($event, $eventName);
            unset($this->activeDispatchingEvents[$eventName]);
        }
    }
}
