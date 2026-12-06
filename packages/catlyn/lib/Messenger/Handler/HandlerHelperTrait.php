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

namespace Catlyn\Messenger\Handler;

trait HandlerHelperTrait
{
    protected function filterUnique(array $jobs, callable $callback): array
    {
        $filteredJobs = [];
        foreach ($jobs as [$message, $ack]) {
            $key = $callback($message);
            if (isset($filteredJobs[$key])) {
                $ack->ack($message);
            } else {
                $filteredJobs[$key] = [$message, $ack];
            }
        }

        return $filteredJobs;
    }
}
