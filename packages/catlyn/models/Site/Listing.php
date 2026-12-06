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

namespace Catlyn\Model\Site;

use Catlyn\Model;

/**
 * @method \Catlyn\Model\Site\Listing\Dao getDao()
 * @method Model\Site[] load()
 * @method Model\Site|false current()
 */
class Listing extends Model\Listing\AbstractListing
{
    /**
     * @return Model\Site[]
     */
    public function getSites(): array
    {
        return $this->getData();
    }

    /**
     * @param Model\Site[]|null $sites
     *
     * @return $this
     */
    public function setSites(?array $sites): static
    {
        return $this->setData($sites);
    }
}
