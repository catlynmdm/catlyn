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

namespace Catlyn\Bundle\SeoBundle\Sitemap\Element\Filter;

use Catlyn\Bundle\SeoBundle\Sitemap\Element\FilterInterface;
use Catlyn\Bundle\SeoBundle\Sitemap\Element\GeneratorContextInterface;
use Catlyn\Model\Element\ElementInterface;

class PublishedFilter implements FilterInterface
{
    public function canBeAdded(ElementInterface $element, GeneratorContextInterface $context): bool
    {
        if (method_exists($element, 'isPublished')) {
            return (bool)$element->isPublished();
        }

        return true;
    }

    public function handlesChildren(ElementInterface $element, GeneratorContextInterface $context): bool
    {
        return $this->canBeAdded($element, $context);
    }
}
