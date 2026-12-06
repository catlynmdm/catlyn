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

namespace Catlyn\Bundle\AdminBundle\Model\GridConfig;

use Catlyn\Bundle\AdminBundle\Model\GridConfig;
use Catlyn\Model;

/**
 * @method GridConfig\Listing\Dao getDao()
 * @method GridConfig[] load()
 * @method GridConfig|false current()
 *
 * @internal
 */
class Listing extends Model\Listing\AbstractListing
{
    /**
     * @return GridConfig[]
     */
    public function getGridConfigs(): array
    {
        return $this->getData();
    }

    /**
     * @param GridConfig[]|null $gridConfigs
     *
     * @return $this
     */
    public function setGridConfigs(?array $gridConfigs): static
    {
        return $this->setData($gridConfigs);
    }
}
