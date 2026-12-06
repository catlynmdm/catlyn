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
use Symfony\Component\DependencyInjection\ServiceLocator;
use Traversable;

/**
 * Service locator exposing all of its services as collection
 *
 * @internal
 */
class CollectionServiceLocator extends ServiceLocator implements IteratorAggregate
{
    private array $ids;

    public function __construct($factories)
    {
        $this->ids = array_keys($factories);

        parent::__construct($factories);
    }

    public function all(): array
    {
        return array_map(function ($id) {
            return $this->get($id);
        }, $this->ids);
    }

    public function getIterator(): Traversable
    {
        foreach ($this->ids as $id) {
            yield $id => $this->get($id);
        }
    }
}
