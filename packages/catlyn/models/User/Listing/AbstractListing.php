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

namespace Catlyn\Model\User\Listing;

use Catlyn\Model;

/**
 * @internal
 *
 * @method \Catlyn\Model\User\Listing\AbstractListing\Dao getDao()
 * @method Model\User[] load()
 * @method Model\User|false current()
 * @method int getTotalCount()
 */
abstract class AbstractListing extends Model\Listing\AbstractListing
{
    protected string $type;

    public function getItems(): array
    {
        return $this->getData();
    }

    /**
     * @return $this
     */
    public function setItems(array $items): static
    {
        return $this->setData($items);
    }

    public function getType(): string
    {
        return $this->type;
    }
}
