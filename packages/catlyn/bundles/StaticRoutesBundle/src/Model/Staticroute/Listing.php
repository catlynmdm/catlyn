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

namespace Catlyn\Bundle\StaticRoutesBundle\Model\Staticroute;

use Catlyn\Bundle\StaticRoutesBundle\Model\Staticroute;
use Catlyn\Model\AbstractModel;
use Catlyn\Model\Listing\CallableFilterListingInterface;
use Catlyn\Model\Listing\CallableOrderListingInterface;
use Catlyn\Model\Listing\Traits\FilterListingTrait;
use Catlyn\Model\Listing\Traits\OrderListingTrait;

/**
 * @method Listing\Dao getDao()
 * @method int getTotalCount()
 */
class Listing extends AbstractModel implements CallableFilterListingInterface, CallableOrderListingInterface
{
    use FilterListingTrait;
    use OrderListingTrait;

    /**
     * @var Staticroute[]|null
     */
    protected ?array $routes = null;

    /**
     * @return Staticroute[]
     */
    public function getRoutes(): array
    {
        if ($this->routes === null) {
            $this->getDao()->loadList();
        }

        return $this->routes;
    }

    /**
     * @param Staticroute[]|null $routes
     *
     * @return $this
     */
    public function setRoutes(?array $routes): static
    {
        $this->routes = $routes;

        return $this;
    }

    /**
     * @return Staticroute[]
     */
    public function load(): array
    {
        return $this->getRoutes();
    }
}
