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

namespace Catlyn\Model\Tool\Email\Blocklist;

use Catlyn\Model;

/**
 * @internal
 *
 * @method \Catlyn\Model\Tool\Email\Blocklist\Listing\Dao getDao()
 * @method void delete()*
 * @method Model\Tool\Email\Blocklist[] load()
 * @method Model\Tool\Email\Blocklist|false current()
 * @method int getTotalCount()
 */
class Listing extends Model\Listing\AbstractListing
{
    /**
     * @param Model\Tool\Email\Blocklist[]|null $items
     *
     * @return $this
     */
    public function setItems(?array $items): static
    {
        return $this->setData($items);
    }

    /**
     * @return Model\Tool\Email\Blocklist[]
     */
    public function getItems(): array
    {
        return $this->getData();
    }
}
