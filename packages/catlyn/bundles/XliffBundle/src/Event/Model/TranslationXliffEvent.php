<?php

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

namespace Catlyn\Bundle\XliffBundle\Event\Model;

use Catlyn\Bundle\XliffBundle\AttributeSet\AttributeSet;
use Symfony\Contracts\EventDispatcher\Event;

class TranslationXliffEvent extends Event
{
    protected AttributeSet $attributeSet;

    public function __construct(AttributeSet $attributeSet)
    {
        $this->attributeSet = $attributeSet;
    }

    public function getAttributeSet(): AttributeSet
    {
        return $this->attributeSet;
    }
}
