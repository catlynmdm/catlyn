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

namespace Catlyn\Model\Property\Predefined;

use Catlyn\Model;
use Catlyn\Model\AbstractModel;
use Catlyn\Model\Listing\CallableFilterListingInterface;
use Catlyn\Model\Listing\CallableOrderListingInterface;
use Catlyn\Model\Listing\Traits\FilterListingTrait;
use Catlyn\Model\Listing\Traits\OrderListingTrait;

/**
 * @internal
 *
 * @method \Catlyn\Model\Property\Predefined\Listing\Dao getDao()
 * @method int getTotalCount()
 */
class Listing extends AbstractModel implements CallableFilterListingInterface, CallableOrderListingInterface
{
    use FilterListingTrait;
    use OrderListingTrait;

    protected ?array $properties = null;

    /**
     * @return \Catlyn\Model\Property\Predefined[]
     */
    public function getProperties(): array
    {
        if ($this->properties === null) {
            $this->getDao()->loadList();
        }

        return $this->properties;
    }

    /**
     * @param \Catlyn\Model\Property\Predefined[] $properties
     *
     * @return $this
     */
    public function setProperties(array $properties): static
    {
        $this->properties = $properties;

        return $this;
    }

    /**
     * @return Model\Property\Predefined[]
     */
    public function load(): array
    {
        return $this->getProperties();
    }
}
