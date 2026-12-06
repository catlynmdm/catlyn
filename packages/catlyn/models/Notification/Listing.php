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

namespace Catlyn\Model\Notification;

use Catlyn\Model;
use Catlyn\Model\Listing\AbstractListing;

/**
 * @method Listing\Dao getDao()
 * @method Model\Notification[] load()
 */
class Listing extends AbstractListing
{
    public function isValidOrderKey(string $key): bool
    {
        return true;
    }

    /**
     *
     * @return Model\Notification[]
     */
    public function getItems(int $offset, ?int $limit): array
    {
        $this->setOffset($offset);
        $this->setLimit($limit);

        return $this->getData();
    }

    /**
     * @return Model\Notification[]
     */
    public function getNotifications(): array
    {
        return $this->getData();
    }

    /**
     * @param Model\Notification[]|null $notifications
     *
     * @return $this
     */
    public function setNotifications(?array $notifications): static
    {
        return $this->setData($notifications);
    }
}
