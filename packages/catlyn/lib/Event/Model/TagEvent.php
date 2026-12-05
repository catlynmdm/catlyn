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

namespace Catlyn\Event\Model;

use Catlyn\Event\Traits\ArgumentsAwareTrait;
use Catlyn\Model\Element\Tag;
use Symfony\Contracts\EventDispatcher\Event;

class TagEvent extends Event
{
    use ArgumentsAwareTrait;

    protected Tag $tag;

    /**
     * TagEvent constructor.
     *
     */
    public function __construct(Tag $tag, array $arguments = [])
    {
        $this->tag = $tag;
        $this->arguments = $arguments;
    }

    public function getTag(): Tag
    {
        return $this->tag;
    }

    public function setTag(Tag $tag): void
    {
        $this->tag = $tag;
    }
}
