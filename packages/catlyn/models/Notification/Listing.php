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
