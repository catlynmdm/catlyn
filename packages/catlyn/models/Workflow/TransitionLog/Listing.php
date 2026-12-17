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

namespace Catlyn\Model\Workflow\TransitionLog;

use Catlyn\Model\Listing\AbstractListing;
use Catlyn\Model\Workflow\TransitionLog;

/**
 * @method Listing\Dao getDao()
 * @method TransitionLog[] load()
 */
class Listing extends AbstractListing
{
    public function isValidOrderKey(string $key): bool
    {
        return in_array($key, ['id', 'createdAt', 'elementType', 'elementId', 'workflowName', 'transitionName', 'fromPlace', 'toPlace', 'userId', 'assigneeId'], true);
    }

    /**
     * @return TransitionLog[]
     */
    public function getEntries(): array
    {
        return $this->getData();
    }

    public function forElement(string $elementType, int $elementId): static
    {
        $this->addConditionParam('elementType = ?', $elementType);
        $this->addConditionParam('elementId = ?', $elementId);

        return $this;
    }
}
