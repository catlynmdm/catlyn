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

namespace Catlyn\Navigation\Iterator;

use Exception;
use Catlyn\Navigation\Container;
use Catlyn\Navigation\Page;
use RecursiveFilterIterator;
use RecursiveIterator;

/**
 * @internal
 */
final class PrefixRecursiveFilterIterator extends RecursiveFilterIterator
{
    private string $property;

    private string $value;

    /**
     * @param RecursiveIterator $iterator navigation container to iterate
     * @param string $property name of property that acts as needle
     * @param string $value value which acts as haystack
     */
    public function __construct(RecursiveIterator $iterator, string $property, string $value)
    {
        parent::__construct($iterator);
        $this->property = $property;
        $this->value = $value;
    }

    public function accept(): bool
    {
        /** @var Page $page */
        $page = $this->current();

        try {
            $property = $page->get($this->property);
        } catch (Exception) {
            return false;
        }

        return is_string($property) && str_starts_with($this->value, $property);
    }

    public function getChildren(): ?RecursiveFilterIterator
    {
        /** @var Container $container */
        $container = $this->getInnerIterator();

        if ($container->getChildren() === null) {
            return null;
        }

        return new self($container->getChildren(), $this->property, $this->value);
    }
}
