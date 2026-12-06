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

namespace Catlyn\DependencyInjection;

use IteratorAggregate;
use Psr\Container\ContainerInterface;
use Traversable;

/**
 * @internal
 */
class ServiceCollection implements IteratorAggregate
{
    private ContainerInterface $container;

    private array $ids = [];

    public function __construct(ContainerInterface $container, array $ids)
    {
        $this->container = $container;
        $this->ids = $ids;
    }

    public function getIterator(): Traversable
    {
        foreach ($this->ids as $id) {
            yield $this->container->get($id);
        }
    }
}
