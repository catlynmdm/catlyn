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

namespace Catlyn\Bundle\AdminBundle\GDPR\DataProvider;

use Catlyn\DependencyInjection\CollectionServiceLocator;

/**
 * @internal
 */
class Manager
{
    private ?CollectionServiceLocator $services = null;

    private ?array $sortedServices = null;

    public function __construct(CollectionServiceLocator $services)
    {
        $this->services = $services;
    }

    /**
     * Returns registered services in sorted order
     *
     * @return DataProviderInterface[]
     */
    public function getServices(): array
    {
        if (null !== $this->sortedServices) {
            return $this->sortedServices;
        }

        $this->sortedServices = $this->services->all();

        usort($this->sortedServices, function (DataProviderInterface $left, DataProviderInterface $right): int {
            if ($left->getSortPriority() === $right->getSortPriority()) {
                return 0;
            }

            return ($left->getSortPriority() < $right->getSortPriority()) ? -1 : 1;
        });

        return $this->sortedServices;
    }
}
